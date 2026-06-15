<?php
require_once __DIR__ . '/includes/config_loader.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/format.php';
require_login();

$pdo = get_pdo();
$news = $pdo->query('
  SELECT title, body, created_at
  FROM news
  WHERE is_published = 1
  ORDER BY created_at DESC
')->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5" style="max-width: 850px;">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h1 class="h4 mb-0 d-flex align-items-center gap-2 text-primary-emphasis">
      <i class="bi bi-newspaper fs-4 text-primary"></i> News del condominio
    </h1>
    <span class="text-secondary small">
      Ultimo aggiornamento: <?= date('d/m/Y H:i') ?>
    </span>
  </div>

  <?php if (!$news): ?>
    <div class="alert alert-light border text-center py-4">
      <i class="bi bi-info-circle me-2"></i>
      Al momento non ci sono comunicazioni pubblicate.
    </div>
  <?php else: ?>
    <div class="row g-4">
      <?php foreach ($news as $n): ?>
        <div class="col-12">
          <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-4">
              <div class="d-flex justify-content-between align-items-start flex-wrap mb-2">
                <h2 class="h6 fw-bold text-primary mb-0"><?= htmlspecialchars($n['title']) ?></h2>
                <small class="text-secondary"><?= fmt_datetime($n['created_at']) ?></small>
              </div>
              <p class="mb-0 text-body"><?= nl2br(htmlspecialchars($n['body'])) ?></p>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<style>
  .card {
    border-radius: 1rem;
    transition: all .2s ease;
    background-color: #fff;
  }
  .card:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 14px rgba(0,0,0,.08);
  }
  .card-body p {
    font-size: .95rem;
    line-height: 1.5;
  }
  @media (max-width: 768px) {
    h1.h4 { font-size: 1.1rem; }
    .card-body { padding: 1rem; }
    .card-body p { font-size: .9rem; }
  }
</style>

<?php include __DIR__ . '/includes/footer.php'; ?>
