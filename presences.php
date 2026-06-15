<?php
require_once __DIR__ . '/includes/config_loader.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/format.php';
require_login();

$pdo = get_pdo();

/* --- PRESENTI ORA --- */
$now = date('Y-m-d H:i:s');
$sqlNow = '
  SELECT p.interno, p.loc, p.started_at, p.expires_at,
         u.first_name, u.last_name
  FROM presence_logs p
  LEFT JOIN users u ON u.id = p.user_id
  WHERE p.expires_at > ?
  ORDER BY p.started_at DESC
';
$stmt = $pdo->prepare($sqlNow);
$stmt->execute([$now]);
$presenti = $stmt->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/includes/header.php';
?>

<div class="container py-4" style="max-width: 900px;">

  <!-- INTESTAZIONE -->
  <div class="text-center mb-4">
    <h1 class="h4 fw-bold text-primary mb-2">
      <i class="bi bi-people me-2"></i>Presenze in Sala Comune
    </h1>
    <p class="text-secondary mb-0">Visualizza chi è attualmente presente nella sala condominiale.</p>
  </div>

  <!-- CARD PRESENZE -->
  <div class="card border-0 shadow-sm">
    <div class="card-body">

      <?php if (!count($presenti)): ?>
        <div class="alert alert-light border text-center py-4 mb-0">
          <i class="bi bi-info-circle me-2"></i>Al momento non ci sono presenze in sala.
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th scope="col">Interno / Utente</th>
                <th scope="col">Location</th>
                <th scope="col">Entrata</th>
                <th scope="col">Uscita prevista</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($presenti as $r): ?>
                <tr>
                  <td>
                    <div class="fw-semibold"><?= htmlspecialchars($r['interno']) ?></div>
                    <small class="text-secondary">
                      <?= htmlspecialchars(trim(($r['last_name'] ?? '').' '.($r['first_name'] ?? ''))) ?>
                    </small>
                  </td>
                  <td><?= htmlspecialchars($r['loc'] ?? '—') ?></td>
                  <td class="text-nowrap"><?= fmt_datetime($r['started_at']) ?></td>
                  <td class="text-nowrap"><?= fmt_datetime($r['expires_at']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>

    </div>
  </div>
</div>

<style>
  .card { border-radius: 1rem; }
  .table thead th {
    font-size: .85rem;
    text-transform: uppercase;
    letter-spacing: .03em;
  }
  .table td, .table th { vertical-align: middle; }
  @media (max-width: 768px) {
    .table th, .table td { font-size: .85rem; }
    .card-body { padding: 1rem; }
  }
</style>

<?php include __DIR__ . '/includes/footer.php'; ?>
