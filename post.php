<?php
require __DIR__ . '/app/bootstrap.php';
$id = max(0, (int) ($_GET['id'] ?? 0));
$query = $pdo->prepare("SELECT p.*,u.username,u.id author_id FROM posts p JOIN users u ON u.id=p.user_id WHERE p.id=? AND p.status='published'");
$query->execute([$id]);
$post = $query->fetch();
if (!$post) {
    http_response_code(404); $pageTitle = 'Yazı bulunamadı'; require __DIR__ . '/app/header.php';
    echo '<div class="card empty"><h2>Bu yazı bulunamadı.</h2><a href="index.php">Ana sayfaya dön</a></div>';
    require __DIR__ . '/app/footer.php'; exit;
}
check_csrf();
$error = '';$notice=isset($_GET['reported'])?'İçerik bildirimin moderasyon ekibine iletildi.':'';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login();
    if (($_POST['action'] ?? '') === 'report_post') {
        if ((int)$currentUser['id'] === (int)$post['author_id']) $error='Kendi yazını bildiremezsin.';
        else {$dupe=$pdo->prepare("SELECT COUNT(*) FROM content_reports WHERE reporter_user_id=? AND post_id=? AND comment_id IS NULL AND status='pending'");$dupe->execute([$currentUser['id'],$id]);if((int)$dupe->fetchColumn())$error='Bu yazı için zaten bekleyen bir bildirimin var.';else{$pdo->prepare("INSERT INTO content_reports(reporter_user_id,post_id,reason) VALUES(?,?,?)")->execute([$currentUser['id'],$id,'Yazı topluluk kurallarına aykırı olabilir.']);header('Location: post.php?id='.$id.'&reported=1');exit;}}
    }
    if (($_POST['action'] ?? '') === 'report_comment') {
        $commentId=(int)($_POST['comment_id']??0);$commentCheck=$pdo->prepare("SELECT user_id FROM comments WHERE id=? AND post_id=? AND status='published'");$commentCheck->execute([$commentId,$id]);$commentAuthor=$commentCheck->fetchColumn();
        if(!$commentAuthor)$error='Yorum bulunamadı.';elseif((int)$commentAuthor===(int)$currentUser['id'])$error='Kendi yorumunu bildiremezsin.';else{$dupe=$pdo->prepare("SELECT COUNT(*) FROM content_reports WHERE reporter_user_id=? AND comment_id=? AND status='pending'");$dupe->execute([$currentUser['id'],$commentId]);if((int)$dupe->fetchColumn())$error='Bu yorum için zaten bekleyen bir bildirimin var.';else{$pdo->prepare("INSERT INTO content_reports(reporter_user_id,post_id,comment_id,reason) VALUES(?,?,?,?)")->execute([$currentUser['id'],$id,$commentId,'Yorum topluluk kurallarına aykırı olabilir.']);header('Location: post.php?id='.$id.'&reported=1#comments');exit;}}
    }
    if (($_POST['action'] ?? '') === 'like') {
        $like = $pdo->prepare('INSERT IGNORE INTO post_likes(user_id,post_id) VALUES(?,?)');
        $like->execute([$currentUser['id'], $id]);
        header('Location: post.php?id=' . $id . '#reactions'); exit;
    }
    if (($_POST['action'] ?? '') === 'comment') {
        $body = trim((string) ($_POST['body'] ?? ''));
        if (mb_strlen($body) < 2 || mb_strlen($body) > 2000) $error = 'Yorum 2–2000 karakter olmalı.';
        else {
            $comment = $pdo->prepare('INSERT INTO comments(post_id,user_id,body) VALUES(?,?,?)');
            $comment->execute([$id, $currentUser['id'], $body]);
            header('Location: post.php?id=' . $id . '#comments'); exit;
        }
    }
}
$pdo->prepare('UPDATE posts SET views=views+1 WHERE id=?')->execute([$id]);
$view = $pdo->prepare('INSERT INTO post_views(post_id,user_id) VALUES(?,?)');
$view->execute([$id, $currentUser['id'] ?? null]);
$commentsQuery = $pdo->prepare("SELECT c.*,u.username,u.avatar FROM comments c JOIN users u ON u.id=c.user_id WHERE c.post_id=? AND c.status='published' ORDER BY c.created_at ASC");
$commentsQuery->execute([$id]); $comments = $commentsQuery->fetchAll();
$likeCount = $pdo->prepare('SELECT COUNT(*) FROM post_likes WHERE post_id=?'); $likeCount->execute([$id]); $likes = (int) $likeCount->fetchColumn();
$liked = false;
if ($currentUser) { $check = $pdo->prepare('SELECT 1 FROM post_likes WHERE user_id=? AND post_id=?'); $check->execute([$currentUser['id'], $id]); $liked = (bool) $check->fetchColumn(); }
$pageTitle = $post['title'];
require __DIR__ . '/app/header.php';
?>
<article class="post-body"><div class="post-topline"><div class="eyebrow"><?= e($post['category']) ?></div><?php if($currentUser&&(int)$currentUser['id']!==(int)$post['author_id']):?><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="report_post"><button class="report-link">⚑ Bildir</button></form><?php endif;?></div><h1><?= e($post['title']) ?></h1>
<div class="meta"><span class="avatar"><?= e(mb_strtoupper(mb_substr($post['username'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span><a href="profile.php?id=<?= (int) $post['author_id'] ?>"><?= e($post['username']) ?></a><span>· <?= date('d.m.Y H:i', strtotime($post['created_at'])) ?></span><span>· ◉ <?= (int) $post['views'] + 1 ?></span></div>
<?php if ($post['cover_image']): ?><img class="post-cover" src="<?= e($post['cover_image']) ?>" alt="<?= e($post['title']) ?>" loading="lazy"><?php endif; ?>
<hr style="border:0;border-top:1px solid var(--line);margin:24px 0"><div class="rich-content"><?= render_rich_text($post['body']) ?></div>
<div id="reactions" style="margin-top:25px"><?php if ($currentUser): ?><form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="like"><button class="button" <?= $liked ? 'disabled' : '' ?>><?= $liked ? 'Beğendin' : '♥ Beğen' ?> · <?= $likes ?></button></form><?php else: ?><a class="button" href="login.php">♥ Beğen · <?= $likes ?></a><?php endif; ?></div></article>
<section class="comments" id="comments"><h2 class="section-title">Yorumlar (<?= count($comments) ?>)</h2><?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?><?php if($notice):?><div class="notice"><?=e($notice)?></div><?php endif;?>
<?php if ($currentUser): ?><form class="card post-card" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="comment"><div class="field"><label>Yorumunu yaz</label><textarea name="body" maxlength="2000" required style="min-height:95px"></textarea></div><button class="button">Yorum gönder</button></form><?php else: ?><p class="muted"><a href="login.php">Giriş yap</a> ve sohbete katıl.</p><?php endif; ?>
<?php foreach ($comments as $comment): ?><div class="comment comment-with-avatar"><?php if($comment['avatar']):?><img class="comment-avatar" src="<?=e($comment['avatar'])?>" alt="" loading="lazy"><?php else:?><span class="comment-avatar comment-avatar-fallback"><?=e(mb_strtoupper(mb_substr($comment['username'],0,1,'UTF-8'),'UTF-8'))?></span><?php endif;?><div class="comment-content"><div class="comment-meta-row"><div><strong><a href="profile.php?id=<?= (int) $comment['user_id'] ?>"><?= e($comment['username']) ?></a></strong><span class="muted"> · <?= date('d.m.Y H:i', strtotime($comment['created_at'])) ?></span></div><?php if($currentUser&&(int)$currentUser['id']!==(int)$comment['user_id']):?><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="report_comment"><input type="hidden" name="comment_id" value="<?=(int)$comment['id']?>"><button class="report-link" title="Yorumu bildir">⚑</button></form><?php endif;?></div><div><?= nl2br(e($comment['body'])) ?></div></div></div><?php endforeach; ?></section>
<?php require __DIR__ . '/app/footer.php'; ?>
