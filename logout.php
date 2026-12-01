<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';
booking_ensure_session();
logout_user();
header('Location: ' . base_url('index.php'));
exit();
