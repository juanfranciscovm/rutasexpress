<?php
$route = $route ?? [];
$id = (string) ($route['id'] ?? '');
$origen = (string) ($route['origen'] ?? 'Origen');
$destino = (string) ($route['destino'] ?? 'Destino');
$duracion = (string) ($route['duracion'] ?? 'Duración estimada');
$precio = (float) ($route['precio'] ?? 0);
$tipo = ($route['tipo'] ?? 'nacional') === 'internacional' ? 'Internacional' : 'Nacional';

$duracionParts = explode('·', $duracion, 2);
$duracionBadge = trim($duracionParts[0]);
$duracionSub = isset($duracionParts[1]) ? trim($duracionParts[1]) : $tipo;
?>
<article class="route-card">
  <span class="route-badge route-badge-<?= $tipo === 'Internacional' ? 'int' : 'nac' ?>"><?= e($tipo) ?></span>
  <div class="route-card-media">
    <img src="<?= e(base_url('assets/img/bus-ruta-popular.png')) ?>" alt="Autobús Rutas Express <?= e($origen) ?> - <?= e($destino) ?>" loading="lazy">
  </div>
  <div class="route-card-body">
<<<<<<< HEAD
    <h3 class="route-card-title"><?= e($origen) ?> <span class="sr-only">hacia</span><span aria-hidden="true">→</span> <?= e($destino) ?></h3>
    <p class="route-card-meta"><?= e($tipo) ?> · <?= e($duracion) ?></p>
=======
    <h3 class="route-card-title"><?= e($origen) ?> – <?= e($destino) ?></h3>
    <span class="route-duration-pill"><?= e($duracionBadge) ?></span>
    <p class="route-card-meta"><?= e($duracionSub) ?></p>
>>>>>>> 673f337 (Enhance UI and UX with updated styles, new images, and improved footer/header structure)
    <p class="route-card-price">$<?= e(number_format($precio, 2)) ?> <span>USD total</span></p>
  </div>
  <a class="btn btn-primary route-card-btn" href="<?= e(base_url('ruta-detalle.php?id=' . urlencode($id))) ?>">Reservar</a>
</article>