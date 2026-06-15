<?php
require_once __DIR__ . '/includes/config_loader.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/format.php';
require_once __DIR__ . '/includes/csrf.php';
require_login();

$pdo = get_pdo();
$user = current_user();

/* --- Segna tutte come lette --- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])) {
  $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0');
  $stmt->execute([$user['id']]);
  header('Location: notifications.php');
  exit;
}

/* --- Recupero prime 5 notifiche --- */
$limit = 5;
$stmt = $pdo->prepare('
  SELECT id, title, message, link, created_at, is_read
  FROM notifications
  WHERE user_id = ?
  ORDER BY created_at DESC
  LIMIT ?
');
$stmt->bindValue(1, $user['id'], PDO::PARAM_INT);
$stmt->bindValue(2, $limit, PDO::PARAM_INT);
$stmt->execute();
$notifs = $stmt->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/includes/header.php';
?>

<div class="container py-4" style="max-width:800px;">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0 d-flex align-items-center gap-2">
      <i class="bi bi-bell text-primary"></i> Notifiche
    </h1>
    <?php if ($notifs): ?>
      <form method="post" class="m-0">
        <?= csrf_field() ?>
        <button type="submit" name="mark_all_read" class="btn btn-sm btn-outline-primary rounded-pill">
          <i class="bi bi-check2-all me-1"></i> Segna tutte come lette
        </button>
      </form>
    <?php endif; ?>
  </div>

  <?php if (!$notifs): ?>
    <div class="alert alert-light border text-center py-4">
      <i class="bi bi-bell-slash fs-3 text-secondary mb-2"></i><br>
      Nessuna notifica disponibile.
    </div>
  <?php else: ?>
    <div id="notif-list" class="list-group shadow-sm rounded-3 mb-3">
      <?php foreach ($notifs as $n): ?>
        <a href="<?= htmlspecialchars($n['link'] ?: '#') ?>"
           data-id="<?= (int)$n['id'] ?>"
           class="list-group-item list-group-item-action d-flex justify-content-between align-items-start <?= $n['is_read'] ? 'bg-light-subtle' : 'bg-white' ?>"
           style="border-left:5px solid <?= $n['is_read'] ? '#dee2e6' : '#0d6efd' ?>;">
          <div class="me-3">
            <div class="fw-semibold <?= $n['is_read'] ? 'text-secondary' : 'text-dark' ?>">
              <?= htmlspecialchars($n['title']) ?>
            </div>
            <div class="small text-secondary"><?= htmlspecialchars($n['message']) ?></div>
            <div class="small text-muted"><?= fmt_datetime($n['created_at']) ?></div>
          </div>
          <?php if (!$n['is_read']): ?>
            <span class="badge bg-primary rounded-pill">Nuova</span>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="text-center">
      <button id="load-more" class="btn btn-outline-primary rounded-pill px-4">
        <i class="bi bi-arrow-down-circle me-1"></i> Carica altre
      </button>
    </div>
  <?php endif; ?>
</div>

<style>
  .list-group-item { transition: background-color 0.2s ease, transform 0.2s ease; }
  .list-group-item:hover { background-color: #f8f9fa; transform: translateY(-2px); }
  @media (max-width: 768px) {
    .list-group-item { font-size: 0.9rem; padding: 0.75rem 1rem; }
  }
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
  // --- click su una notifica ---
  document.querySelectorAll('.list-group-item[data-id]').forEach(el => {
    el.addEventListener('click', e => {
      const id = el.getAttribute('data-id');
      if (!id) return;
      try {
        navigator.sendBeacon('mark_read.php', JSON.stringify({ id }));
      } catch (err) {
        console.warn('Errore beacon', err);
      }
    });
  });

  // --- gestione "Carica altre" ---
  const btnMore = document.getElementById('load-more');
  const container = document.getElementById('notif-list');
  
  if (btnMore && container) {
    btnMore.addEventListener('click', async e => {
      e.preventDefault();
      const offset = container.querySelectorAll('.list-group-item').length;
      btnMore.disabled = true;
      btnMore.textContent = 'Caricamento...';

      try {
        const resp = await fetch(`load_notifications.php?offset=${offset}`);
        const html = await resp.text();
        const temp = document.createElement('div');
        temp.innerHTML = html;
        const items = temp.querySelectorAll('.list-group-item');

        if (items.length > 0) {
          items.forEach(i => container.appendChild(i));
          btnMore.disabled = false;
          btnMore.textContent = 'Carica altre';
        } else {
          btnMore.remove();
        }
      } catch (err) {
        console.error('Errore nel caricamento:', err);
        btnMore.disabled = false;
        btnMore.textContent = 'Riprova';
      }
    });
  }
});
</script>





<?php include __DIR__ . '/includes/footer.php'; ?>
