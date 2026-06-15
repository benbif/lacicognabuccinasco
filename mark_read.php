<?php
require_once __DIR__ . '/includes/config_loader.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/csrf.php';
require_login();

header('Content-Type: application/json');

// accettiamo solo POST, ma compatibile con beacon (che non invia header formali)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['error' => 'Metodo non consentito']);
  exit;
}

// leggi il corpo in modo flessibile
$raw = trim(file_get_contents('php://input'));
$data = json_decode($raw, true);

// se non è JSON valido, prova a interpretare come "id=123" o semplice numero
if (!$data && preg_match('/\d+/', $raw, $m)) {
  $data = ['id' => (int)$m[0]];
}

$notif_id = isset($data['id']) ? (int)$data['id'] : 0;
if (!$notif_id) {
  http_response_code(400);
  echo json_encode(['error' => 'ID mancante']);
  exit;
}

// aggiorna notifica
$pdo = get_pdo();
$user = current_user();

$stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
$stmt->execute([$notif_id, $user['id']]);

echo json_encode(['success' => $stmt->rowCount() > 0]);
