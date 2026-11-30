<?php
$current = basename(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '');
$hideFabPages = ['carrito.php', 'login.php', 'registro.php', '2fa.php'];
if (in_array($current, $hideFabPages, true)) {
    return;
}

$fabCount = 0;
$fabUser = function_exists('current_user') ? current_user() : null;
$sessionCodes = array_values(array_unique(array_filter((array) ($_SESSION['re_pending_codes'] ?? []))));

try {
    require_once __DIR__ . '/../api/_asientos_bootstrap.php';
    $fabPdo = re_get_pdo_or_null();
    if ($fabPdo !== null) {
        if ($fabUser && !empty($fabUser['id'])) {
            $st = $fabPdo->prepare(
                "SELECT COALESCE(SUM(cantidad_asientos), 0)
                 FROM ordenes_reserva
                 WHERE usuario_id = ? AND estado = 'confirmada' AND estado_pago = 'por_pagar'"
            );
            $st->execute([(int) $fabUser['id']]);
            $fabCount = (int) $st->fetchColumn();
        } elseif (count($sessionCodes) > 0) {
            $ph = implode(',', array_fill(0, count($sessionCodes), '?'));
            $st = $fabPdo->prepare(
                "SELECT COALESCE(SUM(cantidad_asientos), 0)
                 FROM ordenes_reserva
                 WHERE codigo_orden IN ({$ph}) AND estado = 'confirmada' AND estado_pago = 'por_pagar'"
            );
            $st->execute($sessionCodes);
            $fabCount = (int) $st->fetchColumn();
        }
    }
} catch (Throwable $e) {
    $fabCount = (int) ($_SESSION['cart_count'] ?? 0);
}

$fabHref = ($fabCount > 0 && !$fabUser)
    ? base_url('carrito.php')
    : base_url('mis-reservas.php?tab=por-pagar');
?>
<a class="fab-tickets" href="<?= e($fabHref) ?>" aria-label="Ver boletos y reservas por pagar" title="Ver boletos reservados (<?= $fabCount ?> por pagar)">
  <span class="material-symbols-rounded" aria-hidden="true">confirmation_number</span>
  <span class="fab-badge" data-cart-count aria-label="<?= $fabCount ?> boletos por pagar" <?= $fabCount > 0 ? '' : 'hidden' ?>><?= $fabCount ?></span>
</a>
