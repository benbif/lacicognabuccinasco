<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/url.php';
session_destroy();
go('index.php');
