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
date_default_timezone_set('UTC');
require_once __DIR__ . '/i18n.php';

$configFile = __DIR__ . '/config.php';
if (!is_file($configFile)) {
    header('Location: install.php');
    exit;
}
$config = require $configFile;
$siteLanguage = normalize_site_language($config['site_language'] ?? ($_SESSION['site_language'] ?? 'tr'));
start_translation_buffer();
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/migrate.php';

try {
    $dsn = 'mysql:host=' . $config['db_host'] . ';dbname=' . $config['db_name'] . ';charset=utf8mb4';
    $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '+00:00'");
    ensure_schema($pdo);
    refresh_monthly_snapshot($pdo);
    $siteLanguage = normalize_site_language(setting($pdo, 'site_language', $siteLanguage));
} catch (PDOException $e) {
    http_response_code(500);
    exit('Veritabanı bağlantısı kurulamadı. app/config.php ve cPanel veritabanı bilgilerini kontrol edin.');
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
$currentUser = null;
if (!empty($_SESSION['user_id'])) {
    $stmt = $pdo->prepare('SELECT id, username, email, role, bio, avatar, presence_mode, last_seen, session_version, created_at FROM users WHERE id = ?');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $currentUser = $stmt->fetch() ?: null;
    if (!$currentUser) unset($_SESSION['user_id']);
    else {$storedVersion=(int)$currentUser['session_version'];if(!isset($_SESSION['session_version']))$_SESSION['session_version']=$storedVersion;elseif((int)$_SESSION['session_version']!==$storedVersion){$_SESSION=[];session_regenerate_id(true);header('Location: login.php?session=expired');exit;}}
}
$themeMap = ['Teknoloji'=>['#4d63d8','#4eacc2'],'Yazılım'=>['#356c9b','#44a187'],'Moda'=>['#ce4b86','#e99470'],'Edebiyat'=>['#7854a5','#c97f9e'],'Kitap'=>['#7854a5','#dda36e'],'Anime'=>['#d65091','#9c72db'],'Manga'=>['#ba4b60','#ed9a6d'],'Matematik'=>['#317ba7','#54b6c4'],'Günlük yaşam'=>['#d77849','#e5b253'],'Siyaset'=>['#7b4651','#bf7a54'],'Okul'=>['#327e72','#78b780'],'Arabalar'=>['#3d5969','#a34c54'],'Ekonomi'=>['#287b63','#77b874'],'Genel'=>['#725cf0','#b18cff']];
$activeTopic = $pdo->query("SELECT category FROM posts WHERE status='published' AND created_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 7 DAY) ORDER BY views DESC,created_at DESC LIMIT 1")->fetchColumn() ?: 'Genel';
$activeTheme = $themeMap[$activeTopic] ?? $themeMap['Genel'];
