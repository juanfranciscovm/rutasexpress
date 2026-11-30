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

$estadoPago = 'por_pagar';
$fiscalInvoicePayload = null;

// 1) Consulta real en MySQL por codigo_orden o codigo_reserva (funciona sin sesión al escanear QR)
if ($codigo !== '') {
    try {
        require __DIR__ . '/config/puente.php';
        if (isset($pdo) && $pdo instanceof PDO) {
            $stmt = $pdo->prepare(
                "SELECT ra.*, r.origen, r.destino, r.duracion_estimada, u.username AS usuario_nombre,
                        o.estado_pago AS orden_estado_pago, o.fecha_viaje
                 FROM reservas_asientos ra
                 LEFT JOIN rutas r ON r.id_ruta = ra.ruta_id
                 LEFT JOIN usuarios u ON u.id_usuario = ra.usuario_id
                 LEFT JOIN ordenes_reserva o ON o.codigo_orden = ra.codigo_orden
                 WHERE (ra.codigo_orden = ? OR ra.codigo_reserva = ?) AND ra.estado = 'confirmada'
                 ORDER BY ra.numero_asiento ASC"
            );
            $stmt->execute([$codigo, $codigo]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if ($rows) {
                $firstRow = $rows[0];
                $orderMeta['codigo_orden'] = (string) ($firstRow['codigo_orden'] ?: $codigo);
                $estadoPago = (string) ($firstRow['orden_estado_pago'] ?: $firstRow['estado_pago'] ?: 'por_pagar');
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

                // Cargar Factura Fiscal si la orden está PAGADA
                if ($estadoPago === 'pagada') {
                    $fStmt = $pdo->prepare(
                        "SELECT f.*, p.metodo, p.referencia, p.ultimos_4, p.marca_tarjeta
                         FROM facturas_fiscales f
                         LEFT JOIN pagos_ordenes p ON p.id = f.pago_id
                         WHERE f.codigo_orden = ?
                         LIMIT 1"
                    );
                    $fStmt->execute([$orderMeta['codigo_orden']]);
                    $fRow = $fStmt->fetch(PDO::FETCH_ASSOC);
                    if ($fRow) {
                        $metodoLbl = ($fRow['metodo'] ?? '') === 'paypal'
                            ? 'PayPal'
                            : (($fRow['marca_tarjeta'] ?: 'Tarjeta') . ' **** ' . ($fRow['ultimos_4'] ?: '0000'));

                        $fItems = [];
                        foreach ($rows as $row) {
                            $rid = (int) $row['ruta_id'];
                            $ref = $routesCatalog[$rid] ?? $routesCatalog[2];
                            $orig = (string) ($row['origen'] ?: $ref['origen']);
                            $dest = (string) ($row['destino'] ?: $ref['destino']);
                            $fItems[] = [
                                'descripcion'     => "{$orig} → {$dest} · Asiento {$row['numero_asiento']} ({$row['clase']} · Piso {$row['piso']})",
                                'fecha_viaje'     => !empty($row['fecha_viaje']) ? date('d/m/Y', strtotime((string) $row['fecha_viaje'])) : date('d/m/Y', strtotime('+3 days')),
                                'unidad'          => $orderMeta['unidad'],
                                'cantidad'        => 1,
                                'precio_unitario' => (float) $row['precio_total'],
                                'subtotal'        => (float) $row['precio_total'],
                            ];
                        }

                        $fiscalInvoicePayload = [
                            'empresa' => [
                                'razon_social' => 'Rutas Express, C.A.',
                                'rif'          => 'J-50128493-7',
                                'domicilio'    => 'Av. Municipal, Terminal de Pasajeros, Puerto La Cruz, Edo. Anzoátegui',
                                'telefono'     => '+58 281-555-0190',
                                'correo'       => 'facturacion@rutasexpress.com.ve',
                                'logo_url'     => base_url('assets/LOGO COMPLETO A COLOR.png'),
                            ],
                            'factura' => [
                                'numero_factura' => (string) $fRow['numero_factura'],
                                'numero_control' => (string) $fRow['numero_control'],
                                'codigo_orden'   => (string) $fRow['codigo_orden'],
                                'fecha_emision'  => date('d/m/Y h:i A', strtotime((string) $fRow['fecha_emision'])),
                                'nombre_cliente' => (string) $fRow['nombre_cliente'],
                                'cedula_rif'     => (string) $fRow['cedula_rif'],
                                'correo_cliente' => (string) $fRow['correo_cliente'],
                                'telefono'       => (string) ($fRow['telefono_cliente'] ?? ''),
                                'subtotal'       => (float) $fRow['subtotal'],
                                'exento'         => (float) $fRow['exento'],
                                'iva'            => (float) $fRow['iva'],
                                'total'          => (float) $fRow['total'],
                                'metodo_pago'    => $metodoLbl,
                                'referencia'     => (string) ($fRow['referencia'] ?? ''),
                            ],
                            'items' => $fItems,
                        ];
                    }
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
$extraCss = ['assets/css/pages/boleto.css', 'assets/css/factura-fiscal.css'];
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

    <?php if ($estadoPago === 'pagada' && $fiscalInvoicePayload !== null): ?>
      <?php
        $emp = $fiscalInvoicePayload['empresa'];
        $fac = $fiscalInvoicePayload['factura'];
        $fItems = $fiscalInvoicePayload['items'];
      ?>
      <!-- Factura Fiscal integrada directamente debajo del boleto -->
      <section class="fi-inline-section" id="re-factura-inline" aria-labelledby="fi-inline-heading">
        <div class="fi-inline-head">
          <h2 id="fi-inline-heading">Factura Fiscal</h2>
          <p>Comprobante fiscal electrónico emitido por Rutas Express, C.A.</p>
        </div>

        <div class="fi-printer-wrap">
          <div class="fi-printer-slot">
            <div class="fi-printer-status">
              <span class="fi-printer-led" data-fi-led aria-hidden="true"></span>
              <span data-fi-status>Imprimiendo factura fiscal...</span>
            </div>
          </div>

          <div class="fi-paper-chute">
            <article class="fi-paper-sheet">
              <div class="fi-head">
                <img class="fi-logo" src="<?= e($emp['logo_url']) ?>" alt="Rutas Express">
                <h3 class="fi-company-name"><?= e($emp['razon_social']) ?></h3>
                <p class="fi-company-meta">
                  RIF: <strong><?= e($emp['rif']) ?></strong> · Tel: <?= e($emp['telefono']) ?><br>
                  <?= e($emp['domicilio']) ?><br>
                  <?= e($emp['correo']) ?>
                </p>
                <span class="fi-doc-title">FACTURA FISCAL</span>
              </div>

              <div class="fi-grid-2">
                <div><span>N° Factura:</span><br><strong><?= e($fac['numero_factura']) ?></strong></div>
                <div><span>N° Control:</span><br><strong><?= e($fac['numero_control']) ?></strong></div>
                <div><span>Fecha Emisión:</span><br><strong><?= e($fac['fecha_emision']) ?></strong></div>
                <div><span>Reserva:</span><br><strong><?= e($fac['codigo_orden']) ?></strong></div>
              </div>

              <p class="fi-section-lbl">Datos del Comprador</p>
              <div class="fi-buyer-box">
                <div><strong>Nombre / Razón Social:</strong> <?= e($fac['nombre_cliente']) ?></div>
                <div><strong>Cédula / RIF:</strong> <?= e($fac['cedula_rif']) ?></div>
                <div><strong>Correo:</strong> <?= e($fac['correo_cliente']) ?><?php if ($fac['telefono'] !== ''): ?> · <strong>Tel:</strong> <?= e($fac['telefono']) ?><?php endif; ?></div>
              </div>

              <p class="fi-section-lbl">Detalle de Pasajes</p>
              <table class="fi-items-table">
                <thead>
                  <tr>
                    <th>Descripción</th>
                    <th class="is-num">Cant.</th>
                    <th class="is-num">P. Unit</th>
                    <th class="is-num">Subtotal</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($fItems as $it): ?>
                    <tr>
                      <td>
                        <?= e($it['descripcion']) ?><br>
                        <small style="color:#64748B;">Viaje: <?= e($it['fecha_viaje']) ?> · <?= e($it['unidad']) ?></small>
                      </td>
                      <td class="is-num"><?= (int) $it['cantidad'] ?></td>
                      <td class="is-num">$<?= e(number_format((float) $it['precio_unitario'], 2)) ?></td>
                      <td class="is-num">$<?= e(number_format((float) $it['subtotal'], 2)) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>

              <div class="fi-totals">
                <div class="fi-total-row"><span>Subtotal</span><span>$<?= e(number_format((float) $fac['subtotal'], 2)) ?> USD</span></div>
                <div class="fi-total-row"><span>Exento (Transporte Terrestre)</span><span>$<?= e(number_format((float) $fac['exento'], 2)) ?> USD</span></div>
                <div class="fi-total-row"><span>IVA (0%)</span><span>$<?= e(number_format((float) $fac['iva'], 2)) ?> USD</span></div>
                <div class="fi-total-row is-grand"><span>TOTAL PAGADO</span><span>$<?= e(number_format((float) $fac['total'], 2)) ?> USD</span></div>
              </div>

              <div class="fi-pay-foot">
                Método de pago: <strong><?= e($fac['metodo_pago']) ?></strong> · Ref: <strong><?= e($fac['referencia']) ?></strong><br>
                Emitida electrónicamente por Rutas Express, C.A.
              </div>
            </article>
          </div>

          <div class="fi-actions">
            <button type="button" class="fi-btn-pdf" data-fi-inline-pdf>
              <span class="material-symbols-rounded" aria-hidden="true">picture_as_pdf</span>
              <span>Descargar Factura en PDF</span>
            </button>
          </div>
        </div>
      </section>
    <?php elseif ($codigo !== '' && $estadoPago === 'por_pagar'): ?>
      <div class="fi-pending-notice" role="status">
        <div>
          <strong style="display:block;font-size:1rem;margin-bottom:4px;">Reserva pendiente de pago</strong>
          <span class="muted">La factura fiscal se emitirá automáticamente en cuanto completes el pago de esta reserva.</span>
        </div>
        <a class="btn btn-primary" href="<?= e(base_url('carrito.php?orden=' . urlencode($orderMeta['codigo_orden']))) ?>">Ir a pagar reserva</a>
      </div>
    <?php endif; ?>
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
$extraJs = $playAnim
    ? ['assets/js/post-compra.js', 'assets/js/boleto.js', 'assets/js/factura-fiscal.js']
    : ['assets/js/boleto.js', 'assets/js/factura-fiscal.js'];
require_once __DIR__ . '/includes/footer.php';
?>
<?php if ($fiscalInvoicePayload !== null): ?>
<script>
window.addEventListener('DOMContentLoaded', function () {
  if (window.RutasExpressFactura) {
    window.RutasExpressFactura.initInline(<?= json_encode($fiscalInvoicePayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>);
  }
});
</script>
<?php endif; ?>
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
