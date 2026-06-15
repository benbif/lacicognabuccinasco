<?php
require_once __DIR__ . '/includes/config_loader.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/url.php';
require_once __DIR__ . '/includes/format.php';

require_login();
$u = current_user();

include __DIR__ . '/includes/header.php';
?>
<style>
  .legend {
    display: inline-flex;
    align-items: center;
    gap: .35rem;
    font-size: .875rem;
    color: #6c757d;
  }
  .legend .box {
    width: 12px;
    height: 12px;
    border-radius: 3px;
    background: #dc3545;
  }
  /* Flatpickr - giorni occupati */
  .flatpickr-calendar .flatpickr-day.occupied,
  .flatpickr-calendar .flatpickr-day.occupied:hover {
    background: #dc3545 !important;
    border-color: #dc3545 !important;
    color: #fff !important;
    cursor: not-allowed;
    opacity: 1;
  }
  .flatpickr-calendar .flatpickr-day.occupied.flatpickr-disabled,
  .flatpickr-calendar .flatpickr-day.occupied.flatpickr-disabled:hover {
    color: #fff !important;
  }
</style>

<div class="container py-5" style="max-width: 720px;">
  <div class="bg-white rounded-4 shadow-sm p-4 p-md-5">

    <h1 class="h4 mb-3">
      Nuova prenotazione sala
      <small class="text-secondary fw-normal d-block fs-6">
        <?= htmlspecialchars($u['last_name']) ?> — Int. <?= htmlspecialchars($u['interno']) ?>
      </small>
    </h1>

    <p class="small text-secondary mb-4">
      Seleziona una <strong>data</strong> e un <strong>orario</strong> per la tua prenotazione.  
      Le date contrassegnate come <span class="legend"><span class="box"></span> Occupate</span> non sono selezionabili.
    </p>

    <?php foreach (get_flashes() as $f): ?>
      <div class="alert alert-<?= htmlspecialchars($f['type']) ?>"><?= htmlspecialchars($f['message']) ?></div>
    <?php endforeach; ?>

    <form method="post" action="<?= BASE_URL ?>actions/booking_create.php" class="row g-3">
      <?= csrf_field() ?>

      <!-- DATA -->
      <div class="col-sm-6">
        <label class="form-label">Data</label>
        <input type="text" class="form-control form-control-lg" name="date" id="date" placeholder="gg/mm/aaaa" required autocomplete="off" inputmode="numeric">
      </div>

      <!-- ORA INIZIO / FINE -->
      <div class="col-sm-3">
        <label class="form-label">Ora inizio</label>
        <select class="form-select form-select-lg" name="start_hour" id="start_hour" required>
          <?php for ($h = 8; $h <= 23; $h++): $lbl = str_pad((string)$h, 2, '0', STR_PAD_LEFT) . ":00"; ?>
            <option value="<?= $h ?>" <?= $h === 9 ? 'selected' : '' ?>><?= $lbl ?></option>
          <?php endfor; ?>
        </select>
      </div>

      <div class="col-sm-3">
        <label class="form-label">Ora fine</label>
        <select class="form-select form-select-lg" name="end_hour" id="end_hour" required>
          <?php
            // ora finale fino a mezzanotte (00:00)
            for ($h = 9; $h <= 24; $h++):
              $lbl = ($h === 24) ? "00:00" : str_pad((string)$h, 2, '0', STR_PAD_LEFT) . ":00";
          ?>
            <option value="<?= $h ?>"><?= $lbl ?></option>
          <?php endfor; ?>
        </select>
        <div class="form-text">La fine deve essere successiva all’inizio.</div>
      </div>

      <?php if (is_admin()): ?>
        <div class="col-12">
          <label class="form-label">Tipo prenotazione (solo amministratore)</label>
          <select class="form-select form-select-lg" name="is_common" id="is_common">
            <option value="0" selected>Prenotazione personale (Consigliere)</option>
            <option value="1">Evento condominiale</option>
          </select>
        </div>

        <div class="col-12 d-none" id="wrap_common_title">
          <label class="form-label">Titolo evento condominiale</label>
          <input type="text" class="form-control form-control-lg" name="common_title" maxlength="255" placeholder="Es. Assemblea straordinaria o riunione condominiale">
        </div>
      <?php endif; ?>

      <div class="col-12">
        <label class="form-label">Note (facoltative)</label>
        <textarea class="form-control form-control-lg" name="notes" rows="3" placeholder="Inserisci eventuali annotazioni o dettagli aggiuntivi"></textarea>
      </div>

      <div class="col-12 d-flex gap-2 mt-3">
        <button class="btn btn-primary btn-lg">
          <i class="bi bi-calendar-check me-1"></i> Conferma prenotazione
        </button>
        <a class="btn btn-outline-secondary btn-lg" href="<?= BASE_URL ?>bookings.php">
          <i class="bi bi-arrow-left me-1"></i> Indietro
        </a>
      </div>
    </form>
  </div>
