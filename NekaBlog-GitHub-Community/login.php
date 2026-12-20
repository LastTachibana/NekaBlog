<?php
require __DIR__ . '/app/bootstrap.php';
check_csrf();
$error=isset($_GET['session'])?'Güvenlik nedeniyle oturumun kapatıldı. Yeni parolanla tekrar giriş yap.':'';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $identity=trim((string)($_POST['identity']??''));
    $ipSubject='ip:'.auth_remote_ip();$accountSubject='account:'.mb_strtolower($identity,'UTF-8');
    if(mb_strlen($identity)>190)$error='Giriş bilgileri hatalı.';
    elseif(auth_rate_limited($pdo,'login',$ipSubject,300,900)||auth_rate_limited($pdo,'login',$accountSubject,8,900))$error='Çok fazla başarısız deneme oldu. 15 dakika bekleyip tekrar dene.';
    else{$query=$pdo->prepare('SELECT id,password_hash,email_verified_at,session_version FROM users WHERE email=? OR username=? LIMIT 1');$query->execute([$identity,$identity]);$user=$query->fetch();
        if($user&&verify_user_password((string)($_POST['password']??''),$user['password_hash'])){
            if(empty($user['email_verified_at']))$error='Önce e-posta adresini doğrula. Gelen kutunu ve spam klasörünü kontrol et.';
            else{auth_clear_attempt($pdo,'login',$ipSubject);auth_clear_attempt($pdo,'login',$accountSubject);if(password_hash_needs_upgrade($user['password_hash']))$pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([hash_user_password((string)$_POST['password']),(int)$user['id']]);$pdo->prepare("UPDATE users SET presence_mode=IF(presence_mode='dnd','dnd','online'),last_seen=UTC_TIMESTAMP() WHERE id=?")->execute([(int)$user['id']]);session_regenerate_id(true);$_SESSION['user_id']=(int)$user['id'];$_SESSION['session_version']=(int)$user['session_version'];header('Location: index.php');exit;}
        }else{auth_record_attempt($pdo,'login',$ipSubject,900);auth_record_attempt($pdo,'login',$accountSubject,900);$error='Giriş bilgileri hatalı.';}
    }
}
$pageTitle='Giriş';require __DIR__.'/app/header.php';
?>
<section class="form-card"><div class="eyebrow">TEKRAR HOŞ GELDİN</div><h1>Giriş yap</h1><p class="muted">Kaldığın yerden devam et.</p><?php if($error):?><div class="notice error"><?=e($error)?></div><?php endif;?><form method="post"><?=csrf_field()?><div class="field"><label>Kullanıcı adı veya e-posta</label><input name="identity" required autocomplete="username"></div><div class="field"><label>Parola</label><input name="password" type="password" required autocomplete="current-password"></div><div class="form-between"><a href="forgot.php">Parolamı unuttum</a><span>·</span><a href="verify.php?resend=1">Doğrulama yardımı</a></div><button class="button">Giriş yap <span>↗</span></button></form><p class="muted">Yeni misin? <a href="register.php">Hesap oluştur</a></p></section>
<?php require __DIR__.'/app/footer.php'; ?>
