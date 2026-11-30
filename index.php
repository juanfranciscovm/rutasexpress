<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';

$pageTitle = 'Rutas Express | Es posma de larga distancia';
$pageDescription = 'Reserva y compra pasajes de larga distancia con Rutas Express. Flota climatizada, selección de asiento y viajes seguros.';
$bodyClass = 'page-home';
$extraCss = ['assets/css/pages/public.css'];

$popularRoutes = [
    ['id' => '1', 'origen' => 'Puerto La Cruz', 'destino' => 'Caracas', 'duracion' => '5 h aprox. · Servicio diurno', 'precio' => 25.00, 'tipo' => 'nacional'],
    ['id' => '2', 'origen' => 'Caracas', 'destino' => 'Maracaibo', 'duracion' => '10 h aprox. · Servicio nocturno', 'precio' => 45.00, 'tipo' => 'nacional'],
    ['id' => '3', 'origen' => 'Valencia', 'destino' => 'Puerto Ordaz', 'duracion' => '9 h aprox. · Servicio cómodo', 'precio' => 38.00, 'tipo' => 'nacional'],
    ['id' => '4', 'origen' => 'Caracas', 'destino' => 'Bogotá', 'duracion' => 'Ruta internacional · Pasaporte', 'precio' => 120.00, 'tipo' => 'internacional'],
];

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/header.php';
?>
<main id="contenido" class="site-main">
  <section class="home-hero">
    <div class="container hero-grid">
      <div class="hero-copy">
        <p class="eyebrow">Viajes de larga distancia</p>
        <h1>Tu próximo destino comienza con Rutas Express</h1>
        <p>Compra y reserva pasajes nacionales e internacionales con la comodidad de nuestra flota Marcopolo G8 Paradiso 1800 DD. <strong>Es posma de larga distancia.</strong></p>
        <div style="display:flex; flex-wrap:wrap; gap:0.75rem; align-items:center;">
          <a class="btn btn-primary" href="<?= e(base_url('rutas.php')) ?>">Ver rutas</a>
          <?php /* BOTÓN TEMPORAL DE PRUEBA (quitar en producción): acceso directo al Panel Administrativo */ ?>
          <a class="btn btn-ghost btn-sm" href="<?= e(base_url('admin/index.php')) ?>" title="Acceso temporal de prueba al Panel Administrativo">
            <span class="material-symbols-rounded" aria-hidden="true" style="font-size:18px;">admin_panel_settings</span>
            Panel Admin (Prueba)
          </a>
        </div>
      </div>
      <div class="hero-visual" aria-hidden="true">
        <img src="<?= e(base_url('assets/bus.png')) ?>" alt="Autobús Marcopolo G8 de Rutas Express" width="1024" height="512" loading="eager">
      </div>
    </div>
  </section>

  <section class="section" aria-labelledby="popular-title">
    <div class="container">
      <div class="section-head center">
        <p class="eyebrow">Lo más popular</p>
        <h2 id="popular-title">Rutas de larga distancia</h2>
      </div>
      <div class="card-grid-4" id="popular-routes">
        <?php foreach ($popularRoutes as $route): ?>
          <?php require __DIR__ . '/includes/route-card.php'; ?>
        <?php endforeach; ?>
      </div>
      <div class="carousel-controls">
        <button class="carousel-btn" type="button" data-carousel="prev" data-carousel-target="popular-routes" aria-label="Ver rutas anteriores"><span class="material-symbols-rounded" aria-hidden="true">arrow_back</span></button>
        <button class="carousel-btn" type="button" data-carousel="next" data-carousel-target="popular-routes" aria-label="Ver rutas siguientes"><span class="material-symbols-rounded" aria-hidden="true">arrow_forward</span></button>
      </div>
      <div class="section-cta">
        <a class="btn btn-secondary" href="<?= e(base_url('rutas.php')) ?>">Ver más</a>
      </div>
    </div>
  </section>

  <section class="section band-soft" aria-labelledby="suggestion-title">
    <div class="container split-grid">
      <div class="media-card media-contain">
        <img src="<?= e(base_url('assets/bus.png')) ?>" alt="Autobús de larga distancia Rutas Express" loading="lazy">
      </div>
      <div>
        <p class="eyebrow">Sugerencia al cliente</p>
        <h2 id="suggestion-title" class="section-title">Confort que se siente en cada kilómetro</h2>
        <p class="section-lead">Viaja en unidades Marcopolo G8 con aire acondicionado, asientos reclinables y paradas estratégicas planificadas. Selecciona tu asiento, gestiona tu equipaje y viaja con la tranquilidad de un servicio pensado para largas distancias.</p>
      </div>
    </div>
  </section>

  <section class="section" aria-labelledby="service-title">
    <div class="container">
      <div class="section-head center">
        <p class="eyebrow">Servicio principal</p>
        <h2 id="service-title">Elige tu próxima ruta</h2>
      </div>
      <div class="service-circles">
        <a class="service-circle" href="<?= e(base_url('rutas.php?tipo=nacional')) ?>">
          <span class="service-circle-visual"><img src="<?= e(base_url('assets/bus.png')) ?>" alt="" loading="lazy"></span>
          <span>Ruta Nacional</span>
        </a>
        <a class="service-circle" href="<?= e(base_url('rutas.php?tipo=internacional')) ?>">
          <span class="service-circle-visual"><img src="<?= e(base_url('assets/bus.png')) ?>" alt="" loading="lazy" style="object-position:right center;"></span>
          <span>Ruta Internacional</span>
        </a>
      </div>
    </div>
  </section>

  <section class="section band-soft" aria-labelledby="distinguish-title">
    <div class="container">
      <div class="section-head center">
        <p class="eyebrow">Lo que nos distingue</p>
        <h2 id="distinguish-title">La calidad es nuestra prioridad</h2>
      </div>
      <div class="feature-grid">
        <article class="feature-item">
          <div class="feature-icon"><span class="material-symbols-rounded" aria-hidden="true">ac_unit</span></div>
          <h3>Flota climatizada</h3>
          <p>Unidades Marcopolo G8 con aire acondicionado y confort para viajes de larga distancia.</p>
        </article>
        <article class="feature-item">
          <div class="feature-icon"><span class="material-symbols-rounded" aria-hidden="true">event_seat</span></div>
          <h3>Selección de asiento</h3>
          <p>Elige tu puesto General o VIP desde el mapa visual antes de confirmar tu reserva.</p>
        </article>
        <article class="feature-item">
          <div class="feature-icon"><span class="material-symbols-rounded" aria-hidden="true">receipt_long</span></div>
          <h3>Transparencia total</h3>
          <p>Reglas claras: reserva con 20 días, pago 24 h antes y cancelación con 10% de comisión.</p>
        </article>
        <article class="feature-item">
          <div class="feature-icon"><span class="material-symbols-rounded" aria-hidden="true">verified_user</span></div>
          <h3>Seguridad 2FA</h3>
          <p>Protege tu cuenta con verificación en dos pasos y gestiona tus documentos con confianza.</p>
        </article>
      </div>
    </div>
  </section>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
