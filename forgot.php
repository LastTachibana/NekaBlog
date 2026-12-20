<?php
require __DIR__ . '/app/bootstrap.php';
check_csrf();$message='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $email=mb_strtolower(trim((string)($_POST['email']??'')),'UTF-8');$ipSubject='ip:'.auth_remote_ip();$accountSubject='email:'.$email;
    if(!auth_rate_limited($pdo,'forgot',$ipSubject,100,3600)&&!auth_rate_limited($pdo,'forgot',$accountSubject,5,3600)){
        auth_record_attempt($pdo,'forgot',$ipSubject,3600);auth_record_attempt($pdo,'forgot',$accountSubject,3600);
        $query=$pdo->prepare('SELECT id,username,email FROM users WHERE email=? AND email_verified_at IS NOT NULL LIMIT 1');$query->execute([$email]);$user=$query->fetch();
        if($user){$pdo->prepare("DELETE FROM account_tokens WHERE user_id=? AND purpose='reset'")->execute([$user['id']]);$token=bin2hex(random_bytes(32));$pdo->prepare("INSERT INTO account_tokens(user_id,token_hash,purpose,expires_at) VALUES(?,?,'reset',DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 HOUR))")->execute([$user['id'],hash('sha256',$token)]);send_site_mail($user['email'],'Neka Blog parola yenileme',"Merhaba {$user['username']},\n\nParolanı yenilemek için bu bağlantıyı bir saat içinde aç:\n".site_url().'/reset.php?token='.$token."\n\nBu isteği sen yapmadıysan e-postayı yok sayabilirsin.");}
    }
    $message='Bu e-posta kayıtlı ve doğrulanmışsa parola yenileme bağlantısı gönderildi.';
}
$pageTitle='Parolamı unuttum';require __DIR__.'/app/header.php';
?>
<section class="form-card"><div class="eyebrow">HESAP KURTARMA</div><h1>Parolanı yenile</h1><p class="muted">Hesabına bağlı e-posta adresini yaz. Sana bir yenileme bağlantısı gönderelim.</p><?php if($message):?><div class="notice"><?=e($message)?></div><?php endif;?><form method="post"><?=csrf_field()?><div class="field"><label>E-posta adresi</label><input type="email" name="email" required></div><button class="button">Yenileme bağlantısı gönder</button></form><p class="muted"><a href="login.php">Girişe dön</a></p></section>
<?php require __DIR__.'/app/footer.php'; ?>
