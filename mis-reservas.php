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
        if ($action === 'cancel' && $b['status'] === 'confirmada') {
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
$next = $confirmed[0] ?? null;

$pageTitle = 'Mis reservas | Rutas Express';
$bodyClass = 'page-my-bookings';
$extraCss = ['assets/css/pages/account.css'];
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/header.php';

function status_label($s){ return ['confirmada'=>'Confirmada','pendiente_pago'=>'Pendiente de pago','cancelada'=>'Cancelada','expirada'=>'Expirada'][$s] ?? $s; }
?>
<main id="contenido" class="site-main">
  <div class="container" style="padding:48px 0;">
    <div class="account-head"><div><p class="eyebrow">Cuenta</p><h1>Mis reservas</h1><p class="muted">Gestiona tus boletos, pagos pendientes y cancelaciones.</p></div><a class="btn btn-primary btn-sm" href="<?= e(base_url('rutas.php')) ?>">Ver rutas</a></div>
    <?php if ($feedback): ?><div class="form-feedback <?= e($feedbackType) ?>" role="status"><?= e($feedback) ?></div><?php endif; ?>

    <?php if ($next && $next['status'] === 'confirmada'): ?>
    <section class="card" style="padding:1.5rem;margin-bottom:1.5rem;">
      <p class="eyebrow">Seguimiento en vivo</p>
      <h2 style="margin-bottom:.5rem;"><?= e($next['origen']) ?> → <?= e($next['destino']) ?></h2>
      <p class="muted">Asiento #<?= e($next['seat']) ?> · Salida <?= e($next['fecha']) ?> <?= e($next['salida']) ?> · Estado: <?= e(status_label($next['status'])) ?></p>
      <div style="margin-top:1rem;background:var(--bg-soft);border-radius:999px;height:12px;overflow:hidden;"><div style="width:35%;height:100%;background:linear-gradient(90deg,#1877BE,#19B5D8);"></div></div>
      <p class="muted" style="font-size:.85rem;margin-top:.5rem;">Tu autobús está en ruta (seguimiento referencial).</p>
    </section>
    <?php endif; ?>

    <section style="margin-bottom:2rem;">
      <h2 style="margin-bottom:1rem;">Reservas activas</h2>
      <?php if (!$confirmed): ?><div class="card placeholder-card"><p>No tienes reservas activas.</p></div><?php endif; ?>
      <div style="display:grid;gap:1rem;">
        <?php foreach ($confirmed as $b): $hoursLeft = ($b['departure_ts'] - $now)/3600; ?>
          <article class="card" style="padding:1.25rem;">
            <div style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;">
              <div>
                <strong><?= e($b['origen']) ?> → <?= e($b['destino']) ?></strong>
                <p class="muted"><?= e($b['fecha']) ?> · <?= e($b['salida']) ?> · Asiento #<?= e($b['seat']) ?> · <?= e($b['class']) ?> · <?= e((string)(float)$b['kg']) ?> kg</p>
                <p class="muted">Estado: <strong><?= e(status_label($b['status'])) ?></strong> · Total $<?= e(number_format((float)$b['total'],2)) ?></p>
              </div>
              <div style="display:flex;gap:.5rem;align-items:flex-start;flex-wrap:wrap;">
                <?php if ($b['status']==='pendiente_pago'): ?>
                  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="pay_now"><input type="hidden" name="id" value="<?= e($b['id']) ?>"><button class="btn btn-primary btn-sm" type="submit">Pagar ahora</button></form>
                <?php endif; ?>
                <?php if ($b['status']==='confirmada' && $hoursLeft >= 4): ?>
                  <form method="post" onsubmit="return confirm('¿Cancelar reserva? Se aplicará una comisión del 10%.');"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= e($b['id']) ?>"><button class="btn btn-ghost btn-sm" type="submit">Cancelar</button></form>
                <?php elseif ($b['status']==='confirmada'): ?>
                  <span class="muted" style="font-size:.85rem;">Cancelación no disponible (&lt; 4h)</span>
                <?php endif; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <section>
      <h2 style="margin-bottom:1rem;">Historial de viajes</h2>
      <?php if (!$history): ?><div class="card placeholder-card"><p>Aún no tienes viajes en el historial.</p></div><?php endif; ?>
      <div style="display:grid;gap:1rem;">
        <?php foreach ($history as $b): ?>
          <article class="card" style="padding:1.25rem;">
            <strong><?= e($b['origen']) ?> → <?= e($b['destino']) ?></strong>
            <p class="muted"><?= e($b['fecha']) ?> · Asiento #<?= e($b['seat']) ?> · <?= e(status_label($b['status'])) ?></p>
            <?php if ($b['status']==='cancelada'): ?><p class="muted">Fee 10%: $<?= e(number_format((float)($b['fee']??0),2)) ?> · Reembolsado: $<?= e(number_format((float)($b['refund']??0),2)) ?></p><?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
