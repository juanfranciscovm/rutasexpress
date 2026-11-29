<?php
$adminTitle = 'Venta en Taquilla (POS) | Rutas Express';
$adminActive = 'pos';
$adminPageTitle = 'Venta en Taquilla (POS)';
$adminBreadcrumb = 'Inicio / Ventas y Taquilla / POS';
require __DIR__ . '/../includes/admin-shell-start.php';
require_once __DIR__ . '/../config/booking.php';
booking_ensure_session();
$routes = booking_catalog();
$feedback = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $routeId = (int)($_POST['route_id'] ?? 0);
    $seat = trim((string)($_POST['seat'] ?? ''));
    $class = (string)($_POST['class'] ?? 'General');
    $kg = max(0, (float)($_POST['kg'] ?? 0));
    $route = booking_get_route($routeId);
    if ($route && $seat !== '') {
        $calc = booking_calc_price((float)$route['precio'], $class, $kg);
        booking_add_item([
            'cart_id'=>bin2hex(random_bytes(8)),'route_id'=>$routeId,'origen'=>$route['origen'],'destino'=>$route['destino'],
            'fecha'=>$route['fecha'],'salida'=>$route['salida'],'seat'=>$seat,'class'=>$class,'kg'=>$kg,'doc_type'=>'cedula',
            'base'=>$calc['base'],'vip'=>$calc['vip'],'luggage'=>$calc['luggage'],'total'=>$calc['total'],'channel'=>'taquilla'
        ]);
        $feedback = 'Boleto agregado al carrito de taquilla.';
    } else { $feedback = 'Selecciona ruta y asiento.'; }
}
?>
<?php if ($feedback): ?><div class="form-feedback success" role="status"><?= e($feedback) ?></div><?php endif; ?>
<div class="bento-top">
  <article class="admin-card">
    <h2 style="font-size:1.2rem;margin-bottom:1rem;">Nueva venta presencial</h2>
    <form method="post" class="form-stack"><?= csrf_field() ?>
      <div class="field"><label for="route_id">Ruta</label><select id="route_id" name="route_id" required><?php foreach($routes as $r): ?><option value="<?= e((string)$r['id']) ?>"><?= e($r['origen'].' → '.$r['destino'].' ($'.number_format($r['precio'],2).')') ?></option><?php endforeach; ?></select></div>
      <div class="form-row">
        <div class="field"><label for="seat">Asiento</label><input id="seat" name="seat" required placeholder="Ej. 04A"></div>
        <div class="field"><label for="class">Clase</label><select id="class" name="class"><option>General</option><option>VIP</option></select></div>
      </div>
      <div class="form-row">
        <div class="field"><label for="kg">Equipaje (kg)</label><input id="kg" name="kg" type="number" min="0" step="0.5" value="0"></div>
        <div class="field"><label for="doc">Documento (foto/PDF)</label><input id="doc" type="file" accept=".pdf,.jpg,.jpeg,.png"></div>
      </div>
      <div style="display:flex;gap:.75rem;flex-wrap:wrap;">
        <button class="btn btn-primary" type="submit">Agregar a reserva</button>
        <a class="btn btn-ghost" href="<?= e(base_url('resumen-reserva.php')) ?>">Ir a cobro</a>
      </div>
    </form>
  </article>
  <article class="admin-card">
    <h2 style="font-size:1.2rem;margin-bottom:1rem;">Reglas rápidas</h2>
    <ul style="display:grid;gap:.6rem;color:var(--text-muted);">
      <li>Reservar hasta 20 días antes de la salida.</li>
      <li>Pago completo al menos 24 horas antes, o expira.</li>
      <li>Cancelación hasta 4 horas antes, fee 10%.</li>
      <li>Internacional: solicitar pasaporte vigente.</li>
      <li>Equipaje: $1.50 por kg.</li>
    </ul>
  </article>
</div>
<?php require __DIR__ . '/../includes/admin-shell-end.php'; ?>
