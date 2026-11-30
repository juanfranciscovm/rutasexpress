<?php
/**
 * Guardia de sesión y rol para el Panel Administrativo de Rutas Express.
 * Conecta con config/app.php y config/auth.php del proyecto principal.
 *
 * Roles reales en database/rutas_express.sql y config/auth.php:
 * - id_rol = 3 -> jefe (administrador total)
 * - id_rol = 2 -> vendedor (taquilla / operaciones)
 * - id_rol = 1 -> cliente
 *
 * PARÁMETRO DE PRUEBA:
 * - $requireSession = false -> Permite abrir y probar el panel desde el botón temporal de index.php
 * - $requireSession = true  -> Exige sesión iniciada con rol jefe/vendedor (sin 2FA adicional)
 */
declare(strict_types=1);

$appCandidates = [
    __DIR__ . '/../../config/app.php',    // admin/api/ → ../../config/app.php (ubicación actual)
    __DIR__ . '/../../../config/app.php', // fallback por si se anida de nuevo
];
foreach ($appCandidates as $appPath) {
    if (is_file($appPath)) {
        require_once $appPath;
        break;
    }
}

$authCandidates = [
    __DIR__ . '/../../config/auth.php',    // admin/api/ → ../../config/auth.php (ubicación actual)
    __DIR__ . '/../../../config/auth.php', // fallback por si se anida de nuevo
];
foreach ($authCandidates as $authPath) {
    if (is_file($authPath)) {
        require_once $authPath;
        break;
    }
}

function requireAdminAccess(bool $requireSession = false, bool $isApiRequest = true): ?array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $idRol = (int) ($_SESSION['id_rol'] ?? 0);
    $hasSession = !empty($_SESSION['loggedin']) && in_array($idRol, [2, 3], true);

    if ($requireSession && !$hasSession) {
        if ($isApiRequest) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok' => false,
                'error' => 'Acceso restringido. Inicia sesión como jefe o vendedor.',
                'requires_auth' => true,
            ], JSON_UNESCAPED_UNICODE);
        } else {
            $loginUrl = function_exists('base_url') ? base_url('login.php') : '../../login.php';
            header('Location: ' . $loginUrl);
        }
        exit();
    }

    if ($hasSession) {
        return [
            'id_usuario'   => (int) ($_SESSION['user_id'] ?? 0),
            'username'     => (string) ($_SESSION['username'] ?? 'Admin'),
            'email'        => (string) ($_SESSION['user_email'] ?? ''),
            'id_rol'       => $idRol,
            'role'         => function_exists('role_name_from_id') ? role_name_from_id($idRol) : ($idRol === 3 ? 'jefe' : 'vendedor'),
            'from_session' => true,
        ];
    }

    return null;
}
