<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/booking.php';
booking_ensure_session();

$codigo = trim((string) ($_GET['codigo'] ?? ''));
$requestedSeat = trim((string) ($_GET['asiento'] ?? ''));

$routesCatalog = [
    1 => ['origen' => 'Puerto La Cruz', 'destino' => 'Caracas',       'orig_code' => 'PLC', 'dest_code' => 'CCS', 'orig_term' => 'Terminal de Puerto La Cruz', 'dest_term' => 'Terminal La Bandera',        'duracion' => '5 h aprox.',  'salida' => '06:30 AM', 'llegada' => '11:30 AM'],
    2 => ['origen' => 'Caracas',        'destino' => 'Maracaibo',     'orig_code' => 'CCS', 'dest_code' => 'MAR', 'orig_term' => 'Terminal La Bandera',        'dest_term' => 'Terminal de Maracaibo',      'duracion' => '10 h aprox.', 'salida' => '08:00 PM', 'llegada' => '06:00 AM'],
    3 => ['origen' => 'Valencia',       'destino' => 'Puerto Ordaz',  'orig_code' => 'VLN', 'dest_code' => 'PZO', 'orig_term' => 'Terminal Big Low Center',    'dest_term' => 'Terminal de Puerto Ordaz',   'duracion' => '9 h aprox.',  'salida' => '07:00 AM', 'llegada' => '04:00 PM'],
    4 => ['origen' => 'Caracas',        'destino' => 'Bogotá',        'orig_code' => 'CCS', 'dest_code' => 'BOG', 'orig_term' => 'Terminal La Bandera',        'dest_term' => 'Terminal Salitre Bogotá',    'duracion' => '24 h aprox.', 'salida' => '05:00 AM', 'llegada' => '05:00 AM'],
];

$cityCode = static function (string $city): string {
    $clean = strtoupper(preg_replace('/[^A-Za-z]/', '', iconv('UTF-8', 'ASCII//TRANSLIT', $city) ?: $city));
    return substr($clean . 'XXX', 0, 3);
};

// Base URL dinámica para QR escaneable en red local / producción
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$appOrigin = defined('APP_URL') ? rtrim((string) APP_URL, '/') : ($scheme . '://' . $host);

$tickets = [];
$orderMeta = [
    'codigo_orden' => $codigo !== '' ? $codigo : 'ORD-DEMO01',
    'pasajero'     => current_user()['username'] ?? 'Pasajero Rutas Express',
    'fecha'        => date('d M Y'),
    'unidad'       => 'Marcopolo G8 1800 DD',
];

