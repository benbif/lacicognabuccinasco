<?php
require_once __DIR__ . '/../includes/config_loader.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/url.php';
require_once __DIR__ . '/../includes/notifications.php'; // ✅ nuovo include per notifiche

require_admin();

$pdo = get_pdo();

/* Azioni post form */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { 
        flash('danger','Sessione scaduta, ricarica la pagina.'); 
        go('news.php'); 
    }

    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'delete' && $id) {
        $pdo->prepare('DELETE FROM news WHERE id=?')->execute([$id]);
        flash('success','News eliminata con successo.');

    } elseif ($action === 'toggle' && $id) {
        // Recupera lo stato attuale e il titolo
        $stmt = $pdo->prepare('SELECT title, is_published FROM news WHERE id=?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            // Inverti stato
            $newStatus = $row['is_published'] ? 0 : 1;
            $pdo->prepare('UPDATE news SET is_published = ? WHERE id=?')->execute([$newStatus, $id]);

            if ($newStatus === 1) {
                    // DEBUG: log di tracciamento
                    error_log("DEBUG NEWS: Avvio invio notifiche per news ID={$id}");

                    // ✅ La news è stata pubblicata → invia notifica + mail a tutti gli utenti verificati
                    $title = "Nuova news condominiale pubblicata";
                    $message = "È stata pubblicata una nuova news: “{$row['title']}”. Accedi al portale per leggere i dettagli.";
                    $link = BASE_URL . "news.php?id=" . $id;

                    notify_all_verified_users($title, $message, $link, true);

                    // DEBUG: conferma fine procedura
                    error_log("DEBUG NEWS: Fine invio notifiche per news ID={$id}");

                    flash('success','News pubblicata e notificata agli utenti.');
                } else {
                flash('success','News impostata come bozza.');
            }
        } else {
            flash('warning','News non trovata.');
        }
    }

    go('news.php');
}

/* Elenco news */
$rows = $pdo->query('
  SELECT id, title, is_published, created_at
  FROM news
  ORDER BY created_at DESC
')->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h1 class="h4 mb-0">📰 Gestione news condominiali</h1>
    <a class="btn btn-primary" href="news_new.php">
      <i class="bi bi-plus-circle me-1"></i> Nuova news
    </a>
  </div>

  <?php foreach (get_flashes() as $f): ?>
    <div class="alert alert-<?= htmlspecialchars($f['type']) ?>"><?= htmlspecialchars($f['message']) ?></div>
  <?php endforeach; ?>

  <?php if (!$rows): ?>
    <div class="alert alert-light border text-center">Nessuna news presente.</div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead class="table-light">
          <tr>
            <th style="width:60px;">ID</th>
            <th>Titolo</th>
            <th style="width:120px;">Stato</th>
            <th style="width:160px;">Data creazione</th>
            <th class="text-end" style="width:180px;">Azioni</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
          <tr>
            <td class="fw-semibold text-secondary"><?= (int)$r['id'] ?></td>
            <td><?= htmlspecialchars($r['title']) ?></td>
            <td>
              <?php if ($r['is_published']): ?>
                <span class="badge bg-success">Pubblicata</span>
              <?php else: ?>
                <span class="badge bg-secondary">Bozza</span>
              <?php endif; ?>
            </td>
            <td><?= fmt_datetime($r['created_at']) ?></td>
            <td class="text-end">
              <form method="post" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <input type="hidden" name="action" value="toggle">
                <button class="btn btn-sm btn-outline-primary me-1">
                  <?= $r['is_published'] ? 'Nascondi' : 'Pubblica' ?>
                </button>
              </form>
              <form method="post" class="d-inline" onsubmit="return confirm('Eliminare definitivamente questa news?');">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <input type="hidden" name="action" value="delete">
                <button class="btn btn-sm btn-outline-danger">Elimina</button>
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
  .badge { font-size: .8rem; }
  .btn-sm { border-radius: .5rem; font-size: .85rem; padding: .25rem .6rem; }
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
