<?php
require __DIR__ . '/app/bootstrap.php';
$pageTitle = 'Fikirlerin buluştuğu yer';
$posts = $pdo->query("SELECT p.*,u.username,u.avatar,(SELECT COUNT(*) FROM post_likes l WHERE l.post_id=p.id) likes,(SELECT COUNT(*) FROM comments c WHERE c.post_id=p.id AND c.status='published') comments FROM posts p JOIN users u ON u.id=p.user_id WHERE p.status='published' ORDER BY p.created_at DESC LIMIT 15")->fetchAll();
$week = $pdo->query("SELECT p.id,p.title,u.username,COUNT(DISTINCT l.user_id)+COUNT(DISTINCT c.id)+p.views AS score FROM posts p JOIN users u ON u.id=p.user_id LEFT JOIN post_likes l ON l.post_id=p.id AND l.created_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 7 DAY) LEFT JOIN comments c ON c.post_id=p.id AND c.status='published' AND c.created_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 7 DAY) WHERE p.status='published' AND p.created_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 7 DAY) GROUP BY p.id ORDER BY score DESC,p.created_at DESC LIMIT 1")->fetch();
$monthUsers = $pdo->query("SELECT u.id,u.username,COUNT(DISTINCT p.id)+COUNT(DISTINCT c.id) AS score FROM users u LEFT JOIN posts p ON p.user_id=u.id AND p.created_at>=DATE_FORMAT(UTC_DATE(),'%Y-%m-01') LEFT JOIN comments c ON c.user_id=u.id AND c.created_at>=DATE_FORMAT(UTC_DATE(),'%Y-%m-01') GROUP BY u.id ORDER BY score DESC,u.username LIMIT 5")->fetchAll();
$yearUsers = $pdo->query("SELECT u.id,u.username,COUNT(DISTINCT p.id)+COUNT(DISTINCT c.id) AS score FROM users u LEFT JOIN posts p ON p.user_id=u.id AND p.created_at>=DATE_FORMAT(UTC_DATE(),'%Y-01-01') LEFT JOIN comments c ON c.user_id=u.id AND c.created_at>=DATE_FORMAT(UTC_DATE(),'%Y-01-01') GROUP BY u.id ORDER BY score DESC,u.username LIMIT 5")->fetchAll();
$allTime = $pdo->query("SELECT u.id,u.username,COUNT(DISTINCT p.id)+COUNT(DISTINCT c.id) AS score FROM users u LEFT JOIN posts p ON p.user_id=u.id LEFT JOIN comments c ON c.user_id=u.id GROUP BY u.id ORDER BY score DESC,u.username LIMIT 5")->fetchAll();
$memberTotal=(int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$recentMembers=$pdo->query('SELECT id,username,avatar,created_at FROM users ORDER BY created_at DESC,id DESC LIMIT 5')->fetchAll();
$topicNames=$pdo->query('SELECT name FROM categories ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
$topicColors = ['Teknoloji'=>['#4669d8','#48a6cb'],'Yazılım'=>['#315e8f','#38a68a'],'Moda'=>['#d14d8b','#ef9e70'],'Edebiyat'=>['#7854a5','#cf8297'],'Kitap'=>['#7854a5','#dda36e'],'Anime'=>['#d65091','#9c72db'],'Manga'=>['#ba4b60','#ed9a6d'],'Matematik'=>['#3279a8','#5ab7c7'],'Günlük yaşam'=>['#e07d49','#e8bd58'],'Siyaset'=>['#7b4651','#c47e51'],'Okul'=>['#327e72','#78b780'],'Arabalar'=>['#3d5969','#a34c54'],'Ekonomi'=>['#287b63','#77b874'],'Genel'=>['#6b5ce7','#927af5']];
$topic = $posts[0]['category'] ?? 'Genel';
$heroColors = $topicColors[$topic] ?? $topicColors['Genel'];
$pageTitle = 'Keşfet';
require __DIR__ . '/app/header.php';
?>
<section class="hero hero-home" style="--hero-a:<?= e($heroColors[0]) ?>;--hero-b:<?= e($heroColors[1]) ?>">
  <div class="hero-orbit orbit-a"></div><div class="hero-orbit orbit-b"></div>
  <div class="hero-copy"><span class="hero-kicker"><i></i> FİKİRLERİN BULUŞMA NOKTASI</span><h1>Her fikrin<br><em>bir yeri var.</em></h1><p><?= e(setting($pdo, 'site_description', 'Yaz, keşfet ve farklı dünyalardan insanlarla tanış.')) ?></p>
  <?php if ($currentUser): ?><a class="button hero-button" href="create.php">Hikâyeni anlat <span>↗</span></a><?php else: ?><a class="button hero-button" href="register.php">Topluluğa katıl <span>↗</span></a><?php endif; ?></div>
  <div class="hero-side-note"><span class="note-symbol">✳</span><span>Bugünün<br>konusu</span><strong><?= e($topic) ?></strong><small>Topluluğun seçimi</small></div>
</section>
<div class="topic-ribbon"><span>KEŞFET</span><?php foreach ($topicNames as $topicName): ?><a href="index.php?topic=<?= rawurlencode($topicName) ?>"><?= e($topicName) ?> <b>↗</b></a><?php endforeach; ?></div>
<?php
$filter = trim((string) ($_GET['topic'] ?? ''));
if ($filter !== '') $posts = array_values(array_filter($posts, static fn($post) => $post['category'] === $filter));
?>
<div class="section-heading feed-heading"><div><span class="eyebrow">TOPLULUKTAN</span><h2 class="section-title"><?= $filter ? e($filter) . ' yazıları' : 'Yeni keşifler' ?></h2></div><span class="feed-count"><?= count($posts) ?> yazı <span>✦</span></span></div>
<div class="layout home-layout"><section class="feed-column">
<?php if (!$posts): ?><div class="card empty"><div class="empty-icon">✧</div><h3>Burada henüz yazı yok</h3><p>Yeni bir şeyler paylaşarak ilk olabilirsin.</p><?php if ($currentUser): ?><a class="button" href="create.php">Yazı yaz</a><?php endif; ?></div><?php endif; ?>
<?php foreach ($posts as $index => $post): ?><article class="card post-card feed-card <?= $index === 0 ? 'feed-card-featured' : '' ?> <?= $post['cover_image'] ? 'has-cover' : 'no-cover' ?>">
  <?php if ($post['cover_image']): ?><a class="feed-image-link" href="post.php?id=<?= (int) $post['id'] ?>"><img class="post-thumb" src="<?= e($post['cover_image']) ?>" alt="" loading="lazy"></a><?php endif; ?>
  <div class="feed-content"><div class="feed-card-top"><span class="category-pill"><?= e($post['category']) ?></span><span class="feed-date"><?= date('d M Y', strtotime($post['created_at'])) ?></span></div>
  <h2><a href="post.php?id=<?= (int) $post['id'] ?>"><?= e($post['title']) ?></a></h2><p><?= e(excerpt($post['body'], $index === 0 ? 220 : 150)) ?></p>
  <div class="feed-card-bottom"><a class="author-link" href="profile.php?id=<?= (int) $post['user_id'] ?>"><?php if (!empty($post['avatar'])): ?><img src="<?= e($post['avatar']) ?>" alt="" class="mini-avatar"><?php else: ?><span class="mini-avatar mini-avatar-fallback"><?= e(mb_strtoupper(mb_substr($post['username'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span><?php endif; ?><span><?= e($post['username']) ?></span></a><span class="post-stats"><span>♥ <?= (int) $post['likes'] ?></span><span>◉ <?= (int) $post['views'] ?></span><span>◌ <?= (int) $post['comments'] ?></span></span></div></div>
</article><?php endforeach; ?></section>
<aside class="sidebar">
  <div class="side-card weekly-card"><div class="sidebar-heading"><span class="sidebar-icon">✦</span><h3>Haftanın konusu</h3></div><?php if ($week): ?><a class="weekly-title" href="post.php?id=<?= (int) $week['id'] ?>"><?= e($week['title']) ?><span>↗</span></a><p class="muted">@<?= e($week['username']) ?> · <?= (int) $week['score'] ?> etkileşim</p><?php else: ?><p class="muted">Bu hafta henüz konu seçilmedi.</p><?php endif; ?><div class="weekly-progress"><span></span></div></div>
  <div class="side-card"><div class="sidebar-heading"><span class="sidebar-icon warm">♛</span><h3>Ayın aktifleri</h3></div><?php foreach ($monthUsers as $i => $user): ?><div class="rank-row"><span class="rank-number rank-<?= $i + 1 ?>"><?= sprintf('%02d', $i + 1) ?></span><a href="profile.php?id=<?= (int) $user['id'] ?>"><?= e($user['username']) ?></a><span class="rank-score"><?= (int) $user['score'] ?> <small>puan</small></span></div><?php endforeach; ?></div>
  <div class="side-card"><div class="sidebar-heading"><span class="sidebar-icon cool">✳</span><h3>Yılın aktifleri</h3></div><?php foreach ($yearUsers as $i => $user): ?><div class="rank-row"><span class="rank-number rank-<?= $i + 1 ?>"><?= sprintf('%02d', $i + 1) ?></span><a href="profile.php?id=<?= (int) $user['id'] ?>"><?= e($user['username']) ?></a><span class="rank-score"><?= (int) $user['score'] ?> <small>puan</small></span></div><?php endforeach; ?></div>
  <div class="side-card"><div class="sidebar-heading"><span class="sidebar-icon">✍</span><h3>Öne çıkan yazarlar</h3></div><?php foreach ($allTime as $i => $user): ?><div class="rank-row"><span class="rank-number rank-<?= $i + 1 ?>"><?= sprintf('%02d', $i + 1) ?></span><a href="profile.php?id=<?= (int) $user['id'] ?>"><?= e($user['username']) ?></a><span class="rank-score"><?= (int) $user['score'] ?></span></div><?php endforeach; ?></div>
  <div class="ad-slot"><span class="ad-spark">✳</span><strong>Reklam alanı</strong><small>İş birlikleri için yer ayırdık</small></div>
</aside></div>
<section class="recent-members-section"><div class="section-heading recent-members-heading"><div><span class="eyebrow">NEKA'YA YENİ KATILANLAR</span><h2 class="section-title">Son kayıt olanlar</h2></div><div class="member-total"><span>TOPLAM ÜYE</span><strong><?=number_format($memberTotal,0,',','.')?></strong></div></div><div class="recent-members-list"><?php foreach($recentMembers as $index=>$member):?><a class="recent-member-card" style="--member-index:<?=$index?>" href="profile.php?id=<?=(int)$member['id']?>" title="<?=e($member['username'])?> profilini görüntüle"><?php if($member['avatar']):?><img src="<?=e($member['avatar'])?>" alt="" loading="lazy"><?php else:?><span class="recent-member-avatar"><?=e(mb_strtoupper(mb_substr($member['username'],0,1,'UTF-8'),'UTF-8'))?></span><?php endif;?><span class="recent-member-info"><strong><?=e($member['username'])?></strong><small>Topluluğa hoş geldin ✨</small></span><span class="recent-member-arrow">↗</span></a><?php endforeach;?></div></section>
<?php require __DIR__ . '/app/footer.php'; ?>
