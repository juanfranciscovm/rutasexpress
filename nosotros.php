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
  <section class="about-hero">
    <div class="container">
      <h1 class="about-title">Nosotros</h1>
    </div>
  </section>

  <section class="about-history-band" aria-labelledby="history-title">
    <div class="container">
      <h2 id="history-title" class="about-history-title">Nuestra historia</h2>
      <p class="about-history-text">Rutas Express nace para modernizar la compra de pasajes y el traslado terrestre de larga distancia. Lejos de un esquema corporativo rígido, proyectamos una marca cercana, práctica y accesible para todo tipo de pasajero —desde quien viaja por trabajo hasta quien busca vacaciones—.</p>
    </div>
  </section>

  <section class="about-brand-mv" aria-labelledby="mv-mision-title">
    <div class="container">
      <div class="about-logo-wrap">
        <img src="<?= e(base_url('assets/LOGO COMPLETO A COLOR.png')) ?>" alt="Rutas Express" class="about-logo-img" loading="lazy">
      </div>

      <div class="about-mv-grid">
        <article class="about-mv-card">
          <h2 id="mv-mision-title">Nuestra misión</h2>
          <p>Conectar destinos de larga distancia mediante autobuses cómodos y seguros, ofreciendo una plataforma web sencilla para elegir asientos y gestionar viajes sin complicaciones.</p>
        </article>

        <article class="about-mv-card">
          <h2>Nuestra Visión</h2>
          <p>Ser la línea de autobuses líder en transporte terrestre nacional e internacional, reconocida por su practicidad, flota climatizada y facilidad de reserva digital.</p>
        </article>
      </div>
    </div>
  </section>

  <section class="about-fleet-strip" aria-label="Flota Rutas Express">
    <img src="<?= e(base_url('assets/img/calidad-flota-collage.png')) ?>" alt="Flota de autobuses Rutas Express" class="about-fleet-img" loading="lazy">
  </section>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
