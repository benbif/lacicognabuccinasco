<?php
require_once __DIR__ . '/../includes/config_loader.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');

/*
  FullCalendar feed:
  - background per colorare il giorno
  - etichetta all-day
  Filtri:
    start, end -> YYYY-MM-DD
    mine=1     -> SOLO mie + SEMPRE eventi condominiali
  Per gli eventi condominiali:
    - se c'è un titolo (b.title) lo mostriamo
    - altrimenti "Evento condominiale"
*/

$start = $_GET['start'] ?? date('Y-m-01');
$end   = $_GET['end']   ?? date('Y-m-t');
$mine  = isset($_GET['mine']) && $_GET['mine'] === '1';

$pdo = get_pdo();
$params = [$start, $end];

$sql = 'SELECT b.id, b.user_id, b.is_common, b.date, b.start_time, b.end_time, b.status,
               b.title,
               u.last_name, u.interno
        FROM bookings b
        JOIN users u ON u.id = b.user_id
        WHERE b.status = "APPROVED"
          AND b.date BETWEEN ? AND ?';

if ($mine && is_logged_in()) {
  $sql .= ' AND (b.user_id = ? OR b.is_common = 1)';
  $params[] = $_SESSION['user']['id'];
}

$sql .= ' ORDER BY b.date, b.start_time';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* Palette */
$bgApproved   = '#74c0fc'; // azzurro soft
$textApproved = '#0d6efd'; // blu testo
$bgCommon     = '#b2f2bb'; // verde soft
$textCommon   = '#2b8a3e'; // verde scuro

$out = [];
foreach ($rows as $r) {
  $isCommon = (int)$r['is_common'] === 1;
  $bgColor  = $isCommon ? $bgCommon  : $bgApproved;
  $txtColor = $isCommon ? $textCommon: $textApproved;

  $startDay = $r['date'];
  $endDay   = date('Y-m-d', strtotime($r['date'].' +1 day')); // end esclusivo

  // 1) background giorno
  $out[] = [
    'id'              => 'bg-'.$r['id'],
    'start'           => $startDay,
    'end'             => $endDay,
    'allDay'          => true,
    'display'         => 'background',
    'color'           => $bgColor,
    'backgroundColor' => $bgColor,
    'classNames'      => [$isCommon ? 'bg-common' : 'bg-occupied'],
    'status'          => $r['status'],
    'user_id'         => (int)$r['user_id'],
    'is_common'       => (int)$r['is_common'],
    'last_name'       => $r['last_name'],
    'interno'         => $r['interno'],
    'from'            => $r['start_time'],
    'to'              => $r['end_time'],
    'evt_title'       => $r['title'] ?? null,
  ];

  // 2) etichetta all-day
  if ($isCommon) {
    $label = trim((string)($r['title'] ?? ''));
    if ($label === '') $label = 'Evento condominiale';
  } else {
    $label = trim(($r['last_name'] ?? '').' (Int. '.($r['interno'] ?? '').')');
    if ($label === '(Int. )') $label = 'Prenotazione';
  }

  $out[] = [
    'id'         => 'lbl-'.$r['id'],
    'title'      => $label,
    'start'      => $startDay,
    'end'        => $endDay,
    'allDay'     => true,
    'display'    => 'list-item',
    'color'      => $txtColor,
    'textColor'  => $txtColor,
    'status'     => $r['status'],
    'user_id'    => (int)$r['user_id'],
    'is_common'  => (int)$r['is_common'],
    'last_name'  => $r['last_name'],
    'interno'    => $r['interno'],
    'from'       => $r['start_time'],
    'to'         => $r['end_time'],
    'evt_title'  => $r['title'] ?? null,
  ];
}

echo json_encode($out);
