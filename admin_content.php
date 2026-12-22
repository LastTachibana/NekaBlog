<?php
require __DIR__.'/app/bootstrap.php';
require_login();
require_admin($currentUser);
check_csrf();
$adminError='';
$adminMessage='';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action=(string)($_POST['action']??'');
    if ($action === 'remove_post') {
        $id=(int)($_POST['post_id']??0);
        $q=$pdo->prepare("UPDATE posts SET status='removed' WHERE id=? AND status='published'");
        $q->execute([$id]);
        $adminMessage=$q->rowCount()?'Yazı yayından kaldırıldı.':'Yazı bulunamadı veya zaten yayında değil.';
    } elseif (in_array($action, ['category_add','category_update'], true)) {
        $name=trim((string)($_POST['category_name']??''));
        if (mb_strlen($name,'UTF-8') < 1 || mb_strlen($name,'UTF-8') > 60) {
            $adminError='Kategori adı 1–60 karakter olmalı.';
        } else {
            try {
                if ($action === 'category_add') {
                    $pdo->prepare('INSERT INTO categories(name) VALUES(?)')->execute([$name]);
                    $adminMessage='Kategori eklendi.';
                } else {
                    $id=(int)($_POST['category_id']??0);
                    $pdo->beginTransaction();
                    $find=$pdo->prepare('SELECT name FROM categories WHERE id=? FOR UPDATE');
                    $find->execute([$id]);
                    $oldName=$find->fetchColumn();
                    if ($oldName === false) throw new RuntimeException('Kategori bulunamadı.');
                    $pdo->prepare('UPDATE categories SET name=? WHERE id=?')->execute([$name,$id]);
                    $pdo->prepare('UPDATE posts SET category=? WHERE category=?')->execute([$name,$oldName]);
                    $pdo->commit();
                    $adminMessage='Kategori güncellendi.';
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                if ((string)$e->getCode() === '23000') $adminError='Bu kategori adı zaten kullanılıyor.';
                else { error_log('[Neka Blog category] '.$e->getMessage()); $adminError='Kategori kaydedilemedi.'; }
            } catch (RuntimeException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $adminError=$e->getMessage();
            }
        }
    } elseif ($action === 'category_delete') {
        $id=(int)($_POST['category_id']??0);
        try {
            $pdo->beginTransaction();
            $find=$pdo->prepare('SELECT name FROM categories WHERE id=? FOR UPDATE');
            $find->execute([$id]);
            $name=$find->fetchColumn();
            if ($name === false) throw new RuntimeException('Kategori bulunamadı.');
            $count=(int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
            if ($count <= 1) throw new RuntimeException('En az bir kategori kalmalı.');
            $fallback=$pdo->prepare('SELECT name FROM categories WHERE id<>? ORDER BY id LIMIT 1');
            $fallback->execute([$id]);
            $replacement=(string)$fallback->fetchColumn();
            $pdo->prepare('UPDATE posts SET category=? WHERE category=?')->execute([$replacement,$name]);
            $pdo->prepare('DELETE FROM categories WHERE id=?')->execute([$id]);
            $pdo->commit();
            $adminMessage='Kategori silindi. Bu kategorideki yazılar başka kategoriye taşındı.';
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $adminError=$e->getMessage();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('[Neka Blog category delete] '.$e->getMessage());
            $adminError='Kategori silinemedi.';
        }
    }
}

$categories=$pdo->query('SELECT id,name FROM categories ORDER BY name')->fetchAll();
$posts=$pdo->query('SELECT p.id,p.title,p.category,p.status,p.created_at,u.id user_id,u.username FROM posts p JOIN users u ON u.id=p.user_id ORDER BY p.created_at DESC')->fetchAll();
$pageTitle='Yazı ve kategori yönetimi';
$adminTitle='İçerik ve kategori yönetimi';
require __DIR__.'/app/admin_start.php';
?>
<section class="side-card admin-section">
    <div class="section-heading"><div><span class="eyebrow">KATEGORİLER</span><h2>Kategori yönetimi</h2></div></div>
    <p class="muted">Kategorileri ekleyebilir, adlarını değiştirebilir veya silebilirsin. Silinen kategorideki yazılar başka bir kategoriye taşınır.</p>
    <form method="post" class="admin-inline-form" style="margin:16px 0 22px"><?=csrf_field()?>
        <input type="hidden" name="action" value="category_add">
        <div class="field"><label>Yeni kategori</label><input name="category_name" maxlength="60" required placeholder="Kategori adı"></div>
        <button class="button compact">Kategori ekle</button>
    </form>
    <?php if (!$categories): ?><p class="muted">Henüz kategori yok.</p><?php else: ?>
    <div class="admin-table-wrap"><table class="table"><thead><tr><th>Kategori</th><th>İşlemler</th></tr></thead><tbody>
    <?php foreach ($categories as $category): ?><tr>
        <td><form method="post" class="admin-inline-form"><?=csrf_field()?>
            <input type="hidden" name="action" value="category_update"><input type="hidden" name="category_id" value="<?=(int)$category['id']?>">
            <input name="category_name" maxlength="60" required value="<?=e($category['name'])?>"><button class="button compact">Adı kaydet</button>
        </form></td>
        <td><form method="post" onsubmit="return confirm(this.dataset.confirm)" data-confirm="Bu kategori silinsin mi? Bu kategorideki yazılar başka kategoriye taşınacak."><?=csrf_field()?>
            <input type="hidden" name="action" value="category_delete"><input type="hidden" name="category_id" value="<?=(int)$category['id']?>">
            <button class="button compact button-danger">Kategoriyi sil</button>
        </form></td>
    </tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</section>

<section class="side-card admin-section">
    <div class="section-heading"><div><span class="eyebrow">BLOG</span><h2>Paylaşılan tüm yazılar</h2></div><span class="tag"><?=count($posts)?></span></div>
    <p class="muted">Buradan her yazıyı düzenleyebilir veya yayından kaldırabilirsin.</p>
    <?php if (!$posts): ?><p class="muted">Henüz yazı yok.</p><?php else: ?>
    <div class="admin-table-wrap"><table class="table"><thead><tr><th>Başlık</th><th>Kategori</th><th>Yazar</th><th>Tarih</th><th>Durum</th><th>İşlemler</th></tr></thead><tbody>
    <?php foreach ($posts as $post): ?><tr>
        <td><a href="post.php?id=<?=(int)$post['id']?>"><?=e($post['title'])?></a></td>
        <td><?=e($post['category'])?></td>
        <td><a href="profile.php?id=<?=(int)$post['user_id']?>"><?=e($post['username'])?></a></td>
        <td><?=date('d.m.Y',strtotime($post['created_at']))?></td><td><?=e($post['status'])?></td>
        <td><div class="application-actions"><a class="button compact" href="admin_edit_post.php?id=<?=(int)$post['id']?>">Düzenle</a>
        <?php if ($post['status']==='published'): ?><form method="post" onsubmit="return confirm(this.dataset.confirm)" data-confirm="Bu yazı yayından kaldırılsın mı?"><?=csrf_field()?>
            <input type="hidden" name="action" value="remove_post"><input type="hidden" name="post_id" value="<?=(int)$post['id']?>"><button class="button compact button-danger">Yayından kaldır</button>
        </form><?php endif; ?></div></td>
    </tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</section>
<?php require __DIR__.'/app/admin_end.php'; ?>
