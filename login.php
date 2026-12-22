<?php
require __DIR__ . '/app/bootstrap.php';
check_csrf();
$error=isset($_GET['session'])?'Güvenlik nedeniyle oturumun kapatıldı. Yeni parolanla tekrar giriş yap.':'';

if (isset($_GET['cancel_otp']) && !empty($_SESSION['login_otp_challenge'])) {
    $pdo->prepare('DELETE FROM login_email_codes WHERE challenge_hash=?')->execute([hash('sha256',(string)$_SESSION['login_otp_challenge'])]);
    unset($_SESSION['login_otp_challenge']);
    header('Location: login.php');
    exit;
}

$otpPending=false;
$otpEmail='';
$challenge=(string)($_SESSION['login_otp_challenge']??'');
if (preg_match('/^[a-f0-9]{64}$/',$challenge)) {
    $pending=$pdo->prepare('SELECT u.email,(c.expires_at>UTC_TIMESTAMP()) AS code_active FROM login_email_codes c JOIN users u ON u.id=c.user_id WHERE c.challenge_hash=? AND c.consumed_at IS NULL AND c.attempts<5 LIMIT 1');
    $pending->execute([hash('sha256',$challenge)]);
    $pendingRow=$pending->fetch();
    if ($pendingRow) { $otpPending=true; $otpEmail=masked_email_address((string)$pendingRow['email']); if(!(int)$pendingRow['code_active']&&$error==='')$error='Kod süresi dolmuş. Yeni bir kod iste.'; }
    else { unset($_SESSION['login_otp_challenge']); if($error==='')$error='Kod süresi dolmuş veya geçersiz. Yeniden giriş yap.'; }
}

$finishLogin=static function(array $user) use ($pdo): void {
    $pdo->prepare("UPDATE users SET presence_mode=IF(presence_mode='dnd','dnd','online'),last_seen=UTC_TIMESTAMP() WHERE id=?")->execute([(int)$user['id']]);
    session_regenerate_id(true);
    unset($_SESSION['login_otp_challenge']);
    $_SESSION['user_id']=(int)$user['id'];
    $_SESSION['session_version']=(int)$user['session_version'];
    header('Location: index.php');
    exit;
};

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action=(string)($_POST['action']??'login');
    $ipSubject='ip:'.auth_remote_ip();
    if ($action==='verify_otp' && $otpPending) {
        if (auth_rate_limited($pdo,'login_otp_verify',$ipSubject,40,900)) {
            $error='Çok fazla kod denemesi oldu. Biraz bekleyip tekrar dene.';
        } else {
            auth_record_attempt($pdo,'login_otp_verify',$ipSubject,900);
            $submitted=(string)($_POST['otp']??'');
            try {
                $pdo->beginTransaction();
                $find=$pdo->prepare('SELECT id,user_id,code_hash FROM login_email_codes WHERE challenge_hash=? AND expires_at>UTC_TIMESTAMP() AND consumed_at IS NULL AND attempts<5 FOR UPDATE');
                $find->execute([hash('sha256',$challenge)]);
                $codeRow=$find->fetch();
                if (!$codeRow) {
                    $pdo->rollBack();
                    unset($_SESSION['login_otp_challenge']);
                    $otpPending=false;
                    $error='Kod süresi dolmuş veya geçersiz. Yeniden giriş yap.';
                } elseif (!preg_match('/^[0-9]{6}$/D',$submitted) || !hash_equals($codeRow['code_hash'],login_email_code_hash((int)$codeRow['user_id'],$submitted))) {
                    $pdo->prepare('UPDATE login_email_codes SET attempts=attempts+1 WHERE id=?')->execute([(int)$codeRow['id']]);
                    $pdo->commit();
                    $attempts=$pdo->prepare('SELECT attempts FROM login_email_codes WHERE id=?');
                    $attempts->execute([(int)$codeRow['id']]);
                    if ((int)$attempts->fetchColumn()>=5) {
                        unset($_SESSION['login_otp_challenge']);
                        $otpPending=false;
                        $error='Çok fazla hatalı kod girildi. Yeniden giriş yapıp yeni kod iste.';
                    } else $error='Doğrulama kodu hatalı.';
                } else {
                    $pdo->prepare('UPDATE login_email_codes SET consumed_at=UTC_TIMESTAMP() WHERE id=? AND consumed_at IS NULL')->execute([(int)$codeRow['id']]);
                    $pdo->commit();
                    $userQuery=$pdo->prepare('SELECT id,session_version,email_verified_at FROM users WHERE id=? LIMIT 1');
                    $userQuery->execute([(int)$codeRow['user_id']]);
                    $user=$userQuery->fetch();
                    if (!$user || empty($user['email_verified_at'])) {
                        unset($_SESSION['login_otp_challenge']);
                        $otpPending=false;
                        $error='Oturum doğrulanamadı. Yeniden giriş yap.';
                    } else {
                        auth_clear_attempt($pdo,'login_otp_verify',$ipSubject);
                        $finishLogin($user);
                    }
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('[Neka Blog login OTP] '.$e->getMessage());
                $error='Doğrulama şu anda tamamlanamadı. Lütfen tekrar dene.';
            }
        }
    } elseif ($action==='resend_otp' && $otpPending) {
        $userQuery=$pdo->prepare('SELECT u.id,u.username,u.email FROM login_email_codes c JOIN users u ON u.id=c.user_id WHERE c.challenge_hash=? AND c.consumed_at IS NULL LIMIT 1');
        $userQuery->execute([hash('sha256',$challenge)]);
        $user=$userQuery->fetch();
        if (!$user) {
            unset($_SESSION['login_otp_challenge']);
            $otpPending=false;
            $error='Kod süresi dolmuş veya geçersiz. Yeniden giriş yap.';
        } else {
            $result=issue_login_email_code($pdo,$user,$ipSubject);
            if ($result==='sent') {
                $challenge=(string)$_SESSION['login_otp_challenge'];
                $otpEmail=masked_email_address((string)$user['email']);
                $error='Yeni doğrulama kodu e-posta adresine gönderildi.';
            } elseif ($result==='limited') $error='Çok sık kod istendi. Biraz bekleyip tekrar dene.';
            else $error='E-posta sistemi kullanılamıyor. Yöneticiyle iletişime geç.';
        }
    } else {
        if (!empty($_SESSION['login_otp_challenge'])) {
            $pdo->prepare('DELETE FROM login_email_codes WHERE challenge_hash=?')->execute([hash('sha256',(string)$_SESSION['login_otp_challenge'])]);
            unset($_SESSION['login_otp_challenge']);
            $otpPending=false;
        }
        $identity=trim((string)($_POST['identity']??''));
        $accountSubject='account:'.mb_strtolower($identity,'UTF-8');
        if (mb_strlen($identity)>190) $error='Giriş bilgileri hatalı.';
        elseif (auth_rate_limited($pdo,'login',$ipSubject,300,900)||auth_rate_limited($pdo,'login',$accountSubject,8,900)) $error='Çok fazla başarısız deneme oldu. 15 dakika bekleyip tekrar dene.';
        else {
            $query=$pdo->prepare('SELECT id,username,email,password_hash,email_verified_at,session_version FROM users WHERE email=? OR username=? LIMIT 1');
            $query->execute([$identity,$identity]);
            $user=$query->fetch();
            if ($user&&verify_user_password((string)($_POST['password']??''),$user['password_hash'])) {
                if (empty($user['email_verified_at'])) $error='Önce e-posta adresini doğrula. Gelen kutunu ve spam klasörünü kontrol et.';
                else {
                    auth_clear_attempt($pdo,'login',$ipSubject);
                    auth_clear_attempt($pdo,'login',$accountSubject);
                    if (password_hash_needs_upgrade($user['password_hash'])) $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([hash_user_password((string)$_POST['password']),(int)$user['id']]);
                    if (email_delivery_is_configured($pdo)) {
                        $result=issue_login_email_code($pdo,$user,$ipSubject);
                        if ($result==='sent') { $challenge=(string)$_SESSION['login_otp_challenge']; $otpPending=true; $otpEmail=masked_email_address((string)$user['email']); }
                        elseif ($result==='limited') $error='Çok sık kod istendi. Biraz bekleyip tekrar dene.';
                        else $error='E-posta doğrulama kodu gönderilemedi. Giriş için bu posta sisteminin çalışması gerekiyor.';
                    } else $finishLogin($user);
                }
            } else {
                auth_record_attempt($pdo,'login',$ipSubject,900);
                auth_record_attempt($pdo,'login',$accountSubject,900);
                $error='Giriş bilgileri hatalı.';
            }
        }
    }
}

