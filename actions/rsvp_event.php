<?php
require_once __DIR__ . '/../includes/config_loader.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/url.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) { flash('danger','Operazione non valida.'); go('dashboard.php'); }

$event_id = (int)($_POST['event_id'] ?? 0);
$status = $_POST['status'] ?? '';
if (!in_array($status, ['yes','no','maybe'], true)) { flash('danger','Scelta non valida.'); go('dashboard.php'); }

$pdo = get_pdo();
$stmt = $pdo->prepare('SELECT id FROM events WHERE id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL 1 DAY)');
$stmt->execute([$event_id]);
if (!$stmt->fetch()) { flash('warning','Evento non valido o passato.'); go('dashboard.php'); }

$stmt = $pdo->prepare('INSERT INTO event_rsvps (event_id,user_id,status,created_at) VALUES (?,?,?,NOW())
ON DUPLICATE KEY UPDATE status=VALUES(status), created_at=VALUES(created_at)');
$stmt->execute([$event_id, $_SESSION['user']['id'], $status]);

flash('success','Risposta registrata.');
go('events.php');
