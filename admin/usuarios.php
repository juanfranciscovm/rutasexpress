<?php
$adminTitle='Usuarios y Roles | Rutas Express'; $adminActive='usuarios'; $adminPageTitle='Usuarios y Roles'; $adminBreadcrumb='Inicio / Gestión / Usuarios';
require __DIR__ . '/../includes/admin-shell-start.php';
if (!$canAdmin) { echo '<div class="admin-card">Acceso restringido al rol Jefe.</div>'; require __DIR__.'/../includes/admin-shell-end.php'; exit; }
$rows=[]; try{ require __DIR__.'/../config/puente.php'; $rows=$pdo->query("SELECT u.id_usuario,u.username,u.email,r.rol FROM usuarios u JOIN roles r ON r.id_rol=u.id_rol ORDER BY u.id_usuario DESC LIMIT 30")->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){}
?>
<article class="admin-card"><div class="table-wrap"><table class="admin-table"><thead><tr><th>ID</th><th>USUARIO</th><th>EMAIL</th><th>ROL</th></tr></thead><tbody>
<?php if(!$rows): ?><tr><td colspan="4" class="muted">Sin usuarios o sin conexión BD.</td></tr><?php endif; ?>
<?php foreach($rows as $r): ?><tr><td>#<?= e((string)$r['id_usuario']) ?></td><td><?= e($r['username']) ?></td><td><?= e($r['email']) ?></td><td><?= e($r['rol']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></article>
<?php require __DIR__ . '/../includes/admin-shell-end.php'; ?>
