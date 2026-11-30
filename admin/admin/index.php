<?php
/**
 * Punto de entrada PHP del Panel Administrativo de Rutas Express.
 * Aplica el guardia de sesión/rol (admin/api/auth_guard.php) y sirve la UI.
 *
 * Para activar sesión obligatoria en producción, cambia $requireSession = true
 * (o configúralo en admin/api/api.php).
 */
declare(strict_types=1);

require_once __DIR__ . '/api/auth_guard.php';
requireAdminAccess(false, false);

readfile(__DIR__ . '/index.html');
