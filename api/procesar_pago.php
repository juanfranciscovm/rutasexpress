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

$orderCodes = array_values(array_unique(array_filter(array_map('trim', (array) ($input['ordenes'] ?? [])))));
$billing    = is_array($input['billing'] ?? null) ? $input['billing'] : [];
$card       = is_array($input['card'] ?? null) ? $input['card'] : [];

if (count($orderCodes) === 0) {
    re_json_response(['ok' => false, 'message' => 'No hay reservas seleccionadas en el carrito.'], 422);
}

// Validar datos de facturación
$nombre   = trim((string) ($billing['nombre'] ?? ''));
$cedula   = trim((string) ($billing['cedula'] ?? ''));
$correo   = trim((string) ($billing['correo'] ?? ''));
$telefono = trim((string) ($billing['telefono'] ?? ''));

if ($nombre === '' || strlen($cedula) < 5 || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    re_json_response([
        'ok'      => false,
        'message' => 'Completa correctamente Nombre completo, Cédula/RIF y Correo electrónico para emitir tu factura fiscal.',
    ], 422);
}

// Validar tarjeta de crédito/débito
$cardNumber = preg_replace('/\D+/', '', (string) ($card['numero'] ?? ''));
$cardHolder = trim((string) ($card['titular'] ?? ''));
$cardExp    = trim((string) ($card['vencimiento'] ?? ''));
$cardCvv    = preg_replace('/\D+/', '', (string) ($card['cvv'] ?? ''));

if (strlen($cardNumber) < 13 || strlen($cardNumber) > 19 || $cardHolder === '') {
    re_json_response(['ok' => false, 'message' => 'Número de tarjeta o titular inválido.'], 422);
}

if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $cardExp, $m)) {
    re_json_response(['ok' => false, 'message' => 'Fecha de vencimiento inválida (usa formato MM/AA).'], 422);
}
$expYear  = 2000 + (int) $m[2];
$expMonth = (int) $m[1];
$curYear  = (int) date('Y');
$curMonth = (int) date('n');
if ($expYear < $curYear || ($expYear === $curYear && $expMonth < $curMonth)) {
    re_json_response(['ok' => false, 'message' => 'La tarjeta ingresada se encuentra vencida.'], 422);
}

if (strlen($cardCvv) < 3 || strlen($cardCvv) > 4) {
    re_json_response(['ok' => false, 'message' => 'El código CVV debe tener 3 o 4 dígitos.'], 422);
}

$brand = str_starts_with($cardNumber, '4')
    ? 'Visa'
    : (preg_match('/^(5[1-5]|2[2-7])/', $cardNumber) ? 'Mastercard' : 'Tarjeta');
$last4 = substr($cardNumber, -4);
$ref   = 'TXN-' . strtoupper(bin2hex(random_bytes(4)));

$user = current_user();
$usuarioId = $user ? (int) $user['id'] : null;

$pdo = re_get_pdo_or_null();
if ($pdo === null) {
    re_json_response(['ok' => false, 'message' => 'No hay conexión con MySQL para registrar el pago.'], 503);
}

try {
    $result = re_finalize_order_payment(
        $pdo,
        $orderCodes,
        $usuarioId,
        [
            'metodo'        => 'tarjeta',
            'referencia'    => $ref,
            'ultimos_4'     => $last4,
            'marca_tarjeta' => $brand,
        ],
        [
            'nombre'   => $nombre,
            'cedula'   => $cedula,
            'correo'   => $correo,
            'telefono' => $telefono,
        ]
    );

    if (!empty($_SESSION['re_pending_codes'])) {
        $_SESSION['re_pending_codes'] = array_values(array_diff($_SESSION['re_pending_codes'], $result['ordenes_pagadas']));
    }

    re_json_response([
        'ok'             => true,
        'metodo'         => 'tarjeta',
        'codigo_orden'   => $result['codigo_orden'],
        'numero_factura' => $result['numero_factura'],
        'numero_control' => $result['numero_control'],
        'referencia'     => $result['referencia'],
        'ultimos_4'      => $last4,
        'marca_tarjeta'  => $brand,
        'total'          => $result['total'],
        'boleto_url'     => base_url('boleto.php?codigo=' . urlencode($result['codigo_orden'])),
        'message'        => 'Pago aprobado y factura fiscal generada exitosamente.',
    ]);
} catch (Throwable $e) {
    re_json_response(['ok' => false, 'message' => $e->getMessage()], 409);
}
