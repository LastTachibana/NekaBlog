<?php
require __DIR__ . '/app/bootstrap.php';
require_login();
check_csrf();
$error = '';
$categories = $pdo->query('SELECT name FROM categories ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
if (!$categories) $categories = ['Genel'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim((string) ($_POST['title'] ?? ''));
    $category = trim((string) ($_POST['category'] ?? $categories[0]));
    $body = trim((string) ($_POST['body'] ?? ''));
    if (mb_strlen($title) < 4 || mb_strlen($title) > 180) $error = 'Başlık 4–180 karakter olmalı.';
    elseif (mb_strlen($body) < 20) $error = 'Yazı en az 20 karakter olmalı.';
    elseif (!in_array($category, $categories, true)) $error = 'Kategori seçimi geçersiz.';
    else {
        try {
            $image = save_uploaded_image('cover_image');
            $insert = $pdo->prepare('INSERT INTO posts(user_id,title,category,body,cover_image) VALUES(?,?,?,?,?)');
            $insert->execute([$currentUser['id'], $title, mb_substr($category, 0, 60), $body, $image]);
            header('Location: post.php?id=' . $pdo->lastInsertId());
            exit;
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }
    }
}
$pageTitle = 'Yeni yazı';
require __DIR__ . '/app/header.php';
?>
<section class="form-card"><div class="eyebrow">YENİ BİR HİKÂYE</div><h1>Yazını paylaş</h1><p class="muted">Fikirlerini ve deneyimlerini toplulukla buluştur.</p>
<?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
  <div class="field"><label>Başlık</label><input name="title" maxlength="180" required value="<?= e($_POST['title'] ?? '') ?>"></div>
  <div class="field"><label>Kategori</label><select name="category"><?php foreach ($categories as $categoryOption): ?><option value="<?=e($categoryOption)?>" <?= ($_POST['category'] ?? $categories[0]) === $categoryOption ? 'selected' : '' ?>><?= e($categoryOption) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label>Kapak görseli (JPG/PNG/WEBP, en fazla 3 MB)</label><input type="file" name="cover_image" accept="image/jpeg,image/png,image/webp"></div>
  <div class="field"><label>Yazın</label><div class="rich-toolbar" role="toolbar" aria-label="Yazı biçimlendirme">
    <button type="button" class="format-button format-bold" data-wrap="[b]" data-close="[/b]" title="Kalın">B</button>
    <button type="button" class="format-button format-italic" data-wrap="[i]" data-close="[/i]" title="İtalik">I</button>
    <button type="button" class="format-button format-underline" data-wrap="[u]" data-close="[/u]" title="Altı çizili">U</button>
    <span class="toolbar-divider"></span>
    <button type="button" class="format-button" data-wrap="[align=left]" data-close="[/align]" title="Sola hizala">☰</button>
    <button type="button" class="format-button" data-wrap="[align=center]" data-close="[/align]" title="Ortala">☷</button>
    <button type="button" class="format-button" data-wrap="[align=right]" data-close="[/align]" title="Sağa hizala">☰</button>
    <span class="toolbar-divider"></span><label class="color-control" title="Metin rengi">A <input type="color" id="text-color" value="#725cf0" aria-label="Metin rengi"></label>
    <button type="button" class="format-button color-apply" data-color-apply>Rengi uygula</button>
    <span class="toolbar-divider"></span><label class="format-select-label">Boyut <select id="font-size"><option value="12">12</option><option value="14">14</option><option value="16" selected>16</option><option value="18">18</option><option value="20">20</option><option value="24">24</option><option value="28">28</option><option value="32">32</option><option value="36">36</option><option value="40">40</option></select></label><button type="button" class="format-button format-apply" data-size-apply>Uygula</button>
    <label class="format-select-label">Font <select id="font-family"><option value="sans">Neka Sans</option><option value="serif">Lora</option><option value="slab">Roboto Slab</option><option value="rounded">Nunito</option><option value="modern">Space Grotesk</option><option value="book">Source Serif</option><option value="hand">Caveat</option><option value="code">JetBrains Mono</option><option value="elegant">Raleway</option></select></label><button type="button" class="format-button format-apply" data-font-apply>Fontu uygula</button>
  </div><textarea id="post-body" name="body" required><?= e($_POST['body'] ?? '') ?></textarea><small class="field-help">Metni seçip araçlara bas; görünümünü aşağıdaki önizlemede gör.</small><div class="rich-preview-card"><span class="eyebrow">CANLI ÖNİZLEME</span><div id="post-preview" class="rich-preview-content" aria-live="polite"></div></div></div>
  <button class="button">Yayımla</button>
</form></section>
<?php require __DIR__ . '/app/footer.php'; ?>
