<?php
$adminTitle='Flota | Rutas Express'; $adminActive='flota'; $adminPageTitle='Flota (Marcopolo G8)'; $adminBreadcrumb='Inicio / Operaciones / Flota';
require __DIR__ . '/../includes/admin-shell-start.php';
if (!$canAdmin) { echo '<div class="admin-card">Acceso restringido al rol Jefe.</div>'; require __DIR__.'/../includes/admin-shell-end.php'; exit; }
$rows=[]; try{ require __DIR__.'/../config/puente.php'; $rows=$pdo->query("SELECT a.id_autobus,a.placa,m.marca,m.modelo,p.propietario_bus FROM autobuses a JOIN modelos_autobuses m ON m.id_modelo_autobus=a.id_modelo_autobus JOIN propietarios_buses p ON p.id_propietario_bus=a.id_propietario_bus LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){}
?>
<article class="admin-card"><div class="table-wrap"><table class="admin-table"><thead><tr><th>ID</th><th>PLACA</th><th>MODELO</th><th>PROPIETARIO</th></tr></thead><tbody>
<?php if(!$rows): ?><tr><td colspan="4" class="muted">Sin flota cargada o sin conexión BD.</td></tr><?php endif; ?>
<?php foreach($rows as $r): ?><tr><td>#<?= e((string)$r['id_autobus']) ?></td><td><?= e($r['placa']) ?></td><td><?= e($r['marca'].' '.$r['modelo']) ?></td><td><?= e($r['propietario_bus']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></article>
<?php require __DIR__ . '/../includes/admin-shell-end.php'; ?>
