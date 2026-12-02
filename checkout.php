<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/csrf.php';
require_once __DIR__ . '/config/booking.php';

booking_ensure_session();
$items = $_SESSION['cart'];
if (!$items) {
    header('Location: ' . base_url('resumen-reserva.php'));
    exit;
}

$total = booking_total();
$error = '';
$user = current_user();
$canPayLater = true; // demo: salida > 24h

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'La sesión del formulario expiró. Intenta nuevamente.';
    } else {
        $action = (string) ($_POST['action'] ?? 'pay');
        $method = (string) ($_POST['metodo_pago'] ?? '');
        $allowed = ['paypal', 'tarjeta'];
        if (!in_array($method, $allowed, true)) {
            $error = 'Selecciona un método de pago válido.';
        } elseif ($action === 'pay_later' && !$canPayLater) {
            $error = 'Solo puedes reservar y pagar luego si faltan más de 24 horas para la salida.';
        } elseif ($action === 'pay' && $method === 'tarjeta') {
            $num = preg_replace('/\D+/', '', (string)($_POST['card_number'] ?? ''));
            $holder = trim((string)($_POST['card_holder'] ?? ''));
            $exp = trim((string)($_POST['card_exp'] ?? ''));
            $cvc = preg_replace('/\D+/', '', (string)($_POST['card_cvc'] ?? ''));
            if (strlen($num) < 12 || $holder === '' || !preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $exp) || strlen($cvc) < 3) {
                $error = 'Completa correctamente los datos de la tarjeta.';
            }
        }

        if ($error === '') {
            $bookingId = 'RE-' . date('Y') . '-' . random_int(100000, 999999);
            $status = $action === 'pay_later' ? 'pendiente_pago' : 'confirmada';
            $booking = [
                'id' => $bookingId,
                'status' => $status,
                'items' => $items,
                'total' => $total,
                'date' => date('Y-m-d H:i'),
                'customer' => [
                    'name' => $user['username'] ?? 'Cliente Rutas Express',
                    'email' => $user['email'] ?? 'hola@rutasexpress.example',
                    'address' => 'Puerto La Cruz, Venezuela',
                ],
                'method' => $method,
            ];
            $_SESSION['last_booking'] = $booking;
            if (!isset($_SESSION['my_bookings'])) $_SESSION['my_bookings'] = [];
            foreach ($items as $it) {
                $_SESSION['my_bookings'][] = [
                    'id' => $bookingId . '-' . ($it['seat'] ?? 'X'),
                    'booking_id' => $bookingId,
                    'origen' => $it['origen'], 'destino' => $it['destino'], 'fecha' => $it['fecha'], 'salida' => $it['salida'],
                    'seat' => $it['seat'], 'class' => $it['class'], 'kg' => $it['kg'], 'doc_type' => $it['doc_type'],
                    'total' => (float)$it['total'],
                    'status' => $status,
                    'departure_ts' => strtotime(($it['fecha'] ?? date('Y-m-d')) . ' 12:00:00'),
                    'user_id' => $user['id'] ?? 0,
                ];
            }
            $_SESSION['cart'] = [];
            $_SESSION['cart_count'] = 0;
            if ($status === 'confirmada') {
                $orderSeats = [];
                foreach ($items as $it) {
                    $seatRaw = (string) ($it['seat'] ?? '12');
                    $seatNum = (int) preg_replace('/\D+/', '', $seatRaw) ?: 12;
                    $cls = strtolower((string) ($it['class'] ?? 'General')) === 'vip' ? 'VIP' : 'General';
                    $orderSeats[] = [
                        'numero_asiento' => $seatNum,
                        'asiento_label'  => $seatRaw,
                        'piso'           => $cls === 'VIP' ? 2 : 1,
                        'clase'          => $cls,
                        'precio'         => (float) ($it['total'] ?? $total),
                        'origen'         => (string) ($it['origen'] ?? 'Caracas'),
                        'destino'        => (string) ($it['destino'] ?? 'Maracaibo'),
                        'fecha'          => (string) ($it['fecha'] ?? date('Y-m-d')),
                        'salida'         => (string) ($it['salida'] ?? '8:00 PM'),
                    ];
                }
                $ppOrderId = trim((string) ($_POST['paypal_order_id'] ?? ''));
                $ppTxId    = trim((string) ($_POST['paypal_tx_id'] ?? ''));
                $_SESSION['re_orders'][$bookingId] = [
                    'codigo_orden' => $bookingId,
                    'ruta_id'      => (int) ($items[0]['route_id'] ?? 2),
                    'pasajero'     => $user['username'] ?? $user['nombre'] ?? 'Pasajero Rutas Express',
                    'asientos'     => $orderSeats,
                    'precio_total' => (float) $total,
                    'metodo'       => $method,
                    'referencia'   => $ppTxId !== '' ? $ppTxId : ($ppOrderId !== '' ? $ppOrderId : null),
                    'creado_en'    => date('Y-m-d H:i:s'),
                ];
                header('Location: ' . base_url('boleto.php?codigo=' . urlencode($bookingId) . '&anim=1'));
                exit;
            }
            header('Location: ' . base_url('reserva-confirmada.php?booking=' . urlencode($bookingId)));
            exit;
        }
    }
}

