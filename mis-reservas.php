<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/csrf.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/booking.php';
require_once __DIR__ . '/api/_asientos_bootstrap.php';

require_login();
booking_ensure_session();

$user = current_user();
$usuarioId = (int) ($user['id'] ?? 0);
$activeTab = ($_GET['tab'] ?? 'por-pagar') === 'pagadas' ? 'pagadas' : 'por-pagar';
$feedback = '';
$feedbackType = 'success';

$pdo = re_get_pdo_or_null();

// Cancelación de reserva pendiente desde Mis reservas
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf() && $pdo !== null) {
    $action = (string) ($_POST['action'] ?? '');
    $codigoOrden = trim((string) ($_POST['codigo_orden'] ?? ''));
    if ($action === 'cancel_order' && $codigoOrden !== '') {
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare("SELECT * FROM ordenes_reserva WHERE codigo_orden = ? FOR UPDATE");
            $st->execute([$codigoOrden]);
            $ord = $st->fetch(PDO::FETCH_ASSOC);
            if ($ord && ($ord['usuario_id'] === null || (int) $ord['usuario_id'] === $usuarioId) && $ord['estado_pago'] === 'por_pagar') {
                $pdo->prepare("UPDATE ordenes_reserva SET estado = 'cancelada', estado_pago = 'cancelada' WHERE codigo_orden = ?")->execute([$codigoOrden]);
                $pdo->prepare("UPDATE reservas_asientos SET estado = 'cancelada', estado_pago = 'cancelada' WHERE codigo_orden = ?")->execute([$codigoOrden]);
                $pdo->commit();
                $feedback = "Reserva {$codigoOrden} cancelada y asientos liberados.";
            } else {
                $pdo->rollBack();
                $feedback = 'No se pudo cancelar la reserva seleccionada.';
                $feedbackType = 'error';
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $feedback = 'Error al cancelar la reserva.';
            $feedbackType = 'error';
        }
    }
}

$routesFallback = [
    1 => ['Puerto La Cruz', 'Caracas'],
    2 => ['Caracas', 'Maracaibo'],
    3 => ['Valencia', 'Puerto Ordaz'],
    4 => ['Caracas', 'Bogotá'],
];

$porPagar = [];
$pagadas = [];

if ($pdo !== null) {
    // Expirar automáticamente reservas por_pagar cuyo plazo venció
    $pdo->exec(
        "UPDATE ordenes_reserva o
         SET o.estado_pago = 'expirada'
         WHERE o.estado_pago = 'por_pagar' AND o.fecha_limite_pago IS NOT NULL AND o.fecha_limite_pago <= NOW()"
    );

    $sessCodes = array_values(array_unique(array_filter((array) ($_SESSION['re_pending_codes'] ?? []))));
    if (count($sessCodes) > 0) {
        $ph = implode(',', array_fill(0, count($sessCodes), '?'));
        $st = $pdo->prepare(
            "SELECT o.*, r.origen, r.destino,
                    p.metodo AS pago_metodo, p.referencia AS pago_ref, p.ultimos_4, p.marca_tarjeta,
                    f.numero_factura
             FROM ordenes_reserva o
             LEFT JOIN rutas r ON r.id_ruta = o.ruta_id
             LEFT JOIN pagos_ordenes p ON p.codigo_orden = o.codigo_orden AND p.estado = 'completado'
             LEFT JOIN facturas_fiscales f ON f.codigo_orden = o.codigo_orden
             WHERE (o.usuario_id = ? OR (o.usuario_id IS NULL AND o.codigo_orden IN ({$ph})))
               AND o.estado = 'confirmada'
             ORDER BY o.creado_en DESC"
        );
        $st->execute(array_merge([$usuarioId], $sessCodes));
    } else {
        $st = $pdo->prepare(
            "SELECT o.*, r.origen, r.destino,
                    p.metodo AS pago_metodo, p.referencia AS pago_ref, p.ultimos_4, p.marca_tarjeta,
                    f.numero_factura
             FROM ordenes_reserva o
             LEFT JOIN rutas r ON r.id_ruta = o.ruta_id
             LEFT JOIN pagos_ordenes p ON p.codigo_orden = o.codigo_orden AND p.estado = 'completado'
             LEFT JOIN facturas_fiscales f ON f.codigo_orden = o.codigo_orden
             WHERE o.usuario_id = ? AND o.estado = 'confirmada'
             ORDER BY o.creado_en DESC"
        );
        $st->execute([$usuarioId]);
    }

    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        $rid = (int) $row['ruta_id'];
        $fb = $routesFallback[$rid] ?? ['Caracas', 'Maracaibo'];
        $seatSt = $pdo->prepare(
            "SELECT numero_asiento, piso, clase, precio_total
             FROM reservas_asientos
             WHERE codigo_orden = ? AND estado = 'confirmada'
             ORDER BY numero_asiento ASC"
        );
        $seatSt->execute([$row['codigo_orden']]);
        $row['asientos'] = $seatSt->fetchAll(PDO::FETCH_ASSOC);
        $row['origen'] = $row['origen'] ?: $fb[0];
        $row['destino'] = $row['destino'] ?: $fb[1];

        if ($row['estado_pago'] === 'pagada') {
            $pagadas[] = $row;
        } elseif ($row['estado_pago'] === 'por_pagar') {
            $porPagar[] = $row;
        }
    }
}

