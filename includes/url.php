<?php
require_once __DIR__ . '/config_loader.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
function go(string $path): void {
  // URL assoluto?
  if (preg_match('#^https?://#i', $path)) {
    header('Location: '.$path); exit;
  }
  // normalizza relativi
  $clean = preg_replace('#^(\./|(\.\./)+)#', '', $path);
  $base  = rtrim(BASE_URL, '/');
  $dest  = $base . '/' . ltrim($clean, '/');
  header('Location: '.$dest);
  exit;
}
