<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/booking.php';
require_once __DIR__ . '/api/_asientos_bootstrap.php';
booking_ensure_session();

$user = current_user();
$usuarioId = $user ? (int) $user['id'] : null;

// Códigos solicitados (?orden=... o ?ordenes=ORD1,ORD2) o todas las pendientes del usuario
$singleOrden = trim((string) ($_GET['orden'] ?? ''));
$multiOrdenes = trim((string) ($_GET['ordenes'] ?? ''));
$requestedCodes = [];
if ($singleOrden !== '') {
    $requestedCodes[] = $singleOrden;
}
if ($multiOrdenes !== '') {
    foreach (explode(',', $multiOrdenes) as $c) {
        $c = trim($c);
        if ($c !== '') {
            $requestedCodes[] = $c;
        }
    }
}
$requestedCodes = array_values(array_unique($requestedCodes));

$routesCatalog = [
    1 => ['origen' => 'Puerto La Cruz', 'destino' => 'Caracas'],
    2 => ['origen' => 'Caracas',        'destino' => 'Maracaibo'],
    3 => ['origen' => 'Valencia',       'destino' => 'Puerto Ordaz'],
    4 => ['origen' => 'Caracas',        'destino' => 'Bogotá'],
];

$orders = [];
$billingDefaults = [
    'nombre'   => $user['username'] ?? '',
    'cedula'   => '',
    'correo'   => $user['email'] ?? '',
    'telefono' => '',
];

