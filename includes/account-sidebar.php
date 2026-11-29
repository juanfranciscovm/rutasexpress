<?php
$accountActive = $accountActive ?? '';
$items = [
  ['id'=>'datos','href'=>base_url('cuenta-datos.php'),'label'=>'Datos personales','icon'=>'person'],
  ['id'=>'seguridad','href'=>base_url('cuenta-seguridad.php'),'label'=>'Acceso y seguridad','icon'=>'lock'],
  ['id'=>'pagos','href'=>base_url('cuenta-metodos-pago.php'),'label'=>'Métodos de pago','icon'=>'credit_card'],
];
?>
<aside class="account-sidebar card" aria-label="Menú de cuenta">
  <nav class="account-nav">
    <?php foreach ($items as $it): ?>
      <a class="account-nav-link <?= $accountActive === $it['id'] ? 'is-active' : '' ?>" href="<?= e($it['href']) ?>">
        <span class="material-symbols-rounded" aria-hidden="true"><?= e($it['icon']) ?></span>
        <span><?= e($it['label']) ?></span>
      </a>
    <?php endforeach; ?>
    <a class="account-nav-link" href="<?= e(base_url('logout.php')) ?>">
      <span class="material-symbols-rounded" aria-hidden="true">logout</span>
      <span>Cerrar sesión</span>
    </a>
  </nav>
</aside>