$pageTitle='Giriş';
require __DIR__ . '/app/header.php';
?>
<section class="form-card">
<?php if ($otpPending): ?>
    <div class="eyebrow">EK GÜVENLİK</div><h1>E-posta doğrulama kodu</h1>
    <p class="muted">Giriş kodunu <?=e($otpEmail)?> adresine gönderdik. Kod 10 dakika geçerlidir.</p>
    <?php if ($error): ?><div class="notice error"><?=e($error)?></div><?php endif; ?>
    <form method="post"><?=csrf_field()?>
        <div class="field"><label>6 haneli doğrulama kodu</label><input name="otp" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="one-time-code" required autofocus></div>
        <button class="button" name="action" value="verify_otp">Kodu doğrula</button>
        <button class="button button-outline" name="action" value="resend_otp" formnovalidate>Yeni kod gönder</button>
    </form>
    <p class="muted"><a href="login.php?cancel_otp=1">Farklı bir hesapla giriş yap</a></p>
<?php else: ?>
    <div class="eyebrow">TEKRAR HOŞ GELDİN</div><h1>Giriş yap</h1><p class="muted">Kaldığın yerden devam et.</p>
    <?php if ($error): ?><div class="notice error"><?=e($error)?></div><?php endif; ?>
    <form method="post"><?=csrf_field()?>
        <input type="hidden" name="action" value="login">
        <div class="field"><label>Kullanıcı adı veya e-posta</label><input name="identity" required autocomplete="username"></div>
        <div class="field"><label>Parola</label><input name="password" type="password" required autocomplete="current-password"></div>
        <div class="form-between"><a href="forgot.php">Parolamı unuttum</a><span>·</span><a href="verify.php?resend=1">Doğrulama yardımı</a></div>
        <button class="button">Giriş yap <span>↗</span></button>
    </form><p class="muted">Yeni misin? <a href="register.php">Hesap oluştur</a></p>
<?php endif; ?>
</section>
<?php require __DIR__ . '/app/footer.php'; ?>
