<?php include __DIR__ . '/includes/header.php'; ?>
<?php $logged = is_logged_in(); $me = $logged ? current_user() : null; ?>

<!-- Banner immagine grande -->
<section class="hero-banner position-relative">
  <div class="ratio ratio-16x9 ratio-lg-21x9">
    <img
      src="<?= BASE_URL ?>assets/img/condominio-hero.jpg"
      class="w-100 object-fit-cover"
      alt="Condominio La Cicogna — rendering prospettico"
      loading="lazy">
  </div>

  <!-- Overlay scuro leggero per contrasto -->
  <div class="position-absolute top-0 start-0 w-100 h-100 bg-dark bg-opacity-25"></div>

  <!-- Testo sovrapposto al banner -->
  <div class="position-absolute top-50 start-50 translate-middle text-center text-white px-3">
    <h1 class="display-5 fw-bold mb-2">Condominio La Cicogna</h1>
    <p class="lead mb-0 d-none d-md-block">
      Spazio informativo riservato ai residenti del Condominio La Cicogna, pensato per agevolare la comunicazione e la gestione delle attività comuni.
    </p>
  </div>
</section>

<!-- CTA: cambia in base alla sessione -->
<section class="pb-5 pt-4">
  <div class="container">
    <div class="p-4 p-lg-5 bg-white border rounded-4 shadow-sm">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
          <?php if ($logged): ?>
            <h2 class="h4 mb-1">Benvenuto, <?= htmlspecialchars($me['first_name'] ?? '') ?>!</h2>
            <p class="mb-0 text-secondary">
              Accedi alla tua area personale per consultare news, eventi e prenotazioni.
            </p>
          <?php else: ?>
            <h2 class="h4 mb-1">Area riservata ai residenti</h2>
            <p class="mb-0 text-secondary">
              Effettua l’accesso o registrati per entrare nella tua area personale.
            </p>
          <?php endif; ?>
        </div>

        <div class="d-flex gap-2">
          <?php if ($logged): ?>
            <a class="btn btn-primary btn-lg" href="dashboard.php">Vai alla Dashboard</a>
          <?php else: ?>
            <a class="btn btn-primary btn-lg" href="login.php">Login</a>
            <a class="btn btn-outline-primary btn-lg" href="register.php">Registrati</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
