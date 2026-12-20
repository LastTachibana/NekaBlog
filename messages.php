<?php
require __DIR__ . '/app/bootstrap.php';
require_login();
check_csrf();
$me = (int) $currentUser['id'];
$peerId = (int) ($_GET['with'] ?? $_POST['recipient_id'] ?? 0);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = trim((string) ($_POST['body'] ?? ''));
    if ($peerId < 1 || $peerId === $me) $error = 'Alıcı seçimi geçersiz.';
    elseif (mb_strlen($body) < 1 || mb_strlen($body) > 2000) $error = 'Mesaj 1–2000 karakter olmalı.';
    else {
        $check = $pdo->prepare('SELECT id FROM users WHERE id = ?');
        $check->execute([$peerId]);
        if (!$check->fetch()) $error = 'Kullanıcı bulunamadı.';
        else {
            $send = $pdo->prepare('INSERT INTO messages(sender_id, recipient_id, body) VALUES(?, ?, ?)');
            $send->execute([$me, $peerId, $body]);
            header('Location: messages.php?with=' . $peerId);
            exit;
        }
    }
}
$conversationQuery = $pdo->prepare("SELECT u.id,u.username,MAX(m.created_at) last_message,SUM(CASE WHEN m.recipient_id=? AND m.read_at IS NULL THEN 1 ELSE 0 END) unread FROM messages m JOIN users u ON u.id=IF(m.sender_id=?,m.recipient_id,m.sender_id) WHERE m.sender_id=? OR m.recipient_id=? GROUP BY u.id,u.username ORDER BY last_message DESC");
$conversationQuery->execute([$me, $me, $me, $me]);
$conversations = $conversationQuery->fetchAll();
$peer = null;
$thread = [];
if ($peerId > 0 && $peerId !== $me) {
    $findPeer = $pdo->prepare('SELECT id,username FROM users WHERE id = ?');
    $findPeer->execute([$peerId]);
    $peer = $findPeer->fetch();
    if ($peer) {
        $pdo->prepare('UPDATE messages SET read_at = UTC_TIMESTAMP() WHERE sender_id = ? AND recipient_id = ? AND read_at IS NULL')->execute([$peerId, $me]);
        $getThread = $pdo->prepare('SELECT m.*,s.username sender_name FROM messages m JOIN users s ON s.id=m.sender_id WHERE (m.sender_id=? AND m.recipient_id=?) OR (m.sender_id=? AND m.recipient_id=?) ORDER BY m.created_at ASC LIMIT 200');
        $getThread->execute([$me, $peerId, $peerId, $me]);
        $thread = $getThread->fetchAll();
    }
}
$pageTitle = 'Mesajlar';
require __DIR__ . '/app/header.php';
?>
<div class="eyebrow">NEKA BLOG · ÖZEL MESAJLAR</div><h1 class="section-title" style="font-size:30px">Mesaj kutusu</h1>
<div class="layout" style="grid-template-columns:minmax(220px,300px) minmax(0,1fr)">
<aside class="side-card"><h2>Konuşmalar</h2><?php if (!$conversations): ?><p class="muted">Henüz bir konuşman yok. Bir kullanıcının profiline giderek mesaj gönderebilirsin.</p><?php endif; ?><?php foreach ($conversations as $conversation): ?><div class="rank-row"><a href="messages.php?with=<?= (int) $conversation['id'] ?>"><?= e($conversation['username']) ?></a><?php if ((int) $conversation['unread']): ?><span class="tag"><?= (int) $conversation['unread'] ?> yeni</span><?php endif; ?></div><?php endforeach; ?></aside>
<section class="side-card"><?php if ($peer): ?><h2><?= e($peer['username']) ?> ile konuşma</h2><?php foreach ($thread as $item): ?><div class="comment"><strong><?= e($item['sender_name']) ?><?= (int) $item['sender_id'] === $me ? ' (sen)' : '' ?></strong><span class="muted"> · <?= date('d.m.Y H:i', strtotime($item['created_at'])) ?></span><div><?= nl2br(e($item['body'])) ?></div></div><?php endforeach; ?><?php if (!$thread): ?><p class="muted">Sohbeti başlatabilirsin.</p><?php endif; ?><?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?><form method="post" style="margin-top:18px"><?= csrf_field() ?><input type="hidden" name="recipient_id" value="<?= (int) $peer['id'] ?>"><div class="field"><label>Mesajın</label><textarea name="body" required maxlength="2000" style="min-height:100px"><?= e($_POST['body'] ?? '') ?></textarea></div><button class="button">Gönder</button></form><?php elseif ($peerId > 0): ?><p class="muted">Kullanıcı bulunamadı.</p><?php else: ?><p class="muted">Görüntülemek için soldan bir konuşma seç.</p><?php endif; ?></section></div>
<?php require __DIR__ . '/app/footer.php'; ?>
