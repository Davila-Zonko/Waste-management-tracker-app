<?php
require_once __DIR__.'/../includes/config.php';
requireLogin();
header('Content-Type: application/json');
$pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$_SESSION['user_id']]);
echo json_encode(['ok'=>true]);
