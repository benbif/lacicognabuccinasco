<?php
require_once __DIR__ . '/includes/config_loader.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/format.php';
require_once __DIR__ . '/includes/db.php';

// --- Parametri & device token (prima di ogni output) ---
$loc = trim($_GET['loc'] ?? 'sala');
$loc = preg_replace('/[^a-z0-9_\-]/i', '', $loc);
if ($loc === '') $loc = 'sala';

$cookieName = 'devtok';
$deviceToken = $_COOKIE[$cookieName] ?? '';
if ($deviceToken === '') {
  try {
    $deviceToken = bin2hex(random_bytes(16)); // 32 hex
  } catch (Throwable $e) {
    $deviceToken = bin2hex(openssl_random_pseudo_bytes(16));
  }
  // cookie 1 anno
  setcookie(
    $cookieName,
    $deviceToken,
    [
      'expires'  => time() + 31536000,
      'path'     => '/',                       // tutto il sito
      'secure'   => !empty($_SERVER['HTTPS']),
      'httponly' => true,
      'samesite' => 'Lax'
    ]
  );
  $_COOKIE[$cookieName] = $deviceToken; // disponibile nel request corrente
}

// Verifica se questo device ha già fatto check-in oggi
$pdo = get_pdo();
$deviceHash = hash('sha256', $deviceToken);
$stmt = $pdo->prepare('SELECT 1 FROM presence_logs WHERE device_token_hash = ? AND DATE(created_at) = CURDATE() LIMIT 1');
$stmt->execute([$deviceHash]);
$deviceSeenToday = (bool)$stmt->fetchColumn();

$user = is_logged_in() ? current_user() : null;
$needLastName = !$user && $deviceSeenToday;

include __DIR__ . '/includes/header.php';
?>
<style>
  @media (max-width: 576px){
    .sticky-cta {
      position: sticky; bottom: 0; z-index: 1030;
      background: rgba(255,255,255,.98);
      backdrop-filter: blur(4px);
      border-top: 1px solid #e9ecef;
      padding: .75rem .5rem;
    }
    .sticky-cta .btn { width: 100%; padding: .9rem 1rem; font-size: 1.05rem; border-radius: .8rem; }
  }
</style>

<div class="container py-4" style="max-width:720px">
  <h1 class="h4 mb-2">Check-in sala</h1>
  <div class="text-secondary small mb-3">
    Location: <strong><?= htmlspecialchars($loc) ?></strong> · La presenza dura <strong>1 ora</strong> (nuova registrazione per estendere).
  </div>

  <?php foreach (get_flashes() as $f): ?>
    <div class="alert alert-<?= htmlspecialchars($f['type']) ?>"><?= htmlspecialchars($f['message']) ?></div>
  <?php endforeach; ?>

  <?php if ($needLastName): ?>
    <div class="alert alert-warning py-2 small">
      Questo dispositivo ha già effettuato un check-in oggi. Per sicurezza, inserisci anche il <strong>Cognome</strong>.
    </div>
  <?php endif; ?>

  <form id="checkinForm" method="post" action="<?= BASE_URL ?>actions/checkin_submit.php" class="row g-3">
    <?= csrf_field() ?>
    <input type="hidden" name="loc" value="<?= htmlspecialchars($loc) ?>">

    <?php if ($user): ?>
      <div class="col-12">
        <label class="form-label">Utente</label>
        <input class="form-control" value="<?= htmlspecialchars($user['last_name'].' '.$user['first_name'].' (Int. '.$user['interno'].')') ?>" readonly>
        <div class="form-text">Se non sei tu, esci dal profilo e ripeti il check-in.</div>
      </div>
    <?php else: ?>
      <div class="col-12">
        <label class="form-label">Interno (es. A41)</label>
        <input type="text" class="form-control" name="interno" id="interno" placeholder="A41" maxlength="8" autocomplete="one-time-code" inputmode="text" required>
      </div>
      <div class="col-12">
        <label class="form-label">Cognome <?= $needLastName ? '<span class="text-danger">*</span>' : '<span class="text-secondary">(facoltativo)</span>' ?></label>
        <input type="text" class="form-control" name="last_name" id="last_name" placeholder="Cognome" <?= $needLastName ? 'required' : '' ?>>
        <div class="form-text"><?= $needLastName ? 'Obbligatorio su questo dispositivo (già usato oggi).' : 'Facoltativo: aiuta a prevenire usi errati.' ?></div>
      </div>
    <?php endif; ?>

    <div class="col-12 d-none d-sm-flex gap-2">
      <button class="btn btn-primary btn-lg px-4">Conferma presenza (1 ora)</button>
      <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>">Home</a>
    </div>
  </form>

  <div class="sticky-cta d-sm-none">
    <button id="ctaMobile" class="btn btn-primary">Conferma presenza (1 ora)</button>
    <div class="text-center mt-2">
      <a class="small text-secondary text-decoration-none" href="<?= BASE_URL ?>">Torna alla Home</a>
    </div>
  </div>

  
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('checkinForm');
  const ctaMobile = document.getElementById('ctaMobile');
  const interno = document.getElementById('interno');
  const last = document.getElementById('last_name');

  if (interno) {
    setTimeout(() => { try { interno.focus(); interno.setSelectionRange(interno.value.length, interno.value.length); } catch(_){} }, 100);
    interno.addEventListener('input', () => { interno.value = interno.value.toUpperCase().replace(/\s+/g,''); });
    interno.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); form.requestSubmit(); } });
  }
  if (last) {
    last.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); form.requestSubmit(); } });
  }
  if (ctaMobile) ctaMobile.addEventListener('click', () => form.requestSubmit());
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
