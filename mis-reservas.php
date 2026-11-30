<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/csrf.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/booking.php';
require_login();
booking_ensure_session();
$user = current_user();
$feedback = ''; $feedbackType = 'success';

if (!isset($_SESSION['my_bookings'])) {
    $_SESSION['my_bookings'] = [];
    // Seed from last booking for demo
    $last = $_SESSION['last_booking'] ?? null;
    if ($last && !empty($last['items'])) {
        foreach ($last['items'] as $it) {
            $_SESSION['my_bookings'][] = [
                'id' => $last['id'].'-'.($it['seat'] ?? 'X'),
                'booking_id' => $last['id'],
                'origen'=>$it['origen'],'destino'=>$it['destino'],'fecha'=>$it['fecha'],'salida'=>$it['salida'],
                'seat'=>$it['seat'],'class'=>$it['class'],'kg'=>$it['kg'],'doc_type'=>$it['doc_type'],
                'total'=>(float)$it['total'],'status'=>$last['status'] === 'pendiente_pago' ? 'pendiente_pago' : 'confirmada',
                'departure_ts' => strtotime(($it['fecha'] ?? date('Y-m-d')) . ' 12:00:00'),
                'user_id'=>$user['id'],
            ];
        }
    }
}

$now = time();
foreach ($_SESSION['my_bookings'] as &$b) {
    if ($b['status'] === 'pendiente_pago' && ($b['departure_ts'] - $now) <= 24*3600) $b['status'] = 'expirada';
}
unset($b);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = (string)($_POST['action'] ?? '');
    $id = (string)($_POST['id'] ?? '');
    foreach ($_SESSION['my_bookings'] as &$b) {
        if ($b['id'] !== $id) continue;
        if ($action === 'pay_now' && $b['status'] === 'pendiente_pago') {
            $b['status'] = 'confirmada'; $feedback = 'Pago completado. Tu reserva está confirmada.';
        }
        if ($action === 'cancel' && in_array($b['status'], ['confirmada','pendiente_pago'], true)) {
            $hoursLeft = ($b['departure_ts'] - $now) / 3600;
            if ($hoursLeft < 4) { $feedback = 'No puedes cancelar con menos de 4 horas de anticipación.'; $feedbackType='error'; }
            else {
                $fee = round($b['total'] * 0.10, 2);
                $b['status'] = 'cancelada'; $b['fee'] = $fee; $b['refund'] = round($b['total'] - $fee, 2);
                $feedback = 'Reserva cancelada. Comisión 10%: $' . number_format($fee,2) . '. Reembolso: $' . number_format($b['refund'],2) . '.';
            }
        }
    }
    unset($b);
}

$mine = array_values(array_filter($_SESSION['my_bookings'], fn($b)=>($b['user_id'] ?? 0) == $user['id']));
$confirmed = array_values(array_filter($mine, fn($b)=>in_array($b['status'],['confirmada','pendiente_pago'],true) && ($b['departure_ts'] - $now) > -6*3600));
$history = array_values(array_filter($mine, fn($b)=>in_array($b['status'],['cancelada','expirada'],true) || (($b['status']==='confirmada') && ($b['departure_ts'] - $now) <= -6*3600)));
usort($confirmed, fn($a,$b)=>$a['departure_ts'] <=> $b['departure_ts']);
$active = array_values(array_filter($confirmed, fn($b)=>$b['status'] === 'confirmada'));
$pending = array_values(array_filter($confirmed, fn($b)=>$b['status'] === 'pendiente_pago'));

$tracking = null;
$trackingId = (string)($_GET['seguir'] ?? '');
if ($trackingId !== '') {
    foreach ($confirmed as $b) { if ($b['id'] === $trackingId) { $tracking = $b; break; } }
}

$pageTitle = 'Mis reservas | Rutas Express';
$bodyClass = 'page-my-bookings';
$extraCss = ['assets/css/pages/public.css', 'assets/css/pages/account.css'];
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/header.php';

