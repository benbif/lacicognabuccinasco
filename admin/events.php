<?php
require_once __DIR__ . '/../includes/config_loader.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/url.php';
require_once __DIR__ . '/../includes/notifications.php'; // ✅ aggiunto per notifiche

require_admin();

$pdo = get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('danger', 'Sessione scaduta, ricarica la pagina.');
        go('events.php');
    }

    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($id) {
        if ($action === 'toggle') {
            // Recupera lo stato attuale dell'evento
            $stmt = $pdo->prepare('SELECT title, is_open, date, start_time, end_time FROM events WHERE id = ?');
            $stmt->execute([$id]);
            $event = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($event) {
                $newStatus = $event['is_open'] ? 0 : 1;
                $pdo->prepare('UPDATE events SET is_open = ? WHERE id=?')->execute([$newStatus, $id]);

                // ✅ Se l'evento è stato appena aperto, invia una notifica a tutti gli utenti verificati
                if ($newStatus === 1) {
                    $title = "Evento condominiale aperto: “{$event['title']}”";
                    $message = "L’evento previsto per il " . date('d/m/Y', strtotime($event['date'])) .
                               " dalle ore " . substr($event['start_time'], 0, 5) .
                               " alle " . substr($event['end_time'], 0, 5) .
                               " è ora aperto. Accedi al portale per consultare i dettagli e confermare la partecipazione se previsto.";
                    $link = BASE_URL . "events.php?id=" . $id;
                    notify_all_verified($title, $message, $link); // ✅ solo notifica, niente mail

                    flash('success', 'Evento aperto e notificato agli utenti.');
                } else {
                    flash('success', 'Evento chiuso con successo.');
                }
            } else {
                flash('warning', 'Evento non trovato.');
            }

        } elseif ($action === 'delete') {
            $pdo->prepare('DELETE FROM event_rsvps WHERE event_id=?')->execute([$id]);
            $pdo->prepare('DELETE FROM events WHERE id=?')->execute([$id]);
            flash('success', 'Evento eliminato.');
        }
    }

    go('events.php');
}

$rows = $pdo->query('
  SELECT id, title, date, start_time, end_time, is_open, rsvp_required, created_at
  FROM events
  ORDER BY date DESC, start_time DESC
')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-lg-10">

      <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h1 class="h4 mb-0">Gestione eventi</h1>
        <a class="btn btn-primary" href="event_new.php">
          <i class="bi bi-plus-circle me-1"></i> Nuovo evento
        </a>
      </div>

      <?php foreach (get_flashes() as $f): ?>
        <div class="alert alert-<?= htmlspecialchars($f['type']) ?>"><?= htmlspecialchars($f['message']) ?></div>
      <?php endforeach; ?>

      <?php if (!$rows): ?>
        <div class="alert alert-light border text-center">
          Nessun evento presente.
        </div>
      <?php else: ?>
        <div class="table-responsive shadow-sm rounded-4">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>ID</th>
                <th>Titolo</th>
                <th>Data</th>
                <th>Orario</th>
                <th>Aperto</th>
                <th>RSVP</th>
                <th>Creato</th>
                <th class="text-end">Azioni</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $r): ?>
                <tr>
                  <td class="fw-semibold"><?= (int)$r['id'] ?></td>
                  <td><?= htmlspecialchars($r['title']) ?></td>
                  <td><?= htmlspecialchars(date('d/m/Y', strtotime($r['date']))) ?></td>
                  <td><?= htmlspecialchars(substr($r['start_time'],0,5)) ?>–<?= htmlspecialchars(substr($r['end_time'],0,5)) ?></td>
                  <td>
                    <?php if ($r['is_open']): ?>
                      <span class="badge bg-success">Aperto</span>
                    <?php else: ?>
                      <span class="badge bg-secondary">Chiuso</span>
                    <?php endif; ?>
                  </td>
                  <td><?= $r['rsvp_required'] ? 'Sì' : 'No' ?></td>
                  <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($r['created_at']))) ?></td>
                  <td class="text-end">
                    <a class="btn btn-sm btn-outline-secondary me-1"
                       href="event_rsvps.php?id=<?= (int)$r['id'] ?>">
                       <i class="bi bi-people me-1"></i> RSVP
                    </a>

                    <form method="post" class="d-inline">
                      <?= csrf_field() ?>
                      <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                      <input type="hidden" name="action" value="toggle">
                      <button class="btn btn-sm btn-outline-primary me-1">
                        <i class="bi bi-toggle2-on me-1"></i> <?= $r['is_open'] ? 'Chiudi' : 'Apri' ?>
                      </button>
                    </form>

                    <form method="post" class="d-inline"
                          onsubmit="return confirm('Eliminare definitivamente questo evento?');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                      <input type="hidden" name="action" value="delete">
                      <button class="btn btn-sm btn-outline-danger">
                        <i class="bi bi-trash me-1"></i> Elimina
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>

    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
