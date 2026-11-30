<?php
/**
 * Punto de entrada PHP del Panel Administrativo de Rutas Express.
 * Enlaza con el proyecto principal (config/app.php + config/auth.php)
 * y sirve la interfaz del panel.
 */
declare(strict_types=1);

require_once __DIR__ . '/api/auth_guard.php';
requireAdminAccess(false, false);

readfile(__DIR__ . '/index.html');
