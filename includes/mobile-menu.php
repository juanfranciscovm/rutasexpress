<?php
$user = current_user();
$accountHref = $user ? base_url('mis-reservas.php') : base_url('login.php');
$accountLabel = $user ? 'Mi cuenta' : 'Iniciar sesión / Registrarse';
?>
<div class="mobile-menu" id="mobile-menu" data-mobile-menu aria-hidden="true">
  <div class="mobile-menu-backdrop" data-menu-close></div>
  <div class="mobile-menu-panel" role="dialog" aria-modal="true" aria-label="Menú de navegación">
    <div class="mobile-menu-head">
      <a class="brand" href="<?= e(base_url('index.php')) ?>" aria-label="Rutas Express inicio">
        <img src="<?= e(base_url('assets/LOGO COLOR RUTASEXPRESS.png')) ?>" alt="" class="brand-mark" width="40" height="40">
        <span class="brand-wordmark"><span class="brand-rutas">RUTAS</span><span class="brand-express">EXPRESS</span></span>
      </a>
      <button class="icon-btn mobile-menu-close" type="button" data-menu-close aria-label="Cerrar menú">
        <span class="material-symbols-rounded" aria-hidden="true">close</span>
      </button>
    </div>

    <nav aria-label="Navegación móvil" class="mobile-menu-nav">
      <a class="mobile-menu-link <?= is_active('index.php') ? 'is-active' : '' ?>" href="<?= e(base_url('index.php')) ?>">Inicio</a>
      <a class="mobile-menu-link <?= is_active('rutas.php') ? 'is-active' : '' ?>" href="<?= e(base_url('rutas.php')) ?>">Rutas</a>
      <a class="mobile-menu-link <?= is_active('nosotros.php') ? 'is-active' : '' ?>" href="<?= e(base_url('nosotros.php')) ?>">Nosotros</a>
      <a class="mobile-menu-link <?= is_active('contacto.php') ? 'is-active' : '' ?>" href="<?= e(base_url('contacto.php')) ?>">Contacto</a>
    </nav>

    <div class="mobile-menu-footer">
      <a class="mobile-menu-link mobile-menu-account" href="<?= e($accountHref) ?>">
        <span class="material-symbols-rounded" aria-hidden="true">account_circle</span>
        <span><?= e($accountLabel) ?></span>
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
        <a class="btn btn-ghost" href="<?= e(base_url('logout.php')) ?>" style="width:100%;">Cerrar sesión</a>
      <?php endif; ?>
    </div>
  </div>
</div>
