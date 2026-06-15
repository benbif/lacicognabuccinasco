<?php
require_once __DIR__ . '/includes/config_loader.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/format.php';

require_login();

$pdo = get_pdo();
$user = current_user();

// Parametro offset
$offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
$limit = 5;

// Recupera notifiche successive
$stmt = $pdo->prepare('
  SELECT id, title, message, link, created_at, is_read
  FROM notifications
  WHERE user_id = ?
  ORDER BY created_at DESC
  LIMIT ? OFFSET ?
');
$stmt->bindValue(1, $user['id'], PDO::PARAM_INT);
$stmt->bindValue(2, $limit, PDO::PARAM_INT);
$stmt->bindValue(3, $offset, PDO::PARAM_INT);
$stmt->execute();

$notifs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Output HTML puro (non JSON)
foreach ($notifs as $n): ?>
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
