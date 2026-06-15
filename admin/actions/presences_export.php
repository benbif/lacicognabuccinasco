<?php
require_once __DIR__ . '/../../includes/config_loader.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_admin();

$from = $_GET['from'] ?? date('Y-m-d', strtotime('-7 days'));
$to   = $_GET['to']   ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-d', strtotime('-7 days'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))   $to   = date('Y-m-d');

$pdo = get_pdo();
$stmt = $pdo->prepare('
  SELECT p.created_at, p.loc, p.interno, p.started_at, p.expires_at,
         u.first_name, u.last_name
  FROM presence_logs p
  LEFT JOIN users u ON u.id = p.user_id
  WHERE DATE(p.created_at) BETWEEN ? AND ?
  ORDER BY p.created_at DESC
');
$stmt->execute([$from, $to]);
$rows = $stmt->fetchAll();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="presenze_'.$from.'_to_'.$to.'.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Data log','Location','Interno','Cognome','Nome','Inizio','Scadenza'], ';');

foreach ($rows as $r) {
  fputcsv($out, [
    $r['created_at'],
    $r['loc'],
    $r['interno'],
    $r['last_name'],
    $r['first_name'],
    $r['started_at'],
    $r['expires_at'],
  ], ';');
}
fclose($out);
exit;
