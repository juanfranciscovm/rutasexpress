<?php
$adminTitle='Rutas | Rutas Express'; $adminActive='rutas'; $adminPageTitle='Rutas'; $adminBreadcrumb='Inicio / Operaciones / Rutas';
require __DIR__ . '/../includes/admin-shell-start.php';
if (!$canAdmin) { echo '<div class="admin-card">Acceso restringido al rol Jefe.</div>'; require __DIR__.'/../includes/admin-shell-end.php'; exit; }
$rows=[]; try{ require __DIR__.'/../config/puente.php'; $rows=$pdo->query("SELECT id_ruta,origen,destino,precio_base,es_internacional FROM rutas ORDER BY id_ruta DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){}
?>
<article class="admin-card"><div class="table-wrap"><table class="admin-table"><thead><tr><th>ID</th><th>ORIGEN</th><th>DESTINO</th><th>TIPO</th><th>PRECIO BASE</th></tr></thead><tbody>
<?php if(!$rows): ?><tr><td colspan="5" class="muted">Sin datos o sin conexión BD. Importa `database/rutas_express.sql`.</td></tr><?php endif; ?>
<?php foreach($rows as $r): ?><tr><td>#<?= e((string)$r['id_ruta']) ?></td><td><?= e($r['origen']) ?></td><td><?= e($r['destino']) ?></td><td><?= ((int)$r['es_internacional']===1)?'Internacional':'Nacional' ?></td><td>$<?= e(number_format((float)$r['precio_base'],2)) ?></td></tr><?php endforeach; ?>
</tbody></table></div></article>
<?php require __DIR__ . '/../includes/admin-shell-end.php'; ?>