$pageTitle = 'Confirmar y pagar | Rutas Express';
$bodyClass = 'page-checkout';
$extraCss = ['assets/css/pages/booking.css'];
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/header.php';
?>
<main id="contenido" class="site-main">
  <div class="container checkout-wrap">
    <form class="checkout-grid" method="post" action="<?= e(base_url('checkout.php')) ?>" novalidate>
      <?= csrf_field() ?>
      <section class="checkout-main">
        <p class="eyebrow">Paso final</p>
        <h1>Confirmar y pagar</h1>
        <?php if ($error): ?><div class="form-feedback error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <div class="form-feedback error" data-paypal-feedback hidden role="alert"></div>

        <fieldset class="pay-methods">
          <legend>Pagar con</legend>
          <label class="pay-method"><input type="radio" name="metodo_pago" value="paypal" <?= (($_POST['metodo_pago'] ?? '')==='paypal') ? 'checked' : '' ?>> PayPal (USD)</label>
          <label class="pay-method"><input type="radio" name="metodo_pago" value="tarjeta" <?= (($_POST['metodo_pago'] ?? 'tarjeta')==='tarjeta') ? 'checked' : '' ?>> Crédito o débito</label>
        </fieldset>
        <input type="hidden" name="paypal_order_id" id="paypal_order_id" value="">
        <input type="hidden" name="paypal_tx_id" id="paypal_tx_id" value="">

        <div class="card-form" role="group" aria-label="Datos de tarjeta">
          <div class="card-form-head">
            <span>Tarjeta de crédito o débito</span>
          </div>
          <div class="field field-full">
            <label for="card_number">NÚMERO DE TARJETA</label>
            <input id="card_number" name="card_number" inputmode="numeric" autocomplete="cc-number" placeholder="1234 5678 9012 3456" value="<?= e((string)($_POST['card_number'] ?? '')) ?>">
          </div>
          <div class="field field-full">
            <label for="card_holder">TITULAR DE LA TARJETA</label>
            <input id="card_holder" name="card_holder" autocomplete="cc-name" placeholder="Nombre como aparece en la tarjeta" value="<?= e((string)($_POST['card_holder'] ?? '')) ?>">
          </div>
          <div class="card-form-grid">
            <div class="field">
              <label for="card_exp">FECHA DE VENCIMIENTO (MM/AA)</label>
              <input id="card_exp" name="card_exp" autocomplete="cc-exp" placeholder="MM/AA" value="<?= e((string)($_POST['card_exp'] ?? '')) ?>">
            </div>
            <div class="field">
              <label for="card_cvc">CVC</label>
              <input id="card_cvc" name="card_cvc" inputmode="numeric" autocomplete="cc-csc" placeholder="123" value="<?= e((string)($_POST['card_cvc'] ?? '')) ?>">
            </div>
          </div>
          <label class="save-method">
            <input type="checkbox" name="save_method" value="1" <?= isset($_POST['save_method']) ? 'checked' : '' ?>>
            <span>Guardar como método de pago preferido</span>
          </label>
        </div>

        <div id="paypal-checkout-wrap" data-paypal-total="<?= e(number_format((float) $total, 2, '.', '')) ?>" hidden style="margin-top:14px;">
          <div id="paypal-button-container"></div>
        </div>

        <p class="checkout-note">Al confirmar, aceptas las condiciones de reserva de Rutas Express: reserva desde 20 días antes, pago completo al menos 24 horas antes de la salida y cancelación hasta 4 horas antes con comisión del 10%.</p>

        <div class="checkout-actions">
          <button type="submit" name="action" value="pay" class="btn btn-primary">Confirmar y pagar</button>
          <?php if ($canPayLater): ?>
            <button type="submit" name="action" value="pay_later" class="btn btn-ghost">Reservar y pagar luego (hasta 24h antes)</button>
          <?php endif; ?>
        </div>
      </section>

      <aside class="price-box" aria-labelledby="breakdown-title">
        <h2 id="breakdown-title">Desglose del precio</h2>
        <div class="price-lines">
          <?php foreach ($items as $item): ?>
            <div class="price-line">
              <span>Boleto <?= e($item['class']) ?> (<?= e($item['origen']) ?> → <?= e($item['destino']) ?>)</span>
              <span>$<?= e(number_format((float)$item['base'], 2)) ?></span>
            </div>
            <?php if ((float)$item['vip'] > 0): ?>
            <div class="price-line"><span>Recargo VIP</span><span>$<?= e(number_format((float)$item['vip'], 2)) ?></span></div>
            <?php endif; ?>
            <?php if ((float)$item['kg'] > 0): ?>
            <div class="price-line"><span>Equipaje <?= e((string)(float)$item['kg']) ?> kg</span><span>$<?= e(number_format((float)$item['luggage'], 2)) ?></span></div>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
        <div class="price-total"><span>Total (USD)</span><span>$<?= e(number_format($total, 2)) ?></span></div>
      </aside>
    </form>
  </div>
</main>
<script src="https://www.paypal.com/sdk/js?client-id=<?= e(PAYPAL_CLIENT_ID) ?>&currency=USD&intent=capture"></script>
<?php
$extraJs = ['assets/js/checkout-paypal.js'];
require_once __DIR__ . '/includes/footer.php';
?>
