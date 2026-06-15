<?php
require_once __DIR__ . '/../includes/config_loader.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/url.php';
require_once __DIR__ . '/../includes/mail.php';
require_admin();

$title = ''; 
$description = ''; 
$date = ''; 
$time = ''; 
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!verify_csrf()) { $errors[] = 'Sessione scaduta, ricarica la pagina.'; }

  $title = trim($_POST['title'] ?? '');
  $description = trim($_POST['description'] ?? '');
  $date = trim($_POST['date'] ?? '');
  $time = trim($_POST['time'] ?? '');
  $notify = isset($_POST['notify']) ? 1 : 0;

  if ($title === '' || $date === '' || $time === '') {
    $errors[] = 'Compila titolo, data e ora di scadenza.';
  }

  $closes_at = $date . ' ' . $time . ':00';

  if (!$errors) {
    $pdo = get_pdo();
    $stmt = $pdo->prepare('
      INSERT INTO polls (title, description, closes_at, is_open, created_by, created_at)
      VALUES (?, ?, ?, 1, ?, NOW())
    ');
    $stmt->execute([$title, $description, $closes_at, $_SESSION['user']['id']]);
    $pid = (int)$pdo->lastInsertId();

    if ($notify) {
      $n = notify_all_users_new_poll($pid);
      flash('success', '✅ Sondaggio creato. Notifiche inviate a ' . $n . ' utenti.');
    } else {
      flash('success', '✅ Sondaggio creato con successo.');
    }

    go('polls.php');
  }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-5" style="max-width: 720px;">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h1 class="h4 mb-0 text-primary-emphasis d-flex align-items-center gap-2">
      <i class="bi bi-bar-chart-line fs-4 text-primary"></i> Nuovo sondaggio
    </h1>
    <a href="polls.php" class="btn btn-outline-secondary btn-sm rounded-pill">
      <i class="bi bi-arrow-left"></i> Torna all’elenco
    </a>
  </div>

  <?php foreach (get_flashes() as $f): ?>
    <div class="alert alert-<?= htmlspecialchars($f['type']) ?>"><?= htmlspecialchars($f['message']) ?></div>
  <?php endforeach; ?>

  <?php if ($errors): ?>
    <div class="alert alert-danger">
      <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <form method="post" class="row g-3">
    <?= csrf_field() ?>

    <div class="col-12">
      <label class="form-label fw-semibold">Titolo del sondaggio</label>
      <input type="text" class="form-control form-control-lg" name="title"
             value="<?= htmlspecialchars($title) ?>" required
             placeholder="Es. Approvazione preventivo 2025">
    </div>

    <div class="col-12">
      <label class="form-label fw-semibold">Descrizione (facoltativa)</label>
      <textarea class="form-control" name="description" rows="4"
                placeholder="Aggiungi eventuali dettagli o note per i residenti."><?= htmlspecialchars($description) ?></textarea>
    </div>

    <div class="col-md-6">
      <label class="form-label fw-semibold">Data di chiusura</label>
      <input type="date" class="form-control" name="date" value="<?= htmlspecialchars($date) ?>" required>
    </div>

    <div class="col-md-6">
      <label class="form-label fw-semibold">Ora di chiusura</label>
      <input type="time" class="form-control" name="time" value="<?= htmlspecialchars($time) ?>" required>
    </div>

    <div class="col-12 form-check mt-2">
      <input class="form-check-input" type="checkbox" name="notify" id="notify" checked>
      <label class="form-check-label" for="notify">
        Invia notifica email a tutti i residenti
      </label>
    </div>

    <div class="col-12 d-flex flex-wrap gap-2 mt-3">
      <button class="btn btn-primary px-4" type="submit">
        <i class="bi bi-plus-circle"></i> Crea sondaggio
      </button>
      <a class="btn btn-outline-secondary px-4" href="polls.php">Annulla</a>
    </div>
  </form>
</div>

<style>
  .form-control-lg {
    font-size: 1rem;
    padding: .75rem 1rem;
    border-radius: .6rem;
  }
  .btn {
    border-radius: .6rem;
  }
  textarea {
    resize: vertical;
  }
  .form-check-label {
    font-size: .9rem;
  }
  .alert-success {
    border-left: 4px solid #198754;
  }
  .alert-danger {
    border-left: 4px solid #dc3545;
  }
  @media (max-width: 768px) {
    h1.h4 { font-size: 1.15rem; }
    .form-control-lg { font-size: .95rem; padding: .6rem .9rem; }
    .btn { font-size: .9rem; padding: .4rem .9rem; }
  }
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
