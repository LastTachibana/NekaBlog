<?php
require __DIR__ . '/app/bootstrap.php';
if (!empty($_SESSION['user_id'])) $pdo->prepare("UPDATE users SET presence_mode='offline',last_seen=UTC_TIMESTAMP() WHERE id=?")->execute([(int)$_SESSION['user_id']]);
$_SESSION=[];session_destroy();header('Location: index.php');exit;
