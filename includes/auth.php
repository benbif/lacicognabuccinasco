<?php
require_once __DIR__ . '/config_loader.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
function current_user(){ return $_SESSION['user'] ?? null; }
function is_logged_in(): bool { return isset($_SESSION['user']); }
function is_admin(): bool { return isset($_SESSION['user']) && (int)($_SESSION['user']['is_admin'] ?? 0) === 1; }
function require_login(){ if(!is_logged_in()){ header('Location: '.BASE_URL.'login.php'); exit; } }
function require_admin(){ if(!is_admin()){ header('Location: '.BASE_URL.'login.php'); exit; } }
