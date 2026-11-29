<?php
$adminTitle='Reservas | Rutas Express'; $adminActive='reservas'; $adminPageTitle='Reservas'; $adminBreadcrumb='Inicio / Ventas y Taquilla / Reservas';
require __DIR__ . '/../includes/admin-shell-start.php';
$rows=[]; try{ require __DIR__.'/../config/puente.php'; $rows=$pdo->query("SELECT r.id_reserva,r.estado,r.precio_cobrado,r.fecha_creacion,u.username FROM reservas r JOIN usuarios u ON u.id_usuario=r.id_usuario ORDER BY r.id_reserva DESC LIMIT 30")->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){}
?>
<article class="admin-card"><div class="table-wrap"><table class="admin-table"><thead><tr><th>ID</th><th>CLIENTE</th><th>FECHA</th><th>ESTADO</th><th>TOTAL</th></tr></thead><tbody>
<?php if(!$rows): ?><tr><td colspan="5" class="muted">Sin reservas en BD o sin conexión. Las reservas de demo se guardan en sesión del flujo público.</td></tr><?php endif; ?>
<?php foreach($rows as $r): $st=$r['estado']; $cls=$st==='confirmada'?'status-ok':($st==='pendiente_pago'?'status-warn':'status-bad'); ?>
<tr><td>#<?= e((string)$r['id_reserva']) ?></td><td><?= e($r['username']) ?></td><td><?= e($r['fecha_creacion']) ?></td><td><span class="status-pill <?= $cls ?>"><?= e($st) ?></span></td><td>$<?= e(number_format((float)$r['precio_cobrado'],2)) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div></article>
<?php require __DIR__ . '/../includes/admin-shell-end.php'; ?>