</div>

<!-- Flatpickr -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/it.js"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
  // Toggle campo titolo per eventi condominiali
  const sel = document.getElementById('is_common');
  const wrap = document.getElementById('wrap_common_title');
  if (sel && wrap) {
    const toggle = () => wrap.classList.toggle('d-none', sel.value !== '1');
    sel.addEventListener('change', toggle);
    toggle();
  }

  const startSel = document.getElementById('start_hour');
  const endSel = document.getElementById('end_hour');

  function syncEndOptions() {
    const s = parseInt(startSel.value, 10);
    [...endSel.options].forEach(opt => opt.disabled = (parseInt(opt.value, 10) <= s));
    if (parseInt(endSel.value, 10) <= s) {
      const cand = [...endSel.options].find(o => !o.disabled);
      if (cand) endSel.value = cand.value;
    }
  }
  startSel.addEventListener('change', syncEndOptions);
  syncEndOptions();

  const dateInput = document.getElementById('date');
  if (!dateInput) return;

  const ymdLocal = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
  let occupiedSet = new Set();

  async function loadOccupied(startISO, endISO) {
    const resp = await fetch('<?= BASE_URL ?>actions/booked_dates.php?start=' + startISO + '&end=' + endISO, { credentials: 'same-origin' });
    try {
      const data = await resp.json();
      occupiedSet = new Set(data?.dates || []);
    } catch (e) { occupiedSet = new Set(); }
  }

  function monthRange(fp) {
    const y = fp.currentYear, m = fp.currentMonth;
    return { isoFirst: ymdLocal(new Date(y, m, 1)), isoLast: ymdLocal(new Date(y, m + 1, 0)) };
  }

  function decorateDays(fp) {
    if (!fp || !fp.calendarContainer) return;
    fp.calendarContainer.querySelectorAll('.flatpickr-day').forEach(el => {
      const iso = ymdLocal(el.dateObj);
      if (occupiedSet.has(iso)) el.classList.add('occupied', 'flatpickr-disabled');
      else el.classList.remove('occupied', 'flatpickr-disabled');
    });
  }

  const today = ymdLocal(new Date());
  const fp = flatpickr(dateInput, {
    locale: 'it',
    dateFormat: 'd/m/Y',
    minDate: today,
    allowInput: false,
    disable: [date => occupiedSet.has(ymdLocal(date))],
    onReady: async (sel, str, instance) => {
      const r = monthRange(instance);
      await loadOccupied(r.isoFirst, r.isoLast);
      instance.redraw(); decorateDays(instance);
    },
    onMonthChange: async (sel, str, instance) => {
      const r = monthRange(instance);
      await loadOccupied(r.isoFirst, r.isoLast);
      instance.redraw(); decorateDays(instance);
    },
    onYearChange: (sel, str, instance) => decorateDays(instance),
    onOpen: (sel, str, instance) => decorateDays(instance)
  });

  dateInput.addEventListener('focus', () => { try { fp.open(); } catch (e) {} });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
