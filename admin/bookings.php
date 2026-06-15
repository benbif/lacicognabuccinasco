<?php
require_once __DIR__ . '/../includes/config_loader.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/format.php';
require_admin();

$pdo = get_pdo();
$sql = "
  SELECT b.id, b.user_id, b.date, b.start_time, b.end_time, b.status, b.notes, b.created_at,
         u.first_name, u.last_name, u.interno, u.email
  FROM bookings b
  JOIN users u ON u.id = b.user_id
  ORDER BY b.date DESC, b.start_time DESC, b.id DESC
";
$rows = $pdo->query($sql)->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<style>
  /* Riga attenuata per prenotazioni annullate */
  tr.booking-cancelled { opacity: .6; }
</style>

<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Prenotazioni sala (admin)</h1>
  </div>

  <?php if (!$rows): ?>
    <div class="alert alert-light border">Nessuna prenotazione.</div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead>
          <tr>
            <th>Data</th>
            <th>Orario</th>
            <th>Utente</th>
            <th>Stato</th>
            <th class="d-none d-md-table-cell">Note</th>
            <th class="d-none d-md-table-cell">Creata</th>
            <th class="text-end">Azioni</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $row): ?>
            <?php
              $st = $row['status']; // PENDING | APPROVED | DECLINED | CANCELLED
              $canModerate = ($st !== 'CANCELLED');
              $fullname = trim($row['last_name'] . ' ' . $row['first_name']);
              $utente = $fullname . ' (Int. ' . htmlspecialchars($row['interno']) . ')';
            ?>
            <tr class="<?= $st==='CANCELLED' ? 'booking-cancelled' : '' ?>">
              <td><?= fmt_date($row['date']) ?></td>
              <td><?= fmt_time($row['start_time']) ?>–<?= fmt_time($row['end_time']) ?></td>
              <td>
                <div class="fw-semibold"><?= htmlspecialchars($utente) ?></div>
                <div class="small text-secondary"><?= htmlspecialchars($row['email']) ?></div>
              </td>
              <td>
                <?php if ($st==='APPROVED'): ?>
                  <span class="badge text-bg-success">APPROVED</span>
                <?php elseif ($st==='PENDING'): ?>
                  <span class="badge text-bg-secondary">PENDING</span>
                <?php elseif ($st==='DECLINED'): ?>
                  <span class="badge text-bg-warning">DECLINED</span>
                <?php else: ?>
                  <span class="badge text-bg-danger">CANCELLED</span>
                <?php endif; ?>
              </td>
              <td class="d-none d-md-table-cell"><?= htmlspecialchars($row['notes'] ?? '') ?></td>
              <td class="d-none d-md-table-cell text-nowrap"><?= fmt_datetime($row['created_at']) ?></td>
              <td class="text-end">
                <?php if ($canModerate): ?>
                  <form method="post" action="<?= BASE_URL ?>admin/actions/booking_approve.php" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                    <button class="btn btn-sm btn-success">Approva</button>
                  </form>
                  <form method="post" action="<?= BASE_URL ?>admin/actions/booking_decline.php" class="d-inline" onsubmit="return confirm('Confermi il rifiuto?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger">Rifiuta</button>
                  </form>
                <?php else: ?>
                  <span class="text-secondary small">Annullata dall’utente</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
