<?php
require_once __DIR__.'/../includes/config.php';
requireLogin();
header('Content-Type: application/json');
$date = $_GET['date'] ?? date('Y-m-d');
$s = $pdo->prepare("SELECT time_slot,COUNT(*) cnt FROM pickups WHERE pickup_date=? AND status NOT IN ('cancelled') GROUP BY time_slot");
$s->execute([$date]);
$result = [];
foreach($s->fetchAll() as $r) $result[$r['time_slot']] = (int)$r['cnt'];
echo json_encode($result);
