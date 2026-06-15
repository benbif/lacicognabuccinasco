(function () {
  console.log('[Bookings] JS loaded');

  const calendarEl = document.getElementById('calendar');
  if (!calendarEl) {
    console.warn('[Bookings] #calendar non trovato');
    return;
  }

  // URL del feed passato come data-attribute
  const feedUrl = calendarEl.getAttribute('data-feed-url');
  const statusEl = document.getElementById('calendar-status');
  const toggleMine = document.getElementById('toggleMine');

  // User ID per filtro
  const mineId = (function () {
    // lo infilo con un tag meta dal PHP se vuoi, ma per ora non serve (il filtro si può fare lato server in futuro)
    // Restiamo senza: mostreremo tutti e il toggle farà solo refetch completo (o lo togli se vuoi)
    return null;
  })();

  async function rawFetch() {
    try {
      const r = await fetch(feedUrl, { credentials: 'same-origin' });
      console.log('[Bookings] fetch status', r.status);
      const j = await r.json();
      console.log('[Bookings] events', Array.isArray(j) ? j.length : j);
      return Array.isArray(j) ? j : [];
    } catch (e) {
      console.error('[Bookings] fetch error', e);
      if (statusEl) statusEl.textContent = 'Errore nel caricamento eventi.';
      return [];
    }
  }

  // Faccio una fetch immediata per mostrarti la chiamata in Network anche senza calendario
  rawFetch();

  if (!window.FullCalendar) {
    console.warn('[Bookings] FullCalendar global non presente; mostro un avviso e mi fermo.');
    if (statusEl) statusEl.textContent = 'Calendario non disponibile. Riprova tra poco.';
    return;
  }

  function mapEvents(data) {
    return data.map(e => ({
      ...e,
      title: '${e.last_name} (Int. ${e.interno}) ${e.start_time.substring(0,5)}–${e.end_time.substring(0,5)}',
      start: e.start,
      end: e.end,
      backgroundColor: e.status === 'CANCELLED' ? '#adb5bd' : '#0d6efd',
      borderColor: e.status === 'CANCELLED' ? '#adb5bd' : '#0b5ed7',
      textColor: '#fff'
    }));
  }

  const calendar = new FullCalendar.Calendar(calendarEl, {
    initialView: 'dayGridMonth',
    locale: 'it',
    height: 'auto',
    eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
    events: async (info, success) => {
      const data = await rawFetch();
      success(mapEvents(data));
    }
  });

  calendar.render();

  if (toggleMine) {
    toggleMine.addEventListener('change', async () => {
      const data = await rawFetch();
      const filtered = (mineId === null || !toggleMine.checked)
        ? data
        : data.filter(e => Number(e.user_id) === Number(mineId));
      calendar.removeAllEvents();
      calendar.addEventSource(mapEvents(filtered));
    });
  }
})();
