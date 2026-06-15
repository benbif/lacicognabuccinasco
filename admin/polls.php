<?php
require_once __DIR__ . '/../includes/config_loader.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/url.php';
require_once __DIR__ . '/../includes/format.php';
require_once __DIR__ . '/../includes/notifications.php';
require_admin();

$pdo = get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!verify_csrf()) { flash('danger','Sessione scaduta.'); go('polls.php'); }

  $id = (int)($_POST['id'] ?? 0);
  $action = $_POST['action'] ?? '';

  if ($id) {
    if ($action === 'toggle') {
      $stmt = $pdo->prepare('SELECT closes_at FROM polls WHERE id=?');
      $stmt->execute([$id]);
      $poll = $stmt->fetch();

      if ($poll && strtotime($poll['closes_at']) > time()) {
        $pdo->prepare('UPDATE polls SET is_open = 1 - is_open WHERE id=?')->execute([$id]);
        flash('success','Stato sondaggio aggiornato.');
      } else {
        flash('warning','Il sondaggio è scaduto: non può essere riaperto.');
      }

    } elseif ($action === 'delete') {
      $pdo->prepare('DELETE FROM polls WHERE id=?')->execute([$id]);
      flash('success','Sondaggio eliminato.');

    } elseif ($action === 'notify') {
      $stmt = $pdo->prepare('SELECT title FROM polls WHERE id=? AND is_open=1');
      $stmt->execute([$id]);
      $poll = $stmt->fetch();

      if ($poll) {
        $title = '🗳️ Sondaggio ancora attivo';
        $message = 'Ti ricordo che è ancora attivo il sondaggio "' . $poll['title'] . '".';
        $link = BASE_URL . 'polls.php';
        $n = notify_all_verified_users($title, $message, $link, false);
        flash('success', 'Notifica interna inviata a ' . $n . ' utenti.');
      } else {
        flash('warning', 'Impossibile inviare la notifica: il sondaggio è chiuso o scaduto.');
      }
    }
  }

  go('polls.php');
}

$rows = $pdo->query('
  SELECT p.*, 
         (SELECT COUNT(*) FROM poll_votes v WHERE v.poll_id=p.id) AS votes
  FROM polls p
  ORDER BY created_at DESC
')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h1 class="h4 mb-0 d-flex align-items-center gap-2 text-primary-emphasis">
      🗳️ Sondaggi condominiali
    </h1>
    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-outline-secondary" href="export_poll_votes.php">
        <i class="bi bi-file-earmark-spreadsheet me-1"></i> Esporta voti (CSV)
      </a>
      <a class="btn btn-primary" href="poll_new.php">
        <i class="bi bi-plus-circle me-1"></i> Nuovo sondaggio
      </a>
    </div>
  </div>

  <?php foreach (get_flashes() as $f): ?>
    <div class="alert alert-<?= htmlspecialchars($f['type']) ?>">
      <?= htmlspecialchars($f['message']) ?>
    </div>
  <?php endforeach; ?>

  <?php if (!$rows): ?>
    <div class="alert alert-light border text-center py-4">
      Nessun sondaggio presente.
    </div>
  <?php else: ?>
    <div class="table-responsive shadow-sm rounded-4">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>ID</th>
            <th>Titolo</th>
            <th>Scadenza</th>
            <th>Aperto</th>
            <th>Voti</th>
            <th>Creato</th>
            <th class="text-end">Azioni</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): 
            $isExpired = strtotime($r['closes_at']) < time();
          ?>
          <tr>
            <td class="fw-semibold text-secondary"><?= (int)$r['id'] ?></td>
            <td><?= htmlspecialchars($r['title']) ?></td>
            <td><?= fmt_datetime($r['closes_at']) ?></td>
            <td>
              <?php if ($r['is_open'] && !$isExpired): ?>
                <span class="badge bg-success">Aperto</span>
              <?php elseif ($isExpired): ?>
                <span class="badge bg-warning text-dark">Scaduto</span>
              <?php else: ?>
                <span class="badge bg-secondary">Chiuso</span>
              <?php endif; ?>
            </td>
            <td><?= (int)$r['votes'] ?></td>
            <td><?= fmt_datetime($r['created_at']) ?></td>
            <td class="text-end">

              <!-- Toggle stato -->
              <form method="post" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <input type="hidden" name="action" value="toggle">
                <button class="btn btn-sm btn-outline-primary me-1" <?= $isExpired ? 'disabled' : '' ?>>
                  <i class="bi bi-toggle2-on me-1"></i> <?= $r['is_open'] ? 'Chiudi' : 'Apri' ?>
                </button>
              </form>

              <!-- Reinvia notifica -->
              <form method="post" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <input type="hidden" name="action" value="notify">
                <button class="btn btn-sm btn-outline-secondary me-1" <?= ($r['is_open'] && !$isExpired) ? '' : 'disabled' ?>>
                  <i class="bi bi-bell me-1"></i> Ricorda
                </button>
              </form>

              <!-- Visualizza risultati -->
              <?php if ($isExpired || !$r['is_open']): ?>
                <a class="btn btn-sm btn-outline-success me-1" href="poll_results.php?id=<?= (int)$r['id'] ?>">
                  <i class="bi bi-bar-chart-line me-1"></i> Vedi risultati
                </a>
              <?php endif; ?>

              <!-- Elimina sondaggio -->
              <form method="post" class="d-inline" onsubmit="return confirm('Eliminare definitivamente questo sondaggio?');">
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

<?php include __DIR__ . '/../includes/footer.php'; ?>
