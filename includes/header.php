<?php
require_once __DIR__ . '/../config/booking.php';
booking_ensure_session();
$user = current_user();
$accountHref = $user ? base_url('mis-reservas.php') : base_url('login.php');
$accountLabel = $user ? 'Mi cuenta' : 'Iniciar sesión';
?>
<header class="site-header">
  <div class="nav container">
    <a class="brand" href="<?= e(base_url('index.php')) ?>" aria-label="Rutas Express inicio">
      <img src="<?= e(base_url('assets/LOGO COLOR RUTASEXPRESS.png')) ?>" alt="" class="brand-mark" width="44" height="44">
      <span class="brand-wordmark"><span class="brand-rutas">RUTAS</span><span class="brand-express">EXPRESS</span></span>
    </a>

    <span class="brand-divider" aria-hidden="true"></span>

    <nav class="nav-desktop" aria-label="Principal">
      <ul class="nav-links">
        <li><a class="nav-link <?= is_active('index.php') ? 'is-active' : '' ?>" href="<?= e(base_url('index.php')) ?>">Inicio</a></li>
        <li><a class="nav-link <?= is_active('rutas.php') ? 'is-active' : '' ?>" href="<?= e(base_url('rutas.php')) ?>">Rutas</a></li>
        <li><a class="nav-link <?= is_active('nosotros.php') ? 'is-active' : '' ?>" href="<?= e(base_url('nosotros.php')) ?>">Nosotros</a></li>
        <li><a class="nav-link <?= is_active('contacto.php') ? 'is-active' : '' ?>" href="<?= e(base_url('contacto.php')) ?>">Contacto</a></li>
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
      <button class="theme-switch" type="button" data-theme-toggle role="switch" aria-checked="false" aria-label="Cambiar a modo oscuro" title="Cambiar tema">
        <span class="theme-switch-thumb" aria-hidden="true">
          <span class="material-symbols-rounded" data-theme-icon>dark_mode</span>
        </span>
      </button>
    </div>

    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="mobile-menu" data-menu-open>
      <span>Menú</span>
      <span class="material-symbols-rounded" aria-hidden="true">menu</span>
    </button>
  </div>
</header>
<?php require __DIR__ . '/mobile-menu.php'; ?>
