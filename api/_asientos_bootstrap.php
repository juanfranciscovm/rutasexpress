<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';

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
            creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_ruta_asiento (ruta_id, numero_asiento),
            KEY idx_ruta_piso (ruta_id, piso, estado),
            KEY idx_codigo_orden (codigo_orden),
            KEY idx_usuario (usuario_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Migración segura si la tabla ya existía sin codigo_orden
    $hasCol = $pdo->query("SHOW COLUMNS FROM reservas_asientos LIKE 'codigo_orden'")->fetch();
    if (!$hasCol) {
        $pdo->exec("ALTER TABLE reservas_asientos ADD COLUMN codigo_orden VARCHAR(28) NOT NULL DEFAULT 'REX-SEED' AFTER id");
        $pdo->exec("ALTER TABLE reservas_asientos ADD KEY idx_codigo_orden (codigo_orden)");
    }

    $count = (int) $pdo->query("SELECT COUNT(*) FROM reservas_asientos")->fetchColumn();
    if ($count === 0) {
        $pdo->exec("
            INSERT IGNORE INTO reservas_asientos
              (codigo_orden, ruta_id, usuario_id, piso, clase, numero_asiento, equipaje_maleta, equipaje_mano, peso_kg, precio_total, codigo_reserva, estado)
            VALUES
              ('ORD-SEED01', 1, NULL, 1, 'General', 4,  1, 1, 20.00, 25.00, 'REX-1004', 'confirmada'),
              ('ORD-SEED01', 1, NULL, 1, 'General', 9,  1, 0, 15.00, 25.00, 'REX-1009', 'confirmada'),
              ('ORD-SEED02', 1, NULL, 2, 'VIP',     23, 1, 1, 20.00, 40.00, 'REX-1023', 'confirmada'),
              ('ORD-SEED02', 1, NULL, 2, 'VIP',     31, 2, 1, 35.00, 62.50, 'REX-1031', 'confirmada'),
              ('ORD-SEED03', 2, NULL, 1, 'General', 3,  1, 1, 20.00, 45.00, 'REX-2003', 'confirmada'),
              ('ORD-SEED03', 2, NULL, 1, 'General', 7,  1, 1, 20.00, 45.00, 'REX-2007', 'confirmada'),
              ('ORD-SEED03', 2, NULL, 1, 'General', 15, 1, 0, 15.00, 45.00, 'REX-2015', 'confirmada'),
              ('ORD-SEED04', 2, NULL, 2, 'VIP',     22, 1, 1, 20.00, 60.00, 'REX-2022', 'confirmada'),
              ('ORD-SEED04', 2, NULL, 2, 'VIP',     28, 1, 1, 20.00, 60.00, 'REX-2028', 'confirmada'),
              ('ORD-SEED04', 2, NULL, 2, 'VIP',     35, 2, 1, 35.00, 82.50, 'REX-2035', 'confirmada')
        ");
    }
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
