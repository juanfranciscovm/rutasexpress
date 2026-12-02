<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../config/auth.php';
require_login();
$user = current_user();
$role = $user['role'] ?? 'cliente';
$idRol = (int) ($user['id_rol'] ?? 0);
$rolStr = strtolower(trim((string) ($user['rol'] ?? '')));
$canAdmin = is_admin() || $idRol === 3 || $rolStr === 'admin' || in_array($role, ['jefe', 'admin'], true);
$canSales = $canAdmin || $idRol === 2 || in_array($role, ['jefe', 'vendedor', 'admin'], true);
if (!$canSales) { header('Location: ' . base_url('index.php')); exit(); }
$adminTitle = $adminTitle ?? 'Panel | Rutas Express';
$adminActive = $adminActive ?? 'dashboard';
$adminBreadcrumb = $adminBreadcrumb ?? 'Inicio / Panel de control';
?>
<!DOCTYPE html>
<html lang="es" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($adminTitle) ?></title>
  <script>
    (function () {
      try {
        var stored = localStorage.getItem('re-theme');
        document.documentElement.setAttribute('data-theme', stored || 'light');
      } catch (e) { document.documentElement.setAttribute('data-theme', 'light'); }
    })();
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Alexandria:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/theme.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/pages/admin.css')) ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
  <header class="admin-topbar">
    <div class="admin-topbar-left">
      <button class="icon-btn admin-menu-btn" type="button" data-admin-sidebar aria-label="Abrir menú"><span class="material-symbols-rounded">menu</span></button>
      <a class="brand admin-brand" href="<?= e(base_url('admin/index.php')) ?>"><img src="<?= e(base_url('assets/LOGO COLOR RUTASEXPRESS.png')) ?>" alt="" width="36" height="36"><span class="brand-wordmark"><span class="brand-rutas">RUTAS</span><span class="brand-express">EXPRESS</span></span></a>
      <label class="admin-search"><span class="material-symbols-rounded">search</span><input type="search" placeholder="Buscar #reserva, cédula, pasajero, placa o ruta..." aria-label="Buscar en panel"></label>
    </div>
    <div class="admin-topbar-right">
<button class="theme-switch" type="button" data-theme-toggle role="switch" aria-checked="false" aria-label="Cambiar tema"><span class="theme-switch-thumb"><span class="material-symbols-rounded" data-theme-icon>dark_mode</span></span></button>
      <div class="admin-avatar"><span class="material-symbols-rounded">account_circle</span><span><?= e(ucfirst($role)) ?></span></div>
    </div>
  </header>
  <aside class="admin-sidebar" id="admin-sidebar">
    <nav class="admin-nav" aria-label="Panel">
      <a class="admin-link <?= $adminActive==='dashboard'?'is-active':'' ?>" href="<?= e(base_url('admin/index.php')) ?>"><span class="material-symbols-rounded">dashboard</span><span>Panel de control</span><span class="admin-live">EN VIVO</span></a>
      <?php if ($canAdmin): ?>
      <p class="admin-group">OPERACIONES</p>
      <a class="admin-link <?= $adminActive==='rutas'?'is-active':'' ?>" href="<?= e(base_url('admin/rutas.php')) ?>"><span class="material-symbols-rounded">route</span><span>Rutas</span></a>
      <a class="admin-link <?= $adminActive==='viajes'?'is-active':'' ?>" href="<?= e(base_url('admin/viajes.php')) ?>"><span class="material-symbols-rounded">schedule</span><span>Viajes y Horarios</span></a>
      <a class="admin-link <?= $adminActive==='flota'?'is-active':'' ?>" href="<?= e(base_url('admin/flota.php')) ?>"><span class="material-symbols-rounded">directions_bus</span><span>Flota (Marcopolo G8)</span></a>
      <?php endif; ?>
      <p class="admin-group">VENTAS Y TAQUILLA</p>
      <a class="admin-link <?= $adminActive==='pos'?'is-active':'' ?>" href="<?= e(base_url('taquilla/index.php')) ?>"><span class="material-symbols-rounded">point_of_sale</span><span>Venta en taquilla</span></a>
      <a class="admin-link <?= $adminActive==='reservas'?'is-active':'' ?>" href="<?= e(base_url('admin/reservas.php')) ?>"><span class="material-symbols-rounded">confirmation_number</span><span>Reservas</span></a>
      <p class="admin-group">GESTIÓN</p>
      <a class="admin-link <?= $adminActive==='pasajeros'?'is-active':'' ?>" href="<?= e(base_url('admin/pasajeros.php')) ?>"><span class="material-symbols-rounded">groups</span><span>Pasajeros</span></a>
      <?php if ($canAdmin): ?>
      <a class="admin-link <?= $adminActive==='usuarios'?'is-active':'' ?>" href="<?= e(base_url('admin/usuarios.php')) ?>"><span class="material-symbols-rounded">manage_accounts</span><span>Usuarios y Roles</span></a>
      <?php endif; ?>
      <a class="admin-link" href="<?= e(base_url('index.php')) ?>"><span class="material-symbols-rounded">public</span><span>Ver sitio</span></a>
      <a class="admin-link" href="<?= e(base_url('logout.php')) ?>"><span class="material-symbols-rounded">logout</span><span>Cerrar sesión</span></a>
    </nav>
  </aside>
  <main class="admin-main">
    <div class="admin-page-head"><div><h1><?= e($adminPageTitle ?? 'Panel de control') ?></h1><p class="muted"><?= e($adminBreadcrumb) ?></p></div><?= $adminHeadAction ?? '' ?></div>
