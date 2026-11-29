<?php
// Reutilizable: tarjeta de ruta (WIREFRAMES 0.5)
$route = $route ?? [];
$id = (string) ($route['id'] ?? '');
$origen = (string) ($route['origen'] ?? 'Origen');
$destino = (string) ($route['destino'] ?? 'Destino');
$duracion = (string) ($route['duracion'] ?? 'Duración estimada');
$precio = (float) ($route['precio'] ?? 0);
?>
<article class="route-card">
  <div class="route-card-media" aria-hidden="true">
    <span class="material-symbols-rounded">directions_bus</span>
  </div>
  <div class="route-card-body">
    <h3 class="route-card-title"><?= e($origen) ?> - <?= e($destino) ?></h3>
    <p class="route-card-meta"><?= e($duracion) ?></p>
    <p class="route-card-price">Desde $<?= e(number_format($precio, 2)) ?></p>
  </div>
  <a class="btn btn-primary" href="<?= e(base_url('ruta-detalle.php?id=' . urlencode($id))) ?>">Ver ruta</a>
</article>
