<?php
require_once __DIR__ . '/../includes/config_loader.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/url.php';
require_once __DIR__ . '/../includes/notifications.php'; // ✅ nuovo include
require_admin();

$title = ''; 
$body = ''; 
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { 
        $errors[] = 'Sessione scaduta, ricarica la pagina.'; 
    }
    $title = trim($_POST['title'] ?? '');
    $body  = trim($_POST['body'] ?? '');
    $pub   = isset($_POST['is_published']) ? 1 : 0;

    if ($title === '' || $body === '') {
        $errors[] = 'Titolo e testo sono obbligatori.';
    }

    if (!$errors) {
        $pdo = get_pdo();
        $stmt = $pdo->prepare('
            INSERT INTO news (title, body, is_published, created_at, created_by)
            VALUES (?,?,?,?,?)
        ');
        $stmt->execute([$title, $body, $pub, date('Y-m-d H:i:s'), $_SESSION['user']['id']]);
        $newId = $pdo->lastInsertId();

        if ($pub === 1) {
            // ✅ Notifica e mail per tutti gli utenti verificati
            $notifTitle = "Nuova news condominiale pubblicata";
            $notifMessage = "È stata pubblicata una nuova news: “{$title}”. Accedi al portale per leggere i dettagli.";
            $notifLink = BASE_URL . "news.php?id=" . $newId;

            notify_all_verified_users($notifTitle, $notifMessage, $notifLink, true);

            flash('success', '✅ News pubblicata e notificata a tutti gli utenti verificati.');
        } else {
            flash('info', '📰 News salvata come bozza (non pubblicata).');
        }

        go('news.php');
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-5" style="max-width: 800px;">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h1 class="h4 mb-0">📰 Nuova news condominiale</h1>
    <a class="btn btn-outline-secondary btn-sm" href="news.php">
      <i class="bi bi-arrow-left"></i> Torna all’elenco
    </a>
  </div>

  <?php foreach (get_flashes() as $f): ?>
    <div class="alert alert-<?= htmlspecialchars($f['type']) ?>"><?= htmlspecialchars($f['message']) ?></div>
  <?php endforeach; ?>

  <?php if ($errors): ?>
    <div class="alert alert-danger">
      <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <form method="post" class="row g-3" action="">
    <?= csrf_field() ?>

    <div class="col-12">
      <label class="form-label fw-semibold">Titolo della news</label>
      <input type="text" class="form-control form-control-lg" name="title" value="<?= htmlspecialchars($title) ?>" required placeholder="Inserisci un titolo chiaro e sintetico">
    </div>

    <div class="col-12">
      <label class="form-label fw-semibold">Testo della news</label>
      <textarea class="form-control" name="body" rows="8" required placeholder="Scrivi qui il testo da pubblicare..."><?= htmlspecialchars($body) ?></textarea>
      <div class="form-text">Puoi inserire anche testo su più paragrafi. Le righe vuote saranno mantenute.</div>
    </div>

    <div class="col-12 form-check mt-2">
      <input class="form-check-input" type="checkbox" name="is_published" id="pub" checked>
      <label class="form-check-label" for="pub">Pubblica immediatamente la news</label>
    </div>

    <div class="col-12 d-flex flex-wrap gap-2 mt-3">
      <button class="btn btn-primary px-4" type="submit">
        <i class="bi bi-check-circle me-1"></i> Salva news
      </button>
      <a class="btn btn-outline-secondary px-4" href="news.php">Annulla</a>
    </div>
  </form>
</div>

<style>
  .form-control-lg {
    font-size: 1rem;
    padding: .75rem 1rem;
    border-radius: .6rem;
  }
  textarea.form-control {
    resize: vertical;
    min-height: 160px;
  }
  .btn {
    border-radius: .6rem;
  }
  @media (max-width: 768px) {
    .form-control-lg { font-size: .95rem; padding: .6rem .9rem; }
    textarea.form-control { min-height: 120px; }
    h1.h4 { font-size: 1.2rem; }
  }
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
