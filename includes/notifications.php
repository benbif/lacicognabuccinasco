<?php 
/**
 * notifications.php
 * ------------------
 * Gestione centralizzata delle notifiche interne e (opzionalmente) email.
 *
 * Funzionalità principali:
 * - add_notification() → singolo utente
 * - notify_admins() → tutti gli amministratori
 * - notify_all_verified() → tutti gli utenti verificati
 * - notify_all_verified_users() → tutti gli utenti verificati + mail opzionale
 * - notify_users() → gruppo specifico
 *
 * Sinergia prevista con includes/mail.php (per invio parallelo email)
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/mail.php';

/**
 * Crea una notifica per un singolo utente.
 */
function add_notification(int $user_id, string $title, string $message, ?string $link = null): void {
    $pdo = get_pdo();
    $stmt = $pdo->prepare('
        INSERT INTO notifications (user_id, title, message, link, is_read, created_at)
        VALUES (?, ?, ?, ?, 0, NOW())
    ');
    $stmt->execute([$user_id, $title, $message, $link]);
}

/**
 * Invia una notifica a tutti gli amministratori.
 */
function notify_admins(string $title, string $message, ?string $link = null): int {
    $pdo = get_pdo();
    $stmt = $pdo->query('SELECT id FROM users WHERE is_admin = 1');
    $admins = $stmt->fetchAll(PDO::FETCH_COLUMN);

    foreach ($admins as $id) {
        add_notification((int)$id, $title, $message, $link);
    }

    return count($admins);
}

/**
 * Invia una notifica a tutti gli utenti verificati (condomini attivi).
 */
function notify_all_verified(string $title, string $message, ?string $link = null): int {
    $pdo = get_pdo();
    $stmt = $pdo->query('SELECT id FROM users WHERE is_verified = 1');
    $users = $stmt->fetchAll(PDO::FETCH_COLUMN);

    foreach ($users as $id) {
        add_notification((int)$id, $title, $message, $link);
    }

    return count($users);
}

/**
 * Versione estesa: notifica tutti gli utenti verificati e (opzionalmente) invia anche una mail.
 * Utile per: nuove news, nuovi eventi, onboarding, ecc.
 */
function notify_all_verified_users(string $title, string $message, ?string $link = null, bool $sendMail = false): int {
    $pdo = get_pdo();
    $stmt = $pdo->query('SELECT id, email, first_name FROM users WHERE is_verified = 1');
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $count = 0;

    foreach ($users as $u) {
        add_notification((int)$u['id'], $title, $message, $link);
        $count++;

        if ($sendMail && !empty($u['email'])) {
            $subject = "[La Cicogna] $title";
            $html = '
                <div style="font-family:Arial,Helvetica,sans-serif;max-width:600px;margin:auto;border:1px solid #eee;padding:20px;border-radius:10px;">
                    <div style="text-align:center;margin-bottom:20px;">
                        <img src="' . BASE_URL . 'assets/img/favicon.png" alt="Logo La Cicogna" width="48" height="48" style="border-radius:50%;">
                        <h2 style="color:#0d6efd;margin:10px 0;">Condominio La Cicogna</h2>
                    </div>
                    <p>Ciao <strong>' . htmlspecialchars($u['first_name']) . '</strong>,</p>
                    <p>' . nl2br(htmlspecialchars($message)) . '</p>' .
                    ($link ? '<p style="margin-top:15px;"><a href="' . htmlspecialchars($link) . '" style="background-color:#0d6efd;color:#fff;padding:10px 16px;text-decoration:none;border-radius:6px;">Apri nel sito</a></p>' : '') . '
                    <hr style="margin:25px 0;border:none;border-top:1px solid #ddd;">
                    <p style="color:#888;font-size:12px;text-align:center;">
                        Messaggio automatico • La Cicogna
                    </p>
                </div>';

            // Invio email (ignora eventuali errori in silenzio)
            @send_mail_simple($u['email'], $subject, $html);
        }
    }

    return $count;
}

/**
 * Invia una notifica a un insieme arbitrario di utenti.
 */
function notify_users(array $user_ids, string $title, string $message, ?string $link = null): void {
    foreach ($user_ids as $uid) {
        add_notification((int)$uid, $title, $message, $link);
    }
}

/**
 * Notifica di sistema (debug o test).
 */
function notify_system(string $title, string $message): void {
    $pdo = get_pdo();
    $stmt = $pdo->query('SELECT id FROM users WHERE is_admin = 1 LIMIT 1');
    $id = $stmt->fetchColumn();
    if ($id) {
        add_notification((int)$id, "[DEBUG] $title", $message);
    }
}
