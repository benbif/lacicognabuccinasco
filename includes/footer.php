    </div>
  </main>

  <footer class="border-top py-4 mt-5 bg-light">
    <div class="container text-center small text-secondary">
      <span>&copy; 2025 Condominio La Cicogna</span>
    </div>
  </footer>

  <!-- Bootstrap JS (una sola volta) -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
          integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
          crossorigin="anonymous"></script>

  <!-- Mark notification as read on click -->
  <script>
  document.addEventListener('DOMContentLoaded', function () {
    // delega: funziona anche se cambiano gli item
    document.body.addEventListener('click', async function (e) {
      const link = e.target.closest('.dropdown-menu [data-notif-id]');
      if (!link) return;
      const id = link.getAttribute('data-notif-id');
      if (!id) return;

      try {
        await fetch('<?= rtrim(BASE_URL, "/") ?>/mark_read.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id })
        });
        // opzionale: decrementa badge a vista
        const badge = document.querySelector('#notifDropdown .badge');
        if (badge) {
          const n = Math.max(0, (parseInt(badge.textContent, 10) || 0) - 1);
          if (n === 0) badge.remove(); else badge.textContent = n;
        }
      } catch (err) {
        // silenzioso per non bloccare la UX
        console.error('mark_read failed', err);
      }
    });
  });
  </script>

</body>
</html>
