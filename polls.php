<?php
require_once __DIR__ . '/includes/config_loader.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/format.php';

require_login();

$pdo = get_pdo();
$me = current_user();

$polls = $pdo->query("
  SELECT p.*,
         (SELECT choice FROM poll_votes v WHERE v.poll_id = p.id AND v.user_id = {$me['id']} LIMIT 1) AS my_choice
  FROM polls p
  ORDER BY (p.is_open=1) DESC, p.closes_at ASC, p.created_at DESC
")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-md-10 col-lg-8">

      <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h1 class="h4 mb-0">Sondaggi condominiali</h1>
        <?php if (is_admin()): ?>
          <a class="btn btn-primary" href="admin/poll_new.php">
            <i class="bi bi-plus-circle me-1"></i> Nuovo sondaggio
          </a>
        <?php endif; ?>
      </div>

      <?php if (!$polls): ?>
        <div class="alert alert-light border text-center">
          Nessun sondaggio presente al momento.
        </div>
      <?php else: foreach ($polls as $p): ?>
        <?php
          $open = (int)$p['is_open'] === 1 && strtotime($p['closes_at']) > time();
          $statusBadge = $open
            ? '<span class="badge bg-success">Aperto</span>'
            : '<span class="badge bg-secondary">Chiuso</span>';
          $pid = (int)$p['id'];
        ?>

        <div class="card shadow-sm mb-4">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
              <div>
                <h2 class="h6 mb-1"><?= htmlspecialchars($p['title']) ?> <?= $statusBadge ?></h2>
                <div class="small text-secondary">
                  Scadenza: <?= fmt_datetime($p['closes_at']) ?>
                </div>
              </div>
            </div>

            <?php if (!empty($p['description'])): ?>
              <p class="mt-3 mb-3"><?= nl2br(htmlspecialchars($p['description'])) ?></p>
            <?php endif; ?>

            <div class="row g-4 align-items-center">
              <div class="col-12 col-lg-6">
                <form method="post" action="<?= BASE_URL ?>actions/poll_vote.php" class="border rounded-3 p-3 bg-light">
                  <?= csrf_field() ?>
                  <input type="hidden" name="poll_id" value="<?= $pid ?>">
                  <fieldset <?= $open ? '' : 'disabled' ?>>
                    <div class="form-check mb-2">
                      <input class="form-check-input" type="radio" name="choice" id="yes-<?= $pid ?>" value="YES" <?= $p['my_choice']==='YES'?'checked':'' ?>>
                      <label class="form-check-label" for="yes-<?= $pid ?>">Confermo / Aderisco</label>
                    </div>
                    <div class="form-check mb-2">
                      <input class="form-check-input" type="radio" name="choice" id="no-<?= $pid ?>" value="NO" <?= $p['my_choice']==='NO'?'checked':'' ?>>
                      <label class="form-check-label" for="no-<?= $pid ?>">Contrario / Non aderisco</label>
                    </div>
                    <div class="form-check mb-3">
                      <input class="form-check-input" type="radio" name="choice" id="abs-<?= $pid ?>" value="ABSTAIN" <?= $p['my_choice']==='ABSTAIN'?'checked':'' ?>>
                      <label class="form-check-label" for="abs-<?= $pid ?>">Mi astengo</label>
                    </div>

                    <?php if ($open): ?>
                      <button class="btn btn-primary btn-sm">
                        <i class="bi bi-send me-1"></i> Invia / aggiorna voto
                      </button>
                    <?php else: ?>
                      <div class="text-secondary small">Sondaggio chiuso: non è più possibile votare.</div>
                    <?php endif; ?>
                  </fieldset>
                </form>
              </div>

              <div class="col-12 col-lg-6">
                <canvas class="poll-chart" data-poll-id="<?= $pid ?>" height="180"></canvas>
              </div>
            </div>
          </div>
        </div>

      <?php endforeach; endif; ?>

    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const canvases = document.querySelectorAll('.poll-chart');
  for (const c of canvases) {
    const pollId = c.dataset.pollId;
    const ctx = c.getContext('2d');
    const chart = new Chart(ctx, {
      type: 'bar',
      data: {
        labels: ['Aderisco', 'Non aderisco', 'Mi astengo'],
        datasets: [{
          label: 'Voti',
          data: [0,0,0],
          backgroundColor: ['#198754', '#dc3545', '#6c757d']
        }]
      },
      options: {
        responsive: true,
        animation: false,
        scales: { y: { beginAtZero: true, precision: 0 } },
        plugins: { legend: { display: false } }
      }
    });

    const load = async () => {
      try {
        const res = await fetch('<?= BASE_URL ?>actions/poll_results.php?poll_id=' + encodeURIComponent(pollId));
        const j = await res.json();
        chart.data.datasets[0].data = [j.YES||0, j.NO||0, j.ABSTAIN||0];
        chart.update();
      } catch(e){}
    };
    load();
    setInterval(load, 15000);
  }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
