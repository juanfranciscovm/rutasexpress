<?php
$adminTitle='Pasajeros | Rutas Express'; $adminActive='pasajeros'; $adminPageTitle='Pasajeros'; $adminBreadcrumb='Inicio / Gestión / Pasajeros';
require __DIR__ . '/../includes/admin-shell-start.php';
$rows=[]; try{ require __DIR__.'/../config/puente.php'; $rows=$pdo->query("SELECT p.id_pasajero,p.nombre,p.apellido,p.numero_documento,td.tipo_documento FROM pasajero p LEFT JOIN tipos_documentos td ON td.id_tipo_documento=p.id_tipo_documento ORDER BY p.id_pasajero DESC LIMIT 30")->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){}
?>
<article class="admin-card"><div class="table-wrap"><table class="admin-table"><thead><tr><th>ID</th><th>NOMBRE</th><th>DOCUMENTO</th><th>NÚMERO</th></tr></thead><tbody>
<?php if(!$rows): ?><tr><td colspan="4" class="muted">Sin pasajeros registrados o sin conexión BD.</td></tr><?php endif; ?>
<?php foreach($rows as $r): ?><tr><td>#<?= e((string)$r['id_pasajero']) ?></td><td><?= e(trim(($r['nombre']??'').' '.($r['apellido']??''))) ?></td><td><?= e($r['tipo_documento'] ?? '-') ?></td><td><?= e($r['numero_documento'] ?? '-') ?></td></tr><?php endforeach; ?>
</tbody></table></div></article>
<?php require __DIR__ . '/../includes/admin-shell-end.php'; ?>
