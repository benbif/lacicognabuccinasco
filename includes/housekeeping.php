<?php
// /htdocs/includes/housekeeping.php
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }

/**
 * Esegue piccole manutenzioni 1 volta al giorno per sessione:
 * - chiude eventi trascorsi (is_open=0)
 * - chiude sondaggi scaduti (is_open=0)
 * - pulizia token password reset scaduti/usati (older than 1 day)
 */
function housekeeping_daily(): void {
  $today = date('Y-m-d');
  if (isset($_SESSION['__hk_ran__']) && $_SESSION['__hk_ran__'] === $today) return;
  $_SESSION['__hk_ran__'] = $today;

  try {
    $pdo = get_pdo();

    // 1) Eventi passati -> chiudi
    $pdo->exec("
      UPDATE events
      SET is_open = 0
      WHERE is_open = 1
        AND (date < CURDATE() OR (date = CURDATE() AND end_time < CURTIME()))
    ");

    // 2) Sondaggi scaduti -> chiudi
    $pdo->exec("
      UPDATE polls
      SET is_open = 0
      WHERE is_open = 1
        AND closes_at < NOW()
    ");

    // 3) Token reset password -> pulizia
    $pdo->exec("
      DELETE FROM password_resets
      WHERE (expires_at < NOW() - INTERVAL 1 DAY)
         OR (used_at IS NOT NULL AND used_at < NOW() - INTERVAL 1 DAY)
    ");
  } catch (Throwable $e) {
    // Silenzioso in pagina; log su error_log
    error_log('Housekeeping error: '.$e->getMessage());
  }
}
