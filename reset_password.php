<?php
require_once __DIR__ . '/includes/config_loader.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/url.php';

$token = $_GET['token'] ?? '';
$errors = [];
$ok = false;

// Funzione: valida token e restituisce il record
function find_valid_reset(PDO $pdo, string $token) {
  if ($token === '') return null;
  $hash = hash('sha256', $token);
  $stmt = $pdo->prepare('SELECT pr.id, pr.user_id, pr.expires_at, pr.used_at, u.email
                         FROM password_resets pr
                         JOIN users u ON u.id = pr.user_id
                         WHERE pr.token_hash = ? LIMIT 1');
  $stmt->execute([$hash]);
  $row = $stmt->fetch();
  if (!$row) return null;
  if ($row['used_at'] !== null) return null;
  if (strtotime($row['expires_at']) < time()) return null;
  return $row;
}

$pdo = get_pdo();
$pr = find_valid_reset($pdo, $token);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!verify_csrf()) { $errors[] = 'Sessione scaduta, ricarica la pagina.'; }
  $token = $_POST['token'] ?? '';
  $pr = find_valid_reset($pdo, $token);
  $pass1 = $_POST['password'] ?? '';
  $pass2 = $_POST['password2'] ?? '';

  if (!$pr) { $errors[] = 'Link non valido o scaduto.'; }
  if (strlen($pass1) < 8) { $errors[] = 'La nuova password deve contenere almeno 8 caratteri.'; }
  if ($pass1 !== $pass2) { $errors[] = 'Le password non coincidono.'; }

  if (!$errors) {
    $hash = password_hash($pass1, PASSWORD_DEFAULT);
    $pdo->beginTransaction();
    try {
      $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $pr['user_id']]);
      $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?')->execute([$pr['id']]);
      $pdo->commit();
      $ok = true;
    } catch (Throwable $e) {
      $pdo->rollBack();
      $errors[] = 'Errore durante il salvataggio. Riprova.';
    }
  }
}

include __DIR__ . '/includes/header.php';
?>
<div class="container py-4">
  <h1 class="h4 mb-3">Imposta nuova password</h1>

  <?php if ($ok): ?>
    <div class="alert alert-success">Password aggiornata correttamente. Puoi accedere con le nuove credenziali.</div>
    <a class="btn btn-primary" href="login.php">Vai al login</a>
  <?php elseif (!$pr && $_SERVER['REQUEST_METHOD'] !== 'POST'): ?>
    <div class="alert alert-warning">Link non valido o scaduto. Richiedi un nuovo link.</div>
    <a class="btn btn-primary" href="forgot_password.php">Nuova richiesta</a>
  <?php else: ?>
    <?php if ($errors): ?>
      <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" class="row g-3" action="">
      <?= csrf_field() ?>
      <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
      <div class="col-md-6">
        <label class="form-label">Nuova password</label>
        <input type="password" class="form-control" name="password" required>
        <div class="form-text">Minimo 8 caratteri.</div>
      </div>
      <div class="col-md-6">
        <label class="form-label">Conferma password</label>
        <input type="password" class="form-control" name="password2" required>
      </div>
      <div class="col-12 d-flex gap-2">
        <button class="btn btn-primary" type="submit">Salva nuova password</button>
        <a class="btn btn-outline-secondary" href="login.php">Annulla</a>
      </div>
    </form>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
