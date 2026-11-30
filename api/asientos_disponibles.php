<?php
declare(strict_types=1);

require_once __DIR__ . '/_asientos_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    re_json_response(['ok' => false, 'message' => 'Método no permitido.'], 405);
}

$rutaId = isset($_GET['ruta_id']) ? (int) $_GET['ruta_id'] : 0;
if ($rutaId <= 0) {
    re_json_response(['ok' => false, 'message' => 'ruta_id inválido.'], 400);
}

$pdo = re_get_pdo_or_null();
if ($pdo !== null) {
    $stmt = $pdo->prepare(
        "SELECT numero_asiento
         FROM reservas_asientos
         WHERE ruta_id = ? AND estado = 'confirmada'
         ORDER BY numero_asiento ASC"
    );
    $stmt->execute([$rutaId]);
    $occupied = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

    re_json_response([
        'ok'             => true,
        'ruta_id'        => $rutaId,
        'source'         => 'mysql',
        'ocupados'       => $occupied,
        'ocupados_piso1' => array_values(array_filter($occupied, fn (int $n): bool => $n >= 1 && $n <= 20)),
        'ocupados_piso2' => array_values(array_filter($occupied, fn (int $n): bool => $n >= 21 && $n <= 40)),
    ]);
}

$store = re_demo_occupied_store();
$occupied = array_map('intval', $store[$rutaId] ?? []);
sort($occupied);

re_json_response([
    'ok'             => true,
    'ruta_id'        => $rutaId,
    'source'         => 'session_fallback',
    'ocupados'       => $occupied,
    'ocupados_piso1' => array_values(array_filter($occupied, fn (int $n): bool => $n >= 1 && $n <= 20)),
    'ocupados_piso2' => array_values(array_filter($occupied, fn (int $n): bool => $n >= 21 && $n <= 40)),
]);
