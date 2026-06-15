<?php
require_once __DIR__ . '/config_loader.php';
require_once __DIR__ . '/db.php';

function get_admin_emails(): array {
  $list = defined('ADMIN_NOTIFY_EMAILS') ? ADMIN_NOTIFY_EMAILS : '';
  $emails = array_filter(array_map('trim', preg_split('/[;,]/', (string)$list)));
  if (!$emails && defined('ADMIN_EMAIL')) $emails = [ADMIN_EMAIL];
  return $emails;
}

function send_mail_simple(string $to, string $subject, string $html): bool {
  $from = defined('MAIL_FROM') ? MAIL_FROM : 'no-reply@localhost';
  $fromName = defined('MAIL_FROM_NAME') ? MAIL_FROM_NAME : 'Notifiche';

  $headers = [];
  $headers[] = 'MIME-Version: 1.0';
  $headers[] = 'Content-Type: text/html; charset=UTF-8';
  $headers[] = 'From: '.sprintf('"%s" <%s>', addslashes($fromName), $from);
  $headers[] = 'Reply-To: '.$from;
  $headers[] = 'X-Mailer: PHP/'.phpversion();

  // Envelope sender: migliora la consegna su Altervista
  $additional = '-f'.$from;

  return @mail(
    $to,
    '=?UTF-8?B?'.base64_encode($subject).'?=',
    $html,
    implode("\r\n", $headers),
    $additional
  );
}

