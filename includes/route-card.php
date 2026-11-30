<?php
// Reutilizable: tarjeta de ruta (WIREFRAMES 1.4)
$route = $route ?? [];
$id = (string) ($route['id'] ?? '');
$origen = (string) ($route['origen'] ?? 'Origen');
$destino = (string) ($route['destino'] ?? 'Destino');
$duracion = (string) ($route['duracion'] ?? 'Duración estimada');
$precio = (float) ($route['precio'] ?? 0);
$tipo = ($route['tipo'] ?? 'nacional') === 'internacional' ? 'Internacional' : 'Nacional';
?>
<article class="route-card">
  <div class="route-card-media">
    <img src="<?= e(base_url('assets/bus.png')) ?>" alt="Autobús Rutas Express" loading="lazy">
    <span class="route-badge route-badge-<?= $tipo === 'Internacional' ? 'int' : 'nac' ?>"><?= e($tipo) ?></span>
  </div>
  <div class="route-card-body">
    <h3 class="route-card-title"><?= e($origen) ?> <span class="sr-only">hacia</span><span aria-hidden="true">→</span> <?= e($destino) ?></h3>
    <p class="route-card-meta"><?= e($tipo) ?> · <?= e($duracion) ?></p>
    <p class="route-card-price">$<?= e(number_format($precio, 2)) ?> <span>USD total</span></p>
  </div>
  <a class="btn btn-primary" href="<?= e(base_url('ruta-detalle.php?id=' . urlencode($id))) ?>">Reservar</a>
</article>
