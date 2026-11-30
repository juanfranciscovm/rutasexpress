<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/booking.php';
booking_ensure_session();

$bookingId = (string) ($_GET['booking'] ?? '');
$booking = $_SESSION['last_booking'] ?? null;
if (!$booking || ($booking['id'] ?? '') !== $bookingId) {
    $booking = [
        'id' => $bookingId ?: 'RE-2026-000000',
        'status' => 'confirmada',
        'items' => [],
        'total' => 0,
        'date' => date('Y-m-d H:i'),
        'customer' => ['name' => 'Cliente Rutas Express', 'email' => 'hola@rutasexpress.example', 'address' => 'Puerto La Cruz, Venezuela'],
    ];
}

$first = $booking['items'][0] ?? ['origen'=>'Origen','destino'=>'Destino','class'=>'General','seat'=>'--','kg'=>0,'doc_type'=>'cedula','fecha'=>date('Y-m-d'),'salida'=>'--'];
$isPending = ($booking['status'] ?? '') === 'pendiente_pago';
$pageTitle = ($isPending ? 'Reserva pendiente' : 'Reserva confirmada') . ' | Rutas Express';
$bodyClass = 'page-confirmation';
$extraCss = ['assets/css/pages/booking.css'];

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/header.php';
?>
<main id="contenido" class="site-main">
  <div class="container confirm-wrap">
    <section class="confirm-hero">
      <div class="confirm-visual" aria-hidden="true">
        <span class="material-symbols-rounded"><?= $isPending ? 'schedule' : 'confirmation_number' ?></span>
      </div>
      <div class="confirm-copy">
        <p class="eyebrow"><?= $isPending ? 'RESERVA PENDIENTE DE PAGO' : 'RESERVA CONFIRMADA' ?></p>
        <h1><?= $isPending ? '¡Tu reserva está guardada!' : '¡Gracias por tu reserva!' ?></h1>
        <p>N.° de reserva: <strong>#<?= e($booking['id']) ?></strong></p>
        <p>Consulta tu viaje en «Mis reservas»<?= $isPending ? '. Recuerda completar el pago al menos 24 horas antes de la salida.' : '.' ?></p>
        <div class="confirm-actions">
          <a class="btn btn-primary" href="<?= e(base_url('mis-reservas.php')) ?>">Ver mi reserva</a>
          <a class="btn btn-ghost" href="<?= e(base_url('rutas.php')) ?>">Ver más rutas</a>
        </div>
      </div>
    </section>

    <section class="boarding-pass" aria-label="Boleto digital de embarque">
      <div class="boarding-head">
        <span class="brand-wordmark"><span class="brand-rutas">RUTAS</span> <span class="brand-express">EXPRESS</span></span>
        <span class="badge-class <?= strtolower($first['class']) === 'vip' ? 'vip' : 'general' ?>">CLASE <?= e(strtoupper((string)$first['class'])) ?></span>
      </div>
      <div class="boarding-route"><?= e($first['origen']) ?> → <?= e($first['destino']) ?></div>
      <div class="boarding-meta">
        <div><span>ASIENTO</span><strong>#<?= e((string)$first['seat']) ?></strong></div>
        <div><span>EQUIPAJE</span><strong><?= e((string)(float)$first['kg']) ?> kg</strong></div>
        <div><span>DOCUMENTO</span><strong><?= e($first['doc_type'] === 'pasaporte' ? 'Pasaporte verificado' : 'Cédula/DNI verificado') ?></strong></div>
      </div>
      <div class="boarding-foot">* Parada programada de comida en ruta · Cancelación hasta 4h antes (comisión del 10%)</div>
    </section>

    <section class="invoice-box" aria-labelledby="invoice-title">
      <h2 id="invoice-title">Factura</h2>
      <div class="invoice-divider"></div>
      <div class="invoice-info">
        <div>
          <h3>INFORMACIÓN DEL CLIENTE</h3>
          <p><strong>NOMBRE:</strong> <?= e($booking['customer']['name']) ?></p>
          <p><strong>DIRECCIÓN:</strong> <?= e($booking['customer']['address']) ?></p>
          <p><strong>CORREO:</strong> <?= e($booking['customer']['email']) ?></p>
        </div>
        <div>
          <h3>DETALLE</h3>
          <p><strong>FECHA:</strong> <?= e(substr((string)$booking['date'], 0, 10)) ?></p>
          <p><strong>NÚMERO DE FACTURA:</strong> <?= e($booking['id']) ?></p>
          <p><strong>ESTADO:</strong> <?= $isPending ? 'Pendiente de pago' : 'Pagada' ?></p>
        </div>
      </div>
      <div class="invoice-divider"></div>
      <div style="overflow-x:auto;">
        <table class="invoice-table">
          <thead><tr><th>DESCRIPCIÓN</th><th>PRECIO</th><th>CANTIDAD</th><th>TOTAL</th></tr></thead>
          <tbody>
            <?php foreach (($booking['items'] ?: [$first]) as $item): 
              $desc = ($item['origen'] ?? 'Origen') . ' → ' . ($item['destino'] ?? 'Destino') . ' · ' . ($item['class'] ?? 'General') . ' · Asiento ' . ($item['seat'] ?? '--');
              $line = (float)($item['total'] ?? $booking['total'] ?? 0);
            ?>
            <tr><td><?= e($desc) ?></td><td>$<?= e(number_format($line, 2)) ?></td><td>1</td><td>$<?= e(number_format($line, 2)) ?></td></tr>
            <?php endforeach; ?>
            <tr class="total-row"><td colspan="3">TOTAL</td><td>$<?= e(number_format((float)$booking['total'], 2)) ?></td></tr>
          </tbody>
        </table>
      </div>
      <div class="invoice-footer">
        <div class="brand-wordmark"><span class="brand-rutas">RUTAS</span> <span class="brand-express">EXPRESS</span></div>
        <div>
          <div>@rutasexpress · Puerto La Cruz, Venezuela</div>
          <div><a href="mailto:atencionalcliente@rutasexpress.com">atencionalcliente@rutasexpress.com</a></div>
        </div>
      </div>
    </section>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
