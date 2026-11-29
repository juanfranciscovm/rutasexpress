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
        <img src="<?= e(base_url('assets/PARADAISO G8 1800 DD - RUTAS EXPRESS.png')) ?>" alt="Autobús Rutas Express en ruta" loading="lazy">
      </div>
      <div class="story-content">
        <p class="eyebrow">Nuestra historia</p>
        <h2 class="section-title">Movemos destinos con compromiso y cercanía</h2>
        <p>Rutas Express nació para conectar ciudades y personas con un servicio de transporte terrestre confiable, cómodo y transparente. Desde Puerto La Cruz, llevamos a nuestros pasajeros a destinos nacionales e internacionales con una flota pensada para el largo recorrido.</p>
        <p>Creemos que viajar bien es parte del destino. Por eso cuidamos cada detalle: unidades climatizadas, selección de asientos, reglas claras y atención humana. <strong><?= e(APP_SLOGAN) ?></strong>.</p>
      </div>
    </div>
  </section>

  <section class="section band-soft" aria-labelledby="mv-title">
    <div class="container">
      <div class="section-head center">
        <p class="eyebrow">Nuestro propósito</p>
        <h2 id="mv-title">Misión y visión</h2>
      </div>
      <div class="mission-vision">
        <article class="mv-panel mv-left">
          <h3>Nuestra misión</h3>
          <p>Brindar experiencias de viaje seguras, cómodas y puntuales, conectando destinos con un servicio transparente, tecnología útil y atención cercana para cada pasajero.</p>
        </article>
        <div class="mv-center-img" aria-hidden="true">
          <span class="material-symbols-rounded">route</span>
        </div>
        <article class="mv-panel mv-right">
          <h3>Nuestra visión</h3>
          <p>Ser la plataforma de transporte terrestre de larga distancia preferida en la región, reconocida por la calidad de su flota, la confianza de sus procesos y la calidez de su servicio.</p>
        </article>
      </div>
    </div>
  </section>

  <section class="section" aria-labelledby="values-title">
    <div class="container">
      <div class="section-head center">
        <p class="eyebrow">Lo que nos guía</p>
        <h2 id="values-title">Nuestros valores</h2>
      </div>
      <div class="values-grid">
        <article class="value-card">
          <div class="feature-icon"><span class="material-symbols-rounded" aria-hidden="true">tune</span></div>
          <span class="value-tag">FLEXIBILIDAD</span>
          <h3>Viaje a tu medida</h3>
          <p>Te damos opciones para elegir ruta, asiento y equipaje según la necesidad de tu viaje.</p>
        </article>
        <article class="value-card">
          <div class="feature-icon"><span class="material-symbols-rounded" aria-hidden="true">shield</span></div>
          <span class="value-tag">PROTECCIÓN</span>
          <h3>Seguridad integral</h3>
          <p>Cuidamos tu información y tu experiencia con procesos claros y verificación de cuenta.</p>
        </article>
        <article class="value-card">
          <div class="feature-icon"><span class="material-symbols-rounded" aria-hidden="true">airline_seat_recline_extra</span></div>
          <span class="value-tag">COMODIDAD</span>
          <h3>Confort en ruta</h3>
          <p>Nuestra flota climatizada y los asientos reclinables hacen más agradable cada trayecto.</p>
        </article>
        <article class="value-card">
          <div class="feature-icon"><span class="material-symbols-rounded" aria-hidden="true">request_quote</span></div>
          <span class="value-tag">TRANSPARENCIA</span>
          <h3>Cuentas claras</h3>
          <p>Precios, reglas de pago y cancelación visibles antes de confirmar tu reserva.</p>
        </article>
      </div>

      <div class="gallery-strip" aria-label="Galería de la experiencia Rutas Express">
        <div class="gallery-item"><span class="material-symbols-rounded" aria-hidden="true">directions_bus</span></div>
        <div class="gallery-item"><span class="material-symbols-rounded" aria-hidden="true">map</span></div>
        <div class="gallery-item"><span class="material-symbols-rounded" aria-hidden="true">groups</span></div>
        <div class="gallery-item"><span class="material-symbols-rounded" aria-hidden="true">luggage</span></div>
      </div>
    </div>
  </section>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
