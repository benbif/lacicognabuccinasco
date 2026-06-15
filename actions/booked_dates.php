<?php
require_once __DIR__ . '/../includes/config_loader.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Risposta sempre JSON (niente HTML/PHP warnings in output)
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
@ini_set('display_errors', 0);

// Se non loggato: 401 in JSON
if (!is_logged_in()) {
  http_response_code(401);
  echo json_encode(['error' => 'unauthorized']);
  exit;
}

// Parametri finestra (YYYY-MM-DD)
$start = isset($_GET['start']) ? $_GET['start'] : date('Y-m-01');
$end   = isset($_GET['end'])   ? $_GET['end']   : date('Y-m-t');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) $start = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $end))   $end   = date('Y-m-t');

try {
  $pdo = get_pdo();
  $stmt = $pdo->prepare('
    SELECT DISTINCT date
    FROM bookings
    WHERE status IN ("PENDING","APPROVED")
      AND date BETWEEN ? AND ?
    ORDER BY date ASC
  ');
  $stmt->execute([$start, $end]);

  // Niente arrow function: compatibile con PHP <= 7.3
  $dates = [];
  foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    if (isset($row['date'])) $dates[] = $row['date'];
  }

  echo json_encode([
    'ok'    => true,
    'start' => $start,
    'end'   => $end,
    'dates' => $dates
  ]);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok' => false, 'error' => 'server_error']);
}
