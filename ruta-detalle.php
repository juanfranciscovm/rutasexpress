<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/csrf.php';
require_once __DIR__ . '/config/booking.php';
booking_ensure_session();

$id = (int) ($_GET['id'] ?? 0);
$catalog = [
    1 => [
        'id' => 1, 'origen' => 'Puerto La Cruz', 'destino' => 'Caracas',
        'duracion' => '5 h aprox. · Servicio diurno', 'duracion_num' => '5', 'duracion_unit' => 'HRS',
        'precio' => 25.00, 'tipo' => 'nacional',
        'salida' => '06:30 AM', 'salida_num' => '6', 'salida_ampm' => 'AM',
        'llegada' => '11:30 AM', 'llegada_num' => '11', 'llegada_ampm' => 'AM',
        'unidad' => 'MARCOPOLO G8 PARADISO 1800 DD',
        'descripcion' => 'Servicio diurno con paradas programadas para descanso y alimentación.'
    ],
    2 => [
        'id' => 2, 'origen' => 'Caracas', 'destino' => 'Maracaibo',
        'duracion' => '10 h aprox. · Servicio nocturno', 'duracion_num' => '10', 'duracion_unit' => 'HRS',
        'precio' => 45.00, 'tipo' => 'nacional',
        'salida' => '08:00 PM', 'salida_num' => '8', 'salida_ampm' => 'PM',
        'llegada' => '06:00 AM', 'llegada_num' => '6', 'llegada_ampm' => 'AM',
        'unidad' => 'MARCOPOLO G8 PARADISO 1800 DD',
        'descripcion' => 'Servicio nocturno con cabina climatizada y asientos reclinables.'
    ],
    3 => [
        'id' => 3, 'origen' => 'Valencia', 'destino' => 'Puerto Ordaz',
        'duracion' => '9 h aprox. · Servicio cómodo', 'duracion_num' => '9', 'duracion_unit' => 'HRS',
        'precio' => 38.00, 'tipo' => 'nacional',
        'salida' => '07:00 AM', 'salida_num' => '7', 'salida_ampm' => 'AM',
        'llegada' => '04:00 PM', 'llegada_num' => '4', 'llegada_ampm' => 'PM',
        'unidad' => 'MARCOPOLO G8 PARADISO 1800 DD',
        'descripcion' => 'Ruta ejecutiva con comodidad para larga distancia.'
    ],
    4 => [
        'id' => 4, 'origen' => 'Caracas', 'destino' => 'Bogotá',
        'duracion' => '24 h aprox. · Pasaporte', 'duracion_num' => '24', 'duracion_unit' => 'HRS',
        'precio' => 120.00, 'tipo' => 'internacional',
        'salida' => '05:00 AM', 'salida_num' => '5', 'salida_ampm' => 'AM',
        'llegada' => '05:00 AM', 'llegada_num' => '5', 'llegada_ampm' => 'AM',
        'unidad' => 'MARCOPOLO G8 PARADISO 1800 DD',
        'descripcion' => 'Ruta internacional con control documental. Se exige pasaporte vigente.'
    ],
];

$route = $catalog[$id] ?? null;
try {
    require __DIR__ . '/config/puente.php';
    $stmt = $pdo->prepare("SELECT id_ruta, origen, destino, duracion_estimada, descripcion_ruta, precio_base, es_internacional FROM rutas WHERE id_ruta = ? LIMIT 1");
    $stmt->execute([$id]);
    $r = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($r) {
        $durText = trim((string) ($r['duracion_estimada'] ?: 'Duración estimada'));
        preg_match('/(\d+)/', $durText, $durMatches);
        $fallback = $catalog[(int) $r['id_ruta']] ?? $catalog[2];
        $route = [
            'id' => (int) $r['id_ruta'],
            'origen' => $r['origen'],
            'destino' => $r['destino'],
            'duracion' => $durText,
            'duracion_num' => $durMatches[1] ?? $fallback['duracion_num'],
            'duracion_unit' => $fallback['duracion_unit'],
            'precio' => (float) $r['precio_base'],
            'tipo' => ((int) $r['es_internacional'] === 1) ? 'internacional' : 'nacional',
            'salida' => $fallback['salida'],
            'salida_num' => $fallback['salida_num'],
            'salida_ampm' => $fallback['salida_ampm'],
            'llegada' => $fallback['llegada'],
            'llegada_num' => $fallback['llegada_num'],
            'llegada_ampm' => $fallback['llegada_ampm'],
            'unidad' => $fallback['unidad'],
            'descripcion' => $r['descripcion_ruta'] ?: 'Viaje cómodo y seguro con Rutas Express.',
        ];
    }
} catch (Throwable $e) {}