function status_label($s){ return ['confirmada'=>'Confirmada','pendiente_pago'=>'Pendiente de pago','cancelada'=>'Cancelada','expirada'=>'Expirada'][$s] ?? $s; }
function booking_stage(array $b): int {
    $hoursLeft = ($b['departure_ts'] - time()) / 3600;
    if ($hoursLeft <= 0) return 4;
    if ($hoursLeft <= 4) return 3;
    if ($hoursLeft <= 24) return 2;
    return 1;
}
?>
<main id="contenido" class="site-main">
  <div class="container bookings-wrap">
    <div class="bookings-head">
      <div>
        <h1>Mis Reservas</h1>
        <p class="muted">Gestiona tus boletos, pagos pendientes y cancelaciones.</p>
      </div>
      <a class="btn btn-primary btn-sm" href="<?= e(base_url('rutas.php')) ?>">+ Nueva reserva</a>
    </div>
    <?php if ($feedback): ?><div class="form-feedback <?= e($feedbackType) ?>" role="status"><?= e($feedback) ?></div><?php endif; ?>

    <section class="bookings-section" aria-labelledby="active-title">
      <h2 id="active-title">Reservas activas</h2>
      <?php if (!$active): ?><div class="card placeholder-card"><p>No tienes reservas activas.</p></div><?php endif; ?>
      <div class="bookings-grid">
        <?php foreach ($active as $b): $stage = booking_stage($b); ?>
          <article class="booking-card">
            <div class="booking-card-top">
              <div>
                <h3><?= e($b['origen']) ?> → <?= e($b['destino']) ?></h3>
                <p class="booking-ref">#Reserva <?= e((string)($b['booking_id'] ?? $b['id'])) ?></p>
              </div>
            </div>
            <div class="booking-card-mid">
              <div>
                <p class="booking-label"><span class="material-symbols-rounded" aria-hidden="true">schedule</span> Salida estimada</p>
                <strong><?= e($b['fecha']) ?> · <?= e($b['salida']) ?></strong>
              </div>
              <a class="btn btn-secondary btn-sm" href="<?= e(base_url('mis-reservas.php?seguir=' . urlencode((string)$b['id']))) ?>#tracking-drawer">Seguir</a>
            </div>
            <div class="booking-progress" role="img" aria-label="Progreso del viaje: etapa <?= $stage ?> de 4">
              <?php for ($i = 1; $i <= 4; $i++): ?><span class="<?= $i <= $stage ? 'is-done' : '' ?>"></span><?php endfor; ?>
            </div>
            <div class="booking-card-foot">
              <span class="muted">Asiento #<?= e($b['seat']) ?> · <?= e($b['class']) ?> · <?= e((string)(float)$b['kg']) ?> kg</span>
              <?php if (($b['departure_ts'] - $now) / 3600 >= 4): ?>
                <form method="post" onsubmit="return confirm('¿Cancelar reserva? Se aplicará una comisión del 10%.');">
                  <?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= e($b['id']) ?>">
                  <button class="btn btn-ghost btn-sm" type="submit">Cancelar</button>
                </form>
              <?php else: ?>
                <span class="muted booking-note">Cancelación no disponible (&lt; 4h)</span>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="bookings-section" aria-labelledby="pending-title">
      <h2 id="pending-title">Reservas por pagar</h2>
      <?php if (!$pending): ?><div class="card placeholder-card"><p>No tienes pagos pendientes.</p></div><?php endif; ?>
      <div class="bookings-grid">
        <?php foreach ($pending as $b): $hoursLeft = ($b['departure_ts'] - $now) / 3600; ?>
          <article class="booking-card booking-pending">
            <div class="booking-card-top">
              <h3>Reserva #<?= e((string)($b['booking_id'] ?? $b['id'])) ?></h3>
              <span class="badge-soft">Pendiente</span>
            </div>
            <div class="booking-date-row">
              <span><span class="material-symbols-rounded" aria-hidden="true">calendar_month</span><?= e(date('d/m/y', $b['departure_ts'])) ?></span>
              <span><span class="material-symbols-rounded" aria-hidden="true">schedule</span><?= e($b['salida']) ?></span>
            </div>
            <p class="booking-route"><?= e($b['origen']) ?> → <?= e($b['destino']) ?></p>
            <p class="muted">Asiento <?= e($b['seat']) ?> · Equipaje: <?= e((string)(float)$b['kg']) ?> kg</p>
            <details class="booking-rules">
              <summary>Pago ≥24 h antes · Cancelar ≥4 h: 10%</summary>
              <p>Puedes pagar hasta 24 horas antes de la salida. Si no se completa el pago, la reserva se libera automáticamente. Cancelación con 10% de comisión hasta 4 horas antes.</p>
            </details>
            <div class="booking-actions">
              <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="pay_now"><input type="hidden" name="id" value="<?= e($b['id']) ?>"><button class="btn btn-primary btn-sm" type="submit">Pagar reserva</button></form>
              <?php if ($hoursLeft >= 4): ?>
                <form method="post" onsubmit="return confirm('¿Cancelar viaje? Se aplicará una comisión del 10%.');"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= e($b['id']) ?>"><button class="btn btn-secondary btn-sm" type="submit">Cancelar viaje</button></form>
              <?php else: ?>
                <button class="btn btn-secondary btn-sm" type="button" disabled title="Faltan menos de 4 horas">Cancelar viaje</button>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <?php if ($history): ?>
    <section class="bookings-section" aria-labelledby="history-title">
      <h2 id="history-title">Historial de viajes</h2>
      <div class="bookings-grid">
        <?php foreach ($history as $b): ?>
          <article class="booking-card">
            <h3><?= e($b['origen']) ?> → <?= e($b['destino']) ?></h3>
            <p class="muted"><?= e($b['fecha']) ?> · Asiento #<?= e($b['seat']) ?> · <?= e(status_label($b['status'])) ?></p>
            <?php if ($b['status']==='cancelada'): ?><p class="muted">Comisión del 10%: $<?= e(number_format((float)($b['fee']??0),2)) ?> · Reembolsado: $<?= e(number_format((float)($b['refund']??0),2)) ?></p><?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>
  </div>
