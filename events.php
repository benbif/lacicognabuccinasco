<?php
require_once __DIR__ . '/includes/config_loader.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/csrf.php';

require_login();

include __DIR__ . '/includes/header.php';

$pdo = get_pdo();
$u = current_user();

$stmt = $pdo->prepare('
  SELECT e.id, e.title, e.description, e.date, e.start_time, e.end_time, e.rsvp_required,
         (SELECT status FROM event_rsvps r WHERE r.event_id=e.id AND r.user_id=?) AS my_rsvp
  FROM events e
  WHERE e.date >= CURDATE() AND e.is_open = 1
  ORDER BY e.date ASC, e.start_time ASC
');

$stmt->execute([$u['id']]);
$events = $stmt->fetchAll();
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-md-10 col-lg-8">

      <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h1 class="h4 mb-0">Eventi attivi del condominio</h1>
        <?php if (is_admin()): ?>
          <a class="btn btn-primary" href="admin/events.php">
            <i class="bi bi-calendar-plus me-1"></i> Gestisci eventi
          </a>
        <?php endif; ?>
      </div>

      <?php if (!$events): ?>
        <div class="alert alert-light border text-center">
          Nessun evento in calendario.
        </div>
      <?php else: foreach ($events as $e): ?>
        <?php
          $dateFormatted = date('d/m/Y', strtotime($e['date']));
          $timeFormatted = htmlspecialchars(substr($e['start_time'], 0, 5)) . ' – ' . htmlspecialchars(substr($e['end_time'], 0, 5));

          // Traduzione risposta in italiano (compatibile PHP 7.x)
          $label = '';
          if ($e['my_rsvp'] === 'yes') {
              $label = 'Partecipo';
          } elseif ($e['my_rsvp'] === 'no') {
              $label = 'Non posso';
          } elseif ($e['my_rsvp'] === 'maybe') {
              $label = 'Forse';
          }
        ?>

        <div class="card shadow-sm mb-4">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
              <div>
                <h2 class="h6 mb-1 text-primary">
                  <i class="bi bi-calendar-event me-1"></i> <?= htmlspecialchars($e['title']) ?>
                </h2>
                <div class="small text-secondary">
                  📅 <?= $dateFormatted ?> · 🕓 <?= $timeFormatted ?>
                </div>
              </div>
            </div>

            <?php if (!empty($e['description'])): ?>
              <p class="mt-2 mb-3"><?= nl2br(htmlspecialchars($e['description'])) ?></p>
            <?php endif; ?>

            <?php if ($e['rsvp_required']): ?>
              <div class="d-flex flex-wrap gap-2">
                <!-- Partecipo -->
                <form method="post" action="actions/rsvp_event.php">
                  <?= csrf_field() ?>
                  <input type="hidden" name="event_id" value="<?= (int)$e['id'] ?>">
                  <input type="hidden" name="status" value="yes">
                  <button class="btn btn-sm btn-success" <?= $e['my_rsvp']==='yes' ? 'disabled' : '' ?>>
                    <i class="bi bi-check2-circle me-1"></i> Partecipo
                  </button>
                </form>

                <!-- Non posso -->
                <form method="post" action="actions/rsvp_event.php">
                  <?= csrf_field() ?>
                  <input type="hidden" name="event_id" value="<?= (int)$e['id'] ?>">
                  <input type="hidden" name="status" value="no">
                  <button class="btn btn-sm btn-outline-secondary" <?= $e['my_rsvp']==='no' ? 'disabled' : '' ?>>
                    <i class="bi bi-x-circle me-1"></i> Non posso
                  </button>
                </form>

                <!-- Forse -->
                <form method="post" action="actions/rsvp_event.php">
                  <?= csrf_field() ?>
                  <input type="hidden" name="event_id" value="<?= (int)$e['id'] ?>">
                  <input type="hidden" name="status" value="maybe">
                  <button class="btn btn-sm btn-outline-primary" <?= $e['my_rsvp']==='maybe' ? 'disabled' : '' ?>>
                    <i class="bi bi-question-circle me-1"></i> Forse
                  </button>
                </form>

                <?php if ($label): ?>
                  <span class="badge text-bg-light align-self-center ms-1">
                    Tua risposta: <?= htmlspecialchars($label) ?>
                  </span>
                <?php endif; ?>
              </div>
            <?php else: ?>
              <div class="text-secondary small mt-2">
                Non è richiesta conferma di partecipazione per questo evento.
              </div>
            <?php endif; ?>
          </div>
        </div>

      <?php endforeach; endif; ?>

      <div class="text-center mt-4">
        <a class="btn btn-outline-secondary" href="dashboard.php">
          <i class="bi bi-arrow-left me-1"></i> Torna alla Dashboard
        </a>
      </div>

    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
