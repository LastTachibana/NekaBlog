<?php
declare(strict_types=1);
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
require_once __DIR__ . '/app/i18n.php';
if (is_file(__DIR__ . '/app/config.php')) { header('Location: index.php'); exit; }
if (!isset($_SESSION['site_language'])) { header('Location: language.php'); exit; }
$siteLanguage = normalize_site_language($_SESSION['site_language']);
start_translation_buffer();
require_once __DIR__ . '/app/helpers.php';
if (empty($_SESSION['install_csrf'])) $_SESSION['install_csrf'] = bin2hex(random_bytes(32));
function install_db(array $v): PDO {
    $pdo = new PDO('mysql:host=' . $v['db_host'] . ';dbname=' . $v['db_name'] . ';charset=utf8mb4', $v['db_user'], $v['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
    $pdo->exec("SET time_zone = '+00:00'");
    return $pdo;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('X-Content-Type-Options: nosniff');
    if (!hash_equals($_SESSION['install_csrf'], (string)($_POST['csrf'] ?? ''))) { http_response_code(419); exit('Oturum süresi doldu. Sayfayı yenileyin.'); }
    $v = [
        'db_host' => trim((string)($_POST['db_host'] ?? 'localhost')),
        'db_name' => trim((string)($_POST['db_name'] ?? '')),
        'db_user' => trim((string)($_POST['db_user'] ?? '')),
        'db_pass' => (string)($_POST['db_pass'] ?? ''),
    ];
    if (($_POST['action'] ?? '') === 'test') {
        header('Content-Type: application/json; charset=utf-8');
        try { install_db($v); echo json_encode(['ok' => true, 'message' => 'Veritabanı bağlantısı başarılı.'], JSON_UNESCAPED_UNICODE); }
        catch (Throwable $e) { http_response_code(400); echo json_encode(['ok' => false, 'message' => 'Bağlantı kurulamadı. Bilgileri ve cPanel veritabanı izinlerini kontrol edin.'], JSON_UNESCAPED_UNICODE); }
        exit;
    }
    $site = trim((string)($_POST['site_name'] ?? ''));
    $description = trim((string)($_POST['site_description'] ?? ''));
    $username = trim((string)($_POST['username'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $errors = [];
    if ($site === '' || mb_strlen($site) > 100) $errors[] = 'Site adı 1–100 karakter olmalıdır.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Geçerli bir e-posta adresi girin.';
    if (!preg_match('/^[\pL\pN_.-]{3,30}$/u', $username)) $errors[] = 'Kullanıcı adı 3–30 karakter olmalı; harf, sayı, nokta, tire ve alt çizgi kullanın.';
    $passwordError=password_policy_error($password,$username,$email);
    if ($passwordError !== null) $errors[] = $passwordError;
    if (!$v['db_name'] || !$v['db_user'] || !$v['db_host']) $errors[] = 'MySQL bağlantı alanlarını doldurun.';
    $imagePath = '';
    if (isset($_FILES['site_image']) && $_FILES['site_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['site_image'];
        $info = $file['error'] === UPLOAD_ERR_OK && $file['size'] <= 3 * 1024 * 1024 ? @getimagesize($file['tmp_name']) : false;
        $extensions = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        if (!$info || !isset($extensions[$info[2]])) $errors[] = 'Site görseli en fazla 3 MB, JPG/PNG/WEBP olmalıdır.';
        else $imagePath = 'assets/uploads/site-' . bin2hex(random_bytes(12)) . '.' . $extensions[$info[2]];
    }
    if (!$errors) {
        try {
            $pdo = install_db($v);
            $configValues=$v;$configValues['mail_key']=bin2hex(random_bytes(32));$configValues['password_key']=bin2hex(random_bytes(32));$configValues['site_language']=$siteLanguage;$config=$configValues;
            $sql = [
                 "CREATE TABLE IF NOT EXISTS users (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, username VARCHAR(30) NOT NULL UNIQUE, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, role VARCHAR(20) NOT NULL DEFAULT 'member', bio TEXT NULL, avatar VARCHAR(255) NULL, profile_cover VARCHAR(255) NULL, profile_color VARCHAR(20) NOT NULL DEFAULT 'violet', profile_decoration VARCHAR(20) NOT NULL DEFAULT 'none', profile_tag VARCHAR(30) NOT NULL DEFAULT '', presence_mode VARCHAR(20) NOT NULL DEFAULT 'offline', last_seen DATETIME NULL, session_version INT UNSIGNED NOT NULL DEFAULT 0, vip_until DATETIME NULL, email_verified_at DATETIME NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX(role), INDEX(created_at), INDEX(vip_until), INDEX(presence_mode,last_seen)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
                 "CREATE TABLE IF NOT EXISTS posts (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL, title VARCHAR(180) NOT NULL, category VARCHAR(60) NOT NULL DEFAULT 'Genel', body MEDIUMTEXT NOT NULL, cover_image VARCHAR(255) NULL, status VARCHAR(20) NOT NULL DEFAULT 'published', views INT UNSIGNED NOT NULL DEFAULT 0, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, INDEX(status,created_at), INDEX(category)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
                 "CREATE TABLE IF NOT EXISTS categories (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(60) NOT NULL UNIQUE, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
                 "CREATE TABLE IF NOT EXISTS login_email_codes (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL UNIQUE, challenge_hash CHAR(64) NOT NULL UNIQUE, code_hash CHAR(64) NOT NULL, expires_at DATETIME NOT NULL, attempts TINYINT UNSIGNED NOT NULL DEFAULT 0, consumed_at DATETIME NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, INDEX(expires_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
                "CREATE TABLE IF NOT EXISTS comments (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, post_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL, body TEXT NOT NULL, status VARCHAR(20) NOT NULL DEFAULT 'published', created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(post_id) REFERENCES posts(id) ON DELETE CASCADE, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, INDEX(post_id,status,created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
                "CREATE TABLE IF NOT EXISTS post_likes (user_id BIGINT UNSIGNED NOT NULL, post_id BIGINT UNSIGNED NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(user_id,post_id), FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY(post_id) REFERENCES posts(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
                "CREATE TABLE IF NOT EXISTS settings (setting_key VARCHAR(100) PRIMARY KEY, setting_value TEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
                "CREATE TABLE IF NOT EXISTS moderation_log (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, actor_user_id BIGINT UNSIGNED NOT NULL, target_user_id BIGINT UNSIGNED NULL, post_id BIGINT UNSIGNED NULL, action VARCHAR(20) NOT NULL, reason VARCHAR(500) NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(actor_user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY(target_user_id) REFERENCES users(id) ON DELETE SET NULL, FOREIGN KEY(post_id) REFERENCES posts(id) ON DELETE SET NULL, INDEX(created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
                "CREATE TABLE IF NOT EXISTS content_reports (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, reporter_user_id BIGINT UNSIGNED NOT NULL, post_id BIGINT UNSIGNED NULL, comment_id BIGINT UNSIGNED NULL, reason VARCHAR(500) NOT NULL, status VARCHAR(20) NOT NULL DEFAULT 'pending', reviewed_by BIGINT UNSIGNED NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, reviewed_at DATETIME NULL, FOREIGN KEY(reporter_user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY(post_id) REFERENCES posts(id) ON DELETE CASCADE, FOREIGN KEY(comment_id) REFERENCES comments(id) ON DELETE CASCADE, FOREIGN KEY(reviewed_by) REFERENCES users(id) ON DELETE SET NULL, INDEX(status,created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
                "CREATE TABLE IF NOT EXISTS messages (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, sender_id BIGINT UNSIGNED NOT NULL, recipient_id BIGINT UNSIGNED NOT NULL, body TEXT NOT NULL, read_at TIMESTAMP NULL DEFAULT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(sender_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY(recipient_id) REFERENCES users(id) ON DELETE CASCADE, INDEX(sender_id,recipient_id,created_at), INDEX(recipient_id,read_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
                "CREATE TABLE IF NOT EXISTS monthly_snapshots (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, month_key CHAR(7) NOT NULL UNIQUE, members INT UNSIGNED NOT NULL DEFAULT 0, vip_members INT UNSIGNED NOT NULL DEFAULT 0, moderators INT UNSIGNED NOT NULL DEFAULT 0, posts INT UNSIGNED NOT NULL DEFAULT 0, views BIGINT UNSIGNED NOT NULL DEFAULT 0, likes BIGINT UNSIGNED NOT NULL DEFAULT 0, comments BIGINT UNSIGNED NOT NULL DEFAULT 0, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
                "CREATE TABLE IF NOT EXISTS post_views (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, post_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(post_id) REFERENCES posts(id) ON DELETE CASCADE, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL, INDEX(created_at), INDEX(post_id,created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
                "CREATE TABLE IF NOT EXISTS account_tokens (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL, token_hash CHAR(64) NOT NULL UNIQUE, purpose VARCHAR(20) NOT NULL, expires_at DATETIME NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, INDEX(purpose,expires_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
                "CREATE TABLE IF NOT EXISTS auth_rate_limits (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, action VARCHAR(24) NOT NULL, subject_hash CHAR(64) NOT NULL, attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0, window_started_at DATETIME NOT NULL, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, UNIQUE KEY(action,subject_hash), INDEX(updated_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
                "CREATE TABLE IF NOT EXISTS profile_updates (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL, body VARCHAR(500) NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, INDEX(user_id,created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
                "CREATE TABLE IF NOT EXISTS moderator_applications (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL UNIQUE, message VARCHAR(1000) NOT NULL, status VARCHAR(20) NOT NULL DEFAULT 'pending', created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NULL DEFAULT NULL, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, INDEX(status,created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            ];
            foreach ($sql as $statement) $pdo->exec($statement);
            $categoryInsert=$pdo->prepare('INSERT IGNORE INTO categories(name) VALUES(?)');
            foreach(['Teknoloji','Yazılım','Moda','Edebiyat','Kitap','Anime','Manga','Matematik','Günlük yaşam','Siyaset','Okul','Arabalar','Ekonomi','Genel'] as $category)$categoryInsert->execute([$category]);
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO users(username,email,password_hash,role,email_verified_at,presence_mode,last_seen) VALUES(?,?,?,'admin',UTC_TIMESTAMP(),'online',UTC_TIMESTAMP())");
            $stmt->execute([$username, $email, hash_user_password($password)]);
            if ($imagePath !== '') {
                $uploadDir = __DIR__ . '/assets/uploads';
                if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) throw new RuntimeException('Görsel klasörü oluşturulamadı.');
                if (!move_uploaded_file($_FILES['site_image']['tmp_name'], __DIR__ . '/' . $imagePath)) throw new RuntimeException('Görsel yüklenemedi.');
            }
            $settings = ['site_name'=>$site, 'site_description'=>$description, 'requested_hash'=>'SHA256', 'site_image'=>$imagePath, 'site_language'=>$siteLanguage, 'schema_version'=>'14'];
            $stmt = $pdo->prepare('INSERT INTO settings(setting_key,setting_value) VALUES(?,?)');
            foreach ($settings as $key=>$value) $stmt->execute([$key, $value]);
            $pdo->commit();
            $configCode = "<?php\n// Neka Blog database configuration. Keep this file private.\nreturn " . var_export($configValues, true) . ";\n";
            if (file_put_contents(__DIR__ . '/app/config.php', $configCode, LOCK_EX) === false) throw new RuntimeException('app/config.php yazılamadı. app klasörünün izinlerini kontrol edin.');
            @chmod(__DIR__ . '/app/config.php', 0600);
            $_SESSION['user_id'] = (int)$pdo->lastInsertId();
            header('Location: index.php?welcome=1'); exit;
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
            error_log('[Neka Blog installer] ' . $e->getMessage());
            if ($e instanceof PDOException && (string) $e->getCode() === '23000') {
                $errors[] = 'Bu kullanıcı adı veya e-posta veritabanında zaten kayıtlı. Temiz kurulum için boş bir veritabanı kullanın.';
            } elseif ($e instanceof PDOException) {
                $errors[] = 'MySQL tabloları kurulamadı (SQLSTATE ' . (string) $e->getCode() . '). MySQL yetkilerini ve cPanel Error Log kaydını kontrol edin.';
            } elseif ($e instanceof RuntimeException) {
                $errors[] = $e->getMessage();
            } else {
                $errors[] = 'Kurulum tamamlanamadı. cPanel Error Log bölümündeki Neka Blog installer kaydını kontrol edin.';
            }
        }
    }
}
?><!doctype html><html lang="<?=e($siteLanguage)?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Neka Blog kurulumu</title><link rel="stylesheet" href="assets/css/style.css?v=1.1.2"><link rel="stylesheet" href="assets/css/custom.css?v=1.1.2"><link rel="stylesheet" href="assets/css/components.css?v=1.1.2"><link rel="stylesheet" href="assets/css/polish.css?v=1.1.2"></head><body><main class="container"><div class="form-card" style="max-width:720px"><div class="eyebrow">NEKA BLOG · KURULUM</div><h1>Siteni hazırlayalım</h1><p class="muted">MySQL bilgilerini cPanel’de oluşturduğun veritabanından al.</p>
<?php foreach (($errors ?? []) as $error): ?><div class="notice error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endforeach; ?>
<form method="post" id="install-form" enctype="multipart/form-data"><?= '<input type="hidden" name="csrf" value="'.htmlspecialchars($_SESSION['install_csrf'], ENT_QUOTES, 'UTF-8').'">' ?><input type="hidden" name="action" value="install">
<h3>Site bilgileri</h3><div class="field"><label>Site adı</label><input name="site_name" required maxlength="100" value="<?= htmlspecialchars($_POST['site_name'] ?? 'Neka Blog', ENT_QUOTES, 'UTF-8') ?>"></div><div class="field"><label>Site açıklaması</label><textarea name="site_description" maxlength="500"><?= htmlspecialchars($_POST['site_description'] ?? 'Fikirlerin buluştuğu yer.', ENT_QUOTES, 'UTF-8') ?></textarea></div><div class="field"><label>Site logosu / görseli (isteğe bağlı, JPG/PNG/WEBP, en fazla 3 MB)</label><input type="file" name="site_image" accept="image/jpeg,image/png,image/webp"></div>
<div class="field"><label>İstenen şifreleme türü</label><select name="hash_type"><option selected>SHA256</option></select><small class="muted">Parolalar güvenlik için PHP password_hash() ile saklanır.</small></div>
<h3>MySQL veritabanı</h3><div class="field"><label>Sunucu</label><input name="db_host" value="<?= htmlspecialchars($_POST['db_host'] ?? 'localhost', ENT_QUOTES, 'UTF-8') ?>" required></div><div class="field"><label>Veritabanı adı</label><input name="db_name" required value="<?= htmlspecialchars($_POST['db_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div><div class="field"><label>Veritabanı kullanıcı adı</label><input name="db_user" required value="<?= htmlspecialchars($_POST['db_user'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div><div class="field"><label>Veritabanı parolası</label><input type="password" name="db_pass" autocomplete="new-password"></div><button class="button" type="button" id="test-db">Bağlantıyı test et</button> <span id="test-result" class="muted" aria-live="polite"></span>
<h3 style="margin-top:28px">Yönetici hesabı</h3><div class="field"><label>Kullanıcı adı</label><input name="username" required minlength="3" maxlength="30" value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div><div class="field"><label>E-posta</label><input type="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div><div class="field"><label>Parola</label><input type="password" name="password" required minlength="12" maxlength="1024" autocomplete="new-password"><small class="field-help">En az 12 karakter; büyük/küçük harf, rakam ve özel karakter içermeli.</small></div><button class="button" type="submit">Kurulumu tamamla</button></form></div></main>
<script>document.querySelector('#test-db').addEventListener('click',async()=>{const f=document.querySelector('#install-form'),r=document.querySelector('#test-result'),d=new FormData(f);d.set('action','test');r.textContent='Bağlanılıyor…';try{const x=await fetch('install.php',{method:'POST',body:d}),j=await x.json();r.textContent=j.message;r.style.color=j.ok?'#16804a':'#c33'}catch(e){r.textContent='İstek başarısız oldu.';r.style.color='#c33'}})</script></body></html>