</main>

<?php if ($tracking): $stage = booking_stage($tracking); ?>
<div class="tracking-backdrop" aria-hidden="true"></div>
<aside class="tracking-drawer is-open" id="tracking-drawer" role="dialog" aria-modal="true" aria-labelledby="tracking-title">
  <a class="tracking-close" href="<?= e(base_url('mis-reservas.php')) ?>" aria-label="Cerrar seguimiento"><span class="material-symbols-rounded" aria-hidden="true">close</span></a>
  <div class="tracking-map" aria-hidden="true"><span class="material-symbols-rounded" aria-hidden="true">route</span></div>
  <div class="tracking-body">
    <p class="eyebrow">Seguimiento en vivo</p>
    <h2 id="tracking-title"><?= e($tracking['origen']) ?> → <?= e($tracking['destino']) ?></h2>
    <div class="tracking-metrics">
      <div><span class="muted">Salida estimada</span><strong><?= e($tracking['salida']) ?></strong></div>
      <div><span class="muted">Asiento</span><strong>#<?= e($tracking['seat']) ?></strong></div>
    </div>
    <div class="booking-progress" role="img" aria-label="Progreso del viaje: etapa <?= $stage ?> de 4">
      <?php for ($i = 1; $i <= 4; $i++): ?><span class="<?= $i <= $stage ? 'is-done' : '' ?>"></span><?php endfor; ?>
    </div>
    <ol class="tracking-timeline">
      <li class="<?= $stage >= 4 ? 'is-done' : '' ?>"><span class="material-symbols-rounded" aria-hidden="true">flag</span><div><strong>Llegada confirmada</strong><small><?= e($tracking['destino']) ?></small></div></li>
      <li class="<?= $stage >= 3 ? 'is-done' : '' ?>"><span class="material-symbols-rounded" aria-hidden="true">directions_bus</span><div><strong>En ruta</strong><small>Unidad Marcopolo G8</small></div></li>
      <li class="<?= $stage >= 2 ? 'is-done' : '' ?>"><span class="material-symbols-rounded" aria-hidden="true">check_circle</span><div><strong>Autobús listo</strong><small>Abordaje en puerta</small></div></li>
      <li class="<?= $stage >= 1 ? 'is-done' : '' ?>"><span class="material-symbols-rounded" aria-hidden="true">confirmation_number</span><div><strong>Reserva confirmada</strong><small>#<?= e((string)($tracking['booking_id'] ?? $tracking['id'])) ?></small></div></li>
    </ol>
    <a class="btn btn-primary" href="<?= e(base_url('mis-reservas.php')) ?>">Cerrar seguimiento</a>
  </div>
</aside>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
