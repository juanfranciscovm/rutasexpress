<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('APP_NAME', 'Rutas Express');
define('APP_SLOGAN', 'Es posma de larga distancia');
define('ROOT_PATH', dirname(__DIR__));
if (!defined('PAYPAL_CLIENT_ID')) {
    define('PAYPAL_CLIENT_ID', getenv('PAYPAL_CLIENT_ID') ?: 'AdYebHgNrxMBg8g0OwekSpcowmUb2k8Vt4Yrk5PGyjyPrM0-F0Sea_OpgY6Da67GGGRlvI8BHmP-iBFG');
}

// Base de la app calculada desde la raíz del proyecto (funciona en /admin y /taquilla).
$reRoot = realpath(ROOT_PATH);
$reScriptFile = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
$reScriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
$reBase = '';
if ($reRoot && $reScriptFile && str_starts_with($reScriptFile, $reRoot)) {
    $reRelative = str_replace('\\', '/', substr($reScriptFile, strlen($reRoot)));
    if (str_ends_with($reScriptName, $reRelative)) {
        $reBase = substr($reScriptName, 0, -strlen($reRelative));
    }
}
define('BASE_URL', rtrim($reBase, '/'));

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
