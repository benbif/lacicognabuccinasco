<?php 
require_once __DIR__ . '/config_loader.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/flash.php';
require_once __DIR__ . '/format.php';
require_once __DIR__ . '/housekeeping.php';
require_once __DIR__ . '/db.php';
housekeeping_daily();

$pdo = get_pdo();
$u = is_logged_in() ? current_user() : null;
$unread_count = 0;
$latest_notifs = [];

if ($u) {
  $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
  $stmt->execute([$u['id']]);
  $unread_count = (int)$stmt->fetchColumn();

  $stmt = $pdo->prepare('SELECT id, title, message, link, created_at 
                         FROM notifications 
                         WHERE user_id = ? 
                         ORDER BY created_at DESC 
                         LIMIT 5');
  $stmt->execute([$u['id']]);
  $latest_notifs = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!doctype html>
<html lang="it">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars(SITE_NAME) ?></title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Styles -->
    <link href="<?= BASE_URL ?>assets/css/styles.css" rel="stylesheet">
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png">

    <style>
      /* --- Dropdown Notifiche Responsive --- */
      .notif-dropdown {
        width: 420px;
        max-width: 95vw;
        border-radius: 1rem;
        border: 1px solid #e5e7eb;
        box-shadow: 0 4px 16px rgba(0,0,0,0.08);
        overflow-y: auto;
        max-height: 70vh;
        animation: fadeInSlide 0.25s ease;
      }

      .notif-dropdown .dropdown-item {
        white-space: normal;
        line-height: 1.3;
        transition: background 0.2s ease;
        border-radius: 0.5rem;
        margin: 2px 6px;
      }

      .notif-dropdown .dropdown-item:hover {
        background-color: #f8f9fa;
      }

      @media (max-width: 768px) {
        .notif-dropdown {
          right: 0;
          left: 5%;
          width: 90%;
          max-width: none;
          box-shadow: 0 6px 24px rgba(0,0,0,0.12);
        }
      }

      @keyframes fadeInSlide {
        from { opacity: 0; transform: translateY(-8px); }
        to { opacity: 1; transform: translateY(0); }
      }
    </style>
  </head>

  <body>
    <nav class="navbar navbar-expand-lg bg-body-tertiary border-bottom">
      <div class="container">
        <!-- Brand -->
        <a class="navbar-brand fw-semibold text-primary d-flex align-items-center gap-2" href="<?= BASE_URL ?>">
          <img src="<?= BASE_URL ?>assets/img/favicon.png" alt="Logo La Cicogna" width="28" height="28" class="rounded-circle">
          <span>La Cicogna</span>
        </a>

        <!-- Toggle -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain"
                aria-controls="navMain" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navMain">
          <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>">Home</a></li>

            <?php if (is_logged_in()): ?>

              <!-- AREA UTENTE -->
              <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" id="navUser">Area utente</a>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navUser">

                  <li><a class="dropdown-item" href="<?= BASE_URL ?>dashboard.php">
                    <i class="bi bi-speedometer2 me-1"></i> Dashboard
                  </a></li>

                  <li><hr class="dropdown-divider"></li>

                  <li class="dropdown-header text-uppercase small fw-semibold text-secondary">Comunicazioni</li>
                  <li><a class="dropdown-item" href="<?= BASE_URL ?>news.php">
                    <i class="bi bi-megaphone me-1"></i> News condominiali
                  </a></li>
                  <li><a class="dropdown-item" href="<?= BASE_URL ?>events.php">
                    <i class="bi bi-calendar-event me-1"></i> Eventi comuni
                  </a></li>
                  <li><a class="dropdown-item" href="<?= BASE_URL ?>polls.php">
                    <i class="bi bi-chat-left-dots me-1"></i> Proposte comuni
                  </a></li>

                  <li><hr class="dropdown-divider"></li>

                  <li class="dropdown-header text-uppercase small fw-semibold text-secondary">Sala Comune</li>
                  <li><a class="dropdown-item" href="<?= BASE_URL ?>bookings.php">
                    <i class="bi bi-calendar-check me-1"></i> Le mie prenotazioni
                  </a></li>
                  <li><a class="dropdown-item" href="<?= BASE_URL ?>presences.php">
                    <i class="bi bi-people me-1"></i> Presenze in sala
                  </a></li>

                  <li><hr class="dropdown-divider"></li>

                  <li class="dropdown-header text-uppercase small fw-semibold text-secondary">Documenti Vari</li>
                  <li><a class="dropdown-item" href="<?= BASE_URL ?>rules.php">
                    <i class="bi bi-file-earmark-text me-1"></i> Regole e documenti
                  </a></li>

                  <li><hr class="dropdown-divider"></li>
                  
                  <li><a class="dropdown-item" href="<?= BASE_URL ?>help.php">
                    <i class="bi bi-info-circle me-1"></i> Breve guida
                  </a></li>
                  <!-- PASSWORD e LOGOUT -->
                  <li><a class="dropdown-item" href="<?= BASE_URL ?>change_password.php">
                    <i class="bi bi-key me-1"></i> Modifica password
                  </a></li>
                  <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>logout.php">
                    <i class="bi bi-box-arrow-right me-1"></i> Logout
                  </a></li>
                </ul>
              </li>

              <!-- AMMINISTRAZIONE (solo admin) -->
              <?php if (is_admin()): ?>
              <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" id="navAdmin">Amministrazione</a>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navAdmin">
                  <li class="dropdown-header text-uppercase small fw-semibold text-secondary">Comunicazioni</li>
                  <li><a class="dropdown-item" href="<?= BASE_URL ?>admin/news.php">
                    <i class="bi bi-megaphone me-1"></i> News condominiali
                  </a></li>
                  <li><a class="dropdown-item" href="<?= BASE_URL ?>admin/events.php">
                    <i class="bi bi-calendar-event me-1"></i> Eventi condominiali
                  </a></li>
                  <li><a class="dropdown-item" href="<?= BASE_URL ?>admin/polls.php">
                    <i class="bi bi-bar-chart-line me-1"></i> Sondaggi condominiali
                  </a></li>

                  <li><hr class="dropdown-divider"></li>

                  <li class="dropdown-header text-uppercase small fw-semibold text-secondary">Gestione documenti</li>
                  <li><a class="dropdown-item" href="<?= BASE_URL ?>admin/rules.php">
                    <i class="bi bi-file-earmark-text me-1"></i> Regole e documenti (PDF)
                  </a></li>

                  <li><hr class="dropdown-divider"></li>

                  <li class="dropdown-header text-uppercase small fw-semibold text-secondary">Sala Comune</li>
                  <li><a class="dropdown-item" href="<?= BASE_URL ?>admin/bookings.php">
                    <i class="bi bi-calendar-check me-1"></i> Prenotazioni sala
                  </a></li>
                  <li><a class="dropdown-item" href="<?= BASE_URL ?>admin/presences.php">
                    <i class="bi bi-people me-1"></i> Presenze sala
                  </a></li>

                  <li><hr class="dropdown-divider"></li>

                  <li class="dropdown-header text-uppercase small fw-semibold text-secondary">Utenti</li>
                  <li><a class="dropdown-item" href="<?= BASE_URL ?>admin/users.php">
                    <i class="bi bi-person-lines-fill me-1"></i> Utenti registrati
                  </a></li>
                </ul>
              </li>
              <?php endif; ?>

              <!-- 🔔 NOTIFICHE -->
              <li class="nav-item dropdown ms-lg-2">
                <a class="nav-link position-relative" href="#" id="notifDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false" title="Notifiche">
                  <i class="bi bi-bell fs-5"></i>
                  <?php if ($unread_count > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                      <?= $unread_count ?><span class="visually-hidden">nuove notifiche</span>
                    </span>
                  <?php endif; ?>
                </a>

                <!-- Nuovo stile dropdown notifiche -->
                <ul class="dropdown-menu dropdown-menu-end notif-dropdown p-2" aria-labelledby="notifDropdown">
                  <li class="dropdown-header fw-semibold text-secondary small px-3">
                    🔔 Notifiche recenti
                  </li>
                  <?php if (!$latest_notifs): ?>
                    <li><div class="dropdown-item text-secondary small">Nessuna nuova notifica</div></li>
                  <?php else: ?>
                    <?php foreach ($latest_notifs as $n): ?>
                      <li>
                        <a class="dropdown-item small py-2 rounded-3"
                           href="<?= htmlspecialchars($n['link'] ?: '#') ?>"
                           data-notif-id="<?= (int)$n['id'] ?>">
                          <div class="fw-semibold text-dark"><?= htmlspecialchars($n['title']) ?></div>
                          <div class="text-secondary small"><?= htmlspecialchars($n['message']) ?></div>
                          <div class="text-muted small"><?= fmt_datetime($n['created_at']) ?></div>
                        </a>
                      </li>
                    <?php endforeach; ?>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                      <a class="dropdown-item text-center small text-primary fw-semibold" href="<?= BASE_URL ?>notifications.php">
                        <i class="bi bi-inbox me-1"></i> Vedi tutte
                      </a>
                    </li>
                  <?php endif; ?>
                </ul>
              </li>

            <?php else: ?>
              <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>login.php">Accedi</a></li>
              <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>register.php">Registrati</a></li>
            <?php endif; ?>
          </ul>
        </div>
      </div>
    </nav>

    <main>
      <div class="container py-3">
        <?php foreach (get_flashes() as $f): ?>
          <div class="alert alert-<?= htmlspecialchars($f['type']) ?>">
            <?= htmlspecialchars($f['message']) ?>
          </div>
        <?php endforeach; ?>
