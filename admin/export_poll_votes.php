<?php
require_once __DIR__ . '/../includes/config_loader.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pdo = get_pdo();
$stmt = $pdo->query('SELECT p.id AS poll_id, p.title, p.closes_at, u.first_name,u.last_name,u.email,u.interno, v.choice, COALESCE(v.updated_at,v.created_at) AS voted_at
                     FROM polls p
                     LEFT JOIN poll_votes v ON v.poll_id=p.id
                     LEFT JOIN users u ON u.id=v.user_id
                     ORDER BY p.id, u.last_name, u.first_name');
$rows = $stmt->fetchAll();

header('Content-Type: text/csv; charset=utf-8');
$filename = 'poll_votes_'.date('Ymd_His').'.csv';
header('Content-Disposition: attachment; filename="'.$filename.'"');
$out = fopen('php://output', 'w');
fputcsv($out, ['poll_id','poll_title','closes_at','first_name','last_name','email','interno','choice','voted_at']);
foreach ($rows as $r) {
  fputcsv($out, [$r['poll_id'],$r['title'],$r['closes_at'],$r['first_name'],$r['last_name'],$r['email'],$r['interno'],$r['choice'],$r['voted_at']]);
}
fclose($out);
exit;
