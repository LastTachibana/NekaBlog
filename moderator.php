<?php
require __DIR__ . '/app/bootstrap.php';
require_login();
check_csrf();
$message='';$error='';$statusQuery=$pdo->prepare('SELECT * FROM moderator_applications WHERE user_id=?');$statusQuery->execute([$currentUser['id']]);$application=$statusQuery->fetch();
if($_SERVER['REQUEST_METHOD']==='POST'&&$currentUser['role']==='member'){
    $text=trim((string)($_POST['message']??''));
    if(mb_strlen($text)<30||mb_strlen($text)>1000)$error='Başvuruda kendini en az 30 karakterle anlat (en fazla 1000 karakter).';
    else{$save=$pdo->prepare("INSERT INTO moderator_applications(user_id,message,status) VALUES(?,?,'pending') ON DUPLICATE KEY UPDATE message=VALUES(message),status='pending',updated_at=UTC_TIMESTAMP()");$save->execute([$currentUser['id'],$text]);$message='Başvurun site sahibine iletildi.';$statusQuery->execute([$currentUser['id']]);$application=$statusQuery->fetch();}
}
$pageTitle='Moderatör başvurusu';require __DIR__.'/app/header.php';
?>
<section class="form-card"><span class="eyebrow">TOPLULUK EKİBİ</span><h1>Moderatör adaylığı</h1><p class="muted">Topluluğun güvenli ve keyifli kalmasına destek olmak için başvurunu ilet.</p><?php if($message):?><div class="notice"><?=e($message)?></div><?php endif;?><?php if($error):?><div class="notice error"><?=e($error)?></div><?php endif;?><?php if($currentUser['role']!=='member'):?><div class="notice">Zaten <?=e($currentUser['role']==='admin'?'site yöneticisi':'moderatör')?> yetkisine sahipsin.</div><?php elseif($application&&$application['status']==='pending'):?><div class="notice">Başvurun değerlendirme bekliyor. Gönderim: <?=date('d.m.Y',strtotime($application['created_at']))?></div><details><summary>Başvurunu güncelle</summary><form method="post"><?=csrf_field()?><div class="field"><label>Neden moderatör olmak istiyorsun?</label><textarea name="message" minlength="30" maxlength="1000" required><?=e($application['message'])?></textarea></div><button class="button">Başvuruyu güncelle</button></form></details><?php else:?><form method="post"><?=csrf_field()?><div class="field"><label>Neden moderatör olmak istiyorsun?</label><textarea name="message" minlength="30" maxlength="1000" required><?=e($application['message']??'')?></textarea></div><button class="button">Başvuruyu gönder</button></form><?php endif;?></section>
<?php require __DIR__.'/app/footer.php'; ?>
