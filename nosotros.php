<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';

$pageTitle = 'Nosotros | Rutas Express';
$pageDescription = 'Conoce la historia, misión, visión y valores de Rutas Express.';
$bodyClass = 'page-about';
$extraCss = ['assets/css/pages/public.css'];

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/header.php';
?>
<main id="contenido" class="site-main">
  <section class="page-banner">
    <div class="container">
      <h1>Nosotros</h1>
    </div>
  </section>

  <section class="section">
    <div class="container story-grid">
      <div class="media-card">
        <img src="<?= e(base_url('assets/bus.png')) ?>" alt="Autobús de Rutas Express" loading="lazy">
      </div>
      <div class="story-content">
        <h2 class="section-title">Nuestra historia</h2>
        <p>Rutas Express nace para modernizar la compra de pasajes y el traslado terrestre de larga distancia. Lejos de un esquema corporativo rígido, proyectamos una marca cercana, práctica y accesible para todo tipo de pasajero —desde quien viaja por trabajo hasta quien busca vacaciones—. Como dice nuestro lema: <strong><?= e(APP_SLOGAN) ?></strong>.</p>
      </div>
    </div>
  </section>

  <section class="section band-soft" aria-labelledby="mv-title">
    <div class="container">
      <div class="mission-vision">
        <article class="mv-panel mv-left">
          <h2 id="mv-title">Nuestra misión</h2>
          <p>Conectar destinos de larga distancia mediante autobuses cómodos y seguros, ofreciendo una plataforma web sencilla para elegir asientos y gestionar viajes sin complicaciones.</p>
        </article>
        <img class="mv-center-img" src="<?= e(base_url('assets/bus.png')) ?>" alt="" aria-hidden="true" loading="lazy">
        <article class="mv-panel mv-right">
          <h2>Nuestra Visión</h2>
          <p>Ser la línea de autobuses líder en transporte terrestre nacional e internacional, reconocida por su practicidad, flota climatizada y facilidad de reserva digital.</p>
        </article>
      </div>
    </div>
  </section>

  <section class="section" aria-labelledby="values-title">
    <div class="container">
      <div class="section-head center">
        <h2 id="values-title">Nuestros Valores</h2>
      </div>
      <div class="values-grid">
        <article class="value-card">
          <div class="value-media"><img src="<?= e(base_url('assets/bus.png')) ?>" alt="" loading="lazy"></div>
          <h3>Viaje a tu Medida</h3>
          <span class="value-tag">FLEXIBILIDAD</span>
          <p>Flexibilidad total. Elige tu asiento interactivo y paga solo por el peso exacto de tu equipaje en kilogramos.</p>
        </article>
        <article class="value-card">
          <div class="value-media"><img src="<?= e(base_url('assets/bus.png')) ?>" alt="" loading="lazy"></div>
          <h3>Seguridad Integral</h3>
          <span class="value-tag">PROTECCIÓN</span>
          <p>Protección total. Validación obligatoria de Cédula o Pasaporte y cuentas blindadas con autenticación 2FA.</p>
        </article>
        <article class="value-card">
          <div class="value-media"><img src="<?= e(base_url('assets/bus.png')) ?>" alt="" loading="lazy"></div>
          <h3>Confort en Ruta</h3>
          <span class="value-tag">COMODIDAD</span>
          <p>Viajes directos sin interrupciones. Unidades Marcopolo G8 con aire acondicionado y paradas estratégicas para comer.</p>
        </article>
        <article class="value-card">
          <div class="value-media"><img src="<?= e(base_url('assets/bus.png')) ?>" alt="" loading="lazy"></div>
          <h3>Cuentas Claras</h3>
          <span class="value-tag">TRANSPARENCIA</span>
          <p>Transparencia ante todo. Reglas directas y penalización fija del 10% si cancelas hasta 4 horas antes de tu viaje.</p>
        </article>
      </div>
    </div>
  </section>

  <section class="about-gallery" aria-label="Galería de la flota Rutas Express">
    <div class="container gallery-strip">
      <div class="gallery-item"><img src="<?= e(base_url('assets/bus.png')) ?>" alt="Unidad de la flota Rutas Express" loading="lazy"></div>
      <div class="gallery-item"><img src="<?= e(base_url('assets/bus.png')) ?>" alt="Autobús en ruta" loading="lazy"></div>
      <div class="gallery-item"><img src="<?= e(base_url('assets/bus.png')) ?>" alt="Autobús de larga distancia" loading="lazy"></div>
      <div class="gallery-item"><img src="<?= e(base_url('assets/bus.png')) ?>" alt="Flota Rutas Express" loading="lazy"></div>
    </div>
  </section>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
