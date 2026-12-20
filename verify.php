<?php
require __DIR__ . '/app/bootstrap.php';
check_csrf();
$message='';$error='';$showResend=false;
if($_SERVER['REQUEST_METHOD']==='POST'){
    $email=mb_strtolower(trim((string)($_POST['email']??'')),'UTF-8');$ipSubject='ip:'.auth_remote_ip();$accountSubject='email:'.$email;$limited=auth_rate_limited($pdo,'verify_resend',$ipSubject,100,3600)||auth_rate_limited($pdo,'verify_resend',$accountSubject,5,3600);
    if(!$limited){auth_record_attempt($pdo,'verify_resend',$ipSubject,3600);auth_record_attempt($pdo,'verify_resend',$accountSubject,3600);
    $lookup=$pdo->prepare('SELECT id,username,email FROM users WHERE email=? AND email_verified_at IS NULL LIMIT 1');$lookup->execute([$email]);$user=$lookup->fetch();
    if($user){
        $pdo->prepare("DELETE FROM account_tokens WHERE user_id=? AND purpose='verify'")->execute([$user['id']]);
        $token=bin2hex(random_bytes(32));$pdo->prepare("INSERT INTO account_tokens(user_id,token_hash,purpose,expires_at) VALUES(?,?,'verify',DATE_ADD(UTC_TIMESTAMP(),INTERVAL 24 HOUR))")->execute([$user['id'],hash('sha256',$token)]);
        send_site_mail($user['email'],'Neka Blog e-posta doğrulaması',"Merhaba {$user['username']},\n\nHesabını doğrulamak için bağlantıyı aç:\n".site_url().'/verify.php?token='.$token);
    }
    }
    $message='Eğer bu adres doğrulanmamış bir hesaba aitse yeni doğrulama bağlantısı gönderildi. E-posta ve spam klasörünü kontrol et.';
} elseif(isset($_GET['token'])) {
    $token=(string)$_GET['token'];
    if(preg_match('/^[a-f0-9]{64}$/',$token)){
        $find=$pdo->prepare("SELECT user_id FROM account_tokens WHERE token_hash=? AND purpose='verify' AND expires_at>UTC_TIMESTAMP() LIMIT 1");$find->execute([hash('sha256',$token)]);$userId=$find->fetchColumn();
        if($userId){$pdo->prepare('UPDATE users SET email_verified_at=UTC_TIMESTAMP() WHERE id=?')->execute([(int)$userId]);$pdo->prepare("DELETE FROM account_tokens WHERE user_id=? AND purpose='verify'")->execute([(int)$userId]);$message='E-posta adresin doğrulandı. Artık giriş yapabilirsin.';}
        else $error='Bağlantı geçersiz veya süresi dolmuş. Yeni bağlantı isteyebilirsin.';
    } else $error='Doğrulama bağlantısı geçersiz.';
    $showResend=true;
} else $showResend=true;
$pageTitle='E-posta doğrulama';require __DIR__.'/app/header.php';
?>
<section class="form-card"><div class="eyebrow">HESAP GÜVENLİĞİ</div><h1>E-posta doğrulama</h1><?php if($message):?><div class="notice"><?=e($message)?></div><?php endif;?><?php if($error):?><div class="notice error"><?=e($error)?></div><?php endif;?><?php if($showResend):?><p class="muted">Doğrulama e-postası gelmediyse tekrar gönderelim.</p><form method="post"><?=csrf_field()?><div class="field"><label>Hesap e-postası</label><input type="email" name="email" required></div><button class="button">Yeni bağlantı gönder</button></form><?php endif;?><p class="muted"><a href="login.php">Giriş sayfasına dön</a></p></section>
<?php require __DIR__.'/app/footer.php'; ?>
