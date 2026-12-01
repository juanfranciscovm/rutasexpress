<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/booking.php';

function re_json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function re_get_pdo_or_null(): ?PDO
{
    try {
        require __DIR__ . '/../config/puente.php';
        if (isset($pdo) && $pdo instanceof PDO) {
            re_ensure_reservas_asientos_table($pdo);
            return $pdo;
        }
    } catch (Throwable $e) {
        // Fallback cuando MySQL no está accesible en el entorno actual
    }
    return null;
}

function re_ensure_reservas_asientos_table(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS ordenes_reserva (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            codigo_orden VARCHAR(28) NOT NULL,
            ruta_id INT UNSIGNED NOT NULL,
            usuario_id INT UNSIGNED DEFAULT NULL,
            cantidad_asientos TINYINT UNSIGNED NOT NULL,
            equipaje_maleta TINYINT UNSIGNED NOT NULL DEFAULT 1,
            equipaje_mano TINYINT UNSIGNED NOT NULL DEFAULT 1,
            peso_kg DECIMAL(5,2) NOT NULL DEFAULT 20.00,
            precio_total DECIMAL(10,2) NOT NULL,
            estado ENUM('confirmada', 'cancelada') NOT NULL DEFAULT 'confirmada',
            estado_pago ENUM('por_pagar', 'pagada', 'cancelada', 'expirada') NOT NULL DEFAULT 'por_pagar',
            fecha_limite_pago DATETIME NULL,
            fecha_viaje DATE NULL,
            creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_codigo_orden (codigo_orden),
            KEY idx_orden_usuario (usuario_id, ruta_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS reservas_asientos (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            codigo_orden VARCHAR(28) NOT NULL DEFAULT 'REX-SEED',
            ruta_id INT UNSIGNED NOT NULL,
            usuario_id INT UNSIGNED DEFAULT NULL,
            piso TINYINT UNSIGNED NOT NULL,
            clase ENUM('General', 'VIP') NOT NULL,
            numero_asiento TINYINT UNSIGNED NOT NULL,
            equipaje_maleta TINYINT UNSIGNED NOT NULL DEFAULT 1,
            equipaje_mano TINYINT UNSIGNED NOT NULL DEFAULT 1,
            peso_kg DECIMAL(5,2) NOT NULL DEFAULT 20.00,
            precio_total DECIMAL(10,2) NOT NULL,
            codigo_reserva VARCHAR(24) NOT NULL,
            estado ENUM('confirmada', 'cancelada') NOT NULL DEFAULT 'confirmada',
            estado_pago ENUM('por_pagar', 'pagada', 'cancelada', 'expirada') NOT NULL DEFAULT 'por_pagar',
            creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_ruta_asiento (ruta_id, numero_asiento),
            KEY idx_ruta_piso (ruta_id, piso, estado),
            KEY idx_codigo_orden (codigo_orden),
            KEY idx_usuario (usuario_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS pagos_ordenes (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            codigo_orden VARCHAR(28) NOT NULL,
            usuario_id INT UNSIGNED DEFAULT NULL,
            metodo ENUM('tarjeta', 'paypal') NOT NULL,
            referencia VARCHAR(120) NOT NULL,
            ultimos_4 CHAR(4) DEFAULT NULL,
            marca_tarjeta VARCHAR(24) DEFAULT NULL,
            monto_total DECIMAL(10,2) NOT NULL,
            moneda VARCHAR(6) NOT NULL DEFAULT 'USD',
            estado ENUM('completado', 'fallido', 'pendiente') NOT NULL DEFAULT 'completado',
            creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_pago_orden (codigo_orden),
            KEY idx_pago_usuario (usuario_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS facturas_fiscales (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            numero_factura VARCHAR(24) NOT NULL,
            numero_control VARCHAR(24) NOT NULL,
            codigo_orden VARCHAR(28) NOT NULL,
            pago_id INT UNSIGNED NOT NULL,
            usuario_id INT UNSIGNED DEFAULT NULL,
            nombre_cliente VARCHAR(150) NOT NULL,
            cedula_rif VARCHAR(40) NOT NULL,
            correo_cliente VARCHAR(190) NOT NULL,
            telefono_cliente VARCHAR(40) DEFAULT NULL,
            subtotal DECIMAL(10,2) NOT NULL,
            exento DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            iva DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            total DECIMAL(10,2) NOT NULL,
            fecha_emision TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_numero_factura (numero_factura),
            UNIQUE KEY uq_numero_control (numero_control),
            UNIQUE KEY uq_factura_orden (codigo_orden),
            KEY idx_factura_usuario (usuario_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Migraciones idempotentes de columnas si la tabla ya existía
    $hasOrdenEstadoPago = $pdo->query("SHOW COLUMNS FROM ordenes_reserva LIKE 'estado_pago'")->fetch();
    if (!$hasOrdenEstadoPago) {
        $pdo->exec("ALTER TABLE ordenes_reserva ADD COLUMN estado_pago ENUM('por_pagar','pagada','cancelada','expirada') NOT NULL DEFAULT 'por_pagar' AFTER estado, ADD COLUMN fecha_limite_pago DATETIME NULL AFTER estado_pago, ADD COLUMN fecha_viaje DATE NULL AFTER fecha_limite_pago");
    }

    $hasSeatEstadoPago = $pdo->query("SHOW COLUMNS FROM reservas_asientos LIKE 'estado_pago'")->fetch();
    if (!$hasSeatEstadoPago) {
        $pdo->exec("ALTER TABLE reservas_asientos ADD COLUMN estado_pago ENUM('por_pagar','pagada','cancelada','expirada') NOT NULL DEFAULT 'por_pagar' AFTER estado");
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS documentos_identidad (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            usuario_id INT UNSIGNED DEFAULT NULL,
            codigo_orden VARCHAR(28) DEFAULT NULL,
            tipo_documento ENUM('Cédula / DNI', 'Pasaporte') NOT NULL,
            numero_documento VARCHAR(40) NOT NULL,
            archivo_ruta VARCHAR(255) NOT NULL,
            mime_type VARCHAR(80) NOT NULL,
            tamano_bytes INT UNSIGNED NOT NULL DEFAULT 0,
            creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_doc_usuario (usuario_id),
            KEY idx_doc_orden (codigo_orden)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
}

function re_demo_occupied_store(): array
{
    if (!isset($_SESSION['re_demo_occupied']) || !is_array($_SESSION['re_demo_occupied'])) {
        $_SESSION['re_demo_occupied'] = [
            1 => [4, 9, 23, 31],
            2 => [3, 7, 15, 22, 28, 35],
            3 => [2, 11, 25, 38],
            4 => [5, 14, 21, 33],
        ];
    }
    return $_SESSION['re_demo_occupied'];
}

/**
 * Ejecuta de forma atómica el pago y emisión de factura fiscal para una o más órdenes.
 * Actualiza ordenes_reserva + reservas_asientos a 'pagada', inserta en pagos_ordenes
 * y genera correlativo en facturas_fiscales.
 */
function re_finalize_order_payment(
    PDO $pdo,
    array $orderCodes,
    ?int $usuarioId,
    array $paymentData,
    array $billingData
): array {
    $codes = array_values(array_unique(array_filter(array_map('trim', $orderCodes))));
    if (count($codes) === 0) {
        throw new RuntimeException('No se especificaron órdenes válidas para pagar.');
    }

    $pdo->beginTransaction();
    try {
        $placeholders = implode(',', array_fill(0, count($codes), '?'));
        $ordStmt = $pdo->prepare(
            "SELECT * FROM ordenes_reserva WHERE codigo_orden IN ({$placeholders}) FOR UPDATE"
        );
        $ordStmt->execute($codes);
        $orders = $ordStmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($orders) !== count($codes)) {
            throw new RuntimeException('Una o más reservas seleccionadas no existen.');
        }

        $totalServer = 0.0;
        $seatCount = 0;
        foreach ($orders as $ord) {
            if (($ord['estado'] ?? '') === 'cancelada' || ($ord['estado_pago'] ?? '') === 'cancelada') {
                throw new RuntimeException("La reserva {$ord['codigo_orden']} fue cancelada.");
            }
            if (($ord['estado_pago'] ?? '') === 'expirada') {
                throw new RuntimeException("La reserva {$ord['codigo_orden']} expiró por superar el plazo de pago.");
            }
            if (($ord['estado_pago'] ?? '') === 'pagada') {
                throw new RuntimeException("La reserva {$ord['codigo_orden']} ya se encuentra pagada.");
            }
            if ($ord['usuario_id'] !== null && $usuarioId !== null && (int) $ord['usuario_id'] !== $usuarioId) {
                throw new RuntimeException("No tienes permiso para pagar la reserva {$ord['codigo_orden']}.");
            }
            $totalServer += (float) $ord['precio_total'];
            $seatCount += (int) $ord['cantidad_asientos'];
        }

        // Verificar que los asientos sigan confirmados/bloqueados para estas órdenes
        $seatStmt = $pdo->prepare(
            "SELECT id, codigo_orden, estado FROM reservas_asientos WHERE codigo_orden IN ({$placeholders}) FOR UPDATE"
        );
        $seatStmt->execute($codes);
        $seats = $seatStmt->fetchAll(PDO::FETCH_ASSOC);
        if (count($seats) === 0) {
            throw new RuntimeException('No se encontraron asientos válidos asociados a la orden.');
        }

        $updOrd = $pdo->prepare(
            "UPDATE ordenes_reserva
             SET estado = 'confirmada', estado_pago = 'pagada', usuario_id = COALESCE(usuario_id, ?)
             WHERE codigo_orden IN ({$placeholders})"
        );
        $updOrd->execute(array_merge([$usuarioId], $codes));

        $updSeats = $pdo->prepare(
            "UPDATE reservas_asientos
             SET estado = 'confirmada', estado_pago = 'pagada', usuario_id = COALESCE(usuario_id, ?)
             WHERE codigo_orden IN ({$placeholders})"
        );
        $updSeats->execute(array_merge([$usuarioId], $codes));

        $metodo = ($paymentData['metodo'] ?? 'tarjeta') === 'paypal' ? 'paypal' : 'tarjeta';
        $referencia = (string) ($paymentData['referencia'] ?? ('REF-' . strtoupper(bin2hex(random_bytes(4)))));
        $ultimos4 = isset($paymentData['ultimos_4']) ? substr((string) $paymentData['ultimos_4'], -4) : null;
        $marcaTarjeta = $paymentData['marca_tarjeta'] ?? null;

        $primaryOrderCode = $codes[0];
        $insPago = $pdo->prepare(
            "INSERT INTO pagos_ordenes
             (codigo_orden, usuario_id, metodo, referencia, ultimos_4, marca_tarjeta, monto_total, moneda, estado)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'USD', 'completado')"
        );
        $insPago->execute([
            $primaryOrderCode,
            $usuarioId,
            $metodo,
            $referencia,
            $ultimos4,
            $marcaTarjeta,
            round($totalServer, 2),
        ]);
        $pagoId = (int) $pdo->lastInsertId();

        // Generar correlativos reales para Factura Fiscal
        $nextId = (int) $pdo->query("SELECT COALESCE(MAX(id), 0) + 1 FROM facturas_fiscales")->fetchColumn();
        $numeroFactura = 'FAC-' . str_pad((string) $nextId, 6, '0', STR_PAD_LEFT);
        $numeroControl = '00-' . str_pad((string) $nextId, 6, '0', STR_PAD_LEFT);

        $subtotal = round($totalServer, 2);
        $exento = $subtotal; // Transporte terrestre de pasajeros exento de IVA
        $iva = 0.00;
        $total = $subtotal;

        $insFac = $pdo->prepare(
            "INSERT INTO facturas_fiscales
             (numero_factura, numero_control, codigo_orden, pago_id, usuario_id, nombre_cliente, cedula_rif, correo_cliente, telefono_cliente, subtotal, exento, iva, total)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $insFac->execute([
            $numeroFactura,
            $numeroControl,
            $primaryOrderCode,
            $pagoId,
            $usuarioId,
            trim((string) ($billingData['nombre'] ?? 'Cliente Rutas Express')),
            trim((string) ($billingData['cedula'] ?? 'V-00000000')),
            trim((string) ($billingData['correo'] ?? 'cliente@rutasexpress.example')),
            trim((string) ($billingData['telefono'] ?? '')),
            $subtotal,
            $exento,
            $iva,
            $total,
        ]);

        // Validar y vincular documento de identidad obligatorio
        $docId = (int) ($billingData['documento_id'] ?? ($_SESSION['re_last_doc_id'] ?? 0));
        $docRow = null;
        if ($docId > 0) {
            $dSt = $pdo->prepare("SELECT id FROM documentos_identidad WHERE id = ? LIMIT 1");
            $dSt->execute([$docId]);
            $docRow = $dSt->fetch(PDO::FETCH_ASSOC);
        } elseif ($usuarioId !== null) {
            $dSt = $pdo->prepare("SELECT id FROM documentos_identidad WHERE usuario_id = ? ORDER BY id DESC LIMIT 1");
            $dSt->execute([$usuarioId]);
            $docRow = $dSt->fetch(PDO::FETCH_ASSOC);
        }
        if (!$docRow) {
            throw new RuntimeException('Debes subir tu Cédula/DNI o Pasaporte antes de confirmar el pago.');
        }
        $pdo->prepare("UPDATE documentos_identidad SET codigo_orden = COALESCE(codigo_orden, ?), usuario_id = COALESCE(usuario_id, ?) WHERE id = ?")
            ->execute([$primaryOrderCode, $usuarioId, (int) $docRow['id']]);

        $pdo->commit();

        return [
            'codigo_orden'      => $primaryOrderCode,
            'ordenes_pagadas'   => $codes,
            'cantidad_asientos' => $seatCount,
            'pago_id'           => $pagoId,
            'metodo'            => $metodo,
            'referencia'        => $referencia,
            'ultimos_4'         => $ultimos4,
            'marca_tarjeta'     => $marcaTarjeta,
            'numero_factura'    => $numeroFactura,
            'numero_control'    => $numeroControl,
            'total'             => $total,
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
