<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/csrf.php';
require_once __DIR__ . '/config/booking.php';

booking_ensure_session();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verify_csrf()) {
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'add') {
            $routeId = (int) ($_POST['route_id'] ?? 0);
            $seat = trim((string) ($_POST['seat_number'] ?? ''));
            $class = trim((string) ($_POST['seat_class'] ?? 'General'));
            $kg = max(0, min(50, (float) ($_POST['luggage_kg'] ?? 0)));
            $docType = trim((string) ($_POST['doc_type'] ?? 'cedula'));
            $route = booking_get_route($routeId);
            $map = booking_seat_map();
            $validSeat = $seat !== '' && in_array($seat, array_merge($map['vip'], $map['general']), true) && !in_array($seat, $map['occupied'], true);
            $validClass = in_array($class, ['General', 'VIP'], true);
            $isIntl = ($route['tipo'] ?? '') === 'internacional';
            if ($isIntl) $docType = 'pasaporte';
            if ($route && $validSeat && $validClass) {
                $calc = booking_calc_price((float)$route['precio'], $class, $kg);
                booking_add_item([
                    'cart_id' => bin2hex(random_bytes(8)),
                    'route_id' => $routeId,
                    'origen' => $route['origen'],
                    'destino' => $route['destino'],
                    'fecha' => $route['fecha'],
                    'salida' => $route['salida'],
                    'seat' => $seat,
                    'class' => $class,
                    'kg' => $kg,
                    'doc_type' => $docType,
                    'base' => $calc['base'],
                    'vip' => $calc['vip'],
                    'luggage' => $calc['luggage'],
                    'total' => $calc['total'],
                ]);
            }
        } elseif ($action === 'remove') {
            booking_remove_item((string) ($_POST['cart_id'] ?? ''));
        }
    }
    header('Location: ' . base_url('resumen-reserva.php'));
    exit;
}

$items = $_SESSION['cart'];
$total = booking_total();
$pageTitle = 'Resumen de reserva | Rutas Express';
$bodyClass = 'page-summary';
$extraCss = ['assets/css/pages/booking.css'];

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/header.php';
?>
<main id="contenido" class="site-main">
  <div class="summary-wrap">
    <p class="eyebrow">Boletería</p>
    <h1>Resumen de Reserva</h1>

    <div class="tickets-box">
      <div class="tickets-head">Boleto</div>
      <?php if (!$items): ?>
        <div class="empty-cart">
          <h2>No tienes boletos en tu reserva</h2>
          <p>Explora nuestras rutas y selecciona tu asiento para comenzar.</p>
          <a class="btn btn-primary" href="<?= e(base_url('rutas.php')) ?>">Ver rutas</a>
        </div>
      <?php else: ?>
        <?php foreach ($items as $item): ?>
          <article class="ticket-row">
            <div class="ticket-thumb" aria-hidden="true"><span class="material-symbols-rounded">confirmation_number</span></div>
            <div class="ticket-main">
              <strong><?= e($item['origen']) ?> → <?= e($item['destino']) ?></strong>
              <p>ID: <?= e(strtoupper(substr($item['cart_id'], 0, 8))) ?> · Fecha: <?= e($item['fecha']) ?> · Salida: <?= e($item['salida']) ?></p>
              <p>Clase: <?= e($item['class']) ?> · Equipaje: <?= e((string)(float)$item['kg']) ?> kg · Documento: <?= e($item['doc_type'] === 'pasaporte' ? 'Pasaporte' : 'Cédula/DNI') ?></p>
            </div>
            <div class="ticket-seat">
              <span>Asiento</span>
              <strong>#<?= e($item['seat']) ?></strong>
              <form method="post" action="<?= e(base_url('resumen-reserva.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="cart_id" value="<?= e($item['cart_id']) ?>">
                <button type="submit" class="ticket-remove">Quitar boleto</button>
              </form>
            </div>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <div class="summary-bottom">
      <a class="summary-back" href="<?= e(base_url('rutas.php')) ?>"><span class="material-symbols-rounded" aria-hidden="true">arrow_back</span> Regresar</a>
      <div class="summary-total">
        <span class="total-label">Total:</span>
        <span class="total-value">$<?= e(number_format($total, 2)) ?></span>
        <?php if ($items): ?>
          <a class="btn btn-primary" href="<?= e(base_url('checkout.php')) ?>">Continuar al pago</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
