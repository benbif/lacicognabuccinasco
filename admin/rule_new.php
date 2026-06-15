<?php
require_once __DIR__ . '/../includes/config_loader.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/url.php';
require_once __DIR__ . '/../includes/notifications.php'; // ✅ nuovo include

require_admin();

$titleDoc = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Sessione scaduta. Ricarica la pagina.';
    }

    $titleDoc = trim($_POST['title'] ?? '');
    $file = $_FILES['pdf'] ?? null;

    if ($titleDoc === '' || !$file || $file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Inserisci un titolo e seleziona un file PDF valido.';
    }

    if (!$errors) {
        $uploadDir = __DIR__ . '/../uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0775, true);

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
            $errors[] = 'Sono ammessi solo file PDF.';
        } else {
            $fileName = uniqid('rule_', true) . '.pdf';
            $filePath = 'uploads/' . $fileName;
            $targetPath = $uploadDir . $fileName;

            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                $pdo = get_pdo();
                $stmt = $pdo->prepare('
                    INSERT INTO rules_docs (title, file_path, created_at)
                    VALUES (?, ?, NOW())
                ');
                $stmt->execute([$titleDoc, $filePath]);

                // ✅ Notifica automatica a tutti gli utenti verificati
                $title = "📄 Nuovo documento disponibile";
                $message = "È stato caricato un nuovo documento: “{$titleDoc}”. Accedi alla sezione Regolamenti per consultarlo.";
                $link = BASE_URL . "rules.php";
                notify_all_verified($title, $message, $link);

                flash('success', 'Documento caricato e notificato agli utenti.');
                go('rules.php');
            } else {
                $errors[] = 'Errore nel salvataggio del file.';
            }
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-5" style="max-width:700px;">
  <div class="bg-white rounded-4 shadow-sm p-4 p-md-5">
    <h1 class="h4 mb-4">📤 Carica nuovo documento PDF</h1>

    <?php if ($errors): ?>
      <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>

      <div class="mb-3">
        <label class="form-label">Titolo documento</label>
        <input type="text" name="title" class="form-control form-control-lg" required
               value="<?= htmlspecialchars($titleDoc) ?>" placeholder="Es. Regolamento condominiale 2025">
      </div>

      <div class="mb-3">
        <label class="form-label">File PDF</label>
        <input type="file" name="pdf" class="form-control form-control-lg" accept=".pdf" required>
      </div>

      <div class="d-flex gap-2 mt-4">
        <button class="btn btn-primary btn-lg" type="submit">
          <i class="bi bi-upload me-1"></i> Carica PDF
        </button>
        <a href="rules.php" class="btn btn-outline-secondary btn-lg">
          <i class="bi bi-arrow-left me-1"></i> Annulla
        </a>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
