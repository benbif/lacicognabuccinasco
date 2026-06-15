<?php
require_once __DIR__ . '/../includes/config_loader.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/url.php';
require_admin();

$pdo = get_pdo();

/* Azioni admin */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!verify_csrf()) {
    flash('danger', 'Sessione scaduta, riprova.');
    go('users.php');
  }
  $action = $_POST['action'] ?? '';
  $id = (int)($_POST['id'] ?? 0);

  if ($id > 0) {
    if ($action === 'verify') {
      $pdo->prepare('UPDATE users SET is_verified = 1 WHERE id=?')->execute([$id]);
      flash('success', 'Utente verificato con successo.');
    } elseif ($action === 'delete') {
      if ($id === (int)($_SESSION['user']['id'] ?? 0)) {
        flash('warning', 'Non puoi eliminare il tuo stesso account.');
      } else {
        $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
        flash('success', 'Utente eliminato.');
      }
    }
  }
  go('users.php');
}

/* Elenco utenti */
$rows = $pdo->query('
  SELECT id, first_name, last_name, email, interno, is_admin, is_verified, created_at
  FROM users
  ORDER BY created_at DESC
')->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h1 class="h4 mb-0 text-primary-emphasis d-flex align-items-center gap-2">
      <i class="bi bi-people-fill fs-4 text-primary"></i> Gestione utenti registrati
    </h1>
    <span class="text-secondary small">Totale utenti: <strong><?= count($rows) ?></strong></span>
  </div>

  <?php foreach (get_flashes() as $f): ?>
    <div class="alert alert-<?= htmlspecialchars($f['type']) ?>"><?= htmlspecialchars($f['message']) ?></div>
  <?php endforeach; ?>

  <?php if (!$rows): ?>
    <div class="alert alert-light border text-center">Nessun utente registrato.</div>
  <?php else: ?>
    <div class="card shadow-sm border-0">
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="px-4 py-3">ID</th>
                <th class="px-4 py-3">Nome</th>
                <th class="px-4 py-3">Email</th>
                <th class="px-4 py-3">Interno</th>
                <th class="px-4 py-3">Ruolo</th>
                <th class="px-4 py-3">Verificato</th>
                <th class="px-4 py-3">Registrato</th>
                <th class="text-end px-4 py-3">Azioni</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $u): ?>
                <tr class="border-bottom">
                  <td class="fw-semibold text-secondary px-4"><?= (int)$u['id'] ?></td>
                  <td class="px-4"><?= htmlspecialchars($u['first_name'] . ' ' . $u['last_name']) ?></td>
                  <td class="px-4">
                    <a href="mailto:<?= htmlspecialchars($u['email']) ?>" class="text-decoration-none text-primary">
                      <?= htmlspecialchars($u['email']) ?>
                    </a>
                  </td>
                  <td class="px-4"><?= htmlspecialchars($u['interno']) ?></td>
                  <td class="px-4">
                    <span class="badge <?= $u['is_admin'] ? 'bg-primary-subtle text-primary-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
                      <?= $u['is_admin'] ? 'Admin' : 'Utente' ?>
                    </span>
                  </td>
                  <td class="px-4">
                    <?php if ($u['is_verified']): ?>
                      <span class="badge bg-success-subtle text-success-emphasis">Sì</span>
                    <?php else: ?>
                      <span class="badge bg-warning-subtle text-warning-emphasis">No</span>
                    <?php endif; ?>
                  </td>
                  <td class="px-4"><?= fmt_datetime($u['created_at']) ?></td>
                  <td class="text-end px-4">
                    <div class="d-flex justify-content-end gap-2 flex-wrap">
                      <form method="post" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                        <input type="hidden" name="action" value="verify">
                        <button class="btn btn-sm btn-outline-success rounded-pill" <?= $u['is_verified'] ? 'disabled' : '' ?>>
                          <i class="bi bi-check-circle"></i> Verifica
                        </button>
                      </form>
                      <form method="post" class="d-inline" onsubmit="return confirm('Eliminare definitivamente questo utente?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                        <input type="hidden" name="action" value="delete">
                        <button class="btn btn-sm btn-outline-danger rounded-pill">
                          <i class="bi bi-trash"></i> Elimina
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<style>
  .table td, .table th { vertical-align: middle; }
  .table tbody tr:hover {
    background-color: #f8f9fa;
    transition: background-color 0.2s ease;
  }
  .badge {
    font-size: .8rem;
    padding: .4rem .6rem;
    border-radius: .6rem;
    font-weight: 500;
  }
  .btn-sm {
    font-size: .8rem;
    padding: .3rem .6rem;
    font-weight: 500;
  }
  .btn-outline-success:hover { background-color: #198754; color: #fff; }
  .btn-outline-danger:hover { background-color: #dc3545; color: #fff; }
  .card {
    border-radius: .8rem;
  }
  @media (max-width: 768px) {
    h1.h4 { font-size: 1.1rem; }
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
      padding: .35rem 0;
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
