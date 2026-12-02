<?php
require_once __DIR__ . '/../config/booking.php';
booking_ensure_session();
$user = current_user();
$accountHref = $user ? base_url('mis-reservas.php') : base_url('login.php');
$accountLabel = $user ? 'Mi cuenta' : 'Iniciar sesión';
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
$routesActive = in_array($currentPage, ['rutas.php', 'ruta-detalle.php'], true);
$displayName = $user ? ($user['username'] ?? $user['nombre'] ?? 'Usuario') : '';
?>
<header class="site-header">
  <div class="nav-shell container">
    <div class="nav">
      <a class="brand" href="<?= e(base_url('index.php')) ?>" aria-label="Rutas Express inicio">
        <img src="<?= e(base_url('assets/LOGO CORTO BLANCO 3.1.svg')) ?>" alt="Rutas Express" class="brand-mark" width="54" height="36">
      </a>

      <nav class="nav-desktop" aria-label="Navegación principal">
        <ul class="nav-links">
          <span class="nav-pill-indicator" aria-hidden="true"></span>
          <li><a class="nav-link <?= is_active('index.php') ? 'is-active' : '' ?>" href="<?= e(base_url('index.php')) ?>" <?= is_active('index.php') ? 'aria-current="page"' : '' ?>>Inicio</a></li>
          <li><a class="nav-link <?= $routesActive ? 'is-active' : '' ?>" href="<?= e(base_url('rutas.php')) ?>" <?= $routesActive ? 'aria-current="page"' : '' ?>>Rutas</a></li>
          <li><a class="nav-link <?= is_active('nosotros.php') ? 'is-active' : '' ?>" href="<?= e(base_url('nosotros.php')) ?>" <?= is_active('nosotros.php') ? 'aria-current="page"' : '' ?>>Nosotros</a></li>
          <li><a class="nav-link <?= is_active('contacto.php') ? 'is-active' : '' ?>" href="<?= e(base_url('contacto.php')) ?>" <?= is_active('contacto.php') ? 'aria-current="page"' : '' ?>>Contacto</a></li>
          <li><a class="nav-link <?= is_active('mis-reservas.php') ? 'is-active' : '' ?>" href="<?= e(base_url('mis-reservas.php')) ?>" <?= is_active('mis-reservas.php') ? 'aria-current="page"' : '' ?>>Mis reservas</a></li>
        </ul>
      </nav>

      <div class="nav-actions nav-actions-desktop">
        <?php if (is_admin()): ?>
          <a class="nav-admin-btn" href="<?= e(base_url('admin/index.php')) ?>" title="Volver al Panel Administrativo">
            <span class="material-symbols-rounded" aria-hidden="true">admin_panel_settings</span>
            <span>Panel Admin</span>
          </a>
        <?php endif; ?>
        <button class="theme-switch" type="button" data-theme-toggle role="switch" aria-checked="false" aria-label="Cambiar a modo oscuro" title="Cambiar entre modo claro y oscuro">
          <span class="theme-switch-icon theme-switch-sun material-symbols-rounded" aria-hidden="true">light_mode</span>
          <span class="theme-switch-thumb" aria-hidden="true"></span>
          <span class="theme-switch-icon theme-switch-moon material-symbols-rounded" aria-hidden="true">dark_mode</span>
        </button>
        <span class="nav-sep" aria-hidden="true"></span>

        <?php if ($user): ?>
          <a class="nav-user-pill" href="<?= e(base_url('perfil.php')) ?>" aria-label="Mi perfil">
            <span class="material-symbols-rounded" aria-hidden="true">account_circle</span>
            <span>Hola! <?= e($displayName) ?></span>
          </a>
        <?php else: ?>
          <div class="nav-auth-stack">
            <a class="nav-pill-btn nav-pill-register" href="<?= e(base_url('registro.php')) ?>">
              <span class="material-symbols-rounded" aria-hidden="true">person_add</span>
              <span>REGÍSTRATE</span>
            </a>
            <a class="nav-pill-btn nav-pill-login" href="<?= e(base_url('login.php')) ?>">
              <span class="material-symbols-rounded" aria-hidden="true">person</span>
              <span>INICIAR SESIÓN</span>
            </a>
          </div>
        <?php endif; ?>
      </div>

      <div class="nav-mobile-actions">
        <a class="mobile-nav-icon <?= is_active('index.php') ? 'is-active' : '' ?>" href="<?= e(base_url('index.php')) ?>" aria-label="Inicio" <?= is_active('index.php') ? 'aria-current="page"' : '' ?>>
          <span class="material-symbols-rounded" aria-hidden="true">home</span>
        </a>
        <a class="mobile-nav-icon <?= $routesActive ? 'is-active' : '' ?>" href="<?= e(base_url('rutas.php')) ?>" aria-label="Rutas" <?= $routesActive ? 'aria-current="page"' : '' ?>>
          <span class="material-symbols-rounded" aria-hidden="true">directions_bus</span>
        </a>
        <span class="mobile-nav-sep" aria-hidden="true"></span>
        <button class="mobile-hamburger-btn" type="button" aria-expanded="false" aria-controls="mobile-dropdown" aria-label="Abrir menú" data-mobile-dropdown-toggle>
          <span class="hamburger-lines" aria-hidden="true">
            <span></span>
            <span></span>
            <span></span>
          </span>
        </button>
      </div>
    </div>

    <div class="mobile-dropdown" id="mobile-dropdown" data-mobile-dropdown aria-hidden="true">
      <div class="mobile-dropdown-head">
        <?php if ($user): ?>
          <a class="mobile-dropdown-user" href="<?= e(base_url('perfil.php')) ?>">
            <span class="material-symbols-rounded mobile-dropdown-avatar" aria-hidden="true">account_circle</span>
            <span class="mobile-dropdown-greeting">Hola, <?= e($displayName) ?>!</span>
          </a>
        <?php else: ?>
          <span class="material-symbols-rounded mobile-dropdown-avatar" aria-hidden="true">account_circle</span>
          <div class="mobile-dropdown-auth">
            <a class="nav-pill-btn nav-pill-register" href="<?= e(base_url('registro.php')) ?>">
              <span class="material-symbols-rounded" aria-hidden="true">person_add</span>
              <span>REGÍSTRATE</span>
            </a>
            <a class="nav-pill-btn nav-pill-login" href="<?= e(base_url('login.php')) ?>">
              <span class="material-symbols-rounded" aria-hidden="true">person</span>
              <span>INICIAR SESIÓN</span>
            </a>
          </div>
        <?php endif; ?>
      </div>

      <nav class="mobile-dropdown-nav" aria-label="Menú móvil">
        <a class="mobile-dropdown-link <?= is_active('nosotros.php') ? 'is-active' : '' ?>" href="<?= e(base_url('nosotros.php')) ?>">Nosotros</a>
        <a class="mobile-dropdown-link <?= is_active('contacto.php') ? 'is-active' : '' ?>" href="<?= e(base_url('contacto.php')) ?>">Contacto</a>
        <a class="mobile-dropdown-link <?= is_active('mis-reservas.php') ? 'is-active' : '' ?>" href="<?= e(base_url('mis-reservas.php')) ?>">Mis reservas</a>
        <?php if ($user): ?>
          <a class="mobile-dropdown-link mobile-dropdown-logout" href="<?= e(base_url('logout.php')) ?>">Cerrar sesión</a>
        <?php endif; ?>
      </nav>

      <div class="mobile-dropdown-foot" style="display:flex; align-items:center; justify-content:space-between; gap:10px;">
        <button class="theme-switch" type="button" data-theme-toggle role="switch" aria-checked="false" aria-label="Cambiar a modo oscuro" title="Cambiar entre modo claro y oscuro">
          <span class="theme-switch-icon theme-switch-sun material-symbols-rounded" aria-hidden="true">light_mode</span>
          <span class="theme-switch-thumb" aria-hidden="true"></span>
          <span class="theme-switch-icon theme-switch-moon material-symbols-rounded" aria-hidden="true">dark_mode</span>
        </button>
        <?php if (is_admin()): ?>
          <a class="nav-admin-btn" href="<?= e(base_url('admin/index.php')) ?>" title="Volver al Panel Administrativo" aria-label="Panel Administrativo">
            <span class="material-symbols-rounded" aria-hidden="true">admin_panel_settings</span>
            <span>Admin</span>
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</header>
