<?php
require __DIR__ . '/app/bootstrap.php';
check_csrf();
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')), 'UTF-8');
    $password = (string) ($_POST['password'] ?? '');
    $ipSubject='ip:'.auth_remote_ip();
    if(auth_rate_limited($pdo,'register',$ipSubject,100,3600))$error='Çok fazla kayıt denemesi oldu. Bir saat sonra tekrar dene.';
    else{auth_record_attempt($pdo,'register',$ipSubject,3600);
    if (!preg_match('/^[\pL\pN_.-]{3,30}$/u', $username)) $error = 'Kullanıcı adı 3–30 karakter olmalı.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Geçerli bir e-posta adresi girin.';
    elseif (($passwordError=password_policy_error($password,$username,$email)) !== null) $error = $passwordError;
    else {
        try {
            $insert = $pdo->prepare('INSERT INTO users(username,email,password_hash) VALUES(?,?,?)');
            $insert->execute([$username,$email,hash_user_password($password)]);
            $userId = (int) $pdo->lastInsertId();
            $token = bin2hex(random_bytes(32));
            $pdo->prepare("INSERT INTO account_tokens(user_id,token_hash,purpose,expires_at) VALUES(?,?,'verify',DATE_ADD(UTC_TIMESTAMP(),INTERVAL 24 HOUR))")->execute([$userId,hash('sha256',$token)]);
            $sent = send_site_mail($email,'Neka Blog e-posta doğrulaması',"Merhaba {$username},\n\nHesabını doğrulamak için şu bağlantıyı aç:\n".site_url().'/verify.php?token='.$token."\n\nBu isteği sen yapmadıysan bu e-postayı yok sayabilirsin.");
            $success = 'İşlem tamamlandıysa, e-posta adresine doğrulama bağlantısı gönderildi. Gelen kutusu ve spam klasörünü kontrol et.';
        } catch (PDOException $e) { if((string)$e->getCode()==='23000')$success='İşlem tamamlandıysa, e-posta adresine doğrulama bağlantısı gönderildi. Gelen kutusu ve spam klasörünü kontrol et.';else{error_log('[Neka Blog registration] '.$e->getMessage());$error='Şu anda kayıt tamamlanamadı. Biraz sonra tekrar dene.';} }
    }
    }
}
$pageTitle='Kayıt ol';require __DIR__.'/app/header.php';
?>
<section class="form-card"><div class="eyebrow">NEKA TOPLULUĞU</div><h1>Aramıza katıl</h1><p class="muted">Hesabını oluştur; fikirlerini, hikâyelerini paylaş.</p><?php if($error):?><div class="notice error"><?=e($error)?></div><?php endif;?><?php if($success):?><div class="notice"><?=e($success)?></div><?php else:?><form method="post"><?=csrf_field()?><div class="field"><label>Kullanıcı adı</label><input name="username" required minlength="3" maxlength="30" value="<?=e($_POST['username']??'')?>"></div><div class="field"><label>E-posta</label><input name="email" type="email" required value="<?=e($_POST['email']??'')?>"></div><div class="field"><label>Parola</label><input name="password" type="password" required minlength="12" maxlength="1024" autocomplete="new-password"><small class="field-help">En az 12 karakter; büyük/küçük harf, rakam ve özel karakter içermeli.</small></div><button class="button">Hesap oluştur <span>↗</span></button></form><?php endif;?><p class="muted">Hesabın var mı? <a href="login.php">Giriş yap</a></p></section>
<?php require __DIR__.'/app/footer.php'; ?>
