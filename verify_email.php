<?php
require_once __DIR__ . '/includes/config_loader.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/mail.php';
require_once __DIR__ . '/includes/notifications.php';
require_once __DIR__ . '/includes/url.php';

$token = $_GET['token'] ?? '';
$pdo = get_pdo();

$stmt = $pdo->prepare('SELECT id, first_name, email, is_verified FROM users WHERE email_verification_token = ? LIMIT 1');
$stmt->execute([$token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user && !$user['is_verified']) {
    // Attiva l'account
    $pdo->prepare('UPDATE users SET is_verified = 1, email_verification_token = NULL WHERE id = ?')
        ->execute([$user['id']]);

    // Invia mail di benvenuto
    send_welcome_email($user['email'], $user['first_name']);

    // Crea notifiche introduttive
    add_notification($user['id'], '📢 Benvenuto su La Cicogna!', 'Il tuo account è stato attivato con successo. Esplora tutte le sezioni del portale!');
    add_notification($user['id'], '📰 News condominiali', 'Leggi le comunicazioni ufficiali e le ultime novità.', BASE_URL . 'news.php');
    add_notification($user['id'], '🗓️ Eventi comuni', 'Scopri gli eventi in programma e conferma la tua partecipazione.', BASE_URL . 'events.php');
    add_notification($user['id'], '🧾 Regole e documenti', 'Consulta regolamenti e documenti condivisi dal condominio.', BASE_URL . 'rules.php');
    add_notification($user['id'], '🗳️ Sondaggi', 'Partecipa alle decisioni comuni e condividi la tua opinione.', BASE_URL . 'polls.php');

    flash('success', '✅ Email confermata! Ora puoi accedere al portale.');
    go('login.php');
} else {
    flash('danger', '❌ Link non valido o già utilizzato.');
    go('login.php');
}
?>
