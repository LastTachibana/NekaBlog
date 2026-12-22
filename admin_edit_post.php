<?php
require __DIR__.'/app/bootstrap.php';
require_login();
require_admin($currentUser);
check_csrf();
$id=max(0,(int)($_GET['id']??0));
$find=$pdo->prepare('SELECT p.*,u.username FROM posts p JOIN users u ON u.id=p.user_id WHERE p.id=? LIMIT 1');
$find->execute([$id]);
$post=$find->fetch();
if (!$post) { http_response_code(404); exit('Yazı bulunamadı.'); }
$categories=$pdo->query('SELECT name FROM categories ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
if (!in_array($post['category'],$categories,true)) $categories[]=$post['category'];
$adminError='';
$adminMessage=isset($_GET['saved'])?'Yazı güncellendi.':'';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $title=trim((string)($_POST['title']??''));
    $category=trim((string)($_POST['category']??''));
    $body=trim((string)($_POST['body']??''));
    if (mb_strlen($title,'UTF-8')<4 || mb_strlen($title,'UTF-8')>180) $adminError='Başlık 4–180 karakter olmalı.';
    elseif (mb_strlen($body,'UTF-8')<20) $adminError='Yazı en az 20 karakter olmalı.';
    elseif (!in_array($category,$categories,true)) $adminError='Kategori seçimi geçersiz.';
    else {
        try {
            $uploaded=save_uploaded_image('cover_image');
            $removeCover=!empty($_POST['remove_cover']);
            if ($removeCover) {
                $save=$pdo->prepare('UPDATE posts SET title=?,category=?,body=?,cover_image=NULL WHERE id=?');
                $save->execute([$title,$category,$body,$id]);
            } elseif ($uploaded) {
                $save=$pdo->prepare('UPDATE posts SET title=?,category=?,body=?,cover_image=? WHERE id=?');
                $save->execute([$title,$category,$body,$uploaded,$id]);
            } else {
                $save=$pdo->prepare('UPDATE posts SET title=?,category=?,body=? WHERE id=?');
                $save->execute([$title,$category,$body,$id]);
            }
            header('Location: admin_edit_post.php?id='.$id.'&saved=1');
            exit;
        } catch (RuntimeException $e) {
            $adminError=$e->getMessage();
        }
    }
}

$pageTitle='Yazıyı düzenle';
$adminTitle='Yazıyı düzenle';
require __DIR__.'/app/admin_start.php';
?>
<section class="side-card admin-section">
    <div class="section-heading"><div><span class="eyebrow">BLOG · #<?=(int)$post['id']?></span><h2><?=e($post['title'])?></h2></div><span class="tag"><?=e($post['status'])?></span></div>
    <p class="muted">Yazar: <?=e($post['username'])?> · <?=date('d.m.Y H:i',strtotime($post['created_at']))?></p>
    <?php if ($adminError): ?><div class="notice error"><?=e($adminError)?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="admin-form-grid"><?=csrf_field()?>
        <div class="field"><label>Başlık</label><input name="title" maxlength="180" required value="<?=e($_POST['title']??$post['title'])?>"></div>
        <div class="field"><label>Kategori</label><select name="category" required><?php foreach($categories as $category): ?><option value="<?=e($category)?>" <?=($_POST['category']??$post['category'])===$category?'selected':''?>><?=e($category)?></option><?php endforeach; ?></select></div>
        <div class="field"><label>Kapak görseli (isteğe bağlı)</label><?php if(!empty($post['cover_image'])): ?><img src="<?=e($post['cover_image'])?>" alt="Mevcut kapak görseli" style="display:block;max-width:240px;max-height:150px;object-fit:cover;border-radius:12px;margin:0 0 12px"><label><input type="checkbox" name="remove_cover" value="1"> Kapak görselini kaldır</label><?php endif; ?><input type="file" name="cover_image" accept="image/jpeg,image/png,image/webp"></div>
        <div class="field"><label>Yazı içeriği</label><textarea name="body" required style="min-height:360px"><?=e($_POST['body']??$post['body'])?></textarea><small class="field-help">Biçimlendirme etiketleri korunur; örnek: [b]kalın metin[/b].</small></div>
        <div class="admin-form-actions"><a class="button button-outline" href="admin_content.php">Geri dön</a><?php if($post['status']==='published'): ?><a class="button button-outline" href="post.php?id=<?=(int)$post['id']?>" target="_blank" rel="noopener">Yazıyı görüntüle</a><?php endif; ?><button class="button">Değişiklikleri kaydet</button></div>
    </form>
</section>
<?php require __DIR__.'/app/admin_end.php'; ?>
