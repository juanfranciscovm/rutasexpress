<?php
declare(strict_types=1);

function current_user(): ?array {
    if (empty($_SESSION['loggedin']) || empty($_SESSION['user_id'])) {
        return null;
    }
    $idRol = (int) ($_SESSION['id_rol'] ?? 0);
    $rol = (string) ($_SESSION['rol'] ?? ($idRol === 3 ? 'admin' : 'cliente'));
    $roleName = (string) ($_SESSION['role_name'] ?? role_name_from_id($idRol));
    if ((strtolower(trim($rol)) === 'admin' || $idRol === 3) && !in_array($roleName, ['jefe', 'vendedor'], true)) {
        $roleName = 'jefe';
    }
    return [
        'id' => (int) $_SESSION['user_id'],
        'username' => (string) ($_SESSION['username'] ?? ''),
        'email' => (string) ($_SESSION['user_email'] ?? ''),
        'rol' => $rol,
        'role' => $roleName,
        'id_rol' => $idRol,
    ];
}

function is_admin(): bool {
    $user = current_user();
    if (!$user) return false;
    return ($user['rol'] ?? '') === 'admin' || ($user['role'] ?? '') === 'jefe' || (int) ($user['id_rol'] ?? 0) === 3;
}

function role_name_from_id(int $idRol): string {
    return match ($idRol) {
        3 => 'jefe',
        2 => 'vendedor',
        1 => 'cliente',
        default => 'cliente',
    };
}

function role_id_from_name(string $role): int {
    return match (strtolower($role)) {
        'jefe', 'admin', 'administrador' => 3,
        'vendedor', 'taquilla' => 2,
        default => 1,
    };
}

function is_logged_in(): bool {
    return current_user() !== null;
}

function has_role(string ...$roles): bool {
    $user = current_user();
    if (!$user) return false;
    return in_array($user['role'], $roles, true);
}

function require_login(string $redirect = 'login.php'): void {
    if (!is_logged_in()) {
        header('Location: ' . base_url($redirect));
        exit();
    }
    if (!empty($_SESSION['pending_2fa']) && empty($_SESSION['2fa_verified'])) {
        $_SESSION['2fa_redirect'] = $_SERVER['REQUEST_URI'] ?? base_url('index.php');
        header('Location: ' . base_url('2fa.php'));
        exit();
    }
}

function require_role(array $roles, string $redirect = 'index.php'): void {
    require_login();
    if (!has_role(...$roles)) {
        header('Location: ' . base_url($redirect));
        exit();
    }
}

function login_user(array $user): void {
    session_regenerate_id(true);
    $idRol = (int) ($user['id_rol'] ?? 1);
    $rolCol = strtolower(trim((string) ($user['rol'] ?? '')));
    if ($rolCol === 'admin' && $idRol !== 3) {
        $idRol = 3;
    }
    $_SESSION['loggedin'] = true;
    $_SESSION['user_id'] = (int) $user['id_usuario'];
    $_SESSION['username'] = (string) ($user['username'] ?? '');
    $_SESSION['user_email'] = (string) ($user['email'] ?? '');
    $_SESSION['id_rol'] = $idRol;
    $_SESSION['rol'] = ($rolCol === 'admin' || $idRol === 3) ? 'admin' : 'cliente';
    $_SESSION['role_name'] = role_name_from_id($idRol);
    $_SESSION['login_time'] = time();
}

function logout_user(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
