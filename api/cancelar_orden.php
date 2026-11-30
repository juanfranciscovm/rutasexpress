<?php
declare(strict_types=1);

require_once __DIR__ . '/_asientos_bootstrap.php';
booking_ensure_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    re_json_response(['ok' => false, 'message' => 'Método no permitido.'], 405);
}

$raw = file_get_contents('php://input');
$input = json_decode($raw ?: '', true);
if (!is_array($input)) {
    $input = $_POST;
}

$codigoOrden = trim((string) ($input['codigo_orden'] ?? ''));
if ($codigoOrden === '') {
    re_json_response(['ok' => false, 'message' => 'Código de orden requerido.'], 422);
}

$user = current_user();
$usuarioId = $user ? (int) $user['id'] : null;

$pdo = re_get_pdo_or_null();
if ($pdo === null) {
    re_json_response(['ok' => false, 'message' => 'Base de datos no disponible.'], 503);
}

try {
    $pdo->beginTransaction();
    $st = $pdo->prepare("SELECT * FROM ordenes_reserva WHERE codigo_orden = ? FOR UPDATE");
    $st->execute([$codigoOrden]);
    $ord = $st->fetch(PDO::FETCH_ASSOC);

    if (!$ord) {
        $pdo->rollBack();
        re_json_response(['ok' => false, 'message' => 'Reserva no encontrada.'], 404);
    }

    if ($ord['usuario_id'] !== null && $usuarioId !== null && (int) $ord['usuario_id'] !== $usuarioId) {
        $pdo->rollBack();
        re_json_response(['ok' => false, 'message' => 'No autorizado para cancelar esta reserva.'], 403);
    }

    if ($ord['estado_pago'] === 'pagada') {
        $pdo->rollBack();
        re_json_response(['ok' => false, 'message' => 'Esta reserva ya fue pagada; gestiónala desde Mis reservas.'], 409);
    }

    $pdo->prepare("UPDATE ordenes_reserva SET estado = 'cancelada', estado_pago = 'cancelada' WHERE codigo_orden = ?")
        ->execute([$codigoOrden]);
    $pdo->prepare("UPDATE reservas_asientos SET estado = 'cancelada', estado_pago = 'cancelada' WHERE codigo_orden = ?")
        ->execute([$codigoOrden]);

    $pdo->commit();

    if (!empty($_SESSION['re_pending_codes'])) {
        $_SESSION['re_pending_codes'] = array_values(array_diff($_SESSION['re_pending_codes'], [$codigoOrden]));
    }

    re_json_response(['ok' => true, 'codigo_orden' => $codigoOrden, 'message' => 'Reserva cancelada y asientos liberados.']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    re_json_response(['ok' => false, 'message' => 'No se pudo cancelar la reserva.'], 500);
}
