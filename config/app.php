<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('APP_NAME', 'Rutas Express');
define('APP_SLOGAN', 'Es posma de larga distancia');
define('BASE_URL', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/'));
define('ROOT_PATH', dirname(__DIR__));

function base_url(string $path = ''): string {
    $base = BASE_URL === '/' ? '' : BASE_URL;
    $path = '/' . ltrim($path, '/');
    return $base . ($path === '/' ? '/' : $path);
}

function asset_url(string $path): string {
    return base_url($path) . '?v=' . @filemtime(ROOT_PATH . '/' . ltrim($path, '/'));
}

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function is_active(string $path): bool {
    $current = basename($_SERVER['PHP_SELF'] ?? '');
    return $current === basename($path);
}
