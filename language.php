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
require_once __DIR__ . '/app/helpers.php';
$configFile = __DIR__ . '/app/config.php';
if (is_file($configFile)) { header('Location: index.php'); exit; }
if (empty($_SESSION['language_csrf'])) $_SESSION['language_csrf'] = bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['language_csrf'], (string)($_POST['csrf'] ?? ''))) {
        http_response_code(419);
        exit('Session validation failed. Refresh the page and try again.');
    }
    $requestedLanguage = $_POST['language'] ?? '';
    if (!is_string($requestedLanguage) || !in_array($requestedLanguage, ['tr', 'en'], true)) {
        http_response_code(400);
        exit('Please choose a language.');
    }
    $language = normalize_site_language($requestedLanguage);
    $_SESSION['site_language'] = $language;
    header('Location: install.php');
    exit;
}
$siteLanguage = normalize_site_language($_SESSION['site_language'] ?? 'tr');
?><!doctype html>
<html lang="<?=e($siteLanguage)?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Choose your language / Dilini seç</title>
<link rel="stylesheet" href="assets/css/style.css?v=1.1.1"><link rel="stylesheet" href="assets/css/custom.css?v=1.1.1"><link rel="stylesheet" href="assets/css/components.css?v=1.1.1">
<style>.language-choice{max-width:560px;margin:10vh auto;text-align:center}.language-options{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin:28px 0}.language-option{display:flex;align-items:center;justify-content:center;gap:12px;padding:20px;border:1px solid var(--line);border-radius:16px;background:var(--surface);cursor:pointer;font-size:1.1rem;font-weight:700}.language-option:has(input:checked){border-color:var(--primary);box-shadow:0 0 0 2px color-mix(in srgb,var(--primary) 20%,transparent)}.language-option input{accent-color:var(--primary)}@media(max-width:500px){.language-options{grid-template-columns:1fr}}</style></head>
<body><main class="container"><section class="form-card language-choice"><div class="eyebrow">NEKA BLOG · SETUP / KURULUM</div><h1>Choose your language / Dilini seç</h1><p class="muted">Select the language for this site. / Bu site için kullanacağınız dili seçin.</p>
<form method="post"><input type="hidden" name="csrf" value="<?=e($_SESSION['language_csrf'])?>"><div class="language-options">
<label class="language-option"><input type="radio" name="language" value="tr" <?=($siteLanguage==='tr'?'checked':'')?>><span>Türkçe</span></label>
<label class="language-option"><input type="radio" name="language" value="en" <?=($siteLanguage==='en'?'checked':'')?>><span>English</span></label>
</div><button class="button" type="submit">Continue / İleri <span>↗</span></button></form></section></main></body></html>
