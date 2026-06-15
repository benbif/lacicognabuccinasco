<?php
require_once __DIR__ . '/includes/config_loader.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/url.php';

$errors = [];
$first_name = $last_name = $email = $interno = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $errors[] = 'Sessione scaduta, ricarica la pagina.'; }

    $first_name = strtoupper(trim($_POST['first_name'] ?? ''));
    $last_name  = strtoupper(trim($_POST['last_name'] ?? ''));
    $email      = strtolower(trim($_POST['email'] ?? ''));
    $interno    = strtoupper(trim($_POST['interno'] ?? ''));
    $password   = $_POST['password'] ?? '';
    $secret     = trim($_POST['secret'] ?? '');

    if ($first_name === '' || $last_name === '' || $email === '' || $interno === '' || $password === '' || $secret === '') {
        $errors[] = 'Tutti i campi sono obbligatori.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email non valida.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'La password deve avere almeno 8 caratteri.';
    }

    if (!preg_match('/^[A-Z]{1}[0-9]{2}$/', $interno)) {
        $errors[] = 'Formato interno non valido. Usa il formato: lettera + due numeri (es. A01, B12).';
    }

    if (!hash_equals(SECRET_REG_CODE, $secret)) {
        $errors[] = 'Codice segreto errato.';
    }

    if (!$errors) {
        $pdo = get_pdo();

        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'Email già registrata.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $is_admin = 0;
            $is_verified = 0; // l’utente deve confermare via email

            $stmt = $pdo->prepare('
                INSERT INTO users
                  (first_name, last_name, email, interno, password_hash, is_admin, is_verified, created_at)
                VALUES
                  (?,?,?,?,?,?,?,NOW())
            ');
            $stmt->execute([$first_name, $last_name, $email, $interno, $hash, $is_admin, $is_verified]);

            // Genera token di verifica e invia email
            $token = bin2hex(random_bytes(16));
            $pdo->prepare('UPDATE users SET email_verification_token = ? WHERE email = ?')
                ->execute([$token, $email]);

            require_once __DIR__ . '/includes/mail.php';
            send_verification_email($email, $token);

            flash('info', 'Registrazione completata. Controlla la tua email per confermare l’account.');
            go('login.php');
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-6">
      <div class="bg-white p-4 p-md-5 rounded-4 shadow-sm">

        <h1 class="h4 text-center mb-4">Registrazione residenti</h1>
        <p class="text-center text-secondary mb-4 small">
          Compila il modulo per accedere ai servizi informativi del Condominio La Cicogna.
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

        <form method="post" action="" onsubmit="return validateForm();">
          <?= csrf_field() ?>

          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Nome</label>
              <input type="text" class="form-control form-control-lg text-uppercase"
                     name="first_name" value="<?= htmlspecialchars($first_name) ?>" required
                     oninput="this.value = this.value.toUpperCase();">
            </div>

            <div class="col-md-6">
              <label class="form-label">Cognome</label>
              <input type="text" class="form-control form-control-lg text-uppercase"
                     name="last_name" value="<?= htmlspecialchars($last_name) ?>" required
                     oninput="this.value = this.value.toUpperCase();">
            </div>

            <div class="col-md-6">
              <label class="form-label">Email</label>
              <input type="email" class="form-control form-control-lg"
                     name="email" value="<?= htmlspecialchars($email) ?>" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">Interno</label>
              <input type="text" class="form-control form-control-lg text-uppercase"
                     name="interno" value="<?= htmlspecialchars($interno) ?>"
                     required maxlength="3" placeholder="Es. A01"
                     pattern="[A-Z]{1}[0-9]{2}"
                     title="Inserisci una lettera seguita da due cifre (es. A01)"
                     oninput="this.value = this.value.toUpperCase();">
              
            </div>

            <div class="col-md-6">
              <label class="form-label">Password</label>
              <input type="password" class="form-control form-control-lg"
                     name="password" required minlength="8">
              <div class="form-text">Minimo 8 caratteri.</div>
            </div>

            <div class="col-md-6">
              <label class="form-label">Codice segreto</label>
              <input type="text" class="form-control form-control-lg"
                     name="secret" required>
              <div class="form-text">Codice ricevuto su WhatsApp.</div>
            </div>
          </div>

          <div class="d-grid gap-2 mt-4">
            <button class="btn btn-primary btn-lg" type="submit">Registrati</button>
            <a class="btn btn-outline-secondary btn-lg" href="index.php">Torna alla Home</a>
          </div>

          <div class="text-center mt-3">
            <a class="small text-decoration-none" href="login.php">Hai già un account? Accedi</a>
          </div>
        </form>

      </div>
    </div>
  </div>
</div>

<script>
function validateForm() {
  const interno = document.querySelector('input[name="interno"]').value.trim();
  const pattern = /^[A-Z]{1}[0-9]{2}$/;
  if (!pattern.test(interno)) {
    alert("Formato interno non valido. Usa il formato: A01, B12, ecc.");
    return false;
  }
  return true;
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
