<?php
require_once __DIR__ . '/../includes/config_loader.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/format.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_admin();

$pdo = get_pdo();

/* --- PRESENTI ORA --- */
$now = date('Y-m-d H:i:s');
$sqlNow = '
  SELECT p.id, p.interno, p.loc, p.started_at, p.expires_at,
         u.first_name, u.last_name
  FROM presence_logs p
  LEFT JOIN users u ON u.id = p.user_id
  WHERE p.expires_at > ?
  ORDER BY p.started_at DESC
';
$stmt = $pdo->prepare($sqlNow);
$stmt->execute([$now]);
$presenti = $stmt->fetchAll();

/* --- FILTRI STORICO --- */
$from = $_GET['from'] ?? date('Y-m-d', strtotime('-7 days'));
$to   = $_GET['to']   ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-d', strtotime('-7 days'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))   $to   = date('Y-m-d');

$sqlHist = '
  SELECT p.id, p.interno, p.loc, p.started_at, p.expires_at, p.created_at,
         u.first_name, u.last_name
  FROM presence_logs p
  LEFT JOIN users u ON u.id = p.user_id
  WHERE DATE(p.created_at) BETWEEN ? AND ?
  ORDER BY p.created_at DESC
';
$stmt = $pdo->prepare($sqlHist);
$stmt->execute([$from, $to]);
$storico = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">

  <!-- HEADER -->
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h1 class="h4 mb-0 text-primary d-flex align-items-center gap-2">
      <i class="bi bi-people"></i>
      Gestione Presenze Sala Comune
    </h1>
    <a href="<?= BASE_URL ?>admin/actions/presences_export.php?from=<?= urlencode($from) ?>&to=<?= urlencode($to) ?>"
       class="btn btn-success btn-sm rounded-pill">
      <i class="bi bi-download me-1"></i> Esporta CSV
    </a>
  </div>

  <?php foreach (get_flashes() as $f): ?>
    <div class="alert alert-<?= htmlspecialchars($f['type']) ?>"><?= htmlspecialchars($f['message']) ?></div>
  <?php endforeach; ?>

  <!-- SEZIONE PRESENTI ORA -->
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-semibold text-primary mb-0 d-flex align-items-center gap-2">
          <i class="bi bi-clock-history"></i> Presenti ora
        </h2>
        <span class="badge bg-primary-subtle text-primary px-3 py-2 fw-semibold">
          <?= count($presenti) ?> attualmente presenti
        </span>
      </div>

      <?php if (!count($presenti)): ?>
        <div class="alert alert-light border text-center py-4 mb-0">
          <i class="bi bi-info-circle me-2"></i>Nessuno presente al momento.
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover align-middle table-sm">
            <thead class="table-light">
              <tr>
                <th>Interno / Utente</th>
                <th>Location</th>
                <th>Entrata</th>
                <th>Uscita prevista</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($presenti as $r): ?>
                <tr>
                  <td>
                    <div class="fw-semibold"><?= htmlspecialchars($r['interno']) ?></div>
                    <small class="text-secondary"><?= htmlspecialchars(trim(($r['last_name'] ?? '').' '.($r['first_name'] ?? ''))) ?></small>
                  </td>
                  <td><?= htmlspecialchars($r['loc']) ?></td>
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

  <!-- SEZIONE STORICO -->
  <div class="card border-0 shadow-sm">
    <div class="card-body">

      <!-- FILTRO -->
      <form class="row g-3 align-items-end mb-4" method="get" action="">
        <div class="col-md-4">
          <label class="form-label fw-semibold">Dal</label>
          <input type="date" class="form-control" name="from" value="<?= htmlspecialchars($from) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Al</label>
          <input type="date" class="form-control" name="to" value="<?= htmlspecialchars($to) ?>">
        </div>
        <div class="col-md-4 d-flex flex-wrap gap-2">
          <button class="btn btn-primary" type="submit"><i class="bi bi-funnel me-1"></i> Filtra</button>
          <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>admin/presences.php">
            <i class="bi bi-arrow-clockwise me-1"></i> Reset
          </a>
        </div>
      </form>

      <h2 class="h6 fw-semibold text-primary mb-3 d-flex align-items-center gap-2">
        <i class="bi bi-journal-text"></i> Storico presenze
      </h2>

      <?php if (!count($storico)): ?>
        <div class="alert alert-light border text-center py-4 mb-0">
          <i class="bi bi-info-circle me-2"></i>Nessun log nel periodo selezionato.
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-striped align-middle table-sm">
            <thead class="table-light">
              <tr>
                <th>Data log</th>
                <th>Interno / Utente</th>
                <th>Location</th>
                <th>Entrata</th>
                <th>Uscita prevista</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($storico as $r): ?>
                <tr>
                  <td class="text-nowrap"><?= fmt_datetime($r['created_at']) ?></td>
                  <td>
                    <div class="fw-semibold"><?= htmlspecialchars($r['interno']) ?></div>
                    <small class="text-secondary"><?= htmlspecialchars(trim(($r['last_name'] ?? '').' '.($r['first_name'] ?? ''))) ?></small>
                  </td>
                  <td><?= htmlspecialchars($r['loc']) ?></td>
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
  .badge.bg-primary-subtle { background-color: #e8f0ff !important; }
  .table thead th {
    font-size: .85rem;
    text-transform: uppercase;
    letter-spacing: .03em;
  }
  @media (max-width: 768px) {
    .table th, .table td { font-size: .85rem; }
    .card-body { padding: 1rem; }
  }
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
