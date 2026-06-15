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
  go('bookings.php');
}

$id = (int)($_POST['id'] ?? 0);
$pdo = get_pdo();

// Prenotazione dell'utente
$stmt = $pdo->prepare('SELECT id, user_id, date, start_time, status FROM bookings WHERE id=? AND user_id=? LIMIT 1');
$stmt->execute([$id, $_SESSION['user']['id']]);
$b = $stmt->fetch();

if (!$b) { flash('danger','Prenotazione non trovata.'); go('bookings.php'); }

// Finestra 24h
$eventStart = new DateTime($b['date'].' '.$b['start_time']);
$limit = (clone $eventStart)->modify('-24 hours');
$now   = new DateTime();

if ($now >= $limit) {
  flash('warning','Puoi annullare solo fino a 24 ore prima.');
  go('bookings.php');
}

// Annulla (senza cancellare la riga)
$pdo->prepare('UPDATE bookings SET status="CANCELLED" WHERE id=?')->execute([$b['id']]);

flash('success','Prenotazione annullata.');
go('bookings.php');
