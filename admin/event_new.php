<?php
require_once __DIR__ . '/../includes/config_loader.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/url.php';
require_once __DIR__ . '/../includes/notifications.php'; // ✅ aggiunto per le notifiche

require_admin();

$title = '';
$description = '';
$date = '';
$start = '';
$end = '';
$rsvp = 1;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Sessione scaduta. Ricarica la pagina.';
    }

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $date = trim($_POST['date'] ?? '');
    $start = trim($_POST['start'] ?? '');
    $end = trim($_POST['end'] ?? '');
    $rsvp = isset($_POST['rsvp_required']) ? 1 : 0;

    if ($title === '' || $date === '' || $start === '' || $end === '') {
        $errors[] = 'Compila tutti i campi obbligatori: titolo, data e orari.';
    }

    if (!$errors) {
        $pdo = get_pdo();
        $stmt = $pdo->prepare('
            INSERT INTO events
            (title, description, date, start_time, end_time, is_open, rsvp_required, created_at, created_by)
            VALUES (?, ?, ?, ?, ?, 1, ?, NOW(), ?)
        ');
        $stmt->execute([$title, $description, $date, $start, $end, $rsvp, $_SESSION['user']['id']]);
        $eventId = $pdo->lastInsertId();

        // ✅ Invia notifica + mail a tutti gli utenti verificati
        $notifTitle = "Nuovo evento condominiale: “{$title}”";
        $notifMessage = "È stato pubblicato un nuovo evento condominiale previsto per il " .
                        date('d/m/Y', strtotime($date)) . 
                        " dalle ore " . substr($start, 0, 5) . 
                        " alle " . substr($end, 0, 5) . ".";
        if (!empty($description)) {
            $notifMessage .= "\n\nDescrizione: " . $description;
        }
        $notifMessage .= "\nAccedi al portale per consultare i dettagli e confermare la tua partecipazione.";
        $notifLink = BASE_URL . "events.php?id=" . $eventId;

        notify_all_verified_users($notifTitle, $notifMessage, $notifLink, true);

        flash('success', '✅ Evento pubblicato e notificato a tutti gli utenti verificati.');
        go('events.php');
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-md-10 col-lg-8">
      <div class="bg-white p-4 p-md-5 rounded-4 shadow-sm">

        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
          <h1 class="h4 mb-0">Crea nuovo evento</h1>
          <a class="btn btn-outline-secondary" href="events.php">
            <i class="bi bi-arrow-left me-1"></i> Indietro
          </a>
        </div>

        <p class="text-secondary small mb-4">
          Compila i dettagli dell’evento condominiale. Gli eventi creati saranno visibili nell’area residenti.
        </p>

        <?php if ($errors): ?>
          <div class="alert alert-danger">
            <ul class="mb-0">
              <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form method="post" action="">
          <?= csrf_field() ?>

          <div class="mb-3">
            <label class="form-label">Titolo <span class="text-danger">*</span></label>
            <input type="text" class="form-control form-control-lg" name="title" value="<?= htmlspecialchars($title) ?>" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Descrizione</label>
            <textarea class="form-control form-control-lg" name="description" rows="4"
                      placeholder="Descrivi brevemente l’evento (facoltativo)"><?= htmlspecialchars($description) ?></textarea>
          </div>

          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Data <span class="text-danger">*</span></label>
              <input type="date" class="form-control form-control-lg" name="date" value="<?= htmlspecialchars($date) ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Ora inizio <span class="text-danger">*</span></label>
              <input type="time" class="form-control form-control-lg" name="start" value="<?= htmlspecialchars($start) ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Ora fine <span class="text-danger">*</span></label>
              <input type="time" class="form-control form-control-lg" name="end" value="<?= htmlspecialchars($end) ?>" required>
            </div>
          </div>

          <div class="form-check form-switch mt-4">
            <input class="form-check-input" type="checkbox" name="rsvp_required" id="rsvp" <?= $rsvp ? 'checked' : '' ?>>
            <label class="form-check-label" for="rsvp">Richiedi adesione (RSVP)</label>
          </div>

          <div class="d-grid gap-2 mt-4">
            <button class="btn btn-primary btn-lg" type="submit">
              <i class="bi bi-save me-1"></i> Salva evento
            </button>
            <a class="btn btn-outline-secondary btn-lg" href="events.php">Annulla</a>
          </div>
        </form>

      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