// 1) Consulta real en MySQL por codigo_orden o codigo_reserva (funciona sin sesión al escanear QR)
if ($codigo !== '') {
    try {
        require __DIR__ . '/config/puente.php';
        if (isset($pdo) && $pdo instanceof PDO) {
            $stmt = $pdo->prepare(
                "SELECT ra.*, r.origen, r.destino, r.duracion_estimada, u.username AS usuario_nombre
                 FROM reservas_asientos ra
                 LEFT JOIN rutas r ON r.id_ruta = ra.ruta_id
                 LEFT JOIN usuarios u ON u.id_usuario = ra.usuario_id
                 WHERE (ra.codigo_orden = ? OR ra.codigo_reserva = ?) AND ra.estado = 'confirmada'
                 ORDER BY ra.numero_asiento ASC"
            );
            $stmt->execute([$codigo, $codigo]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if ($rows) {
                $firstRow = $rows[0];
                $orderMeta['codigo_orden'] = (string) ($firstRow['codigo_orden'] ?: $codigo);
                if (!empty($firstRow['usuario_nombre'])) {
                    $orderMeta['pasajero'] = (string) $firstRow['usuario_nombre'];
                }
                if (!empty($firstRow['creado_en'])) {
                    $orderMeta['fecha'] = date('d M Y', strtotime((string) $firstRow['creado_en']));
                }

                foreach ($rows as $row) {
                    $rid = (int) $row['ruta_id'];
                    $ref = $routesCatalog[$rid] ?? $routesCatalog[2];
                    $orig = (string) ($row['origen'] ?: $ref['origen']);
                    $dest = (string) ($row['destino'] ?: $ref['destino']);
                    $seatNum = (string) $row['numero_asiento'];
                    $loc = (string) ($row['codigo_reserva'] ?: ($orderMeta['codigo_orden'] . '-' . $seatNum));

                    $tickets[] = [
                        'codigo_orden'     => $orderMeta['codigo_orden'],
                        'localizador'      => $loc,
                        'origen'           => $orig,
                        'destino'          => $dest,
                        'origen_code'      => $ref['orig_code'] ?? $cityCode($orig),
                        'destino_code'     => $ref['dest_code'] ?? $cityCode($dest),
                        'origen_terminal'  => $ref['orig_term'] ?? ('Terminal de ' . $orig),
                        'destino_terminal' => $ref['dest_term'] ?? ('Terminal de ' . $dest),
                        'duracion'         => (string) ($row['duracion_estimada'] ?: $ref['duracion']),
                        'salida'           => $ref['salida'],
                        'llegada'          => $ref['llegada'],
                        'fecha'            => $orderMeta['fecha'],
                        'pasajero'         => $orderMeta['pasajero'],
                        'asiento'          => $seatNum,
                        'piso'             => (int) $row['piso'],
                        'clase'            => (string) $row['clase'],
                        'unidad'           => $orderMeta['unidad'],
                        'precio'           => (float) $row['precio_total'],
                        'qr_url'           => $appOrigin . base_url('boleto.php?codigo=' . urlencode($orderMeta['codigo_orden']) . '&asiento=' . urlencode($seatNum)),
                    ];
                }
            }
        }
    } catch (Throwable $e) {
        // Fallback a sesión si MySQL no está disponible
    }
}

// 2) Fallback desde sesión PHP (si acaba de comprar en modo demo o checkout)
if (count($tickets) === 0 && $codigo !== '' && !empty($_SESSION['re_orders'][$codigo])) {
    $ord = $_SESSION['re_orders'][$codigo];
    $rid = (int) ($ord['ruta_id'] ?? 2);
    $ref = $routesCatalog[$rid] ?? $routesCatalog[2];
    $orderMeta['codigo_orden'] = (string) ($ord['codigo_orden'] ?? $codigo);
    $orderMeta['pasajero'] = (string) ($ord['pasajero'] ?? $orderMeta['pasajero']);
    $orderMeta['fecha'] = !empty($ord['creado_en']) ? date('d M Y', strtotime((string) $ord['creado_en'])) : $orderMeta['fecha'];

    foreach (($ord['asientos'] ?? []) as $s) {
        $orig = (string) ($s['origen'] ?? $ref['origen']);
        $dest = (string) ($s['destino'] ?? $ref['destino']);
        $seatLabel = (string) ($s['asiento_label'] ?? $s['numero_asiento'] ?? '12');
        $loc = $orderMeta['codigo_orden'] . '-' . $seatLabel;
        $tickets[] = [
            'codigo_orden'     => $orderMeta['codigo_orden'],
            'localizador'      => $loc,
            'origen'           => $orig,
            'destino'          => $dest,
            'origen_code'      => $cityCode($orig),
            'destino_code'     => $cityCode($dest),
            'origen_terminal'  => $ref['orig_term'] ?? ('Terminal de ' . $orig),
            'destino_terminal' => $ref['dest_term'] ?? ('Terminal de ' . $dest),
            'duracion'         => $ref['duracion'],
            'salida'           => (string) ($s['salida'] ?? $ref['salida']),
            'llegada'          => $ref['llegada'],
            'fecha'            => !empty($s['fecha']) ? date('d M Y', strtotime((string) $s['fecha'])) : $orderMeta['fecha'],
            'pasajero'         => $orderMeta['pasajero'],
            'asiento'          => $seatLabel,
            'piso'             => (int) ($s['piso'] ?? 1),
            'clase'            => (string) ($s['clase'] ?? 'General'),
            'unidad'           => $orderMeta['unidad'],
            'precio'           => (float) ($s['precio'] ?? 45.00),
            'qr_url'           => $appOrigin . base_url('boleto.php?codigo=' . urlencode($orderMeta['codigo_orden']) . '&asiento=' . urlencode($seatLabel)),
        ];
    }
}

// 3) Fallback de demostración si se abre boleto.php sin código
if (count($tickets) === 0) {
    $ref = $routesCatalog[2];
    $loc = 'RE-42-9081273-C';
    $tickets[] = [
        'codigo_orden'     => $orderMeta['codigo_orden'],
        'localizador'      => $loc,
        'origen'           => $ref['origen'],
        'destino'          => $ref['destino'],
        'origen_code'      => $ref['orig_code'],
        'destino_code'     => $ref['dest_code'],
        'origen_terminal'  => $ref['orig_term'],
        'destino_terminal' => $ref['dest_term'],
        'duracion'         => $ref['duracion'],
        'salida'           => $ref['salida'],
        'llegada'          => $ref['llegada'],
        'fecha'            => $orderMeta['fecha'],
        'pasajero'         => $orderMeta['pasajero'],
        'asiento'          => '12',
        'piso'             => 1,
        'clase'            => 'General',
        'unidad'           => $orderMeta['unidad'],
        'precio'           => 45.00,
        'qr_url'           => $appOrigin . base_url('boleto.php?codigo=' . urlencode($orderMeta['codigo_orden']) . '&asiento=12'),
    ];
}

// Selección inicial si viene ?asiento=... en la URL (al escanear QR)
$initialIndex = 0;
if ($requestedSeat !== '') {
    foreach ($tickets as $idx => $t) {
        if ((string) $t['asiento'] === $requestedSeat) {
            $initialIndex = $idx;
            break;
        }
    }
}
$activeTicket = $tickets[$initialIndex];

$pageTitle = 'Tu Boleto Digital (' . $orderMeta['codigo_orden'] . ') | Rutas Express';
$pageDescription = 'Boleto digital de abordaje Rutas Express con código QR y pase en PDF.';
$bodyClass = 'page-boleto';
$playAnim = isset($_GET['anim']) && $_GET['anim'] === '1';
$extraCss = ['assets/css/pages/boleto.css'];
if ($playAnim) {
    $extraCss[] = 'assets/css/post-compra.css';
}

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/header.php';
?>
<main id="contenido" class="site-main">
  <div class="container boleto-shell">
    <header class="boleto-page-head">
      <div>
        <h1 class="boleto-page-title">Tu Boleto Digital</h1>
        <p class="boleto-page-sub">Orden <strong><?= e($orderMeta['codigo_orden']) ?></strong> · <?= count($tickets) ?> <?= count($tickets) === 1 ? 'pasaje emitido' : 'pasajes emitidos' ?></p>
      </div>
      <a class="btn btn-ghost" href="<?= e(base_url('rutas.php')) ?>">Explorar más rutas</a>
    </header>

    <!-- Selector dinámico de asientos comprados -->
    <div class="boleto-tabs" role="tablist" aria-label="Boletos de esta compra">
      <?php foreach ($tickets as $idx => $tk): ?>
        <button
          type="button"
          class="boleto-tab <?= $tk['clase'] === 'VIP' ? 'is-vip' : '' ?> <?= $idx === $initialIndex ? 'is-active' : '' ?>"
          role="tab"
          aria-selected="<?= $idx === $initialIndex ? 'true' : 'false' ?>"
          data-ticket-tab="<?= (int) $idx ?>"
        >
          <span class="boleto-tab-dot" aria-hidden="true"></span>
          <span>Asiento <?= e((string) $tk['asiento']) ?> · <?= e($tk['clase']) ?></span>
        </button>
      <?php endforeach; ?>
    </div>

    <!-- Boleto Horizontal (2 Zonas + Troquel Vertical + Tema Invertido Automático) -->
    <article class="ticket-card" aria-label="Boleto digital de abordaje">
      <!-- Zona Izquierda: Cuerpo Principal -->
      <section class="ticket-main">
        <div class="ticket-head">
          <div class="ticket-brand">
            <img
              class="ticket-logo-light-theme"
              src="<?= e(base_url('assets/LOGO COMPLETO BLANCO.png')) ?>"
              alt="Rutas Express"
            >
            <img
              class="ticket-logo-dark-theme"
              src="<?= e(base_url('assets/LOGO COMPLETO A COLOR.png')) ?>"
              alt="Rutas Express"
            >
          </div>
          <span class="ticket-class-badge <?= $activeTicket['clase'] === 'VIP' ? 'is-vip' : '' ?>" data-tk-badge>
            <?= e($activeTicket['clase']) ?>
          </span>
        </div>

        <div class="ticket-route-block">
          <div class="ticket-endpoint">
            <p class="ticket-city-code" data-tk-orig-code><?= e($activeTicket['origen_code']) ?></p>
            <p class="ticket-city-name" data-tk-orig-name><?= e($activeTicket['origen']) ?></p>
            <p class="ticket-terminal" data-tk-orig-term><?= e($activeTicket['origen_terminal']) ?></p>
          </div>

          <div class="ticket-trajectory">
            <div class="ticket-trajectory-line">
              <span class="ticket-trajectory-bus" aria-hidden="true">
                <span class="material-symbols-rounded">directions_bus</span>
              </span>
            </div>
            <span class="ticket-trajectory-meta" data-tk-route-meta>
              <?= e($activeTicket['duracion']) ?> · <?= e($activeTicket['salida']) ?> → <?= e($activeTicket['llegada']) ?>
            </span>
          </div>

          <div class="ticket-endpoint is-right">
            <p class="ticket-city-code" data-tk-dest-code><?= e($activeTicket['destino_code']) ?></p>
            <p class="ticket-city-name" data-tk-dest-name><?= e($activeTicket['destino']) ?></p>
            <p class="ticket-terminal" data-tk-dest-term><?= e($activeTicket['destino_terminal']) ?></p>
          </div>
        </div>

        <div class="ticket-meta-grid">
          <div>
            <span class="ticket-meta-label">Pasajero</span>
            <span class="ticket-meta-val" data-tk-passenger><?= e($activeTicket['pasajero']) ?></span>
          </div>
          <div>
            <span class="ticket-meta-label">Fecha y Hora</span>
            <span class="ticket-meta-val" data-tk-datetime><?= e($activeTicket['fecha']) ?> · <?= e($activeTicket['salida']) ?></span>
          </div>
          <div>
            <span class="ticket-meta-label">Asiento / Piso</span>
            <span class="ticket-meta-val" data-tk-seat-floor>Asiento <?= e((string) $activeTicket['asiento']) ?> · Piso <?= (int) $activeTicket['piso'] ?></span>
          </div>
          <div>
            <span class="ticket-meta-label">Unidad / Estado</span>
            <span class="ticket-meta-val">
              <span data-tk-unit><?= e($activeTicket['unidad']) ?></span>
              <span class="ticket-status-pill">· Confirmado</span>
            </span>
          </div>
        </div>
      </section>

      <!-- Zona Derecha: Talón de Abordo -->
      <aside class="ticket-stub" aria-label="Talón de abordo">
        <p class="ticket-stub-label">Boleto de abordo</p>

        <div class="ticket-qr-box">
          <canvas width="150" height="150" data-qr-canvas aria-label="Código QR del boleto"></canvas>
        </div>

        <p class="ticket-locator" data-tk-locator><?= e($activeTicket['localizador']) ?></p>

        <div class="ticket-barcode-wrap">
          <canvas width="260" height="48" data-barcode-canvas aria-label="Código de barras del boleto"></canvas>
        </div>

        <p class="ticket-total-paid" data-tk-total>$<?= e(number_format((float) $activeTicket['precio'], 2)) ?> <span>USD</span></p>
      </aside>
    </article>

    <!-- Barra de Acciones -->
    <div class="boleto-actions" role="group" aria-label="Acciones del boleto">
      <button type="button" class="boleto-action-btn boleto-btn-pdf" data-action-pdf>
        <span class="material-symbols-rounded" aria-hidden="true">picture_as_pdf</span>
        <span>Imprimir / Guardar PDF</span>
      </button>
      <button type="button" class="boleto-action-btn boleto-btn-png" data-action-png>
        <span class="material-symbols-rounded" aria-hidden="true">download</span>
        <span>Descargar boleto</span>
      </button>
      <button type="button" class="boleto-action-btn boleto-btn-share" data-action-share>
        <span class="material-symbols-rounded" aria-hidden="true">share</span>
        <span>Compartir</span>
      </button>
    </div>

    <!-- Exactamente 3 Tarjetas Informativas (sin mención de equipaje) -->
    <section class="boleto-info-grid" aria-label="Recomendaciones para el abordaje">
      <article class="boleto-info-card">
        <span class="boleto-info-icon" aria-hidden="true">
          <span class="material-symbols-rounded">schedule</span>
        </span>
        <div>
          <h3>Llegada anticipada</h3>
          <p>Te recomendamos presentarte en el terminal con al menos 30 minutos de antelación antes de la salida.</p>
        </div>
      </article>

      <article class="boleto-info-card">
        <span class="boleto-info-icon" aria-hidden="true">
          <span class="material-symbols-rounded">badge</span>
        </span>
        <div>
          <h3>Identificación obligatoria</h3>
          <p>Presenta tu cédula de identidad o pasaporte vigente al momento del abordaje.</p>
        </div>
      </article>

      <article class="boleto-info-card">
        <span class="boleto-info-icon" aria-hidden="true">
          <span class="material-symbols-rounded">qr_code_2</span>
        </span>
        <div>
          <h3>Ticket digital</h3>
          <p>Recuerda tener a la mano tu ticket digital para mostrarlo al momento de abordar.</p>
        </div>
      </article>
    </section>
  </div>
</main>

<!-- Modal de respaldo para Compartir en escritorio -->
<div class="boleto-share-modal" id="re-share-modal" aria-hidden="true" role="dialog" aria-modal="true" aria-label="Compartir boleto">
  <div class="boleto-share-panel">
    <h2 style="margin:0 0 6px;font-size:1.25rem;">Compartir boleto</h2>
    <p style="margin:0;font-size:0.88rem;color:var(--muted);">Copia la imagen al portapapeles o descárgala para enviarla.</p>
    <img class="boleto-share-preview" data-share-preview alt="Vista previa del boleto">
    <p data-share-feedback style="margin:0 0 12px;font-size:0.84rem;color:#22C55E;font-weight:600;"></p>
    <div class="boleto-share-btns">
      <button type="button" class="boleto-action-btn boleto-btn-pdf" data-share-copy>Copiar imagen</button>
      <button type="button" class="boleto-action-btn boleto-btn-png" data-share-download>Descargar PNG</button>
      <button type="button" class="boleto-action-btn boleto-btn-share" data-share-close>Cerrar</button>
    </div>
  </div>
</div>

<script id="re-boleto-data" type="application/json">
<?= json_encode([
    'initialIndex' => $initialIndex,
    'logoWhite'    => base_url('assets/LOGO COMPLETO BLANCO.png'),
    'logoColor'    => base_url('assets/LOGO COMPLETO A COLOR.png'),
    'tickets'      => $tickets,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
</script>

<script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.2/dist/jspdf.umd.min.js" defer></script>
<?php
$extraJs = $playAnim ? ['assets/js/post-compra.js', 'assets/js/boleto.js'] : ['assets/js/boleto.js'];
require_once __DIR__ . '/includes/footer.php';
?>
<?php if ($playAnim): ?>
<script>
window.addEventListener('DOMContentLoaded', function () {
  if (window.RutasExpressPostCompra) {
    window.RutasExpressPostCompra.play({
      codigoOrden: <?= json_encode($orderMeta['codigo_orden']) ?>,
      redirectUrl: <?= json_encode(base_url('boleto.php?codigo=' . urlencode($orderMeta['codigo_orden']))) ?>,
      logoLightUrl: <?= json_encode(base_url('assets/LOGO COMPLETO A COLOR.png')) ?>,
      logoDarkUrl: <?= json_encode(base_url('assets/LOGO COMPLETO BLANCO.png')) ?>
    });
  }
});
</script>
<?php endif; ?>
