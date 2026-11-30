<?php
declare(strict_types=1);

require_once __DIR__ . '/_asientos_bootstrap.php';
booking_ensure_session();

$codigo = trim((string) ($_GET['codigo'] ?? ''));
if ($codigo === '') {
    re_json_response(['ok' => false, 'message' => 'Código de reserva requerido.'], 422);
}

$pdo = re_get_pdo_or_null();
if ($pdo === null) {
    re_json_response(['ok' => false, 'message' => 'Base de datos no disponible.'], 503);
}

$st = $pdo->prepare(
    "SELECT f.*, p.metodo, p.referencia, p.ultimos_4, p.marca_tarjeta, p.moneda
     FROM facturas_fiscales f
     LEFT JOIN pagos_ordenes p ON p.id = f.pago_id
     WHERE f.codigo_orden = ?
     LIMIT 1"
);
$st->execute([$codigo]);
$factura = $st->fetch(PDO::FETCH_ASSOC);

if (!$factura) {
    re_json_response(['ok' => false, 'message' => 'No se encontró una factura fiscal emitida para esta reserva.'], 404);
}

$seatStmt = $pdo->prepare(
    "SELECT ra.numero_asiento, ra.piso, ra.clase, ra.precio_total, ra.ruta_id,
            r.origen, r.destino, o.fecha_viaje
     FROM reservas_asientos ra
     LEFT JOIN rutas r ON r.id_ruta = ra.ruta_id
     LEFT JOIN ordenes_reserva o ON o.codigo_orden = ra.codigo_orden
     WHERE ra.codigo_orden = ? AND ra.estado = 'confirmada'
     ORDER BY ra.numero_asiento ASC"
);
$seatStmt->execute([$codigo]);
$items = $seatStmt->fetchAll(PDO::FETCH_ASSOC);

$routesFallback = [
    1 => ['Puerto La Cruz', 'Caracas'],
    2 => ['Caracas', 'Maracaibo'],
    3 => ['Valencia', 'Puerto Ordaz'],
    4 => ['Caracas', 'Bogotá'],
];

$lines = [];
foreach ($items as $it) {
    $rid = (int) ($it['ruta_id'] ?? 2);
    $fb = $routesFallback[$rid] ?? ['Caracas', 'Maracaibo'];
    $origen = (string) ($it['origen'] ?: $fb[0]);
    $destino = (string) ($it['destino'] ?: $fb[1]);
    $lines[] = [
        'descripcion'    => "{$origen} → {$destino} · Asiento {$it['numero_asiento']} ({$it['clase']} · Piso {$it['piso']})",
        'fecha_viaje'    => $it['fecha_viaje'] ? date('d/m/Y', strtotime((string) $it['fecha_viaje'])) : date('d/m/Y', strtotime('+3 days')),
        'unidad'         => 'Marcopolo G8 1800 DD',
        'cantidad'       => 1,
        'precio_unitario'=> (float) $it['precio_total'],
        'subtotal'       => (float) $it['precio_total'],
    ];
}

$metodoLabel = ($factura['metodo'] ?? '') === 'paypal'
    ? 'PayPal'
    : (($factura['marca_tarjeta'] ?: 'Tarjeta') . ' **** ' . ($factura['ultimos_4'] ?: '0000'));

re_json_response([
    'ok'      => true,
    'empresa' => [
        'razon_social' => 'Rutas Express, C.A.',
        'rif'          => 'J-50128493-7',
        'domicilio'    => 'Av. Municipal, Terminal de Pasajeros, Puerto La Cruz, Edo. Anzoátegui',
        'telefono'     => '+58 281-555-0190',
        'correo'       => 'facturacion@rutasexpress.com.ve',
        'logo_url'     => base_url('assets/LOGO COMPLETO A COLOR.png'),
    ],
    'factura' => [
        'numero_factura' => (string) $factura['numero_factura'],
        'numero_control' => (string) $factura['numero_control'],
        'codigo_orden'   => (string) $factura['codigo_orden'],
        'fecha_emision'  => date('d/m/Y h:i A', strtotime((string) $factura['fecha_emision'])),
        'nombre_cliente' => (string) $factura['nombre_cliente'],
        'cedula_rif'     => (string) $factura['cedula_rif'],
        'correo_cliente' => (string) $factura['correo_cliente'],
        'telefono'       => (string) ($factura['telefono_cliente'] ?? ''),
        'subtotal'       => (float) $factura['subtotal'],
        'exento'         => (float) $factura['exento'],
        'iva'            => (float) $factura['iva'],
        'total'          => (float) $factura['total'],
        'metodo_pago'    => $metodoLabel,
        'referencia'     => (string) ($factura['referencia'] ?? ''),
    ],
    'items' => $lines,
]);
