<?php
require __DIR__.'/app/bootstrap.php';
require_login();
check_csrf();
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Yalnızca POST kabul edilir.');}
$action=(string)($_POST['action']??'heartbeat');
if($action==='heartbeat'){
    $pdo->prepare("UPDATE users SET last_seen=UTC_TIMESTAMP() WHERE id=? AND presence_mode IN ('online','dnd')")->execute([$currentUser['id']]);
    header('Content-Type: application/json; charset=utf-8');echo json_encode(['ok'=>true]);exit;
}
if($action==='set_mode'){
    $mode=(string)($_POST['presence_mode']??'offline');
    if(!in_array($mode,['online','offline','dnd'],true)){http_response_code(400);exit('Durum seçimi geçersiz.');}
    $pdo->prepare('UPDATE users SET presence_mode=?,last_seen=UTC_TIMESTAMP() WHERE id=?')->execute([$mode,$currentUser['id']]);
    $returnTo=(string)($_POST['return_to']??'index.php');
    if($returnTo===''||$returnTo[0]!=='/'||strpos($returnTo,'//')===0||strpos($returnTo,"\\")!==false)$returnTo='index.php';
    header('Location: '.$returnTo);exit;
}
http_response_code(400);exit('İşlem tanınmadı.');
