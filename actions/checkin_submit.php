<?php
require_once __DIR__ . '/../includes/config_loader.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/url.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
  flash('danger','Operazione non valida.'); go('checkin.php');
}

$pdo = get_pdo();

// --- Identificatori origine ---
$cookieName = 'devtok';
$deviceToken = $_COOKIE[$cookieName] ?? '';
if ($deviceToken === '') {
  // fallback: hash su UA+IP (meno robusto, ma evita buchi)
  $deviceToken = sha1(($_SERVER['HTTP_USER_AGENT'] ?? '') . '|' . ($_SERVER['REMOTE_ADDR'] ?? ''));
}
$deviceHash = hash('sha256', $deviceToken);
$ipHash     = hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? ''));
$userAgent  = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

// --- Location ---
$loc = trim($_POST['loc'] ?? 'sala');
$loc = preg_replace('/[^a-z0-9_\-]/i', '', $loc);
if ($loc === '') $loc = 'sala';

// --- Utente / Identità ---
$user = is_logged_in() ? current_user() : null;
$user_id = $user['id'] ?? null;
$interno = null;

if ($user) {
  $interno = $user['interno'];
} else {
  $interno = strtoupper(trim($_POST['interno'] ?? ''));
  $last    = trim($_POST['last_name'] ?? '');
  if ($interno === '') { flash('danger','Interno obbligatorio.'); go('checkin.php?loc='.$loc); }

  // Se questo device ha già fatto check-in oggi, Cognome obbligatorio
  $stmt = $pdo->prepare('SELECT 1 FROM presence_logs WHERE device_token_hash = ? AND DATE(created_at) = CURDATE() LIMIT 1');
  $stmt->execute([$deviceHash]);
  $deviceSeenToday = (bool)$stmt->fetchColumn();
  if ($deviceSeenToday && $last === '') {
    flash('danger','Per questo dispositivo oggi è richiesto anche il Cognome.'); go('checkin.php?loc='.$loc);
  }

  // Verifica interno e (se fornito) match cognome
  $stmt = $pdo->prepare('SELECT id, last_name FROM users WHERE UPPER(interno) = ? LIMIT 1');
  $stmt->execute([$interno]);
  $u = $stmt->fetch();
  if (!$u) {
    flash('danger','Interno non riconosciuto.'); go('checkin.php?loc='.$loc);
  }
  if ($last !== '' && stripos($u['last_name'], $last) === false) {
    flash('danger','Cognome non coerente con l’interno.'); go('checkin.php?loc='.$loc);
  }
  $user_id = (int)$u['id'];
}

// --- Presenza attiva per stesso utente/device (estensione 1h) ---
$stmt = $pdo->prepare('
  SELECT id, expires_at
  FROM presence_logs
  WHERE loc = ?
    AND device_token_hash = ?
    AND expires_at > NOW()
  ORDER BY expires_at DESC
  LIMIT 1
');
$stmt->execute([$loc, $deviceHash]);
$activeByDevice = $stmt->fetch();

$endAt = (new DateTime())->modify('+1 hour')->format('Y-m-d H:i:s');

if ($activeByDevice) {
  $stmt = $pdo->prepare('UPDATE presence_logs SET expires_at = GREATEST(expires_at, ?) WHERE id = ?');
  $stmt->execute([$endAt, $activeByDevice['id']]);
  flash('success','Presenza estesa fino alle '.date('H:i', strtotime($endAt)).'.');
  go('checkin.php?loc='.$loc);
}

// Altrimenti: nuova presenza (vincolo: un check-in attivo per device)
$stmt = $pdo->prepare('
  INSERT INTO presence_logs
    (user_id, interno, loc, source, started_at, expires_at, created_at,
     device_token_hash, ip_hash, user_agent)
  VALUES
    (?, ?, ?, "qr", NOW(), ?, NOW(),
     ?, ?, ?)
');
$stmt->execute([$user_id, $interno, $loc, $endAt, $deviceHash, $ipHash, $userAgent]);

flash('success','Presenza registrata fino alle '.date('H:i', strtotime($endAt)).'.');
go('checkin.php?loc='.$loc);
