<?php
require_once __DIR__ . '/includes/config_loader.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/csrf.php';
require_login();
include __DIR__ . '/includes/header.php';

$pdo = get_pdo();
$u = current_user();

/* --- News pubblicate --- */
$news = $pdo->query('
  SELECT id, title, body, created_at 
  FROM news 
  WHERE is_published = 1 
  ORDER BY created_at DESC 
  LIMIT 5
')->fetchAll(PDO::FETCH_ASSOC);

/* --- Prossimi eventi condominiali --- */
$stmt = $pdo->query('
  SELECT date, start_time, end_time, common_title
  FROM bookings
  WHERE is_common = 1
    AND status != "CANCELLED"
    AND date >= CURDATE()
  ORDER BY date ASC, start_time ASC
  LIMIT 3
');
$common_events = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* --- Le prossime mie prenotazioni private --- */
$stmt = $pdo->prepare('
  SELECT date, start_time, end_time, status
  FROM bookings
  WHERE user_id = ? 
    AND is_common = 0
    AND status != "CANCELLED"
    AND date >= CURDATE()
  ORDER BY date ASC, start_time ASC
  LIMIT 3
');
$stmt->execute([$u['id']]);
$my_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container py-5">

  <!-- HEADER DI BENVENUTO -->
  <div class="text-center mb-5">
    <h1 class="h3 mb-2 fw-bold text-primary">
      Benvenuto, <?= htmlspecialchars($u['first_name']) ?> 👋
    </h1>
    <p class="text-secondary mb-0">
      Gestisci facilmente comunicazioni, eventi e prenotazioni del Condominio <strong>La Cicogna</strong>.
    </p>
  </div>

  <div class="row g-4">

    <!-- COLONNA SINISTRA -->
    <div class="col-lg-7">

      <!-- NEWS -->
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 mb-0">📰 Ultime news del condominio</h2>
            <?php if ($news): ?>
              <a href="news.php" class="btn btn-sm btn-outline-primary rounded-pill">
                Vedi tutte
              </a>
            <?php endif; ?>
          </div>

          <?php if (!$news): ?>
            <div class="alert alert-light border text-center mb-0">
              Nessuna news pubblicata.
            </div>
          <?php else: foreach ($news as $n): ?>
            <div class="mb-4 pb-3 border-bottom">
              <h3 class="h6 mb-1 fw-semibold"><?= htmlspecialchars($n['title']) ?></h3>
              <p class="small text-secondary mb-2"><?= fmt_datetime($n['created_at']) ?></p>
              <p class="mb-0"><?= nl2br(htmlspecialchars($n['body'])) ?></p>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </div>

      <!-- EVENTI CONDOMINIALI -->
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 mb-0">🏠 Prossimi eventi condominiali</h2>
            <a href="bookings.php" class="btn btn-sm btn-outline-primary rounded-pill">
              Vedi calendario
            </a>
          </div>

          <?php if (!$common_events): ?>
            <div class="alert alert-light border text-center mb-0">
              Nessun evento condominiale in programma.
            </div>
          <?php else: foreach ($common_events as $e): ?>
            <div class="d-flex align-items-start justify-content-between bg-light rounded-4 p-3 mb-3 border-start border-success border-3 shadow-sm-sm">
              <div>
                <h3 class="h6 mb-1 text-success fw-semibold">
                  <?= htmlspecialchars($e['common_title'] ?: 'Evento condominiale') ?>
                </h3>
                <p class="small text-secondary mb-0">
                  📅 <?= fmt_date($e['date']) ?> &nbsp;·&nbsp; ⏰ <?= substr($e['start_time'], 0, 5) ?>–<?= substr($e['end_time'], 0, 5) ?>
                </p>
              </div>
              <span class="fs-4 text-success">🏠</span>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </div>
    </div>

    <!-- COLONNA DESTRA -->
    <div class="col-lg-5">

      <!-- PRENOTAZIONE RAPIDA -->
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
          <h2 class="h5 mb-2">📅 Prenota la sala condominiale</h2>
          <p class="small text-secondary mb-3">
            Richiedi una nuova prenotazione: l’amministratore approverà o rifiuterà la richiesta.
          </p>
          <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-primary" href="booking_new.php">
              <i class="bi bi-plus-circle me-1"></i> Nuova prenotazione
            </a>
            <a class="btn btn-outline-secondary" href="bookings.php">
              <i class="bi bi-list-check me-1"></i> Le mie prenotazioni
            </a>
          </div>
        </div>
      </div>

      <!-- LE MIE PROSSIME PRENOTAZIONI -->
      <div class="card border-0 shadow-sm">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 mb-0">📘 Le mie prossime prenotazioni</h2>
            <a href="bookings.php" class="btn btn-sm btn-outline-primary rounded-pill">Vedi tutte</a>
          </div>

          <?php if (!$my_bookings): ?>
            <p class="text-secondary mb-0">Nessuna prenotazione in programma.</p>
          <?php else: ?>
            <ul class="list-group list-group-flush">
              <?php foreach ($my_bookings as $b): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                  <div>
                    <strong><?= fmt_date($b['date']) ?></strong><br>
                    <small class="text-secondary">⏰ <?= substr($b['start_time'],0,5) ?>–<?= substr($b['end_time'],0,5) ?></small>
                  </div>
                  <span class="badge rounded-pill 
                    <?= $b['status']==='APPROVED' ? 'bg-success' : 
                        ($b['status']==='PENDING' ? 'bg-warning text-dark' : 'bg-secondary') ?>">
                    <?= htmlspecialchars($b['status']) ?>
                  </span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<style>
  .card { border-radius: 1rem; transition: all .2s ease; }
  .card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
  .list-group-item { border: none; border-bottom: 1px solid #f1f1f1; }
  .list-group-item:last-child { border-bottom: none; }
  .border-success-subtle { border-left: 4px solid #198754 !important; }
  .shadow-sm-sm { box-shadow: 0 2px 4px rgba(0,0,0,0.05); }

  /* MOBILE */
  @media (max-width: 768px) {
    h1.h3 { font-size: 1.35rem; }
    h2.h5 { font-size: 1.1rem; }
    .card-body { padding: 1rem; }
    .list-group-item { font-size: .9rem; }
  }
</style>

<?php include __DIR__ . '/includes/footer.php'; ?>
