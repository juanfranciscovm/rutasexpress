<?php
require_once __DIR__ . '/../config/booking.php';
booking_ensure_session();
$user = current_user();
$accountHref = $user ? base_url('mis-reservas.php') : base_url('login.php');
$accountLabel = $user ? 'Mi cuenta' : 'Iniciar sesión';
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
$routesActive = in_array($currentPage, ['rutas.php', 'ruta-detalle.php'], true);
?>
<header class="site-header">
  <div class="nav container">
    <a class="brand" href="<?= e(base_url('index.php')) ?>" aria-label="Rutas Express, ir al inicio">
      <img src="<?= e(base_url('assets/LOGO COLOR RUTASEXPRESS.png')) ?>" alt="" class="brand-mark" width="40" height="40">
      <span class="brand-wordmark" aria-hidden="true"><span class="brand-rutas">RUTAS</span><span class="brand-express">EXPRESS</span></span>
    </a>

    <span class="brand-divider" aria-hidden="true"></span>

    <nav class="nav-desktop" aria-label="Navegación principal">
      <ul class="nav-links">
        <li><a class="nav-link <?= is_active('index.php') ? 'is-active' : '' ?>" href="<?= e(base_url('index.php')) ?>" <?= is_active('index.php') ? 'aria-current="page"' : '' ?>>Inicio</a></li>
        <li><a class="nav-link <?= $routesActive ? 'is-active' : '' ?>" href="<?= e(base_url('rutas.php')) ?>" <?= $routesActive ? 'aria-current="page"' : '' ?>>Rutas</a></li>
        <li><a class="nav-link <?= is_active('nosotros.php') ? 'is-active' : '' ?>" href="<?= e(base_url('nosotros.php')) ?>" <?= is_active('nosotros.php') ? 'aria-current="page"' : '' ?>>Nosotros</a></li>
        <li><a class="nav-link <?= is_active('contacto.php') ? 'is-active' : '' ?>" href="<?= e(base_url('contacto.php')) ?>" <?= is_active('contacto.php') ? 'aria-current="page"' : '' ?>>Contacto</a></li>
      </ul>
    </nav>

    <div class="nav-actions nav-actions-desktop">
      <?php /* BOTÓN PRUEBA: visible siempre — restringir a has_role('jefe','vendedor') cuando BD esté lista */ ?>
      <?php /* Para producción: cambiar la condición de true a: has_role('jefe', 'vendedor') */ ?>
      <?php if (true): ?>
      <a class="icon-btn" href="<?= e(base_url('admin/index.php')) ?>"
         aria-label="Panel Administrativo (prueba)"
         title="Panel Administrativo"
         style="color: var(--color-primary, #e63946);">
        <span class="material-symbols-rounded" aria-hidden="true">admin_panel_settings</span>
      </a>
      <?php endif; ?>
      <a class="icon-btn" href="<?= e($accountHref) ?>" aria-label="<?= e($accountLabel) ?>" title="<?= e($accountLabel) ?>">
        <span class="material-symbols-rounded" aria-hidden="true">account_circle</span>
      </a>
      <button class="theme-switch" type="button" data-theme-toggle role="switch" aria-checked="false" aria-label="Cambiar a modo oscuro" title="Cambiar entre modo claro y oscuro">
        <span class="theme-switch-thumb" aria-hidden="true">
          <span class="material-symbols-rounded" data-theme-icon>dark_mode</span>
        </span>
      </button>
    </div>

    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="mobile-menu" aria-label="Abrir menú" data-menu-open>
      <span>Menú</span>
      <span class="material-symbols-rounded" aria-hidden="true">menu</span>
    </button>
  </div>
</header>
<?php require __DIR__ . '/mobile-menu.php'; ?>
