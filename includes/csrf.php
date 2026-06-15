<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
function csrf_token(): string { if(empty($_SESSION['csrf_token'])){ $_SESSION['csrf_token']=bin2hex(random_bytes(32)); } return $_SESSION['csrf_token']; }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="'.htmlspecialchars(csrf_token()).'">'; }
function verify_csrf(): bool { return isset($_POST['csrf']) && hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf']); }