if (!$route) {
    http_response_code(404);
    $pageTitle = 'Ruta no encontrada | Rutas Express';
    $extraCss = ['assets/css/pages/public.css'];
    require_once __DIR__ . '/includes/head.php';
    require_once __DIR__ . '/includes/header.php';
    echo '<main id="contenido" class="site-main placeholder-page"><div class="container"><div class="placeholder-card card"><p class="eyebrow">Catálogo</p><h1>Ruta no encontrada</h1><p>La ruta solicitada no está disponible.</p><a class="btn btn-primary" href="' . e(base_url('rutas.php')) . '">Ver rutas</a></div></div></main>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$selectedRoute = $route;
$pageTitle = $selectedRoute['origen'] . ' - ' . $selectedRoute['destino'] . ' | Rutas Express';
$pageDescription = 'Detalle de ruta ' . $selectedRoute['origen'] . ' a ' . $selectedRoute['destino'] . ' con Rutas Express.';
$bodyClass = 'page-route-detail';
$extraCss = ['assets/css/pages/public.css', 'assets/css/pages/booking.css'];
$related = array_values(array_filter($catalog, fn($r) => $r['id'] !== $selectedRoute['id']));
$related = array_slice($related, 0, 3);
$reserveHref = base_url('ruta-detalle.php?id=' . urlencode((string) $selectedRoute['id']) . '&reservar=1#seat-modal');

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/header.php';
?>
<main id="contenido" class="site-main">
  <section class="detail-hero-section" aria-labelledby="ruta-seleccionada-heading">
    <div class="container">
      <div class="detail-hero-grid">
        <div class="detail-hero-media">
          <img src="<?= e(base_url('assets/img/bus-ruta-popular.png')) ?>" alt="Autobús de la ruta <?= e($selectedRoute['origen']) ?> a <?= e($selectedRoute['destino']) ?>">
        </div>
        <div class="detail-hero-info">
          <span class="detail-type-badge"><?= e(strtoupper($selectedRoute['tipo'])) ?></span>
          <h1 id="ruta-seleccionada-heading" class="detail-route-heading">
            <span><?= e(strtoupper($selectedRoute['origen'])) ?></span>
            <span class="material-symbols-rounded detail-route-arrow" aria-hidden="true">arrow_forward</span>
            <span><?= e(strtoupper($selectedRoute['destino'])) ?></span>
          </h1>
          <p class="detail-hero-price">$<?= e(number_format((float) $selectedRoute['precio'], 2)) ?></p>
          <a class="btn btn-primary detail-btn-reserve" href="<?= e($reserveHref) ?>">Reservar</a>
        </div>
      </div>

      <div class="detail-specs-grid" aria-label="Especificaciones de la ruta">
        <article class="detail-spec-card">
          <p class="detail-spec-label">DURACIÓN ESTIMADA</p>
          <div class="detail-spec-body">
            <span class="material-symbols-rounded detail-spec-icon" aria-hidden="true">schedule</span>
            <div class="detail-spec-value">
              <span class="detail-spec-num"><?= e($selectedRoute['duracion_num']) ?></span>
              <span class="detail-spec-unit"><?= e($selectedRoute['duracion_unit']) ?></span>
            </div>
          </div>
        </article>

        <article class="detail-spec-card">
          <p class="detail-spec-label">HORA DE SALIDA REF</p>
          <div class="detail-spec-body">
            <span class="material-symbols-rounded detail-spec-icon" aria-hidden="true">event_available</span>
            <div class="detail-spec-value">
              <span class="detail-spec-num"><?= e($selectedRoute['salida_num']) ?></span>
              <span class="detail-spec-unit"><?= e($selectedRoute['salida_ampm']) ?></span>
            </div>
          </div>
        </article>

        <article class="detail-spec-card">
          <p class="detail-spec-label">HORA DE LLEGADA REF</p>
          <div class="detail-spec-body">
            <span class="material-symbols-rounded detail-spec-icon" aria-hidden="true">event_available</span>
            <div class="detail-spec-value">
              <span class="detail-spec-num"><?= e($selectedRoute['llegada_num']) ?></span>
              <span class="detail-spec-unit"><?= e($selectedRoute['llegada_ampm']) ?></span>
            </div>
          </div>
        </article>

        <article class="detail-spec-card">
          <p class="detail-spec-label">UNIDAD DE TRANSPORTE</p>
          <div class="detail-spec-body">
            <span class="material-symbols-rounded detail-spec-icon" aria-hidden="true">directions_bus</span>
            <div class="detail-spec-unit-text"><?= e($selectedRoute['unidad']) ?></div>
          </div>
        </article>
      </div>
    </div>
  </section>

  <section class="detail-desc-section" aria-labelledby="descripcion-heading">
    <div class="container">
      <h2 id="descripcion-heading" class="detail-section-title">Descripción</h2>
      <div class="detail-desc-grid">
        <div class="detail-desc-card">
          <p><?= e($selectedRoute['descripcion']) ?> En Rutas Express priorizamos tu comodidad: la unidad cuenta con climatización, asientos reclinables y atención durante el trayecto.</p>
        </div>
        <div class="detail-desc-card">
          <h3 class="detail-desc-subtitle">DOCUMENTOS REQUERIDOS</h3>
          <p><?= $selectedRoute['tipo'] === 'internacional' ? 'Pasaporte vigente obligatorio para rutas internacionales.' : 'Cédula o DNI, y pasaporte para viajes internacionales.' ?></p>
        </div>
      </div>
    </div>
  </section>

  <section class="detail-info-band" aria-labelledby="info-viaje-heading">
    <div class="container">
      <h2 id="info-viaje-heading" class="detail-info-band-title">INFORMACIÓN SOBRE EL VIAJE</h2>
      <div class="detail-info-grid">
        <article class="detail-info-item">
          <div class="detail-info-circle" aria-hidden="true">
            <span class="material-symbols-rounded">confirmation_number</span>
          </div>
          <h3>RESERVAS</h3>
          <p>Puedes reservar desde 20 días antes de la salida.</p>
        </article>
        <article class="detail-info-item">
          <div class="detail-info-circle" aria-hidden="true">
            <span class="material-symbols-rounded">luggage</span>
          </div>
          <h3>PESO</h3>
          <p>Puedes declarar el peso de tu equipaje durante la reserva.</p>
        </article>
        <article class="detail-info-item">
          <div class="detail-info-circle" aria-hidden="true">
            <span class="material-symbols-rounded">restaurant</span>
          </div>
          <h3>COMIDA</h3>
          <p>No se vende comida dentro del transporte.</p>
        </article>
      </div>
    </div>
  </section>

  <section class="detail-related-section" aria-labelledby="relacionadas-heading">
    <div class="container">
      <h2 id="relacionadas-heading" class="detail-section-title">También te puede gustar</h2>
      <div class="detail-related-grid">
        <?php foreach ($related as $route): ?>
          <?php require __DIR__ . '/includes/route-card.php'; ?>
        <?php endforeach; ?>
        <?php $route = $selectedRoute; ?>
      </div>
    </div>
  </section>
</main>
<?php if (isset($_GET['reservar'])) { require __DIR__ . '/includes/seat-modal.php'; } ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
