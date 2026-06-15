<?php
require_once __DIR__ . '/includes/config_loader.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/url.php';

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $errors[] = 'Sessione scaduta, ricarica la pagina.'; }
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    if ($email === '' || $password === '') { $errors[] = 'Inserisci email e password.'; }

    if (!$errors) {
        $pdo = get_pdo();
        $stmt = $pdo->prepare('SELECT id, first_name, last_name, email, interno, password_hash, is_admin, is_verified FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $u = $stmt->fetch();
        if (!$u || !password_verify($password, $u['password_hash'])) {
            $errors[] = 'Credenziali non valide.';
        } else {
            if ((int)$u['is_verified'] !== 1 && (strcasecmp($u['email'], ADMIN_EMAIL) !== 0)) {
                $errors[] = 'Account in attesa di verifica da parte dell’amministratore.';
            } else {
                $_SESSION['user'] = [
                    'id' => (int)$u['id'],
                    'email' => $u['email'],
                    'first_name' => $u['first_name'],
                    'last_name' => $u['last_name'],
                    'interno' => $u['interno'],
                    'is_admin' => (int)$u['is_admin'],
                    'is_verified' => (int)$u['is_verified'],
                ];
                flash('success', 'Bentornato, ' . htmlspecialchars($u['first_name']) . '!');
                $target = $u['is_admin'] ? 'admin/news.php' : 'dashboard.php';
                go($target);
            }
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-5">
      <div class="bg-white p-4 p-md-5 rounded-4 shadow-sm">

        <h1 class="h4 text-center mb-4">Accedi al tuo account</h1>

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
            <label class="form-label">Email</label>
            <input type="email" class="form-control form-control-lg" name="email" value="<?= htmlspecialchars($email) ?>" required autofocus>
          </div>

          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" class="form-control form-control-lg" name="password" required>
          </div>

          <div class="d-grid gap-2 mb-3">
            <button class="btn btn-primary btn-lg" type="submit">Accedi</button>
            <a class="btn btn-outline-secondary btn-lg" href="index.php">Torna alla Home</a>
          </div>

          <div class="text-center">
            <a class="small text-decoration-none" href="forgot_password.php">Hai dimenticato la password?</a>
          </div>
        </form>

      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
