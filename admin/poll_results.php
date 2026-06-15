<?php
require_once __DIR__ . '/../includes/config_loader.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/format.php';

require_admin();

$pdo = get_pdo();
$id = (int)($_GET['id'] ?? 0);

// ---- Sondaggio
$stmt = $pdo->prepare('SELECT id, title, description, closes_at, created_at FROM polls WHERE id = ?');
$stmt->execute([$id]);
$poll = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$poll) {
  include __DIR__ . '/../includes/header.php';
  echo '<div class="container py-5"><div class="alert alert-danger">Sondaggio non trovato.</div></div>';
  include __DIR__ . '/../includes/footer.php';
  exit;
}

// ---- Conteggio voti (colonna "choice")
$stmt = $pdo->prepare('
  SELECT choice, COUNT(*) AS total
  FROM poll_votes
  WHERE poll_id = ?
  GROUP BY choice
');
$stmt->execute([$id]);
$raw = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// ---- Normalizza valori
$yes = $raw['YES'] ?? 0;
$no = $raw['NO'] ?? 0;
$maybe = $raw['ABSTAIN'] ?? 0;
$total = $yes + $no + $maybe;

include __DIR__ . '/../includes/header.php';
?>
<div class="container py-5">
  <h1 class="h4 mb-4 d-flex align-items-center gap-2 text-primary-emphasis">
    🗳️ Risultati sondaggio
  </h1>

  <div class="card shadow-sm">
    <div class="card-body">
      <h5 class="fw-semibold mb-1 text-primary"><?= htmlspecialchars($poll['title']) ?></h5>
      <div class="text-secondary small mb-3">
        Chiusura: <?= fmt_datetime($poll['closes_at']) ?> — Creato il <?= fmt_datetime($poll['created_at']) ?>
      </div>

      <?php if (!empty($poll['description'])): ?>
        <p><?= nl2br(htmlspecialchars($poll['description'])) ?></p>
      <?php endif; ?>

      <hr>

      <?php if ($total === 0): ?>
        <div class="alert alert-light border text-center">
          Nessun voto registrato per questo sondaggio.
        </div>
      <?php else: ?>
        <h6 class="mb-3">Totale voti: <?= (int)$total ?></h6>

        <table class="table table-sm align-middle mb-3">
          <thead class="table-light">
            <tr>
              <th>Opzione</th>
              <th>Numero voti</th>
              <th>Percentuale</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>Favorevoli ✅</td>
              <td><?= (int)$yes ?></td>
              <td><?= $total ? round($yes / $total * 100, 1) . '%' : '0%' ?></td>
            </tr>
            <tr>
              <td>Contrari ❌</td>
              <td><?= (int)$no ?></td>
              <td><?= $total ? round($no / $total * 100, 1) . '%' : '0%' ?></td>
            </tr>
            <tr>
              <td>Astenuti ⚪</td>
              <td><?= (int)$maybe ?></td>
              <td><?= $total ? round($maybe / $total * 100, 1) . '%' : '0%' ?></td>
            </tr>
          </tbody>
        </table>

        <?php
          $yesPct = $total ? $yes / $total * 100 : 0;
          $noPct = $total ? $no / $total * 100 : 0;
          $maybePct = $total ? $maybe / $total * 100 : 0;
        ?>
        <div class="progress" style="height: 20px;">
          <div class="progress-bar bg-success" style="width: <?= $yesPct ?>%"></div>
          <div class="progress-bar bg-danger"  style="width: <?= $noPct ?>%"></div>
          <div class="progress-bar bg-secondary" style="width: <?= $maybePct ?>%"></div>
        </div>
      <?php endif; ?>

      <a href="polls.php" class="btn btn-outline-secondary mt-4">
        <i class="bi bi-arrow-left me-1"></i> Torna ai sondaggi
      </a>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
