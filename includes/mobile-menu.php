<?php
$user = current_user();
$accountHref = $user ? base_url('mis-reservas.php') : base_url('login.php');
$accountLabel = $user ? 'Mi cuenta' : 'Iniciar sesión / Registrarse';
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
$routesActive = in_array($currentPage, ['rutas.php', 'ruta-detalle.php'], true);
?>
<div class="mobile-menu" id="mobile-menu" data-mobile-menu aria-hidden="true">
  <div class="mobile-menu-backdrop" data-menu-close></div>
  <div class="mobile-menu-panel" role="dialog" aria-modal="true" aria-label="Menú de navegación" tabindex="-1">
    <div class="mobile-menu-head">
      <a class="brand" href="<?= e(base_url('index.php')) ?>" aria-label="Rutas Express, ir al inicio">
        <img src="<?= e(base_url('assets/LOGO COLOR RUTASEXPRESS.png')) ?>" alt="" class="brand-mark" width="36" height="36">
        <span class="brand-wordmark" aria-hidden="true"><span class="brand-rutas">RUTAS</span><span class="brand-express">EXPRESS</span></span>
      </a>
      <button class="icon-btn mobile-menu-close" type="button" data-menu-close aria-label="Cerrar menú">
        <span class="material-symbols-rounded" aria-hidden="true">close</span>
      </button>
    </div>

    <nav aria-label="Navegación móvil">
      <p class="mobile-menu-label">Navegación</p>
      <div class="mobile-menu-nav">
        <a class="mobile-menu-link <?= is_active('index.php') ? 'is-active' : '' ?>" href="<?= e(base_url('index.php')) ?>" <?= is_active('index.php') ? 'aria-current="page"' : '' ?>>
          <span>Inicio</span>
          <span class="material-symbols-rounded mobile-menu-arrow" aria-hidden="true">chevron_right</span>
        </a>
        <a class="mobile-menu-link <?= $routesActive ? 'is-active' : '' ?>" href="<?= e(base_url('rutas.php')) ?>" <?= $routesActive ? 'aria-current="page"' : '' ?>>
          <span>Rutas</span>
          <span class="material-symbols-rounded mobile-menu-arrow" aria-hidden="true">chevron_right</span>
        </a>
        <a class="mobile-menu-link <?= is_active('nosotros.php') ? 'is-active' : '' ?>" href="<?= e(base_url('nosotros.php')) ?>" <?= is_active('nosotros.php') ? 'aria-current="page"' : '' ?>>
          <span>Nosotros</span>
          <span class="material-symbols-rounded mobile-menu-arrow" aria-hidden="true">chevron_right</span>
        </a>
        <a class="mobile-menu-link <?= is_active('contacto.php') ? 'is-active' : '' ?>" href="<?= e(base_url('contacto.php')) ?>" <?= is_active('contacto.php') ? 'aria-current="page"' : '' ?>>
          <span>Contacto</span>
          <span class="material-symbols-rounded mobile-menu-arrow" aria-hidden="true">chevron_right</span>
        </a>
      </div>
    </nav>

    <div class="mobile-menu-footer">
      <a class="mobile-menu-link mobile-menu-account" href="<?= e($accountHref) ?>">
        <span class="material-symbols-rounded" aria-hidden="true">account_circle</span>
        <span><?= e($accountLabel) ?></span>
        <span class="material-symbols-rounded mobile-menu-arrow" aria-hidden="true">chevron_right</span>
      </a>
      <div class="mobile-theme-row">
        <span>Modo claro / oscuro</span>
        <button class="theme-switch" type="button" data-theme-toggle role="switch" aria-checked="false" aria-label="Cambiar a modo oscuro">
          <span class="theme-switch-thumb" aria-hidden="true">
            <span class="material-symbols-rounded" data-theme-icon>dark_mode</span>
          </span>
        </button>
      </div>
      <?php if ($user): ?>
        <a class="btn btn-ghost" href="<?= e(base_url('logout.php')) ?>">
          <span class="material-symbols-rounded" aria-hidden="true">logout</span>
          Cerrar sesión
        </a>
      <?php endif; ?>
    </div>
  </div>
</div>
