<?php
declare(strict_types=1);

require_once __DIR__ . '/_asientos_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    re_json_response(['ok' => false, 'message' => 'Método no permitido.'], 405);
}

$raw = file_get_contents('php://input');
$input = json_decode($raw ?: '', true);
if (!is_array($input)) {
    $input = $_POST;
}

$rutaId         = (int) ($input['ruta_id'] ?? 0);
$equipajeMaleta = max(0, min(5, (int) ($input['equipaje_maleta'] ?? 1)));
$equipajeMano   = max(0, min(5, (int) ($input['equipaje_mano'] ?? 1)));
$pesoKg         = max(0.0, min(100.0, (float) ($input['peso_kg'] ?? 20.0)));
$precioTotal    = max(0.0, (float) ($input['precio_total'] ?? 0.0));
$rawSeats       = $input['asientos'] ?? null;

// Compatibilidad si llega un solo asiento suelto
if (!is_array($rawSeats) && isset($input['numero_asiento'])) {
    $rawSeats = [[
        'numero_asiento' => (int) $input['numero_asiento'],
        'piso'           => (int) ($input['piso'] ?? 0),
        'clase'          => (string) ($input['clase'] ?? ''),
        'precio'         => $precioTotal,
    ]];
}

if ($rutaId <= 0) {
    re_json_response(['ok' => false, 'code' => 'INVALID_ROUTE', 'message' => 'Ruta inválida.'], 422);
}

if (!is_array($rawSeats) || count($rawSeats) === 0) {
    re_json_response(['ok' => false, 'code' => 'EMPTY_SEATS', 'message' => 'Debes seleccionar al menos un asiento.'], 422);
}

// Normalizar y validar cada asiento (1-20 General Piso 1, 21-40 VIP Piso 2)
$seats = [];
$seen = [];
foreach ($rawSeats as $item) {
    if (!is_array($item)) {
        continue;
    }
    $num = (int) ($item['numero_asiento'] ?? 0);
    $piso = (int) ($item['piso'] ?? 0);
    $clase = trim((string) ($item['clase'] ?? ''));
    $precioSeat = max(0.0, (float) ($item['precio'] ?? 0.0));

    if ($num < 1 || $num > 40) {
        re_json_response(['ok' => false, 'code' => 'INVALID_SEAT', 'message' => "Asiento inválido ({$num})."], 422);
    }
    $expectedPiso = $num <= 20 ? 1 : 2;
    $expectedClase = $num <= 20 ? 'General' : 'VIP';
    if ($piso !== $expectedPiso || $clase !== $expectedClase) {
        re_json_response([
            'ok'      => false,
            'code'    => 'FLOOR_CLASS_MISMATCH',
            'message' => "El asiento {$num} pertenece al Piso {$expectedPiso} ({$expectedClase}).",
        ], 422);
    }
    if (!isset($seen[$num])) {
        $seen[$num] = true;
        $seats[] = [
            'numero_asiento' => $num,
            'piso'           => $piso,
            'clase'          => $clase,
            'precio'         => $precioSeat,
        ];
    }
}

if (count($seats) === 0) {
    re_json_response(['ok' => false, 'code' => 'EMPTY_SEATS', 'message' => 'Debes seleccionar al menos un asiento válido.'], 422);
}

$seatNumbers = array_column($seats, 'numero_asiento');
sort($seatNumbers);

$user = current_user();
$usuarioId = $user ? (int) $user['id'] : null;
$codigoOrden = 'ORD-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));

