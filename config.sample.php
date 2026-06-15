<?php
// ===== Configurazione (modifica e rinomina in config.php se non lo hai già) =====
if (!defined('SITE_NAME')) define('SITE_NAME', 'Condominio La Cicogna');

// Per il tuo sito attuale su Altervista stai usando /htdocs nell'URL
if (!defined('BASE_URL')) define('BASE_URL', '/htdocs/');

// Codice segreto condiviso su WhatsApp
if (!defined('SECRET_REG_CODE')) define('SECRET_REG_CODE', '162090');

// Primo admin (auto-verificato alla registrazione)
if (!defined('ADMIN_EMAIL')) define('ADMIN_EMAIL', 'benedetto.bifulco@gmail.com');




// Database Altervista (dai valori che mi hai indicato)
define('DB_HOST', 'localhost');
define('DB_NAME', 'my_lacicognabuccinasco');
define('DB_USER', 'lacicognabuccinasco');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Errori (0 in produzione)
ini_set('display_errors', 0);
error_reporting(E_ALL);
