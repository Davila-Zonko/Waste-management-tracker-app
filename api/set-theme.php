<?php
require_once __DIR__.'/../includes/config.php';
requireLogin();
header('Content-Type: application/json');
$theme = ($_POST['theme'] ?? 'light') === 'dark' ? 'dark' : 'light';
$pdo->prepare("UPDATE users SET theme=? WHERE id=?")->execute([$theme,$_SESSION['user_id']]);
$_SESSION['theme'] = $theme;
echo json_encode(['theme'=>$theme]);
