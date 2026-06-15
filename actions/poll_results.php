<?php
require_once __DIR__ . '/../includes/config_loader.php';
require_once __DIR__ . '/../includes/db.php';
header('Content-Type: application/json; charset=utf-8');

$pid = (int)($_GET['poll_id'] ?? 0);
if ($pid <= 0) { echo json_encode(['error'=>'invalid']); exit; }

$pdo = get_pdo();
$stmt = $pdo->prepare('SELECT is_open, closes_at FROM polls WHERE id=?');
$stmt->execute([$pid]);
$poll = $stmt->fetch();
if (!$poll) { echo json_encode(['error'=>'not_found']); exit; }

$res = $pdo->prepare('SELECT choice, COUNT(*) c FROM poll_votes WHERE poll_id=? GROUP BY choice');
$res->execute([$pid]);
$out = ['YES'=>0,'NO'=>0,'ABSTAIN'=>0,'open' => ((int)$poll['is_open']===1 && strtotime($poll['closes_at'])>time()), 'closes_at' => $poll['closes_at']];
foreach ($res->fetchAll() as $r) {
  $ch = $r['choice'];
  $out[$ch] = (int)$r['c'];
}
echo json_encode($out);
