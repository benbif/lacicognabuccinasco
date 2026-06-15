<?php 
require_once __DIR__ . '/includes/config_loader.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/format.php';
require_once __DIR__ . '/includes/csrf.php';
require_login();

$pdo = get_pdo();
$me  = current_user();

/* Elenco: mie + condominiali */
$stmt = $pdo->prepare('
  SELECT 
    b.id,
    b.date,
    b.start_time,
    b.end_time,
    b.status,
    b.notes,
    b.created_at,
    b.is_common,
    b.common_title
  FROM bookings b
  WHERE b.user_id = ? OR b.is_common = 1
  ORDER BY b.date DESC, b.start_time DESC
');
$stmt->execute([$me['id']]);
$mine = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* Trova la prossima prenotazione futura */
$nextBooking = null;
$now = new DateTime();
foreach ($mine as $b) {
  $start = new DateTime($b['date'] . ' ' . $b['start_time']);
  if ($start > $now && $b['status'] !== 'CANCELLED') {
    $nextBooking = $b;
    break;
  }
}

include __DIR__ . '/includes/header.php';
?>
<div class="container py-5">

  <!-- PROSSIMA PRENOTAZIONE (solo mobile) -->
  <?php if ($nextBooking): ?>
  <div class="card bg-light border-0 shadow-sm mb-3 d-md-none">
    <div class="card-body">
      <div class="fw-semibold text-primary mb-1">📅 Prossima prenotazione</div>
      <div><?= fmt_date($nextBooking['date']) ?> · <?= fmt_time($nextBooking['start_time']) ?>–<?= fmt_time($nextBooking['end_time']) ?></div>
      <div class="small text-secondary">
        <?= ((int)$nextBooking['is_common'] === 1) ? 'Evento condominiale' : 'Prenotazione privata' ?>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h1 class="h4 mb-0">Le mie prenotazioni</h1>
    <a class="btn btn-primary btn-lg" href="<?= BASE_URL ?>booking_new.php">
      <i class="bi bi-calendar-plus me-1"></i> Nuova prenotazione
    </a>
  </div>

  <!-- CALENDARIO -->
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
        <div class="fw-semibold">Calendario disponibilità sala condominiale</div>
        <div class="d-flex align-items-center gap-3 small flex-wrap">
          <div class="form-check form-switch ios-switch m-0">
            <input class="form-check-input" type="checkbox" role="switch" id="mineOnly">
            <label class="form-check-label fw-semibold" for="mineOnly">Solo le mie</label>
          </div>
          <span id="legend-toggle" class="d-md-none"><i class="bi bi-info-circle"></i> Legenda</span>
          <span class="chip chip-common">Evento condominiale</span>
          <span class="chip chip-approv">Occupata</span>
          <span class="chip chip-free">Libera</span>
        </div>
      </div>

      <div id="calendar" class="fc-elevated"></div>
      <div class="small text-secondary mt-2">I giorni evidenziati indicano prenotazioni confermate.</div>
    </div>
  </div>

  <!-- ELENCO PRENOTAZIONI -->
  <div class="card border-0 shadow-sm">
    <div class="card-body">
      <h2 class="h6 mb-3">Storico prenotazioni</h2>
      <p class="small text-muted mb-4">Puoi annullare una prenotazione privata fino a 1 ora prima dell’orario di inizio.</p>

      <?php if (!$mine): ?>
        <div class="alert alert-light border text-center">Non hai ancora prenotazioni.</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-striped align-middle">
            <thead class="table-light">
              <tr>
                <th>Data</th>
                <th>Orario</th>
                <th>Tipo</th>
                <th>Titolo</th>
                <th>Stato</th>
                <th class="d-none d-md-table-cell">Note</th>
                <th class="d-none d-md-table-cell">Creata</th>
                <th class="text-end">Azione</th>
              </tr>
            </thead>
            <tbody>
              <?php
              foreach ($mine as $r):
                $startDT    = new DateTime($r['date'].' '.$r['start_time']);
                $isPast     = ($startDT <= $now);
                $isCanceled = ($r['status'] === 'CANCELLED');
                $isCommon   = ((int)$r['is_common'] === 1);

                if ($isCommon) {
                  $canCancel = is_admin();
                } else {
                  $canCancel = (!$isCanceled && (($startDT->getTimestamp() - $now->getTimestamp()) > 3600));
                }

                $rowClass = $isCanceled ? 'opacity-50 table-secondary' : ($isPast ? 'opacity-75' : '');
                $commonTitle = trim($r['common_title'] ?? '');
              ?>
              <tr class="<?= $rowClass ?>">
                <td data-label="Data"><?= fmt_date($r['date']) ?></td>
                <td data-label="Orario"><?= fmt_time($r['start_time']) ?>–<?= fmt_time($r['end_time']) ?></td>
                <td data-label="Tipo"><?= $isCommon ? 'Condominiale' : 'Privata' ?></td>
                <td data-label="Titolo"><?= $isCommon ? ($commonTitle ?: 'Evento condominiale') : '—' ?></td>
                <td data-label="Stato">
                  <?php if ($r['status'] === 'APPROVED'): ?>
                    <span class="badge bg-success text-white">Approvata</span>
                  <?php elseif ($r['status'] === 'CANCELLED'): ?>
                    <span class="badge bg-danger text-white">Annullata</span>
                  <?php else: ?>
                    <span class="badge bg-secondary-subtle text-dark"><?= htmlspecialchars($r['status']) ?></span>
                  <?php endif; ?>
                </td>
                <td data-label="Note" class="d-none d-md-table-cell"><?= htmlspecialchars($r['notes'] ?? '') ?></td>
                <td data-label="Creata" class="d-none d-md-table-cell text-nowrap"><?= fmt_datetime($r['created_at']) ?></td>
                <td data-label="Azione" class="text-end">
                  <?php if ($canCancel): ?>
                    <form method="post" action="<?= BASE_URL ?>actions/booking_cancel.php" onsubmit="return confirm('Confermi l’annullamento?');" class="d-inline">
                      <?= csrf_field() ?>
                      <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                      <button class="btn btn-sm btn-outline-danger">
                        <i class="bi bi-x-circle me-1"></i> Annulla
                      </button>
                    </form>
                  <?php else: ?>
                    <span class="text-secondary small">—</span>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- FullCalendar -->
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>

<style>
  .chip{display:inline-flex;align-items:center;gap:.4rem;padding:.25rem .5rem;border-radius:999px;font-weight:600;border:1px solid transparent}
  .chip-common{background:#ebfbee;border-color:#c3e6cb;color:#2b8a3e}
  .chip-approv{background:#e7f5ff;border-color:#a5d8ff;color:#0d6efd}
  .chip-free{background:#f8f9fa;border-color:#e9ecef;color:#6c757d}

  /* Switch stile iOS */
  .ios-switch .form-check-input{
    width:3rem;height:1.6rem;cursor:pointer;background:#dee2e6;border:none;
    box-shadow:inset 0 0 0 1px rgba(0,0,0,.08);
  }
  .ios-switch .form-check-input:checked{ background:#0d6efd }
  .ios-switch .form-check-input:checked::before{ transform:translateX(1.4rem) }
  .ios-switch .form-check-input::before{
    content:'';display:block;width:1.2rem;height:1.2rem;background:#fff;
    border-radius:50%;box-shadow:0 2px 4px rgba(0,0,0,.25);
    transform:translateX(.2rem);transition:transform .2s ease;
  }

  /* MOBILE VIEW (card style) */
  @media (max-width: 768px) {
    table.table thead { display: none; }
    table.table tbody tr {
      display: block;
      background: #fff;
      border: 1px solid #dee2e6;
      border-radius: .75rem;
      margin-bottom: .75rem;
      box-shadow: 0 1px 4px rgba(0,0,0,0.05);
      padding: .75rem 1rem;
    }
    table.table tbody tr td {
      display: flex;
      justify-content: space-between;
      align-items: center;
      border: none !important;
      padding: .25rem 0;
    }
    table.table tbody tr td::before {
      content: attr(data-label);
      font-weight: 600;
      color: #495057;
    }
    td.text-end { justify-content: flex-end; }
    .chip-common, .chip-approv, .chip-free { display: none; }
    #legend-toggle { display: inline-flex; align-items: center; gap: .25rem; font-size: .85rem; color: #0d6efd; cursor: pointer; }
  }

  /* FullCalendar */
  #calendar .fc-toolbar .fc-button{border-radius:999px;padding:.35rem .6rem}
  #calendar .fc-toolbar-title{font-size:1.1rem}
  #calendar .fc-daygrid-day:hover{background:#f8f9fa}
  #calendar .fc-daygrid-day.fc-day-today{
    box-shadow:inset 0 0 0 2px #0d6efd;border-radius:.5rem;background:#f0f7ff;
  }
  .fc .fc-bg-event{opacity:.45;border-radius:.6rem}
  .fc-pill{
    display:block;padding:.35rem .5rem;border-radius:.6rem;background:#e7f5ff;
    border:1px solid #a5d8ff;color:#0d6efd;
  }
  .fc-pill.common{background:#ebfbee;border:1px solid #c3e6cb;color:#2b8a3e}
  .fc-pill .fc-time{display:block;font-weight:700;margin-bottom:.1rem}
  .fc-pill .fc-name{display:block;font-size:.85rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const calendarEl  = document.getElementById('calendar');
  const mineSwitch  = document.getElementById('mineOnly');

  function feedUrl(info){
    const params = new URLSearchParams({ start: info.startStr, end: info.endStr });
    if (mineSwitch.checked) params.append('mine','1');
    return '<?= BASE_URL ?>actions/bookings_feed.php?' + params.toString();
  }

  const calendar = new FullCalendar.Calendar(calendarEl, {
    locale: 'it',
    height: 'auto',
    fixedWeekCount: false,
    initialView: window.innerWidth < 768 ? 'listMonth' : 'dayGridMonth',
    firstDay: 1,
    headerToolbar: { left: 'prev,next', center: 'title', right: '' },
    dayMaxEvents: 3,
    windowResize: function(view) {
      calendar.changeView(window.innerWidth < 768 ? 'listMonth' : 'dayGridMonth');
    },
    events: (info, success, failure) => {
      fetch(feedUrl(info))
        .then(r => r.ok ? r.json() : Promise.reject(r.statusText))
        .then(data => success(data))
        .catch(err => failure(err));
    },
    eventContent: function(arg){
      if (arg.event.id && String(arg.event.id).startsWith('lbl-')) {
        const p = arg.event.extendedProps || {};
        const hh = t => (t ? t.slice(0,5) : '');
        const ore = (p.from && p.to) ? `${hh(p.from)}–${hh(p.to)}` : '';
        const isCommon = Number(p.is_common) === 1;

        let title = '';
        if (isCommon) title = p.evt_title?.trim() || 'Evento condominiale';
        else title = (p.last_name || '') + ' (Int. ' + (p.interno || '') + ')';

        const cls = isCommon ? 'fc-pill common' : 'fc-pill';
        const html = `<div class="${cls}" title="${title}${ore ? ' • ' + ore : ''}">
                        <span class="fc-time">${ore}</span>
                        <span class="fc-name">${title}</span>
                      </div>`;
        return { html };
      }
      return true;
    }
  });

  calendar.render();
  mineSwitch.addEventListener('change', () => calendar.refetchEvents());

  // Modal legenda mobile
  const legendBtn = document.getElementById('legend-toggle');
  if (legendBtn) {
    legendBtn.addEventListener('click', () => {
      alert('Legenda:\n🟢 Evento condominiale\n🔵 Occupata\n⚪ Libera');
    });
  }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
