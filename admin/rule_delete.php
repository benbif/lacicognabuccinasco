<?php
require_once __DIR__ . '/../includes/config_loader.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/url.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) { flash('danger','Operazione non valida.'); go('rules.php'); }

$id = (int)($_POST['id'] ?? 0);
$pdo = get_pdo();
$stmt = $pdo->prepare('SELECT file_path FROM rules_docs WHERE id=?');
$stmt->execute([$id]);
$row = $stmt->fetch();

if ($row) {
  @unlink(__DIR__ . '/../' . $row['file_path']);
  $pdo->prepare('DELETE FROM rules_docs WHERE id=?')->execute([$id]);
  flash('success','Documento eliminato.');
}
go('rules.php');
