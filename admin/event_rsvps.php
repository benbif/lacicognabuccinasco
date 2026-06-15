<?php
require_once __DIR__ . '/../includes/config_loader.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pdo = get_pdo();
$id = (int)($_GET['id'] ?? 0);

// Recupero evento
$stmt = $pdo->prepare('SELECT id, title, date FROM events WHERE id = ?');
$stmt->execute([$id]);
$ev = $stmt->fetch();

include __DIR__ . '/../includes/header.php';

if (!$ev): ?>
  <div class="container py-5">
    <div class="alert alert-warning">Evento non trovato.</div>
    <a class="btn btn-outline-secondary mt-3" href="events.php">
      <i class="bi bi-arrow-left me-1"></i> Torna agli eventi
    </a>
  </div>
<?php
include __DIR__ . '/../includes/footer.php';
exit;
endif;

// Recupero risposte
$stmt = $pdo->prepare('
  SELECT r.user_id, r.status, u.first_name, u.last_name, u.interno, u.email
  FROM event_rsvps r
  JOIN users u ON u.id = r.user_id
  WHERE r.event_id = ?
  ORDER BY u.last_name, u.first_name
');
$stmt->execute([$id]);
$rows = $stmt->fetchAll();
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-lg-10">
      <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h1 class="h5 mb-0">
          Risposte RSVP per <span class="text-primary">"<?= htmlspecialchars($ev['title']) ?>"</span>
          <small class="text-secondary"> (<?= htmlspecialchars(date('d/m/Y', strtotime($ev['date']))) ?>)</small>
        </h1>
        <a class="btn btn-outline-secondary" href="events.php">
          <i class="bi bi-arrow-left me-1"></i> Indietro
        </a>
      </div>

      <?php if (!$rows): ?>
        <div class="alert alert-light border text-center">
          Nessuna risposta ricevuta per questo evento.
        </div>
      <?php else: ?>
        <div class="table-responsive shadow-sm rounded-4">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Condomino</th>
                <th>Interno</th>
                <th>Email</th>
                <th>Risposta</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $r): ?>
                <?php
                  // Traduzione e colore della risposta
                  $label = '';
                  $badgeClass = 'bg-secondary';
                  if ($r['status'] === 'yes') {
                    $label = 'Partecipo';
                    $badgeClass = 'bg-success';
                  } elseif ($r['status'] === 'no') {
                    $label = 'Non posso';
                    $badgeClass = 'bg-danger';
                  } elseif ($r['status'] === 'maybe') {
                    $label = 'Forse';
                    $badgeClass = 'bg-info text-dark';
                  }
                ?>
                <tr>
                  <td><?= htmlspecialchars($r['last_name'] . ' ' . $r['first_name']) ?></td>
                  <td><?= htmlspecialchars($r['interno']) ?></td>
                  <td><?= htmlspecialchars($r['email']) ?></td>
                  <td>
                    <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($label) ?></span>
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