$pdo = re_get_pdo_or_null();
if ($pdo !== null) {
    // Precargar datos reales del usuario y pasajero desde MySQL
    if ($usuarioId !== null) {
        $uStmt = $pdo->prepare(
            "SELECT u.username, u.nombre_completo, u.email, u.telefono, p.nombre, p.apellido, p.numero_documento
             FROM usuarios u
             LEFT JOIN pasajero p ON p.id_usuario = u.id_usuario
             WHERE u.id_usuario = ?
             LIMIT 1"
        );
        $uStmt->execute([$usuarioId]);
        $uRow = $uStmt->fetch(PDO::FETCH_ASSOC);
        if ($uRow) {
            $fullName = trim((string) ($uRow['nombre_completo'] ?? ''));
            if ($fullName === '') {
                $fullName = trim((string) (($uRow['nombre'] ?? '') . ' ' . ($uRow['apellido'] ?? '')));
            }
            $billingDefaults['nombre'] = $fullName !== '' ? $fullName : (string) $uRow['username'];
            $billingDefaults['cedula'] = (string) ($uRow['numero_documento'] ?? '');
            $billingDefaults['correo'] = (string) ($uRow['email'] ?? '');
            $billingDefaults['telefono'] = (string) ($uRow['telefono'] ?? '');
        }
    }

    $savedDoc = null;
    if ($usuarioId !== null) {
        $dSt = $pdo->prepare(
            "SELECT id, tipo_documento, numero_documento, archivo_ruta, mime_type
             FROM documentos_identidad WHERE usuario_id = ? ORDER BY id DESC LIMIT 1"
        );
        $dSt->execute([$usuarioId]);
        $savedDoc = $dSt->fetch(PDO::FETCH_ASSOC) ?: null;
    } elseif (!empty($_SESSION['re_last_doc_id'])) {
        $dSt = $pdo->prepare(
            "SELECT id, tipo_documento, numero_documento, archivo_ruta, mime_type
             FROM documentos_identidad WHERE id = ? LIMIT 1"
        );
        $dSt->execute([(int) $_SESSION['re_last_doc_id']]);
        $savedDoc = $dSt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    if ($savedDoc && $billingDefaults['cedula'] === '' && !empty($savedDoc['numero_documento'])) {
        $billingDefaults['cedula'] = (string) $savedDoc['numero_documento'];
    }

    // Cargar órdenes pendientes reales desde MySQL
    $orderRows = [];
    if (count($requestedCodes) > 0) {
        $ph = implode(',', array_fill(0, count($requestedCodes), '?'));
        $st = $pdo->prepare(
            "SELECT o.*, r.origen, r.destino
             FROM ordenes_reserva o
             LEFT JOIN rutas r ON r.id_ruta = o.ruta_id
             WHERE o.codigo_orden IN ({$ph}) AND o.estado = 'confirmada' AND o.estado_pago = 'por_pagar'
             ORDER BY o.creado_en DESC"
        );
        $st->execute($requestedCodes);
        $orderRows = $st->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($usuarioId !== null) {
        $st = $pdo->prepare(
            "SELECT o.*, r.origen, r.destino
             FROM ordenes_reserva o
             LEFT JOIN rutas r ON r.id_ruta = o.ruta_id
             WHERE o.usuario_id = ? AND o.estado = 'confirmada' AND o.estado_pago = 'por_pagar'
             ORDER BY o.creado_en DESC"
        );
        $st->execute([$usuarioId]);
        $orderRows = $st->fetchAll(PDO::FETCH_ASSOC);
    } elseif (!empty($_SESSION['re_pending_codes'])) {
        $sessCodes = array_values(array_unique(array_filter((array) $_SESSION['re_pending_codes'])));
        if (count($sessCodes) > 0) {
            $ph = implode(',', array_fill(0, count($sessCodes), '?'));
            $st = $pdo->prepare(
                "SELECT o.*, r.origen, r.destino
                 FROM ordenes_reserva o
                 LEFT JOIN rutas r ON r.id_ruta = o.ruta_id
                 WHERE o.codigo_orden IN ({$ph}) AND o.estado = 'confirmada' AND o.estado_pago = 'por_pagar'
                 ORDER BY o.creado_en DESC"
            );
            $st->execute($sessCodes);
            $orderRows = $st->fetchAll(PDO::FETCH_ASSOC);
        }
    }

    foreach ($orderRows as $ord) {
        $rid = (int) $ord['ruta_id'];
        $fb = $routesCatalog[$rid] ?? ['origen' => 'Caracas', 'destino' => 'Maracaibo'];
        $seatSt = $pdo->prepare(
            "SELECT numero_asiento, piso, clase, precio_total
             FROM reservas_asientos
             WHERE codigo_orden = ? AND estado = 'confirmada'
             ORDER BY numero_asiento ASC"
        );
        $seatSt->execute([$ord['codigo_orden']]);
        $seatRows = $seatSt->fetchAll(PDO::FETCH_ASSOC);

        $orders[] = [
            'codigo_orden'      => (string) $ord['codigo_orden'],
            'ruta_id'           => $rid,
            'origen'            => (string) ($ord['origen'] ?: $fb['origen']),
            'destino'           => (string) ($ord['destino'] ?: $fb['destino']),
            'cantidad_asientos' => (int) $ord['cantidad_asientos'],
            'precio_total'      => (float) $ord['precio_total'],
            'fecha_viaje'       => $ord['fecha_viaje'] ? date('d/m/Y', strtotime((string) $ord['fecha_viaje'])) : date('d/m/Y', strtotime('+3 days')),
            'fecha_limite_pago' => $ord['fecha_limite_pago'] ? date('d/m/Y h:i A', strtotime((string) $ord['fecha_limite_pago'])) : '',
            'asientos'          => $seatRows,
        ];
    }
}

$paypalSdkClientId = getenv('PAYPAL_CLIENT_ID') ?: (defined('PAYPAL_CLIENT_ID') ? PAYPAL_CLIENT_ID : 'sb');
$pageTitle = 'Carrito de Compras y Pago | Rutas Express';
$pageDescription = 'Completa el pago de tus reservas con Tarjeta o PayPal y obtén tu Factura Fiscal.';
$bodyClass = 'page-carrito';
$extraCss = ['assets/css/pages/carrito.css', 'assets/css/post-compra.css', 'assets/css/factura-fiscal.css'];

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/header.php';
?>
<main id="contenido" class="site-main">
  <div class="container cart-shell" id="re-carrito-app">
    <div style="margin-bottom:18px;">
      <h1 style="margin:0 0 4px;">Finalizar Compra</h1>
      <p class="muted" style="margin:0;">Completa el pago de tus reservas pendientes para emitir tus boletos digitales y factura fiscal.</p>
    </div>

    <!-- Barra de progreso 3 pasos -->
    <div class="cart-stepper" role="list" aria-label="Progreso de pago">
      <div class="cart-step-pill is-active" data-step-pill="1" role="listitem">
        <span class="cart-step-num">1</span>
        <span>Carrito y pago</span>
      </div>
      <div class="cart-step-pill" data-step-pill="2" role="listitem">
        <span class="cart-step-num">2</span>
        <span>Resumen</span>
      </div>
      <div class="cart-step-pill" data-step-pill="3" role="listitem">
        <span class="cart-step-num">3</span>
        <span>Confirmación</span>
      </div>
    </div>

    <?php if (count($orders) === 0): ?>
      <div class="cart-result-card">
        <h2 style="margin:0 0 8px;">No tienes reservas por pagar</h2>
        <p class="muted" style="margin:0 0 20px;">Selecciona una ruta y tus asientos en el autobús 3D o revisa tus reservas existentes.</p>
        <div class="cart-result-actions">
          <a class="btn btn-primary" href="<?= e(base_url('rutas.php')) ?>">Explorar rutas</a>
          <a class="btn btn-secondary" href="<?= e(base_url('mis-reservas.php')) ?>">Ir a Mis reservas</a>
        </div>
      </div>
    <?php else: ?>
      <div class="cart-error-inline" data-cart-error hidden role="alert"></div>

      <!-- PASO 1: Carrito y Método de Pago -->
      <section data-step-panel="1">
        <div class="cart-grid">
          <div>
            <div class="cart-card">
              <h2 class="cart-card-title">
                <span class="material-symbols-rounded" aria-hidden="true">confirmation_number</span>
                <span>Reservas a pagar</span>
              </h2>
              <?php foreach ($orders as $ord): ?>
                <div class="cart-order-group" data-order-group="<?= e($ord['codigo_orden']) ?>">
                  <div class="cart-order-head">
                    <div>
                      <p class="cart-order-route"><?= e($ord['origen']) ?> → <?= e($ord['destino']) ?></p>
                      <span class="cart-order-meta">
                        Orden <strong><?= e($ord['codigo_orden']) ?></strong> · Viaje: <?= e($ord['fecha_viaje']) ?>
                        <?php if ($ord['fecha_limite_pago']): ?> · Pagar antes de: <?= e($ord['fecha_limite_pago']) ?><?php endif; ?>
                      </span>
                    </div>
                    <button type="button" class="cart-remove-btn" data-cancel-order="<?= e($ord['codigo_orden']) ?>">Quitar / Cancelar</button>
                  </div>
                  <div class="cart-seat-list">
                    <?php foreach ($ord['asientos'] as $s): ?>
                      <span class="cart-seat-tag <?= $s['clase'] === 'VIP' ? 'is-vip' : '' ?>">
                        Asiento <?= e((string) $s['numero_asiento']) ?> · <?= e($s['clase']) ?> · Piso <?= (int) $s['piso'] ?> ($<?= e(number_format((float) $s['precio_total'], 2)) ?>)
                      </span>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>

            <div class="cart-card">
              <h2 class="cart-card-title">
                <span class="material-symbols-rounded" aria-hidden="true">badge</span>
                <span>Datos del titular y Factura Fiscal</span>
              </h2>
              <div class="cart-form-grid">
                <div class="cart-field">
                  <label for="bill-nombre">Nombre completo / Razón social *</label>
                  <input id="bill-nombre" type="text" data-bill="nombre" value="<?= e($billingDefaults['nombre']) ?>" required>
                </div>
                <div class="cart-field">
                  <label for="bill-cedula">Cédula de Identidad / RIF *</label>
                  <input id="bill-cedula" type="text" data-bill="cedula" value="<?= e($billingDefaults['cedula']) ?>" placeholder="Ej. V-25123456" required>
                </div>
                <div class="cart-field">
                  <label for="bill-correo">Correo electrónico *</label>
                  <input id="bill-correo" type="email" data-bill="correo" value="<?= e($billingDefaults['correo']) ?>" required>
                </div>
                <div class="cart-field">
                  <label for="bill-tel">Teléfono</label>
                  <input id="bill-tel" type="tel" data-bill="telefono" value="<?= e($billingDefaults['telefono']) ?>" placeholder="+58 412-0000000">
                </div>
              </div>
            </div>

            <div class="cart-card" id="doc-identidad-card">
              <h2 class="cart-card-title">
                <span class="material-symbols-rounded" aria-hidden="true">fact_check</span>
                <span>Documento de Identidad Obligatorio</span>
              </h2>
              <p class="muted" style="margin:0 0 14px;font-size:0.88rem;">
                Para emitir tus boletos debes tener registrada una foto o PDF legible de tu Cédula/DNI o Pasaporte (máx. 5 MB).
              </p>

              <div data-doc-saved-box <?= $savedDoc ? '' : 'hidden' ?> style="margin-bottom:14px;padding:12px 14px;border-radius:12px;background:rgba(34,197,94,0.10);border:1px solid rgba(34,197,94,0.35);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
                <div>
                  <strong style="color:#16A34A;">✓ Documento verificado</strong><br>
                  <span style="font-size:0.85rem;" data-doc-saved-label>
                    <?= $savedDoc ? e($savedDoc['tipo_documento'] . ' · ' . $savedDoc['numero_documento']) : '' ?>
                  </span>
                </div>
                <a class="btn btn-secondary btn-sm" target="_blank" rel="noopener" data-doc-view-link href="<?= $savedDoc ? e(base_url('api/ver_documento.php?id=' . (int) $savedDoc['id'])) : '#' ?>">Ver archivo</a>
              </div>

              <div class="cart-form-grid">
                <div class="cart-field">
                  <label for="doc-tipo">Tipo de documento *</label>
                  <select id="doc-tipo" data-doc-tipo style="width:100%;padding:11px 14px;border-radius:10px;border:1.5px solid var(--border);background:var(--bg);color:var(--text);font-family:inherit;font-size:0.92rem;">
                    <option value="Cédula / DNI" <?= ($savedDoc['tipo_documento'] ?? '') === 'Cédula / DNI' ? 'selected' : '' ?>>Cédula / DNI</option>
                    <option value="Pasaporte" <?= ($savedDoc['tipo_documento'] ?? '') === 'Pasaporte' ? 'selected' : '' ?>>Pasaporte</option>
                  </select>
                </div>
                <div class="cart-field">
                  <label for="doc-numero">Número de documento *</label>
                  <input id="doc-numero" type="text" data-doc-numero value="<?= e($savedDoc['numero_documento'] ?? $billingDefaults['cedula']) ?>" placeholder="Ej. V-25123456">
                </div>
                <div class="cart-field is-full">
                  <label for="doc-archivo"><?= $savedDoc ? 'Subir nuevo documento (opcional para reemplazar)' : 'Adjuntar foto o PDF del documento *' ?></label>
                  <input id="doc-archivo" type="file" data-doc-archivo accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf">
                </div>
              </div>
              <div style="margin-top:12px;display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                <button type="button" class="btn btn-secondary btn-sm" data-doc-upload-btn>Subir / Guardar documento</button>
                <span data-doc-feedback style="font-size:0.84rem;font-weight:600;"></span>
              </div>
            </div>
          </div>

          <!-- Resumen Sticky -->
          <aside class="cart-card cart-sticky">
            <h2 class="cart-card-title">Resumen del carrito</h2>
            <div class="summary-rows">
              <div class="summary-row"><span>Pasajes</span><strong data-sum-count>0 boletos</strong></div>
              <div class="summary-row"><span>Subtotal (Exento IVA)</span><strong data-sum-subtotal>$0.00 USD</strong></div>
              <div class="summary-row is-total"><span>Total a pagar</span><strong data-sum-total>$0.00 USD</strong></div>
            </div>
            <button type="button" class="cart-btn-primary" data-to-step2>Continuar al resumen</button>
          </aside>
        </div>
      </section>

      <!-- PASO 2: Resumen de Compra y Botones Oficiales de PayPal -->
      <section data-step-panel="2" hidden>
        <div class="cart-step2-wrap">
          <div class="cart-card">
            <div class="cart-step2-head">
              <h2 class="cart-card-title" style="margin:0;">Revisa los detalles de tu compra</h2>
              <button type="button" class="cart-btn-secondary cart-btn-back-inline" data-back-step1>Volver a editar</button>
            </div>
            <div data-review-details></div>
            <div class="cart-step2-total-bar">
              <span class="muted">Cantidad: <strong data-review-count style="color:var(--text);">0 boletos</strong></span>
              <span style="font-size:1.3rem;font-weight:700;color:var(--text);">Total a pagar: <strong data-review-total>$0.00 USD</strong></span>
            </div>
          </div>

          <div class="paypal-buttons-wrap">
            <div id="paypal-button-container" data-paypal-container></div>
          </div>
        </div>
      </section>

      <!-- PASO 3: Confirmación o Error -->
      <section data-step-panel="3" hidden>
        <div class="cart-result-card" data-step3-result></div>
      </section>
    <?php endif; ?>
  </div>
</main>

<script id="re-carrito-data" type="application/json">
<?= json_encode(['orders' => $orders, 'savedDoc' => $savedDoc ?? null], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
</script>
<script src="https://www.paypal.com/sdk/js?client-id=<?= e($paypalSdkClientId) ?>&currency=USD&intent=capture" defer></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.2/dist/jspdf.umd.min.js" defer></script>
<?php
$extraJs = ['assets/js/post-compra.js', 'assets/js/factura-fiscal.js', 'assets/js/carrito.js'];
require_once __DIR__ . '/includes/footer.php';
?>
