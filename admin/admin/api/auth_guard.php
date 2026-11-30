<?php
/**
 * Guardia de sesión y rol para el Panel Administrativo de Rutas Express.
 *
 * Ubicado dentro de admin/api/ para mantener todo el módulo administrativo
 * aislado del resto del proyecto y evitar conflictos en git pull.
 *
 * IMPORTANTE (Parámetro de activación):
 * - En pruebas previas a la fusión con login.php: $requireSession = false
 * - En producción / tras conectar login.php (id_rol = 2): cambiar a true
 */
declare(strict_types=1);

function requireAdminAccess(bool $requireSession = false, bool $isApiRequest = true): ?array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $hasSession = !empty($_SESSION['loggedin']) && (int) ($_SESSION['id_rol'] ?? 0) === 2;

    if ($requireSession && !$hasSession) {
        if ($isApiRequest) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok' => false,
                'error' => 'Acceso restringido. Inicia sesión como administrador (id_rol = 2).',
                'requires_auth' => true,
            ], JSON_UNESCAPED_UNICODE);
        } else {
            header('Location: ../../login.php');
        }
        exit();
    }

    if ($hasSession) {
        return [
            'id_usuario' => (int) $_SESSION['user_id'],
            'username'   => (string) ($_SESSION['username'] ?? 'Admin'),
            'email'      => (string) ($_SESSION['user_email'] ?? ''),
            'id_rol'     => (int) $_SESSION['id_rol'],
            'from_session' => true,
        ];
    }

    return null;
}
