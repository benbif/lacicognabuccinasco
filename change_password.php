<?php
require_once __DIR__ . '/includes/config_loader.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/url.php';

require_login();

$errors = [];
$ok = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!verify_csrf()) { $errors[] = 'Sessione scaduta, ricarica la pagina.'; }

  $current = $_POST['current'] ?? '';
  $pass1   = $_POST['password'] ?? '';
  $pass2   = $_POST['password2'] ?? '';

  $pdo = get_pdo();
  $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
  $stmt->execute([$_SESSION['user']['id']]);
  $u = $stmt->fetch();

  if (!$u || !password_verify($current, $u['password_hash'])) {
    $errors[] = 'Password attuale errata.';
  }
  if (strlen($pass1) < 8) {
    $errors[] = 'La nuova password deve contenere almeno 8 caratteri.';
  }
  if ($pass1 !== $pass2) {
    $errors[] = 'Le nuove password non coincidono.';
  }

  if (!$errors) {
    $hash = password_hash($pass1, PASSWORD_DEFAULT);
    $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
        ->execute([$hash, $_SESSION['user']['id']]);
    $ok = true;
  }
}

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-6">
      <div class="bg-white p-4 p-md-5 rounded-4 shadow-sm">

        <h1 class="h4 text-center mb-4">Cambia la tua password</h1>
        <p class="text-center text-secondary small mb-4">
          Per motivi di sicurezza, inserisci la password attuale e poi la nuova password due volte.
        </p>

        <?php if ($ok): ?>
          <div class="alert alert-success text-center">
            <i class="bi bi-check-circle me-1"></i> Password aggiornata con successo.
          </div>
          <div class="d-grid mt-3">
            <a class="btn btn-primary btn-lg" href="dashboard.php">Torna alla Dashboard</a>
          </div>

        <?php else: ?>
          <?php if ($errors): ?>
            <div class="alert alert-danger">
              <ul class="mb-0">
                <?php foreach ($errors as $e): ?>
                  <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <form method="post" action="">
            <?= csrf_field() ?>

            <div class="mb-3">
              <label class="form-label">Password attuale</label>
              <input type="password" class="form-control form-control-lg" name="current" required>
            </div>

            <div class="mb-3">
              <label class="form-label">Nuova password</label>
              <input type="password" class="form-control form-control-lg" name="password" required>
              <div class="form-text">Minimo 8 caratteri.</div>
            </div>

            <div class="mb-4">
              <label class="form-label">Conferma nuova password</label>
              <input type="password" class="form-control form-control-lg" name="password2" required>
            </div>

            <div class="d-grid gap-2">
              <button class="btn btn-primary btn-lg" type="submit">Aggiorna password</button>
              <a class="btn btn-outline-secondary btn-lg" href="dashboard.php">Annulla</a>
            </div>
          </form>
        <?php endif; ?>

      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
