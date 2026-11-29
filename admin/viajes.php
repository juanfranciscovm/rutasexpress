<?php
$adminTitle='Viajes y Horarios | Rutas Express'; $adminActive='viajes'; $adminPageTitle='Viajes y Horarios'; $adminBreadcrumb='Inicio / Operaciones / Viajes';
require __DIR__ . '/../includes/admin-shell-start.php';
if (!$canAdmin) { echo '<div class="admin-card">Acceso restringido al rol Jefe.</div>'; require __DIR__.'/../includes/admin-shell-end.php'; exit; }
$rows=[]; try{ require __DIR__.'/../config/puente.php'; $rows=$pdo->query("SELECT v.id_viaje,r.origen,r.destino,v.fecha_hora_salida,v.estado FROM viajes v JOIN rutas r ON r.id_ruta=v.id_ruta ORDER BY v.fecha_hora_salida DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){}
?>
<article class="admin-card"><div class="table-wrap"><table class="admin-table"><thead><tr><th>ID</th><th>RUTA</th><th>SALIDA</th><th>ESTADO</th></tr></thead><tbody>
<?php if(!$rows): ?><tr><td colspan="4" class="muted">Sin viajes cargados o sin conexión BD.</td></tr><?php endif; ?>
<?php foreach($rows as $r): ?><tr><td>#<?= e((string)$r['id_viaje']) ?></td><td><?= e($r['origen'].' → '.$r['destino']) ?></td><td><?= e($r['fecha_hora_salida']) ?></td><td><?= e($r['estado']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></article>
<?php require __DIR__ . '/../includes/admin-shell-end.php'; ?>
