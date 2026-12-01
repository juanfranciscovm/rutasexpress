<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
logout_user();
header('Location: ' . base_url('index.php'));
exit();
