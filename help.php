<?php
require_once __DIR__ . '/includes/config_loader.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/flash.php';

require_login();

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5" style="max-width: 850px;">
  <h1 class="h4 mb-4 d-flex align-items-center gap-2 text-primary-emphasis">
    <i class="bi bi-info-circle-fill text-primary"></i>
    Breve Guida all’uso del Portale “La Cicogna”
  </h1>

  <p class="text-secondary mb-5">
    Questa guida ti aiuta a orientarti tra le principali sezioni del portale condominiale <strong>“La Cicogna”</strong>,
    realizzato per facilitare la comunicazione, la partecipazione e la condivisione delle informazioni tra tutti i residenti.
  </p>

  <div class="list-group shadow-sm rounded-4">

    <div class="list-group-item py-4">
      <h6 class="fw-semibold mb-1"><i class="bi bi-speedometer2 me-2 text-primary"></i>Dashboard</h6>
      <p class="mb-0 text-secondary small">
        La Dashboard è la tua area di benvenuto nel portale. Da qui puoi avere una visione d’insieme di tutte le principali
        sezioni: notizie, eventi, prenotazioni e notifiche. È il punto di partenza ideale per navigare in modo semplice e veloce.
      </p>
    </div>

    <div class="list-group-item py-4">
      <h6 class="fw-semibold mb-1"><i class="bi bi-megaphone me-2 text-primary"></i>News condominiali</h6>
      <p class="mb-1 text-secondary small">
        La sezione <em>News condominiali</em> funziona come una bacheca digitale condivisa.
        Qui vengono pubblicati gli avvisi da parte dei consiglieri di scala:
      </p>
      <ul class="small text-secondary mb-1">
        <li>comunicazioni ordinarie o straordinarie;</li>
        <li>aggiornamenti sulle attività condominiali;</li>
        <li>interventi di manutenzione.</li>
      </ul>
      <p class="mb-0 text-secondary small">
        Ogni volta che viene pubblicata una nuova news, riceverai una <strong>notifica interna</strong>
        e una <strong>mail informativa</strong> per non perdere nessun aggiornamento.
      </p>
    </div>

    <div class="list-group-item py-4">
      <h6 class="fw-semibold mb-1"><i class="bi bi-calendar-event me-2 text-primary"></i>Eventi comuni</h6>
      <p class="mb-0 text-secondary small">
        In questa sezione vengono pubblicati gli eventi condominiali: assemblee, incontri o momenti di socialità tra i residenti.
        Per ciascun evento potrai leggere i dettagli e <strong>esprimere la tua partecipazione con un solo clic</strong>.
      </p>
    </div>

    <div class="list-group-item py-4">
      <h6 class="fw-semibold mb-1"><i class="bi bi-chat-left-dots me-2 text-primary"></i>Proposte comuni (Sondaggi)</h6>
      <p class="mb-0 text-secondary small">
        La sezione <em>Proposte comuni</em> raccoglie i sondaggi aperti a tutti i residenti.
        Qui puoi partecipare alle decisioni di interesse collettivo esprimendo la tua preferenza in modo semplice, trasparente e sicuro.
        Ogni sondaggio riporta una data di chiusura e, una volta terminato, i risultati saranno visibili in forma anonima.
      </p>
    </div>

    <div class="list-group-item py-4">
      <h6 class="fw-semibold mb-1"><i class="bi bi-building me-2 text-primary"></i>Sala Comune</h6>
      <ul class="small text-secondary mb-0">
        <li><strong>Le mie prenotazioni:</strong> puoi creare, modificare o annullare una prenotazione esclusiva della sala per una determinata fascia oraria o giornata;</li>
        <li><strong>Presenze in sala:</strong> visualizza le attuali presenze, se registrate, all’interno della sala comune.</li>
      </ul>
    </div>

    <div class="list-group-item py-4">
      <h6 class="fw-semibold mb-1"><i class="bi bi-file-earmark-text me-2 text-primary"></i>Regole e documenti</h6>
      <p class="text-secondary small mb-1">
        In questa sezione puoi visualizzare o scaricare i documenti PDF del condominio:
      </p>
      <ul class="small text-secondary mb-1">
        <li>regolamento condominiale;</li>
        <li>informative e comunicazioni.</li>
      </ul>
      <p class="text-secondary small mb-0">Tutti i file vengono caricati dai consiglieri e restano sempre accessibili.</p>
    </div>

    <div class="list-group-item py-4">
      <h6 class="fw-semibold mb-1"><i class="bi bi-bell me-2 text-primary"></i>Notifiche</h6>
      <p class="mb-0 text-secondary small">
        Le notifiche appaiono nella campanella in alto a destra e ti permettono di sapere, in tempo reale, quando:
      </p>
      <ul class="small text-secondary mb-0">
        <li>viene pubblicata una nuova news;</li>
        <li>si apre un evento;</li>
        <li>viene aggiunto un documento;</li>
        <li>o viene creato un sondaggio.</li>
      </ul>
    </div>

    <div class="list-group-item py-4">
      <h6 class="fw-semibold mb-1"><i class="bi bi-shield-lock me-2 text-primary"></i>Tutela delle informazioni personali</h6>
      <p class="text-secondary small mb-1">
        Il portale non utilizza i dati personali degli utenti per scopi diversi da quelli strettamente necessari al funzionamento delle sue funzionalità.
        Le informazioni raccolte (come nome, cognome, interno, email e risposte a eventi o sondaggi) vengono usate esclusivamente per:
      </p>
      <ul class="small text-secondary mb-1">
        <li>permettere la gestione delle prenotazioni e delle comunicazioni interne;</li>
        <li>inviare notifiche e aggiornamenti condominiali;</li>
        <li>favorire una fruizione strutturata, sicura e semplificata delle informazioni all’interno della comunità condominiale.</li>
      </ul>
      <p class="text-secondary small mb-0">
        Nessun dato viene ceduto a terzi o impiegato per finalità di profilazione, pubblicità o statistiche esterne.
        Tutti i contenuti e le comunicazioni restano confinati all’interno del dominio condominiale
        <strong>“La Cicogna”</strong>, nel pieno rispetto delle normative sulla privacy e del buon senso comunitario.
      </p>
    </div>

  </div>

  <div class="text-center mt-4">
    <a href="dashboard.php" class="btn btn-outline-primary px-4">
      <i class="bi bi-arrow-left me-1"></i> Torna alla Dashboard
    </a>
  </div>
</div>

<style>
  .list-group-item { border: none; border-bottom: 1px solid #f1f1f1; }
  .list-group-item:last-child { border-bottom: none; }
  @media (max-width: 768px) {
    h1.h4 { font-size: 1.2rem; }
    .list-group-item { padding: 1rem 1.25rem; }
  }
</style>

<?php include __DIR__ . '/includes/footer.php'; ?>