$pdo = re_get_pdo_or_null();
if ($pdo !== null) {
    try {
        $pdo->beginTransaction();

        $placeholders = implode(',', array_fill(0, count($seatNumbers), '?'));
        $lockStmt = $pdo->prepare(
            "SELECT id, numero_asiento, estado
             FROM reservas_asientos
             WHERE ruta_id = ? AND numero_asiento IN ({$placeholders})
             FOR UPDATE"
        );
        $lockStmt->execute(array_merge([$rutaId], $seatNumbers));
        $existingRows = $lockStmt->fetchAll(PDO::FETCH_ASSOC);

        $existingBySeat = [];
        $conflictSeats = [];
        foreach ($existingRows as $row) {
            $num = (int) $row['numero_asiento'];
            $existingBySeat[$num] = $row;
            if (($row['estado'] ?? '') === 'confirmada') {
                $conflictSeats[] = $num;
            }
        }

        if (count($conflictSeats) > 0) {
            $pdo->rollBack();
            sort($conflictSeats);
            $lista = implode(', ', $conflictSeats);
            re_json_response([
                'ok'             => false,
                'code'           => 'SEAT_TAKEN',
                'conflict_seats' => $conflictSeats,
                'message'        => count($conflictSeats) === 1
                    ? "El asiento {$lista} acaba de ser reservado por otro pasajero. Elige otro disponible."
                    : "Los asientos {$lista} acaban de ser reservados por otro pasajero. Se han actualizado en el mapa.",
            ], 409);
        }

        $ordStmt = $pdo->prepare(
            "INSERT INTO ordenes_reserva
             (codigo_orden, ruta_id, usuario_id, cantidad_asientos, equipaje_maleta, equipaje_mano, peso_kg, precio_total, estado, estado_pago, fecha_limite_pago, fecha_viaje)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'confirmada', 'por_pagar', DATE_ADD(NOW(), INTERVAL 24 HOUR), DATE_ADD(CURDATE(), INTERVAL 3 DAY))"
        );
        $ordStmt->execute([
            $codigoOrden, $rutaId, $usuarioId, count($seats),
            $equipajeMaleta, $equipajeMano, $pesoKg, $precioTotal
        ]);

        $updStmt = $pdo->prepare(
            "UPDATE reservas_asientos
             SET codigo_orden = ?, usuario_id = ?, piso = ?, clase = ?, equipaje_maleta = ?, equipaje_mano = ?,
                 peso_kg = ?, precio_total = ?, codigo_reserva = ?, estado = 'confirmada', estado_pago = 'por_pagar', creado_en = CURRENT_TIMESTAMP
             WHERE id = ?"
        );
        $insStmt = $pdo->prepare(
            "INSERT INTO reservas_asientos
             (codigo_orden, ruta_id, usuario_id, piso, clase, numero_asiento, equipaje_maleta, equipaje_mano, peso_kg, precio_total, codigo_reserva, estado, estado_pago)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'confirmada', 'por_pagar')"
        );

        foreach ($seats as $seat) {
            $num = $seat['numero_asiento'];
            $codigoReserva = $codigoOrden . '-' . $num;
            if (isset($existingBySeat[$num])) {
                $updStmt->execute([
                    $codigoOrden, $usuarioId, $seat['piso'], $seat['clase'],
                    $equipajeMaleta, $equipajeMano, $pesoKg, $seat['precio'],
                    $codigoReserva, (int) $existingBySeat[$num]['id']
                ]);
            } else {
                $insStmt->execute([
                    $codigoOrden, $rutaId, $usuarioId, $seat['piso'], $seat['clase'], $num,
                    $equipajeMaleta, $equipajeMano, $pesoKg, $seat['precio'], $codigoReserva
                ]);
            }
        }

        $pdo->commit();

        require_once __DIR__ . '/../config/rutas_analytics.php';
        $rMetaStmt = $pdo->prepare("SELECT origen, destino, es_internacional FROM rutas WHERE id_ruta = ? LIMIT 1");
        $rMetaStmt->execute([$rutaId]);
        $rMeta = $rMetaStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        re_log_route_event($pdo, $usuarioId, 'reserva', $rutaId, null, $rMeta);

        $_SESSION['re_orders'][$codigoOrden] = [
            'codigo_orden' => $codigoOrden,
            'ruta_id'      => $rutaId,
            'pasajero'     => $user['username'] ?? $user['nombre'] ?? 'Pasajero Rutas Express',
            'asientos'     => $seats,
            'precio_total' => $precioTotal,
            'estado_pago'  => 'por_pagar',
            'creado_en'    => date('Y-m-d H:i:s'),
        ];
        if (!isset($_SESSION['re_pending_codes']) || !is_array($_SESSION['re_pending_codes'])) {
            $_SESSION['re_pending_codes'] = [];
        }
        $_SESSION['re_pending_codes'][] = $codigoOrden;

        re_json_response([
            'ok'                => true,
            'source'            => 'mysql',
            'is_guest'          => $usuarioId === null,
            'estado_pago'       => 'por_pagar',
            'codigo_orden'      => $codigoOrden,
            'pay_now_url'       => base_url('carrito.php?orden=' . urlencode($codigoOrden)),
            'pay_later_url'     => base_url('mis-reservas.php?tab=por-pagar&nueva=' . urlencode($codigoOrden)),
            'redirect_url'      => base_url('carrito.php?orden=' . urlencode($codigoOrden)),
            'ruta_id'           => $rutaId,
            'cantidad_asientos' => count($seats),
            'asientos'          => $seats,
            'peso_kg'           => $pesoKg,
            'precio_total'      => $precioTotal,
            'message'           => "Reserva {$codigoOrden} emitida en estado POR PAGAR (" . count($seats) . " asiento" . (count($seats) > 1 ? 's' : '') . ").",
        ], 201);
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ((string) $e->getCode() === '23000') {
            re_json_response([
                'ok'             => false,
                'code'           => 'SEAT_TAKEN',
                'conflict_seats' => $seatNumbers,
                'message'        => 'Uno o más asientos acaban de ser reservados por otro pasajero. Actualizamos el mapa.',
            ], 409);
        }
        re_json_response([
            'ok'      => false,
            'code'    => 'DB_ERROR',
            'message' => 'No se pudo procesar la orden en este momento.',
        ], 500);
    }
}

