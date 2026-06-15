<?php
require_once __DIR__ . '/includes/config_loader.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/format.php';

require_login(); // Solo utenti autenticati

include __DIR__ . '/includes/header.php';

$pdo = get_pdo();
$docs = $pdo->query('SELECT id, title, file_path, created_at FROM rules_docs ORDER BY created_at DESC')->fetchAll();
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-md-10 col-lg-8">

      <div class="bg-white p-4 p-md-5 rounded-4 shadow-sm">
        <h1 class="h4 text-center mb-4">Regole e documenti condominiali</h1>
        <p class="text-center text-secondary small mb-4">
          In questa sezione trovi il regolamento del condominio e i documenti ufficiali messi a disposizione
          dall’amministratore e dal consiglio.
        </p>

        <?php if (!$docs): ?>
          <div class="alert alert-light border text-center">
            Nessun documento pubblicato al momento.
          </div>
        <?php else: ?>
          <div class="list-group list-group-flush">
            <?php foreach ($docs as $d): ?>
              <div class="list-group-item d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center py-3">
                <div class="mb-2 mb-md-0">
                  <strong class="d-block"><?= htmlspecialchars($d['title']) ?></strong>
                  <small class="text-secondary">Pubblicato il <?= fmt_datetime($d['created_at']) ?></small>
                </div>
                <a class="btn btn-primary btn-sm mt-2 mt-md-0"
                   target="_blank"
                   href="<?= BASE_URL . htmlspecialchars($d['file_path']) ?>">
                   <i class="bi bi-file-earmark-pdf me-1"></i> Apri PDF
                </a>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