$pageTitle = 'Mis reservas | Rutas Express';
$bodyClass = 'page-my-bookings';
$extraCss = ['assets/css/pages/public.css', 'assets/css/pages/account.css', 'assets/css/factura-fiscal.css'];
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/header.php';
?>
<main id="contenido" class="site-main">
  <div class="container bookings-wrap">
    <div class="bookings-head">
      <div>
        <h1>Mis Reservas</h1>
        <p class="muted">Gestiona tus boletos por pagar, completa pagos en línea y descarga tus facturas fiscales.</p>
      </div>
      <a class="btn btn-primary btn-sm" href="<?= e(base_url('rutas.php')) ?>">+ Nueva reserva</a>
    </div>

    <?php if ($feedback): ?>
      <div class="form-feedback <?= e($feedbackType) ?>" role="status"><?= e($feedback) ?></div>
    <?php endif; ?>

    <!-- Pestañas: Por pagar / Pagadas -->
    <div style="display:flex;flex-wrap:wrap;gap:10px;margin:18px 0 22px;" role="tablist" aria-label="Filtrar reservas">
      <a
        href="<?= e(base_url('mis-reservas.php?tab=por-pagar')) ?>"
        class="btn <?= $activeTab === 'por-pagar' ? 'btn-primary' : 'btn-secondary' ?>"
        role="tab"
        aria-selected="<?= $activeTab === 'por-pagar' ? 'true' : 'false' ?>"
      >
        Por pagar (<?= count($porPagar) ?>)
      </a>
      <a
        href="<?= e(base_url('mis-reservas.php?tab=pagadas')) ?>"
        class="btn <?= $activeTab === 'pagadas' ? 'btn-primary' : 'btn-secondary' ?>"
        role="tab"
        aria-selected="<?= $activeTab === 'pagadas' ? 'true' : 'false' ?>"
      >
        Pagadas (<?= count($pagadas) ?>)
      </a>
    </div>

    <?php if ($activeTab === 'por-pagar'): ?>
      <section class="bookings-section" aria-labelledby="pending-title">
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px;">
          <h2 id="pending-title" style="margin:0;">Reservas por pagar</h2>
          <?php if (count($porPagar) > 0): ?>
            <button type="button" class="btn btn-primary btn-sm" id="btn-pay-selected" disabled>Pagar seleccionadas en el Carrito</button>
          <?php endif; ?>
        </div>

        <?php if (count($porPagar) === 0): ?>
          <div class="card placeholder-card">
            <p>No tienes reservas pendientes de pago en este momento.</p>
          </div>
        <?php else: ?>
          <div class="bookings-grid">
            <?php foreach ($porPagar as $ord): ?>
              <article class="booking-card">
                <div class="booking-card-top">
                  <div>
                    <label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer;font-weight:700;">
                      <input type="checkbox" class="re-select-pending" value="<?= e($ord['codigo_orden']) ?>" checked>
                      <span><?= e($ord['origen']) ?> → <?= e($ord['destino']) ?></span>
                    </label>
                    <p class="booking-ref">Orden <?= e($ord['codigo_orden']) ?></p>
                  </div>
                  <span class="status-badge pending">Por pagar</span>
                </div>

                <p class="muted" style="margin:8px 0;">
                  Viaje: <strong><?= $ord['fecha_viaje'] ? e(date('d/m/Y', strtotime((string) $ord['fecha_viaje']))) : e(date('d/m/Y', strtotime('+3 days'))) ?></strong> ·
                  Asientos: <strong><?= e(implode(', ', array_map(fn($s) => $s['numero_asiento'] . ' (' . $s['clase'] . ')', $ord['asientos']))) ?></strong>
                </p>

                <?php if (!empty($ord['fecha_limite_pago'])): ?>
                  <p class="muted" style="margin:0 0 10px;font-size:0.84rem;">
                    Plazo límite de pago: <strong><?= e(date('d/m/Y h:i A', strtotime((string) $ord['fecha_limite_pago']))) ?></strong> (24h antes de la salida se libera automáticamente).
                  </p>
                <?php endif; ?>

                <div class="booking-card-foot" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
                  <strong style="font-size:1.15rem;">$<?= e(number_format((float) $ord['precio_total'], 2)) ?> USD</strong>
                  <div class="booking-actions" style="display:flex;gap:8px;flex-wrap:wrap;">
                    <a class="btn btn-primary btn-sm" href="<?= e(base_url('carrito.php?orden=' . urlencode($ord['codigo_orden']))) ?>">Pagar ahora</a>
                    <form method="post" action="<?= e(base_url('mis-reservas.php?tab=por-pagar')) ?>" style="margin:0;">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="cancel_order">
                      <input type="hidden" name="codigo_orden" value="<?= e($ord['codigo_orden']) ?>">
                      <button class="btn btn-ghost btn-sm" type="submit">Cancelar</button>
                    </form>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    <?php else: ?>
      <section class="bookings-section" aria-labelledby="paid-title">
        <h2 id="paid-title">Reservas pagadas</h2>
        <?php if (count($pagadas) === 0): ?>
          <div class="card placeholder-card">
            <p>Aún no tienes reservas pagadas.</p>
          </div>
        <?php else: ?>
          <div class="bookings-grid">
            <?php foreach ($pagadas as $ord): ?>
              <?php
                $payLabel = ($ord['pago_metodo'] ?? '') === 'paypal'
                    ? 'PayPal'
                    : (($ord['marca_tarjeta'] ?: 'Tarjeta') . ' **** ' . ($ord['ultimos_4'] ?: '0000'));
              ?>
              <article class="booking-card">
                <div class="booking-card-top">
                  <div>
                    <h3><?= e($ord['origen']) ?> → <?= e($ord['destino']) ?></h3>
                    <p class="booking-ref">Orden <?= e($ord['codigo_orden']) ?><?php if (!empty($ord['numero_factura'])): ?> · Factura <?= e($ord['numero_factura']) ?><?php endif; ?></p>
                  </div>
                  <span class="status-badge confirmed" style="background:rgba(34,197,94,0.14);color:#16A34A;padding:4px 10px;border-radius:999px;font-weight:700;font-size:0.78rem;">Pagada</span>
                </div>

                <p class="muted" style="margin:8px 0;">
                  Asientos: <strong><?= e(implode(', ', array_map(fn($s) => $s['numero_asiento'] . ' (' . $s['clase'] . ')', $ord['asientos']))) ?></strong><br>
                  Pago: <strong><?= e($payLabel) ?></strong><?php if (!empty($ord['pago_ref'])): ?> · Ref: <?= e($ord['pago_ref']) ?><?php endif; ?>
                </p>

                <div class="booking-card-foot" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
                  <strong style="font-size:1.15rem;">$<?= e(number_format((float) $ord['precio_total'], 2)) ?> USD</strong>
                  <div class="booking-actions" style="display:flex;gap:8px;flex-wrap:wrap;">
                    <a class="btn btn-primary btn-sm" href="<?= e(base_url('boleto.php?codigo=' . urlencode($ord['codigo_orden']))) ?>">Ver boleto digital</a>
                    <button type="button" class="btn btn-secondary btn-sm" data-open-fiscal="<?= e($ord['codigo_orden']) ?>">Ver / Descargar Factura</button>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.2/dist/jspdf.umd.min.js" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var paySelBtn = document.getElementById('btn-pay-selected');
  var checks = Array.from(document.querySelectorAll('.re-select-pending'));
  if (paySelBtn && checks.length) {
    var syncBtn = function () {
      var selected = checks.filter(function (c) { return c.checked; }).map(function (c) { return c.value; });
      paySelBtn.disabled = selected.length === 0;
    };
    checks.forEach(function (c) { c.addEventListener('change', syncBtn); });
    syncBtn();
    paySelBtn.addEventListener('click', function () {
      var selected = checks.filter(function (c) { return c.checked; }).map(function (c) { return c.value; });
      if (selected.length) {
        window.location.href = 'carrito.php?ordenes=' + encodeURIComponent(selected.join(','));
      }
    });
  }

  document.querySelectorAll('[data-open-fiscal]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (window.RutasExpressFactura) {
        window.RutasExpressFactura.open(btn.dataset.openFiscal);
      }
    });
  });
});
</script>
<?php
$extraJs = ['assets/js/factura-fiscal.js'];
require_once __DIR__ . '/includes/footer.php';
?>