function notify_admin_new_booking(int $bookingId): void {
  $pdo = get_pdo();
  $stmt = $pdo->prepare('SELECT b.id, b.date, b.start_time, b.end_time, b.status, b.created_at,
                                u.first_name, u.last_name, u.email, u.interno
                         FROM bookings b
                         JOIN users u ON u.id=b.user_id
                         WHERE b.id = ?');
  $stmt->execute([$bookingId]);
  $b = $stmt->fetch();
  if (!$b) return;

  $subject = 'Nuova richiesta prenotazione #'.$b['id'].' - '.$b['date'];
  $html = '<p>Ciao Admin,</p>
  <p>È stata inviata una nuova <strong>richiesta di prenotazione sala</strong>.</p>
  <ul>
    <li><strong>ID:</strong> '.(int)$b['id'].'</li>
    <li><strong>Data:</strong> '.htmlspecialchars($b['date']).'</li>
    <li><strong>Orario:</strong> '.htmlspecialchars(substr($b['start_time'],0,5)).'–'.htmlspecialchars(substr($b['end_time'],0,5)).'</li>
    <li><strong>Stato:</strong> '.htmlspecialchars($b['status']).'</li>
    <li><strong>Condomino:</strong> '.htmlspecialchars($b['first_name'].' '.$b['last_name']).' (Interno '.htmlspecialchars($b['interno']).')</li>
    <li><strong>Email:</strong> '.htmlspecialchars($b['email']).'</li>
  </ul>
  <p>Gestisci la richiesta: <a href="'.BASE_URL.'admin/bookings.php">'.SITE_NAME.' – Prenotazioni</a></p>
  <hr style="border:none;border-top:1px solid #ddd">
  <p style="color:#888;font-size:12px">Messaggio automatico • '.htmlspecialchars(SITE_NAME).'</p>';

  foreach (get_admin_emails() as $to) {
    @send_mail_simple($to, $subject, $html);
  }
}
function send_verification_email(string $email, string $token): void {
    // Costruisce l'URL assoluto completo
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'lacicognabuccinasco.altervista.org';
    $base = rtrim(BASE_URL, '/');
    $link = $scheme . '://' . $host . $base . '/verify_email.php?token=' . urlencode($token);

    $subject = "Conferma la tua registrazione – La Cicogna";
    $html = '
        <p>Ciao,</p>
        <p>Per completare la tua registrazione clicca sul pulsante qui sotto:</p>
        <p><a href="'.$link.'" style="background-color:#0d6efd;color:#fff;padding:10px 16px;text-decoration:none;border-radius:6px;">Conferma il mio indirizzo email</a></p>
        <p>Oppure copia e incolla questo link nel browser:<br><a href="'.$link.'">'.$link.'</a></p>
        <hr style="margin-top:20px;border:none;border-top:1px solid #ddd;">
        <p style="font-size:12px;color:#777">Messaggio automatico • La Cicogna</p>
    ';

    @send_mail_simple($email, $subject, $html);
}


function send_welcome_email(string $email, string $name): void {
    $subject = "Benvenuto su La Cicogna";
    $html = '
        <p>Ciao <strong>'.$name.'</strong>,</p>
        <p>Il tuo account è stato confermato con successo!</p>
        <p>Ora puoi accedere al portale per consultare news, eventi, documenti e sondaggi.</p>';
    @send_mail_simple($email, $subject, $html);
}




function password_reset_link_for_token(string $token): string {
  $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
  $host = $_SERVER['HTTP_HOST'];
  $base = rtrim(BASE_URL, '/');
  return $scheme.'://'.$host.$base.'/reset_password.php?token='.urlencode($token);
}

function notify_password_reset_request(string $to, string $token): void {
  $url = password_reset_link_for_token($token);
  $subject = 'Recupero password – '.SITE_NAME;
  $html = '<p>Hai richiesto il reset della password.</p>
           <p>Per scegliere una nuova password, clicca qui:</p>
           <p><a href="'.$url.'">'.$url.'</a></p>
           <p>Il link scade tra 60 minuti. Se non hai richiesto tu questa operazione, ignora questa mail.</p>';
  @send_mail_simple($to, $subject, $html);
}

function notify_all_users_new_poll(int $poll_id): int {
  $pdo = get_pdo();

  // recupero dati sondaggio
  $stmt = $pdo->prepare('SELECT id, title, description, closes_at FROM polls WHERE id = ?');
  $stmt->execute([$poll_id]);
  $p = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$p) return 0;

  // link alla pagina sondaggi (se hai una detail page, punta lì)
  $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
  $host   = $_SERVER['HTTP_HOST'];
  $base   = rtrim(BASE_URL, '/');
  $url    = $scheme.'://'.$host.$base.'/polls.php';

  // ---- 1) Notifica interna a tutti gli utenti verificati (INSERT SELECT)
  $ntitle   = '🗳️ Nuovo sondaggio disponibile';
  $nmessage = 'È stato pubblicato un nuovo sondaggio: “'.$p['title'].'”. Partecipa entro '
            . date('d/m/Y H:i', strtotime($p['closes_at'])).'.';
  $nlink    = $url;

  $ins = $pdo->prepare('
    INSERT INTO notifications (user_id, title, message, link, is_read, created_at)
    SELECT id, ?, ?, ?, 0, NOW()
    FROM users
    WHERE is_verified = 1
  ');
  $ins->execute([$ntitle, $nmessage, $nlink]);
  $notified_count = $ins->rowCount(); // numero di notifiche create

  // ---- 2) Email HTML a tutti gli utenti verificati (come prima)
  $subject = 'Nuovo sondaggio: '.$p['title'].' – '.SITE_NAME;
  $html = '<div style="font-family:Arial,Helvetica,sans-serif;max-width:600px;margin:auto;border:1px solid #eee;padding:20px;border-radius:10px;">
      <div style="text-align:center;margin-bottom:20px;">
        <img src="'.$base.'/assets/img/favicon.png" alt="Logo La Cicogna" width="48" height="48" style="border-radius:50%;">
        <h2 style="color:#0d6efd;margin:10px 0;">Condominio La Cicogna</h2>
      </div>
      <p>Ciao,</p>
      <p>è stato pubblicato un nuovo <strong>sondaggio</strong>:</p>
      <p><strong>'.htmlspecialchars($p['title']).'</strong></p>
      <p>'.nl2br(htmlspecialchars((string)$p['description'])).'</p>
      <p>Scade il: <strong>'.htmlspecialchars(date('d/m/Y H:i', strtotime($p['closes_at']))).'</strong></p>
      <p style="margin-top:15px;">
        <a href="'.$url.'" style="background-color:#0d6efd;color:#fff;padding:10px 16px;text-decoration:none;border-radius:6px;">
          Partecipa ora
        </a>
      </p>
      <hr style="margin:25px 0;border:none;border-top:1px solid #ddd;">
      <p style="color:#888;font-size:12px;text-align:center;">Messaggio automatico • '.htmlspecialchars(SITE_NAME).'</p>
    </div>';

  $q = $pdo->query('SELECT email FROM users WHERE is_verified = 1');
  $mail_count = 0;
  foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $row) {
    if (!empty($row['email'])) {
      @send_mail_simple($row['email'], $subject, $html);
      $mail_count++;
    }
  }

  // Ritorno: manteniamo compatibilità con i messaggi esistenti (conteggio email inviate)
  // Se preferisci contare le notifiche create, usa: return $notified_count;
  return $mail_count;
}