// Fallback atómico en sesión PHP cuando MySQL no está corriendo
$store = re_demo_occupied_store();
$occupied = array_map('intval', $store[$rutaId] ?? []);
$conflictSeats = array_values(array_intersect($seatNumbers, $occupied));

if (count($conflictSeats) > 0) {
    $lista = implode(', ', $conflictSeats);
    re_json_response([
        'ok'             => false,
        'code'           => 'SEAT_TAKEN',
        'conflict_seats' => $conflictSeats,
        'message'        => count($conflictSeats) === 1
            ? "El asiento {$lista} acaba de ser reservado por otro pasajero. Elige otro disponible."
            : "Los asientos {$lista} acaban de ser reservados por otro pasajero. Se han actualizado en el mapa.",
    ], 409);
}

$merged = array_values(array_unique(array_merge($occupied, $seatNumbers)));
sort($merged);
$_SESSION['re_demo_occupied'][$rutaId] = $merged;
$_SESSION['re_orders'][$codigoOrden] = [
    'codigo_orden' => $codigoOrden,
    'ruta_id'      => $rutaId,
    'pasajero'     => $user['username'] ?? $user['nombre'] ?? 'Pasajero Rutas Express',
    'asientos'     => $seats,
    'precio_total' => $precioTotal,
    'creado_en'    => date('Y-m-d H:i:s'),
];

re_json_response([
    'ok'                => true,
    'source'            => 'session_fallback',
    'is_guest'          => $usuarioId === null,
    'codigo_orden'      => $codigoOrden,
    'redirect_url'      => base_url('boleto.php?codigo=' . urlencode($codigoOrden)),
    'ruta_id'           => $rutaId,
    'cantidad_asientos' => count($seats),
    'asientos'          => $seats,
    'peso_kg'           => $pesoKg,
    'precio_total'      => $precioTotal,
    'message'           => "Orden {$codigoOrden} confirmada (" . count($seats) . " asiento" . (count($seats) > 1 ? 's' : '') . ").",
], 201);
