<?php
require_once __DIR__ . '/includes/config_loader.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/url.php';
require_once __DIR__ . '/includes/mail.php';

$sent = false;
$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!verify_csrf()) { $errors[] = 'Sessione scaduta, ricarica la pagina.'; }
  $email = strtolower(trim($_POST['email'] ?? ''));
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Inserisci un indirizzo email valido.'; }

  if (!$errors) {
    $pdo = get_pdo();
    $stmt = $pdo->prepare('SELECT id, email FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $u = $stmt->fetch();

    if ($u) {
      $token = bin2hex(random_bytes(32));
      $hash  = hash('sha256', $token);
      $expires = date('Y-m-d H:i:s', time() + 3600);
      $pdo->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at, created_at) VALUES (?,?,?,NOW())')
          ->execute([$u['id'], $hash, $expires]);
      notify_password_reset_request($u['email'], $token);
    }

    $sent = true;
  }
}

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-5">
      <div class="bg-white p-4 p-md-5 rounded-4 shadow-sm">

        <h1 class="h4 text-center mb-4">Recupera la tua password</h1>

        <?php if ($sent && !$errors): ?>
          <div class="alert alert-success text-center">
            Se l’indirizzo è registrato, riceverai un’email con il link per impostare una nuova password.
          </div>
          <div class="d-grid mt-3">
            <a class="btn btn-primary btn-lg" href="login.php">Torna al login</a>
          </div>

        <?php else: ?>

          <p class="text-center text-secondary mb-4 small">
            Inserisci l’indirizzo email associato al tuo account.  
            Riceverai un link per reimpostare la password.
          </p>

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
              <input type="email" class="form-control form-control-lg" name="email"
                     value="<?= htmlspecialchars($email) ?>" required autofocus>
              <div class="form-text">Inserisci l’email con cui ti sei registrato.</div>
            </div>

            <div class="d-grid gap-2">
              <button class="btn btn-primary btn-lg" type="submit">Invia link di reset</button>
              <a class="btn btn-outline-secondary btn-lg" href="login.php">Annulla</a>
            </div>
          </form>

        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
