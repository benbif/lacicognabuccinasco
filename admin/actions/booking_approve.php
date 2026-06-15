<?php
require_once __DIR__ . '/../../includes/config_loader.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/flash.php';
require_once __DIR__ . '/../../includes/url.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
  flash('danger', 'Operazione non valida.');
  go('admin/bookings.php');
}

$id = (int)($_POST['id'] ?? 0);
$pdo = get_pdo();

try {
  $pdo->beginTransaction();

  // Lock riga
  $stmt = $pdo->prepare('SELECT status FROM bookings WHERE id=? FOR UPDATE');
  $stmt->execute([$id]);
  $cur = $stmt->fetch();

  if (!$cur) {
    $pdo->rollBack();
    flash('danger', 'Prenotazione non trovata.');
    go('admin/bookings.php');
  }
  if ($cur['status'] === 'CANCELLED') {
    $pdo->rollBack();
    flash('warning', 'Prenotazione annullata: non modificabile.');
    go('admin/bookings.php');
  }

  // Approva
  $pdo->prepare('UPDATE bookings SET status="APPROVED" WHERE id=?')->execute([$id]);

  $pdo->commit();
  flash('success', 'Prenotazione approvata.');
} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  error_log('booking_approve error: '.$e->getMessage());
  flash('danger','Errore durante l\'approvazione.');
}
go('admin/bookings.php');
