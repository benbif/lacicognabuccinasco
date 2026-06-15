<?php
require_once __DIR__ . '/../includes/config_loader.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/format.php';

require_admin();

$pdo = get_pdo();

/* Elenco documenti */
$docs = $pdo->query('
  SELECT id, title, file_path, created_at
  FROM rules_docs
  ORDER BY created_at DESC
')->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h1 class="h4 mb-0">📚 Gestione regolamenti e documenti PDF</h1>
    <a class="btn btn-primary" href="rule_new.php">
      <i class="bi bi-upload me-1"></i> Carica nuovo PDF
    </a>
  </div>

  <?php foreach (get_flashes() as $f): ?>
    <div class="alert alert-<?= htmlspecialchars($f['type']) ?>">
      <?= htmlspecialchars($f['message']) ?>
    </div>
  <?php endforeach; ?>

  <?php if (!$docs): ?>
    <div class="alert alert-light border text-center">
      Nessun documento caricato al momento.
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead class="table-light">
          <tr>
            <th style="width:60px;">ID</th>
            <th>Titolo</th>
            <th style="width:150px;">File</th>
            <th style="width:180px;">Data caricamento</th>
            <th class="text-end" style="width:120px;">Azioni</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($docs as $d): ?>
          <tr>
            <td class="fw-semibold text-secondary"><?= (int)$d['id'] ?></td>
            <td><?= htmlspecialchars($d['title']) ?></td>
            <td>
              <a target="_blank" href="<?= BASE_URL . htmlspecialchars($d['file_path']) ?>"
                 class="btn btn-sm btn-outline-success">
                <i class="bi bi-file-earmark-pdf me-1"></i> Apri
              </a>
            </td>
            <td><?= fmt_datetime($d['created_at']) ?></td>
            <td class="text-end">
              <form method="post" action="rule_delete.php"
                    onsubmit="return confirm('Eliminare definitivamente questo documento?');"
                    class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                <button class="btn btn-sm btn-outline-danger">
                  <i class="bi bi-trash"></i> Elimina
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

<style>
  .table td, .table th { vertical-align: middle; }
  .btn-sm { border-radius: .5rem; font-size: .85rem; padding: .25rem .6rem; }
  .btn-outline-success { color: #198754; border-color: #198754; }
  .btn-outline-success:hover { background: #198754; color: #fff; }
  @media (max-width: 768px) {
    .table thead { display: none; }
    .table tbody tr {
      display: block;
      margin-bottom: 1rem;
      border: 1px solid #e9ecef;
      border-radius: .75rem;
      padding: .75rem;
      background: #fff;
      box-shadow: 0 1px 3px rgba(0,0,0,.05);
    }
    .table tbody td {
      display: flex;
      justify-content: space-between;
      padding: .25rem 0;
      border: none;
    }
    .table tbody td::before {
      content: attr(data-label);
      font-weight: 600;
      color: #495057;
    }
  }
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
