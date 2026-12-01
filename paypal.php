<?php
declare(strict_types=1);

/**
 * Rutas Express — Pasarela PayPal (REST API v2 + Fallback Sandbox Local)
 * Recalcula siempre el monto real desde MySQL y finaliza pago + factura atómicamente.
 */

require_once __DIR__ . '/api/_asientos_bootstrap.php';
require_once __DIR__ . '/config/csrf.php';
booking_ensure_session();

$paypalClientId = getenv('PAYPAL_CLIENT_ID') ?: (defined('PAYPAL_CLIENT_ID') ? PAYPAL_CLIENT_ID : '');
$paypalSecret   = getenv('PAYPAL_CLIENT_SECRET') ?: (defined('PAYPAL_CLIENT_SECRET') ? PAYPAL_CLIENT_SECRET : '');
$paypalEnv      = getenv('PAYPAL_ENV') ?: 'sandbox';
$paypalApiBase  = $paypalEnv === 'live' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';

$paypalRequest = static function (string $method, string $url, array $headers, ?string $body = null): array {
    if (!function_exists('curl_init')) {
        return ['status' => 0, 'body' => null];
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 15,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $raw = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['status' => $status, 'body' => $raw ? json_decode($raw, true) : null];
};

$getPayPalToken = static function () use ($paypalClientId, $paypalSecret, $paypalApiBase, $paypalRequest): ?string {
    if ($paypalClientId === '' || $paypalSecret === '') {
        return null;
    }
    $auth = base64_encode($paypalClientId . ':' . $paypalSecret);
    $res = $paypalRequest(
        'POST',
        $paypalApiBase . '/v1/oauth2/token',
        [
            'Authorization: Basic ' . $auth,
            'Content-Type: application/x-www-form-urlencoded',
        ],
        'grant_type=client_credentials'
    );
    return ($res['status'] >= 200 && $res['status'] < 300 && !empty($res['body']['access_token']))
        ? (string) $res['body']['access_token']
        : null;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = file_get_contents('php://input');
    $input = json_decode($raw ?: '', true);
    if (!is_array($input)) {
        $input = $_POST;
    }

    $action     = trim((string) ($input['action'] ?? ''));
    $orderCodes = array_values(array_unique(array_filter(array_map('trim', (array) ($input['ordenes'] ?? [])))));
    $billing    = is_array($input['billing'] ?? null) ? $input['billing'] : [];

    $user = current_user();
    $usuarioId = $user ? (int) $user['id'] : null;

    $pdo = re_get_pdo_or_null();
    if ($pdo === null) {
        re_json_response(['ok' => false, 'message' => 'Base de datos no disponible para procesar PayPal.'], 503);
    }

    // 1) Calcular monto real desde MySQL
    $computeOrdersTotal = static function (PDO $pdo, array $codes): array {
        if (count($codes) === 0) {
            throw new RuntimeException('No hay reservas seleccionadas para pagar con PayPal.');
        }
        $ph = implode(',', array_fill(0, count($codes), '?'));
        $st = $pdo->prepare(
            "SELECT codigo_orden, precio_total, estado_pago
             FROM ordenes_reserva
             WHERE codigo_orden IN ({$ph})"
        );
        $st->execute($codes);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        if (count($rows) !== count($codes)) {
            throw new RuntimeException('Una o más reservas no existen.');
        }
        $sum = 0.0;
        foreach ($rows as $r) {
            if ($r['estado_pago'] !== 'por_pagar') {
                throw new RuntimeException("La reserva {$r['codigo_orden']} no está pendiente de pago.");
            }
            $sum += (float) $r['precio_total'];
        }
        return ['total' => round($sum, 2), 'codes' => $codes];
    };

    if ($action === 'create_order') {
        try {
            $docId = (int) ($billing['documento_id'] ?? ($_SESSION['re_last_doc_id'] ?? 0));
            $hasDoc = false;
            if ($docId > 0) {
                $dCheck = $pdo->prepare("SELECT id FROM documentos_identidad WHERE id = ? LIMIT 1");
                $dCheck->execute([$docId]);
                $hasDoc = (bool) $dCheck->fetchColumn();
            } elseif ($usuarioId !== null) {
                $dCheck = $pdo->prepare("SELECT id FROM documentos_identidad WHERE usuario_id = ? ORDER BY id DESC LIMIT 1");
                $dCheck->execute([$usuarioId]);
                $hasDoc = (bool) $dCheck->fetchColumn();
            }
            if (!$hasDoc) {
                re_json_response(['ok' => false, 'message' => 'Debes subir tu Cédula/DNI o Pasaporte antes de pagar.'], 422);
            }

            $calc = $computeOrdersTotal($pdo, $orderCodes);
            $amountStr = number_format($calc['total'], 2, '.', '');
            $token = $getPayPalToken();

            if ($token !== null) {
                $ppRes = $paypalRequest(
                    'POST',
                    $paypalApiBase . '/v2/checkout/orders',
                    [
                        'Authorization: Bearer ' . $token,
                        'Content-Type: application/json',
                    ],
                    json_encode([
                        'intent' => 'CAPTURE',
                        'purchase_units' => [[
                            'reference_id' => implode(',', $calc['codes']),
                            'description'  => 'Rutas Express · Pasajes (' . implode(', ', $calc['codes']) . ')',
                            'amount'       => [
                                'currency_code' => 'USD',
                                'value'         => $amountStr,
                            ],
                        ]],
                    ])
                );

                if ($ppRes['status'] >= 200 && $ppRes['status'] < 300 && !empty($ppRes['body']['id'])) {
                    $_SESSION['re_paypal_pending'] = [
                        'pp_order_id' => (string) $ppRes['body']['id'],
                        'codes'       => $calc['codes'],
                        'total'       => $calc['total'],
                        'mode'        => 'rest_v2',
                    ];
                    re_json_response([
                        'ok'          => true,
                        'mode'        => 'rest_v2',
                        'pp_order_id' => (string) $ppRes['body']['id'],
                        'total'       => $calc['total'],
                    ]);
                }
                re_json_response([
                    'ok'      => false,
                    'message' => $ppRes['body']['message'] ?? 'PayPal rechazó la creación de la orden.',
                ], 502);
            }

            // Sandbox local cuando no hay credenciales PAYPAL_CLIENT_ID/SECRET configuradas en env
            $localPpId = 'PAYPAL-SB-' . strtoupper(bin2hex(random_bytes(5)));
            $_SESSION['re_paypal_pending'] = [
                'pp_order_id' => $localPpId,
                'codes'       => $calc['codes'],
                'total'       => $calc['total'],
                'mode'        => 'sandbox_local',
            ];
            re_json_response([
                'ok'          => true,
                'mode'        => 'sandbox_local',
                'pp_order_id' => $localPpId,
                'total'       => $calc['total'],
            ]);
        } catch (Throwable $e) {
            re_json_response(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    if ($action === 'capture_order') {
        $ppOrderId = trim((string) ($input['pp_order_id'] ?? ''));
        $ppTxId    = trim((string) ($input['pp_transaction_id'] ?? ''));
        $pending   = $_SESSION['re_paypal_pending'] ?? null;

        $codesToCapture = is_array($pending['codes'] ?? null) && count($pending['codes']) > 0
            ? $pending['codes']
            : $orderCodes;

        if (count($codesToCapture) === 0 || $ppOrderId === '') {
            re_json_response(['ok' => false, 'message' => 'Datos de aprobación de PayPal incompletos.'], 422);
        }

        $nombre = trim((string) ($billing['nombre'] ?? ''));
        $cedula = trim((string) ($billing['cedula'] ?? ''));
        $correo = trim((string) ($billing['correo'] ?? ''));
        if ($nombre === '' || $cedula === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            re_json_response(['ok' => false, 'message' => 'Completa Nombre, Cédula/RIF y Correo válidos para la factura fiscal.'], 422);
        }

        try {
            $txId = $ppTxId !== '' ? $ppTxId : $ppOrderId;
            if ($pending && ($pending['mode'] ?? '') === 'rest_v2' && ($pending['pp_order_id'] ?? '') === $ppOrderId) {
                $token = $getPayPalToken();
                if ($token === null) {
                    re_json_response(['ok' => false, 'message' => 'No se pudo autenticar con PayPal para capturar el cobro.'], 502);
                }
                $cap = $paypalRequest(
                    'POST',
                    $paypalApiBase . '/v2/checkout/orders/' . urlencode($ppOrderId) . '/capture',
                    [
                        'Authorization: Bearer ' . $token,
                        'Content-Type: application/json',
                    ],
                    '{}'
                );
                $statusPp = $cap['body']['status'] ?? '';
                if ($cap['status'] < 200 || $cap['status'] >= 300 || $statusPp !== 'COMPLETED') {
                    re_json_response([
                        'ok'      => false,
                        'message' => $cap['body']['message'] ?? 'PayPal no pudo completar la captura del pago.',
                    ], 402);
                }
                $txId = (string) ($cap['body']['purchase_units'][0]['payments']['captures'][0]['id'] ?? $ppOrderId);
            }

            $result = re_finalize_order_payment(
                $pdo,
                $codesToCapture,
                $usuarioId,
                [
                    'metodo'     => 'paypal',
                    'referencia' => $txId,
                ],
                $billing
            );

            unset($_SESSION['re_paypal_pending']);
            if (!empty($_SESSION['re_pending_codes'])) {
                $_SESSION['re_pending_codes'] = array_values(array_diff($_SESSION['re_pending_codes'], $result['ordenes_pagadas']));
            }

            re_json_response([
                'ok'             => true,
                'metodo'         => 'paypal',
                'codigo_orden'   => $result['codigo_orden'],
                'numero_factura' => $result['numero_factura'],
                'numero_control' => $result['numero_control'],
                'referencia'     => $result['referencia'],
                'total'          => $result['total'],
                'boleto_url'     => base_url('boleto.php?codigo=' . urlencode($result['codigo_orden'])),
                'message'        => 'Pago con PayPal completado y factura fiscal emitida.',
            ]);
        } catch (Throwable $e) {
            re_json_response(['ok' => false, 'message' => $e->getMessage()], 409);
        }
    }

    re_json_response(['ok' => false, 'message' => 'Acción PayPal no reconocida.'], 400);
}

// Acceso directo GET a paypal.php: redirige al carrito integrado
header('Location: ' . base_url('carrito.php'));
exit;
