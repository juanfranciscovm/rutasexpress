<?php
$fabCount = (int) ($_SESSION['cart_count'] ?? 0);
$current = basename(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '');
$fabPages = ['index.php', 'rutas.php', 'ruta-detalle.php'];
if (!in_array($current, $fabPages, true)) {
    return;
}
?>
<a class="fab-tickets" href="<?= e(base_url('resumen-reserva.php')) ?>" aria-label="Ver boletos reservados" title="Ver boletos reservados">
  <span class="material-symbols-rounded" aria-hidden="true">confirmation_number</span>
  <span class="fab-badge" data-cart-count aria-label="<?= $fabCount ?> boletos" <?= $fabCount > 0 ? '' : 'hidden' ?>><?= $fabCount ?></span>
</a>
