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
    $stmt = $pdo->prepare("SELECT id_ruta, origen, destino, duracion_estimada, descripcion_ruta, precio_base, precio_vip, es_internacional, imagen_url, hora_salida, hora_llegada FROM rutas WHERE id_ruta = ? AND COALESCE(activo, 1) = 1 LIMIT 1");
    $stmt->execute([$id]);
    $r = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($r) {
        $durText = trim((string) ($r['duracion_estimada'] ?: 'Duración estimada'));
        preg_match('/(\d+)/', $durText, $durMatches);
        $fallback = $catalog[(int) $r['id_ruta']] ?? $catalog[2];
        $precioBase = (float) $r['precio_base'];
        $precioVip = isset($r['precio_vip']) && $r['precio_vip'] !== null ? (float) $r['precio_vip'] : ($precioBase + 15.0);
        $horaSalidaRaw = !empty($r['hora_salida']) ? substr((string) $r['hora_salida'], 0, 5) : null;
        $horaLlegadaRaw = !empty($r['hora_llegada']) ? substr((string) $r['hora_llegada'], 0, 5) : null;
        $formatTime = static function (?string $hhmm, string $fallbackFull, string $fallbackNum, string $fallbackAmpm): array {
            if (!$hhmm || strpos($hhmm, ':') === false) {
                return [$fallbackFull, $fallbackNum, $fallbackAmpm];
            }
            [$h, $m] = array_map('intval', explode(':', $hhmm));
            $ampm = $h >= 12 ? 'PM' : 'AM';
            $h12 = $h % 12;
            if ($h12 === 0) $h12 = 12;
            $num = sprintf('%d:%02d', $h12, $m);
            return [$num . ' ' . $ampm, $num, $ampm];
        };
        [$salidaFull, $salidaNum, $salidaAmpm] = $formatTime($horaSalidaRaw, $fallback['salida'], $fallback['salida_num'], $fallback['salida_ampm']);
        [$llegadaFull, $llegadaNum, $llegadaAmpm] = $formatTime($horaLlegadaRaw, $fallback['llegada'], $fallback['llegada_num'], $fallback['llegada_ampm']);

        $route = [
            'id' => (int) $r['id_ruta'],
            'origen' => $r['origen'],
            'destino' => $r['destino'],
            'duracion' => $durText,
            'duracion_num' => $durMatches[1] ?? $fallback['duracion_num'],
            'duracion_unit' => $fallback['duracion_unit'],
            'precio' => $precioBase,
            'precio_vip' => $precioVip,
            'tipo' => ((int) $r['es_internacional'] === 1) ? 'internacional' : 'nacional',
            'imagen_url' => !empty($r['imagen_url']) ? $r['imagen_url'] : 'assets/img/bus-ruta-popular.png',
            'salida' => $salidaFull,
            'salida_num' => $salidaNum,
            'salida_ampm' => $salidaAmpm,
            'llegada' => $llegadaFull,
            'llegada_num' => $llegadaNum,
            'llegada_ampm' => $llegadaAmpm,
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
$extraCss = ['assets/css/pages/public.css', 'assets/css/pages/booking.css', 'assets/css/modal-asientos.css', 'assets/css/post-compra.css'];
$related = [];
try {
    if (isset($pdo) && $pdo instanceof PDO) {
        $relStmt = $pdo->prepare("
            SELECT id_ruta, origen, destino, duracion_estimada, precio_base, es_internacional, imagen_url
            FROM rutas
            WHERE id_ruta <> ? AND COALESCE(activo, 1) = 1
            ORDER BY id_ruta ASC
            LIMIT 3
        ");
        $relStmt->execute([$selectedRoute['id']]);
        foreach ($relStmt->fetchAll(PDO::FETCH_ASSOC) as $rr) {
            $related[] = [
                'id' => (int) $rr['id_ruta'],
                'origen' => $rr['origen'],
                'destino' => $rr['destino'],
                'duracion' => $rr['duracion_estimada'] ?: 'Duración estimada',
                'precio' => (float) $rr['precio_base'],
                'tipo' => ((int) $rr['es_internacional'] === 1) ? 'internacional' : 'nacional',
                'imagen_url' => !empty($rr['imagen_url']) ? $rr['imagen_url'] : 'assets/img/bus-ruta-popular.png',
                'popular' => false,
                'vendida' => false,
            ];
        }
    }
} catch (Throwable $e) {}
if (!$related) {
    $related = array_values(array_filter($catalog, fn($r) => $r['id'] !== $selectedRoute['id']));
    $related = array_slice($related, 0, 3);
}
$reserveHref = base_url('ruta-detalle.php?id=' . urlencode((string) $selectedRoute['id']) . '&reservar=1#seat-modal');

require_once __DIR__ . '/config/rutas_analytics.php';
booking_ensure_session();
$uCur = current_user();
re_log_route_event(
    $pdo ?? null,
    $uCur ? (int) $uCur['id'] : null,
    'vista',
    (int) $selectedRoute['id'],
    null,
    $selectedRoute
);

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/header.php';
?>
<main id="contenido" class="site-main">
  <section class="detail-hero-section" aria-labelledby="ruta-seleccionada-heading">
    <div class="container">
      <div class="detail-hero-grid">
        <div class="detail-hero-media">
          <img src="<?= e(base_url(!empty($selectedRoute['imagen_url']) ? $selectedRoute['imagen_url'] : 'assets/img/bus-ruta-popular.png')) ?>" alt="Autobús de la ruta <?= e($selectedRoute['origen']) ?> a <?= e($selectedRoute['destino']) ?>">
        </div>
        <div class="detail-hero-info">
          <span class="detail-type-badge"><?= e(strtoupper($selectedRoute['tipo'])) ?></span>
          <h1 id="ruta-seleccionada-heading" class="detail-route-heading">
            <span><?= e(strtoupper($selectedRoute['origen'])) ?></span>
            <span class="material-symbols-rounded detail-route-arrow" aria-hidden="true">arrow_forward</span>
            <span><?= e(strtoupper($selectedRoute['destino'])) ?></span>
          </h1>
          <p class="detail-hero-price">$<?= e(number_format((float) $selectedRoute['precio'], 2)) ?></p>
          <a
            class="btn btn-primary detail-btn-reserve"
            href="<?= e($reserveHref) ?>"
            data-open-seat-modal
            data-route-id="<?= e((string) $selectedRoute['id']) ?>"
            data-origen="<?= e($selectedRoute['origen']) ?>"
            data-destino="<?= e($selectedRoute['destino']) ?>"
            data-price-general="<?= e(number_format((float) $selectedRoute['precio'], 2, '.', '')) ?>"
            data-price-vip="<?= e(number_format((float) ($selectedRoute['precio_vip'] ?? ($selectedRoute['precio'] + 15.0)), 2, '.', '')) ?>"
          >Reservar</a>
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
<!-- Modal Sobrepuesto (Overlay) 3D de Selección Múltiple de Asientos -->
<div
  class="re-seat-overlay"
  id="re-seat-overlay"
  aria-hidden="true"
  data-api-available="<?= e(base_url('api/asientos_disponibles.php')) ?>"
  data-api-reserve="<?= e(base_url('api/reservar_asiento.php')) ?>"
>
  <div
    class="re-seat-modal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="re-seat-modal-title"
    data-cabin-theme="general"
  >
    <button class="re-modal-close" type="button" aria-label="Cerrar selector de asientos" data-modal-close>&times;</button>

    <div class="re-modal-left">
      <div class="re-left-topbar">
        <div>
          <h2 class="re-modal-title" id="re-seat-modal-title">Mapa de asientos</h2>
          <p class="re-modal-subtitle" data-cabin-subtitle>Primer Piso</p>
        </div>

        <div class="re-floor-switch" role="group" aria-label="Seleccionar piso y clase de asiento">
          <button class="re-floor-btn" type="button" data-floor-target="vip" aria-pressed="false">Asiento VIP</button>
          <button class="re-floor-btn is-active" type="button" data-floor-target="general" aria-pressed="true">Asiento General</button>
        </div>
      </div>

      <div class="re-bus-3d-stage" data-bus-3d-stage>
        <span class="re-cam-hint">Arrastra para rotar · Rueda para zoom</span>
        <div class="re-camera-controls" aria-label="Controles de cámara 3D">
          <button class="re-cam-btn" type="button" data-cam-zoom="in" aria-label="Acercar cámara">+</button>
          <button class="re-cam-btn" type="button" data-cam-zoom="out" aria-label="Alejar cámara">&minus;</button>
          <button class="re-cam-btn" type="button" data-cam-reset>Centrar vista</button>
        </div>
      </div>

      <div class="re-seat-legend" aria-label="Leyenda de estados de asiento">
        <span class="re-legend-item"><span class="re-legend-dot is-available" aria-hidden="true"></span> Disponible</span>
        <span class="re-legend-item"><span class="re-legend-dot is-occupied" aria-hidden="true"></span> Ocupado</span>
        <span class="re-legend-item"><span class="re-legend-dot is-selected" aria-hidden="true"></span> Seleccionado</span>
      </div>
    </div>

    <aside class="re-modal-right" aria-label="Resumen de reserva">
      <p class="re-panel-brand">Rutas Express</p>

      <div class="re-panel-head-row">
        <h3 class="re-panel-heading">Elige tu<br>asiento</h3>
        <p class="re-panel-price" data-panel-price>$<?= e(number_format((float) $selectedRoute['precio'], 2)) ?></p>
      </div>

      <p class="re-panel-meta" data-panel-meta><?= e($selectedRoute['origen']) ?> → <?= e($selectedRoute['destino']) ?> • Sin asientos seleccionados • 20 kg</p>

      <div class="re-seat-chips" data-seat-chips aria-live="polite">
        <span class="re-seat-chip-empty">Haz clic en los asientos 3D para agregarlos a tu orden.</span>
      </div>

      <button class="re-confirm-btn" type="button" data-confirm-seat disabled>Reservar</button>

      <div class="re-panel-divider" aria-hidden="true"></div>

      <div>
        <p class="re-luggage-title">Equipaje</p>
        <div class="re-luggage-body">
          <div class="re-luggage-icons" aria-hidden="true">
            <svg width="42" height="52" viewBox="0 0 42 52" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M15 10V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v5"/>
              <rect x="8" y="10" width="26" height="34" rx="5"/>
              <path d="M15 17v20M21 17v20M27 17v20"/>
              <circle cx="13" cy="47" r="2.2"/>
              <circle cx="29" cy="47" r="2.2"/>
            </svg>
            <svg width="34" height="34" viewBox="0 0 34 34" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M12 10V7a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v3"/>
              <rect x="4" y="10" width="26" height="19" rx="4"/>
            </svg>
          </div>

          <div class="re-luggage-steppers">
            <div class="re-stepper" aria-label="Maleta grande (15 kg cada una)">
              <button class="re-stepper-btn" type="button" data-luggage-type="maleta" data-luggage-step="1" aria-label="Agregar maleta grande">+</button>
              <span class="re-stepper-val" data-luggage-val="maleta">1</span>
              <button class="re-stepper-btn" type="button" data-luggage-type="maleta" data-luggage-step="-1" aria-label="Quitar maleta grande">&minus;</button>
            </div>
            <div class="re-stepper" aria-label="Equipaje de mano (5 kg cada uno)">
              <button class="re-stepper-btn" type="button" data-luggage-type="mano" data-luggage-step="1" aria-label="Agregar equipaje de mano">+</button>
              <span class="re-stepper-val" data-luggage-val="mano">1</span>
              <button class="re-stepper-btn" type="button" data-luggage-type="mano" data-luggage-step="-1" aria-label="Quitar equipaje de mano">&minus;</button>
            </div>
          </div>
        </div>
      </div>

      <div class="re-status-banner" data-status-banner role="status" aria-live="polite">
        Selecciona un asiento disponible en el mapa.
      </div>
    </aside>
  </div>
</div>

<script type="importmap">
  {
    "imports": {
      "three": "https://unpkg.com/three@0.169.0/build/three.module.js",
      "three/addons/": "https://unpkg.com/three@0.169.0/examples/jsm/"
    }
  }
</script>
<script src="<?= e(asset_url('assets/js/post-compra.js')) ?>" defer></script>
<script type="module" src="<?= e(asset_url('assets/js/modal-asientos.js')) ?>"></script>
<?php if (isset($_GET['reservar'])) { require __DIR__ . '/includes/seat-modal.php'; } ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
