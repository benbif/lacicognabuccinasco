<?php
require_once __DIR__ . '/../includes/config_loader.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/url.php';
require_once __DIR__ . '/../includes/notifications.php'; // 🔔 aggiunto

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
  flash('danger','Operazione non valida.');
  go('booking_new.php');
}

/* ---- util ---- */
function parse_date_any($s) {
  $s = trim((string)$s);
  if ($s === '') return null;
  $d = DateTime::createFromFormat('Y-m-d', $s);
  if ($d && $d->format('Y-m-d') === $s) return $d;
  $d = DateTime::createFromFormat('d/m/Y', $s);
  if ($d && $d->format('d/m/Y') === $s) return $d;
  return null;
}

/* ---- input ---- */
$raw_date   = $_POST['date'] ?? '';
$start_hour = isset($_POST['start_hour']) ? (int)$_POST['start_hour'] : null;
$end_hour   = isset($_POST['end_hour'])   ? (int)$_POST['end_hour']   : null;

$dt = parse_date_any($raw_date);
if (!$dt) { flash('danger','Data non valida.'); go('booking_new.php'); }

$today = new DateTime('today');
$dt->setTime(0,0,0);
if ($dt < $today) { flash('danger','Non puoi prenotare nel passato.'); go('booking_new.php'); }

if ($start_hour===null || $end_hour===null) {
  flash('danger','Orari non validi.'); go('booking_new.php');
}

/* ---- vincoli orari da regolamento ---- */
// Inizio 08–22, Fine 09–23, e Fine > Inizio
if ($start_hour < 8 || $start_hour > 22) {
  flash('danger','L’ora di inizio deve essere tra 08:00 e 22:00.'); go('booking_new.php');
}
if ($end_hour < 9 || $end_hour > 23) {
  flash('danger','L’ora di fine deve essere tra 09:00 e 23:00.'); go('booking_new.php');
}
if ($end_hour <= $start_hour) {
  flash('danger','L’ora di fine deve essere successiva all’ora di inizio.'); go('booking_new.php');
}

$start_time = sprintf('%02d:00:00', $start_hour);
$end_time   = sprintf('%02d:00:00', $end_hour);

$notes = trim($_POST['notes'] ?? '');

// Solo Consigliere può marcare evento condominiale
$is_common = 0;
$common_title = null;
if (is_admin()) {
  $is_common = (isset($_POST['is_common']) && $_POST['is_common'] === '1') ? 1 : 0;
  $tmp = trim($_POST['common_title'] ?? '');
  if ($is_common && $tmp !== '') $common_title = mb_substr($tmp, 0, 255);
}

/* ---- controlli conflitto orario ---- */
$pdo = get_pdo();
$date = $dt->format('Y-m-d');

// overlap: NOT (end_time <= start OR start_time >= end)
$stmt = $pdo->prepare('
  SELECT COUNT(*)
  FROM bookings
  WHERE date = ?
    AND status IN ("PENDING","APPROVED")
    AND NOT (end_time <= ? OR start_time >= ?)
');
$stmt->execute([$date, $start_time, $end_time]);
if ((int)$stmt->fetchColumn() > 0) {
  flash('warning','Orario non disponibile: esiste già una prenotazione sovrapposta.');
  go('booking_new.php');
}

/* ---- insert: AUTO-APPROVE ---- */
$user = current_user();
$stmt = $pdo->prepare('
  INSERT INTO bookings
    (user_id, is_common, common_title, date, start_time, end_time, status, notes, created_at)
  VALUES
    (?, ?, ?, ?, ?, ?, "APPROVED", ?, NOW())
');
$stmt->execute([
  $user['id'],
  $is_common,
  $common_title,
  $date,
  $start_time,
  $end_time,
  $notes
]);

// 🔔 Notifiche automatiche post-prenotazione
if (!$user['is_admin']) {
  // Caso 1: prenotazione utente → notifica agli admin
  $titolo = "Nuova prenotazione sala da approvare";
  $msg = sprintf(
    "%s %s (Int. %s) ha prenotato la sala il %s dalle %s alle %s.",
    htmlspecialchars($user['first_name']),
    htmlspecialchars($user['last_name']),
    htmlspecialchars($user['interno']),
    $dt->format('d/m/Y'),
    str_pad($start_hour, 2, '0', STR_PAD_LEFT) . ':00',
    str_pad($end_hour, 2, '0', STR_PAD_LEFT) . ':00'
  );
  $link = BASE_URL . 'admin/bookings.php';
  notify_admins($titolo, $msg, $link);

} elseif ($user['is_admin'] && $is_common === 1) {
  // Caso 2: prenotazione admin → evento condominiale → notifica a tutti gli utenti verificati
  $titolo = "Nuovo evento condominiale";
  $msg = $common_title
    ? sprintf('È stato programmato un nuovo evento condominiale: "%s" il %s dalle %s alle %s nella sala comune.',
        htmlspecialchars($common_title),
        $dt->format('d/m/Y'),
        str_pad($start_hour, 2, '0', STR_PAD_LEFT) . ':00',
        str_pad($end_hour, 2, '0', STR_PAD_LEFT) . ':00'
      )
    : sprintf('È stato programmato un nuovo evento condominiale il %s dalle %s alle %s nella sala comune.',
        $dt->format('d/m/Y'),
        str_pad($start_hour, 2, '0', STR_PAD_LEFT) . ':00',
        str_pad($end_hour, 2, '0', STR_PAD_LEFT) . ':00'
      );
  $link = BASE_URL . 'bookings.php';
  notify_all_verified($titolo, $msg, $link);
}


flash('success','Prenotazione confermata.');
go('bookings.php');
