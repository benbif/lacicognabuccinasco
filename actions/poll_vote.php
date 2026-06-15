<?php
require_once __DIR__ . '/../includes/config_loader.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/url.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
  flash('danger','Operazione non valida.');
  go('polls.php'); // <-- niente ../
}

$poll_id = (int)($_POST['poll_id'] ?? 0);
$choice  = $_POST['choice'] ?? '';
if (!in_array($choice, ['YES','NO','ABSTAIN'], true)) {
  flash('danger','Scelta non valida.');
  go('polls.php');
}

$pdo = get_pdo();
// verifica sondaggio aperto
$stmt = $pdo->prepare('SELECT id, is_open, closes_at FROM polls WHERE id=?');
$stmt->execute([$poll_id]);
$p = $stmt->fetch();
if (!$p || (int)$p['is_open'] !== 1 || strtotime($p['closes_at']) <= time()) {
  flash('warning','Sondaggio chiuso o inesistente.');
  go('polls.php');
}

// upsert voto
$stmt = $pdo->prepare('INSERT INTO poll_votes (poll_id,user_id,choice,created_at,updated_at)
  VALUES (?,?,?,?,NULL)
  ON DUPLICATE KEY UPDATE choice=VALUES(choice), updated_at=NOW()');
$stmt->execute([$poll_id, $_SESSION['user']['id'], $choice, date('Y-m-d H:i:s')]);

flash('success','Voto registrato.');
go('polls.php');
