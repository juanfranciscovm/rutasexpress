<?php
/**
 * ============================================================================
 * Rutas Express — API REST Unificada del Panel Administrativo
 * ============================================================================
 * Archivo único estructurado dentro de admin/api/ para mantener el proyecto
 * limpio y evitar conflictos al hacer git pull con nuevos archivos del equipo.
 *
 * Conexión: reutiliza ../../config/puente.php ($pdo hacia rutas_express_bdd).
 * Seguridad: usa ./auth_guard.php (sin 2FA, verificación por rol id_rol = 2).
 */
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

/**
 * Parámetros de configuración listos para la conexión real a Base de Datos.
 * Ajusta aquí cuando la BD y login.php estén completamente integrados.
 */
$ADMIN_API_CONFIG = [
    // Exige sesión iniciada de administrador (rol = 'admin' / id_rol = 3)
    'require_admin_session' => true,

    // Roles reales según database/rutas_express.sql y config/auth.php:
    // 1 = cliente, 2 = vendedor, 3 = jefe (administrador)
    'admin_role_id'   => 3,
    'allowed_roles'   => [2, 3],

    // Meta operativa de ocupación de flota (%) y cargo por cancelación (%)
    'default_occupancy_goal' => 85,
    'default_cancel_fee_pct' => 0.10,

    // Nombres de tablas esperados según database/rutas_express.sql y Modelo E-R
    'tables' => [
        'roles'               => ['roles', 'ROLES'],
        'usuarios'            => ['usuarios', 'USUARIOS'],
        'tipos_de_documentos' => ['tipos_documentos', 'TIPOS_DOCUMENTOS', 'TIPOS_DE_DOCUMENTOS', 'tipos_de_documentos'],
        'pasajero'            => ['pasajero', 'PASAJERO', 'pasajeros'],
        'servicio'            => ['servicio', 'SERVICIO', 'servicios'],
        'reserva_servicios'   => ['reserva_servicios', 'RESERVA_SERVICIOS'],
        'tipos_metodos_pago'  => ['tipos_metodos_pago', 'TIPOS_METODOS_PAGO'],
        'metodos_pago'        => ['metodos_pago', 'METODOS_PAGO'],
        'pagos'               => ['pagos', 'PAGOS'],
        'reservas'            => ['reservas', 'RESERVAS'],
        'cancelaciones'       => ['cancelaciones', 'CANCELACIONES', 'CACELACIÓNES'],
        'equipajes'           => ['equipajes', 'EQUIPAJES'],
        'propietarios_buses'  => ['propietarios_buses', 'PROPIETARIOS_BUSES', 'PROPETIARIOS_BUSES'],
        'modelos_autobuses'   => ['modelos_autobuses', 'MODELOS_AUTOBUSES'],
        'autobuses'           => ['autobuses', 'AUTOBUSES'],
        'rutas'               => ['rutas', 'RUTAS'],
        'viajes'              => ['viajes', 'VIAJES'],
        'clases_asientos'     => ['clases_asientos', 'CLASES_ASIENTOS'],
        'asientos'            => ['asientos', 'ASIENTOS'],
    ],
];

$puenteCandidates = [
    __DIR__ . '/../../config/puente.php',    // admin/api/ → ../../config/puente.php (ubicación actual)
    __DIR__ . '/../../../config/puente.php', // fallback por si se anida de nuevo
];

$puenteFile = null;
foreach ($puenteCandidates as $candidate) {
    if (is_file($candidate)) {
        $puenteFile = $candidate;
        break;
    }
}

if ($puenteFile === null) {
    http_response_code(503);
    echo json_encode([
        'ok'           => false,
        'connected'    => false,
        'schema_ready' => false,
        'error'        => 'No se encontró config/puente.php en el proyecto.',
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

try {
    require_once $puenteFile;
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode([
        'ok'           => false,
        'connected'    => false,
        'schema_ready' => false,
        'error'        => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    http_response_code(503);
    echo json_encode([
        'ok' => false,
        'connected' => false,
        'schema_ready' => false,
        'error' => 'No se encontró la instancia PDO en config/puente.php.',
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

require_once __DIR__ . '/auth_guard.php';
$sessionAdmin = requireAdminAccess((bool) $ADMIN_API_CONFIG['require_admin_session'], true);

// ----------------------------------------------------------------------------
// Helpers de respuesta, resolución de tablas y lectura de payload JSON
// ----------------------------------------------------------------------------

function jsonResponse(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

function getJsonBody(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return $_POST;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function buildTableResolver(PDO $pdo, array $tableAliases): array
{
    $existing = [];
    $stmt = $pdo->query('SHOW TABLES');
    if ($stmt) {
        foreach ($stmt->fetchAll(PDO::FETCH_NUM) as $row) {
            $name = (string) $row[0];
            $existing[mb_strtolower($name)] = $name;
        }
    }

    $resolved = [];
    $missing  = [];

    foreach ($tableAliases as $key => $candidates) {
        $found = null;
        foreach ($candidates as $candidate) {
            $lower = mb_strtolower($candidate);
            if (isset($existing[$lower])) {
                $found = $existing[$lower];
                break;
            }
        }
        if ($found !== null) {
            $resolved[$key] = $found;
        } else {
            $resolved[$key] = $candidates[0];
            $missing[] = $candidates[0];
        }
    }

    return [
        'map'     => $resolved,
        'missing' => $missing,
        'existing_count' => count($existing),
    ];
}

function safeTable(array $tableMap, string $key): string
{
    $name = $tableMap[$key] ?? $key;
    // Protección estricta de identificador SQL
    return '`' . str_replace('`', '', $name) . '`';
}

function computeViajeStats(array $viaje, array $reservasActivas): array
{
    $capacidad = max(1, (int) ($viaje['capacidad'] ?? 40));
    $ocupados  = 0;
    foreach ($reservasActivas as $r) {
        if ((int) $r['id_viaje'] === (int) $viaje['id_viaje']) {
            $ocupados++;
        }
    }

    $salidaTs = strtotime((string) $viaje['fecha_hora_salida']);
    $diffHours = ($salidaTs - time()) / 3600;
    $estadoOp = 'programado';
    if ($diffHours < -1) {
        $estadoOp = 'completado';
    } elseif ($diffHours <= 2 && $diffHours >= -1) {
        $estadoOp = 'abordando';
    }

    return [
        'id_viaje'         => (int) $viaje['id_viaje'],
        'fecha_hora_salida'=> date('c', $salidaTs ?: time()),
        'id_ruta'          => (int) $viaje['id_ruta'],
        'id_autobus'       => (int) $viaje['id_autobus'],
        'ruta' => [
            'id_ruta'           => (int) $viaje['id_ruta'],
            'origen'            => (string) $viaje['origen'],
            'destino'           => (string) $viaje['destino'],
            'duracion_estimada' => (string) $viaje['duracion_estimada'],
            'descripcion_ruta'  => (string) ($viaje['descripcion_ruta'] ?? ''),
        ],
        'autobus' => [
            'id_autobus'         => (int) $viaje['id_autobus'],
            'placa'              => (string) $viaje['placa'],
            'id_modelo_autobus'  => (int) $viaje['id_modelo_autobus'],
            'id_propietario_bus' => (int) $viaje['id_propietario_bus'],
        ],
        'modelo' => [
            'id_modelo_autobus' => (int) $viaje['id_modelo_autobus'],
            'marca'             => (string) $viaje['marca'],
            'modelo'            => (string) $viaje['modelo_nombre'],
            'capacidad'         => $capacidad,
        ],
        'propietario' => [
            'id_propietario_bus' => (int) $viaje['id_propietario_bus'],
            'propietario_bus'    => (string) $viaje['propietario_bus'],
        ],
        'capacidad'        => $capacidad,
        'asientosOcupados' => min($capacidad, $ocupados),
        'ocupacionPct'     => (int) round((min($capacidad, $ocupados) / $capacidad) * 100),
        'estadoOperativo'  => $estadoOp,
    ];
}

function fetchEnrichedReservas(PDO $pdo, array $T): array
{
    $sql = "
        SELECT
            r.id_reserva,
            r.fecha_creacion,
            r.estado,
            r.precio_cobrado,
            r.id_usuario,
            r.id_pasajero,
            r.id_viaje,
            r.id_asiento,
            r.id_pago,
            u.username AS usuario_username,
            u.email AS usuario_email,
            p.nombre AS pasajero_nombre,
            p.apellido AS pasajero_apellido,
            p.numero_documento,
            p.foto_documento,
            td.tipo_documento,
            v.fecha_hora_salida,
            ru.id_ruta,
            ru.origen,
            ru.destino,
            ru.duracion_estimada,
            a.id_autobus,
            a.placa AS autobus_placa,
            m.id_modelo_autobus,
            m.marca AS modelo_marca,
            m.modelo AS modelo_nombre,
            m.capacidad AS modelo_capacidad,
            asi.numero AS asiento_numero,
            ca.clase_asiento,
            pg.monto_total AS pago_monto_total,
            pg.fecha_pago,
            pg.estado AS pago_estado,
            pg.referencia AS pago_referencia,
            mp.datos_enmascarados,
            tmp.nombre AS metodo_nombre
        FROM " . safeTable($T, 'reservas') . " r
        LEFT JOIN " . safeTable($T, 'usuarios') . " u ON u.id_usuario = r.id_usuario
        INNER JOIN " . safeTable($T, 'pasajero') . " p ON p.id_pasajero = r.id_pasajero
        INNER JOIN " . safeTable($T, 'tipos_de_documentos') . " td ON td.id_tipo_documento = p.id_tipo_documento
        INNER JOIN " . safeTable($T, 'viajes') . " v ON v.id_viaje = r.id_viaje
        INNER JOIN " . safeTable($T, 'rutas') . " ru ON ru.id_ruta = v.id_ruta
        INNER JOIN " . safeTable($T, 'autobuses') . " a ON a.id_autobus = v.id_autobus
        INNER JOIN " . safeTable($T, 'modelos_autobuses') . " m ON m.id_modelo_autobus = a.id_modelo_autobus
        INNER JOIN " . safeTable($T, 'asientos') . " asi ON asi.id_asiento = r.id_asiento
        INNER JOIN " . safeTable($T, 'clases_asientos') . " ca ON ca.id_clase_asiento = asi.id_clase_asiento
        LEFT JOIN " . safeTable($T, 'pagos') . " pg ON pg.id_pago = r.id_pago
        LEFT JOIN " . safeTable($T, 'metodos_pago') . " mp ON mp.id_metodo_pago = pg.id_metodo_pago
        LEFT JOIN " . safeTable($T, 'tipos_metodos_pago') . " tmp ON tmp.id_tipo_metodo_pago = mp.id_tipo_metodo_pago
        ORDER BY r.fecha_creacion DESC
    ";
    $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

    // Equipajes agrupados por id_reserva
    $eqRows = $pdo->query("SELECT id_equipaje, peso_kg, precio_cobrado, id_reserva FROM " . safeTable($T, 'equipajes'))->fetchAll(PDO::FETCH_ASSOC);
    $equipajesByRes = [];
    foreach ($eqRows as $eq) {
        $equipajesByRes[(int) $eq['id_reserva']][] = [
            'id_equipaje'    => (int) $eq['id_equipaje'],
            'peso_kg'        => (float) $eq['peso_kg'],
            'precio_cobrado' => (float) $eq['precio_cobrado'],
            'id_reserva'     => (int) $eq['id_reserva'],
        ];
    }

    // Cancelaciones indexadas por id_reserva
    $cancRows = $pdo->query("SELECT id_cancelacion, fecha_cancelacion, fee_cobrado, monto_reembolsado, id_reserva FROM " . safeTable($T, 'cancelaciones'))->fetchAll(PDO::FETCH_ASSOC);
    $cancByRes = [];
    foreach ($cancRows as $c) {
        $cancByRes[(int) $c['id_reserva']] = [
            'id_cancelacion'    => (int) $c['id_cancelacion'],
            'fecha_cancelacion' => date('c', strtotime((string) $c['fecha_cancelacion']) ?: time()),
            'fee_cobrado'       => (float) $c['fee_cobrado'],
            'monto_reembolsado' => (float) $c['monto_reembolsado'],
            'id_reserva'        => (int) $c['id_reserva'],
        ];
    }

    // Servicios extra vinculados por id_pago
    $rsSql = "
        SELECT rs.id_reserva_servicio, rs.fecha_reserva, rs.estado, rs.id_servicio, rs.id_usuario, rs.id_pago,
               s.nombre, s.descripcion, s.precio_base
        FROM " . safeTable($T, 'reserva_servicios') . " rs
        INNER JOIN " . safeTable($T, 'servicio') . " s ON s.id_servicio = rs.id_servicio
    ";
    $rsRows = $pdo->query($rsSql)->fetchAll(PDO::FETCH_ASSOC);
    $servByPago = [];
    foreach ($rsRows as $rs) {
        if ($rs['id_pago'] !== null) {
            $servByPago[(int) $rs['id_pago']][] = [
                'id_reserva_servicio' => (int) $rs['id_reserva_servicio'],
                'fecha_reserva'       => date('c', strtotime((string) $rs['fecha_reserva']) ?: time()),
                'estado'              => (string) $rs['estado'],
                'id_servicio'         => (int) $rs['id_servicio'],
                'id_pago'             => (int) $rs['id_pago'],
                'servicio' => [
                    'id_servicio' => (int) $rs['id_servicio'],
                    'nombre'      => (string) $rs['nombre'],
                    'descripcion' => (string) $rs['descripcion'],
                    'precio_base' => (float) $rs['precio_base'],
                ],
            ];
        }
    }

    $result = [];
    foreach ($rows as $row) {
        $idRes  = (int) $row['id_reserva'];
        $idPago = $row['id_pago'] !== null ? (int) $row['id_pago'] : null;
        $eqList = $equipajesByRes[$idRes] ?? [];
        $pesoTotal = 0.0;
        foreach ($eqList as $e) {
            $pesoTotal += $e['peso_kg'];
        }

        $result[] = [
            'id_reserva'     => $idRes,
            'codigo'         => 'RES-' . $idRes,
            'fecha_creacion' => date('c', strtotime((string) $row['fecha_creacion']) ?: time()),
            'estado'         => (string) $row['estado'],
            'precio_cobrado' => (float) $row['precio_cobrado'],
            'id_usuario'     => $row['id_usuario'] !== null ? (int) $row['id_usuario'] : null,
            'id_pasajero'    => (int) $row['id_pasajero'],
            'id_viaje'       => (int) $row['id_viaje'],
            'id_asiento'     => (int) $row['id_asiento'],
            'id_pago'        => $idPago,
            'usuario'        => $row['usuario_username'] ? [
                'id_usuario' => (int) $row['id_usuario'],
                'username'   => (string) $row['usuario_username'],
                'email'      => (string) ($row['usuario_email'] ?? ''),
            ] : null,
            'pasajero' => [
                'id_pasajero'         => (int) $row['id_pasajero'],
                'nombre'              => (string) $row['pasajero_nombre'],
                'apellido'            => (string) $row['pasajero_apellido'],
                'numero_documento'    => (string) $row['numero_documento'],
                'foto_documento'      => $row['foto_documento'],
                'tipoDocumentoNombre' => (string) $row['tipo_documento'],
            ],
            'viaje' => [
                'id_viaje'          => (int) $row['id_viaje'],
                'fecha_hora_salida' => date('c', strtotime((string) $row['fecha_hora_salida']) ?: time()),
                'ruta' => [
                    'id_ruta'           => (int) $row['id_ruta'],
                    'origen'            => (string) $row['origen'],
                    'destino'           => (string) $row['destino'],
                    'duracion_estimada' => (string) $row['duracion_estimada'],
                ],
                'autobus' => [
                    'id_autobus' => (int) $row['id_autobus'],
                    'placa'      => (string) $row['autobus_placa'],
                ],
                'modelo' => [
                    'id_modelo_autobus' => (int) $row['id_modelo_autobus'],
                    'marca'             => (string) $row['modelo_marca'],
                    'modelo'            => (string) $row['modelo_nombre'],
                    'capacidad'         => (int) $row['modelo_capacidad'],
                ],
            ],
            'asiento' => [
                'id_asiento'  => (int) $row['id_asiento'],
                'numero'      => (string) $row['asiento_numero'],
                'claseNombre' => (string) $row['clase_asiento'],
            ],
            'pago' => $idPago ? [
                'id_pago'           => $idPago,
                'monto_total'       => (float) $row['pago_monto_total'],
                'fecha_pago'        => $row['fecha_pago'] ? date('c', strtotime((string) $row['fecha_pago'])) : null,
                'estado'            => (string) $row['pago_estado'],
                'referencia'        => (string) $row['pago_referencia'],
                'metodoNombre'      => (string) ($row['metodo_nombre'] ?? 'Pago'),
                'datosEnmascarados' => (string) ($row['datos_enmascarados'] ?? '—'),
            ] : null,
            'equipajes'         => $eqList,
            'pesoEquipajeTotal' => $pesoTotal,
            'cancelacion'       => $cancByRes[$idRes] ?? null,
            'serviciosExtra'    => $idPago ? ($servByPago[$idPago] ?? []) : [],
        ];
    }

    // Incluir órdenes del flujo de compra online (carrito + PayPal / tarjeta)
    try {
        $ordRows = $pdo->query("
            SELECT o.*,
                   u.username AS usuario_username, u.email AS usuario_email,
                   po.id AS pago_orden_id, po.metodo_pago, po.referencia_pago, po.estado AS pago_orden_estado, po.created_at AS pago_orden_fecha,
                   ff.numero_factura, ff.razon_social, ff.documento_fiscal,
                   di.id AS doc_id, di.tipo_documento AS doc_tipo, di.numero_documento AS doc_numero, di.nombre_archivo AS doc_nombre
            FROM ordenes_reserva o
            LEFT JOIN " . safeTable($T, 'usuarios') . " u ON u.id_usuario = o.usuario_id
            LEFT JOIN pagos_ordenes po ON po.codigo_orden = o.codigo_orden
            LEFT JOIN facturas_fiscales ff ON ff.codigo_orden = o.codigo_orden
            LEFT JOIN documentos_identidad di ON di.id = (
                SELECT d2.id FROM documentos_identidad d2
                WHERE d2.codigo_orden = o.codigo_orden OR (o.usuario_id IS NOT NULL AND d2.usuario_id = o.usuario_id)
                ORDER BY (d2.codigo_orden = o.codigo_orden) DESC, d2.id DESC
                LIMIT 1
            )
            ORDER BY o.created_at DESC
        ")->fetchAll(PDO::FETCH_ASSOC);

        foreach ($ordRows as $ord) {
            $estPago = strtolower((string) ($ord['estado_pago'] ?? 'pendiente'));
            $estadoNorm = $estPago === 'pagado' ? 'confirmada' : ($estPago === 'cancelado' ? 'cancelada' : 'pendiente_pago');
            $ordId = (int) $ord['id'];
            $codigo = (string) $ord['codigo_orden'];
            $asientosRaw = json_decode((string) ($ord['asientos_json'] ?? '[]'), true);
            $asientosLabels = [];
            $claseOrden = 'Estándar';
            if (is_array($asientosRaw)) {
                foreach ($asientosRaw as $aItem) {
                    if (is_array($aItem)) {
                        $asientosLabels[] = (string) ($aItem['label'] ?? $aItem['numero'] ?? $aItem['code'] ?? '');
                        if (stripos((string) ($aItem['tipo'] ?? $aItem['clase'] ?? ''), 'vip') !== false) {
                            $claseOrden = 'Ejecutivo / VIP';
                        }
                    } else {
                        $asientosLabels[] = (string) $aItem;
                    }
                }
            }
            $asientosStr = implode(', ', array_filter($asientosLabels)) ?: '—';

            $result[] = [
                'source'         => 'orden',
                'id_orden'       => $ordId,
                'id_reserva'     => -$ordId,
                'codigo'         => $codigo,
                'fecha_creacion' => date('c', strtotime((string) ($ord['created_at'] ?? 'now')) ?: time()),
                'estado'         => $estadoNorm,
                'precio_cobrado' => (float) ($ord['total'] ?? 0),
                'id_usuario'     => $ord['usuario_id'] !== null ? (int) $ord['usuario_id'] : null,
                'id_pasajero'    => 0,
                'id_viaje'       => 0,
                'id_asiento'     => 0,
                'id_pago'        => $ord['pago_orden_id'] ? -(int) $ord['pago_orden_id'] : null,
                'boleto_url'     => '../boleto.php?codigo=' . urlencode($codigo),
                'factura'        => !empty($ord['numero_factura']) ? [
                    'numero_factura'   => (string) $ord['numero_factura'],
                    'razon_social'     => (string) ($ord['razon_social'] ?? ''),
                    'documento_fiscal' => (string) ($ord['documento_fiscal'] ?? ''),
                ] : null,
                'documento_identidad' => !empty($ord['doc_id']) ? [
                    'id'               => (int) $ord['doc_id'],
                    'tipo_documento'   => (string) ($ord['doc_tipo'] ?? ''),
                    'numero_documento' => (string) ($ord['doc_numero'] ?? ''),
                    'nombre_archivo'   => (string) ($ord['doc_nombre'] ?? ''),
                    'view_url'         => '../api/ver_documento.php?id=' . (int) $ord['doc_id'],
                ] : null,
                'usuario'        => !empty($ord['usuario_username']) ? [
                    'id_usuario' => (int) $ord['usuario_id'],
                    'username'   => (string) $ord['usuario_username'],
                    'email'      => (string) ($ord['usuario_email'] ?? ''),
                ] : null,
                'pasajero' => [
                    'id_pasajero'         => 0,
                    'nombre'              => (string) ($ord['nombre_pasajero'] ?? 'Pasajero'),
                    'apellido'            => '',
                    'numero_documento'    => (string) ($ord['doc_numero'] ?? $ord['telefono'] ?? '—'),
                    'foto_documento'      => !empty($ord['doc_id']) ? '../api/ver_documento.php?id=' . (int) $ord['doc_id'] : null,
                    'tipoDocumentoNombre' => (string) ($ord['doc_tipo'] ?? 'Identidad'),
                ],
                'viaje' => [
                    'id_viaje'          => 0,
                    'fecha_hora_salida' => date('c', strtotime((string) ($ord['fecha_viaje'] ?? $ord['created_at'] ?? 'now')) ?: time()),
                    'ruta' => [
                        'id_ruta'           => (int) ($ord['id_ruta'] ?? 0),
                        'origen'            => (string) ($ord['origen'] ?? 'Origen'),
                        'destino'           => (string) ($ord['destino'] ?? 'Destino'),
                        'duracion_estimada' => (string) ($ord['hora_salida'] ?? ''),
                    ],
                    'autobus' => [
                        'id_autobus' => 0,
                        'placa'      => 'Online',
                    ],
                    'modelo' => [
                        'id_modelo_autobus' => 0,
                        'marca'             => 'Rutas Express',
                        'modelo'            => 'Web Checkout',
                        'capacidad'         => 40,
                    ],
                ],
                'asiento' => [
                    'id_asiento'  => 0,
                    'numero'      => $asientosStr,
                    'claseNombre' => $claseOrden,
                ],
                'pago' => $ord['pago_orden_id'] ? [
                    'id_pago'           => -(int) $ord['pago_orden_id'],
                    'monto_total'       => (float) ($ord['total'] ?? 0),
                    'fecha_pago'        => !empty($ord['pago_orden_fecha']) ? date('c', strtotime((string) $ord['pago_orden_fecha'])) : null,
                    'estado'            => (string) ($ord['pago_orden_estado'] ?? 'pagado'),
                    'referencia'        => (string) ($ord['referencia_pago'] ?? $codigo),
                    'metodoNombre'      => strtoupper((string) ($ord['metodo_pago'] ?? 'PayPal')),
                    'datosEnmascarados' => (string) ($ord['email'] ?? '—'),
                ] : null,
                'equipajes'         => [],
                'pesoEquipajeTotal' => 0.0,
                'cancelacion'       => null,
                'serviciosExtra'    => [],
            ];
        }
    } catch (Throwable $e) {
        // Si las tablas de ordenes_reserva no existen aún, se omiten sin romper el módulo ER.
    }

    usort($result, static fn($a, $b) => strtotime((string) $b['fecha_creacion']) <=> strtotime((string) $a['fecha_creacion']));

    return $result;
}

// ----------------------------------------------------------------------------
// Router principal por ?resource=
// ----------------------------------------------------------------------------

$resource = trim((string) ($_GET['resource'] ?? 'health'));
$method   = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

try {
    $tableInfo = buildTableResolver($pdo, $ADMIN_API_CONFIG['tables']);
    $T = $tableInfo['map'];
    $schemaReady = count($tableInfo['missing']) === 0;

    if ($resource === 'health') {
        $dbName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
        jsonResponse([
            'ok'             => true,
            'connected'      => true,
            'database'       => $dbName,
            'schema_ready'   => $schemaReady,
            'tables_found'   => $tableInfo['existing_count'],
            'missing_tables' => $tableInfo['missing'],
            'auth_required'  => (bool) $ADMIN_API_CONFIG['require_admin_session'],
        ]);
    }

    if (!$schemaReady) {
        jsonResponse([
            'ok'             => false,
            'connected'      => true,
            'schema_ready'   => false,
            'missing_tables' => $tableInfo['missing'],
            'error'          => 'Faltan tablas del esquema ER en rutas_express_bdd.',
        ], 503);
    }

    switch ($resource) {
        // --------------------------------------------------------------------
        // DASHBOARD
        // --------------------------------------------------------------------
        case 'dashboard': {
            $range = (string) ($_GET['range'] ?? '7d');
            $daysMap = ['hoy' => 1, '7d' => 7, '30d' => 30, '90d' => 90];
            $days = $daysMap[$range] ?? 7;

            $allReservas = fetchEnrichedReservas($pdo, $T);

            // Complementar con ordenes_reserva / reservas_asientos / pagos_ordenes (compras reales web & taquilla)
            $ordenRows = [];
            try {
                $ordenSql = "
                    SELECT
                        o.id,
                        o.codigo_orden,
                        o.ruta_id,
                        o.usuario_id,
                        o.cantidad_asientos,
                        o.peso_kg,
                        o.precio_total,
                        o.estado,
                        o.estado_pago,
                        o.fecha_viaje,
                        o.creado_en,
                        r.origen,
                        r.destino,
                        r.duracion_estimada,
                        u.username AS usuario_username,
                        u.nombre_completo AS usuario_nombre,
                        u.email AS usuario_email,
                        p.metodo AS pago_metodo,
                        p.referencia AS pago_referencia,
                        (
                            SELECT GROUP_CONCAT(CONCAT(ra.numero_asiento, ' (', ra.clase, ')') ORDER BY ra.numero_asiento SEPARATOR ', ')
                            FROM reservas_asientos ra
                            WHERE ra.codigo_orden = o.codigo_orden AND ra.estado <> 'cancelada'
                        ) AS asientos_texto
                    FROM ordenes_reserva o
                    LEFT JOIN rutas r ON r.id_ruta = o.ruta_id
                    LEFT JOIN usuarios u ON u.id_usuario = o.usuario_id
                    LEFT JOIN pagos_ordenes p ON p.codigo_orden = o.codigo_orden AND p.estado = 'completado'
                    ORDER BY o.creado_en DESC
                ";
                $ordenRows = $pdo->query($ordenSql)->fetchAll(PDO::FETCH_ASSOC);
            } catch (Throwable $e) {
                $ordenRows = [];
            }

            foreach ($ordenRows as $ord) {
                $estadoMapeado = 'pendiente_pago';
                if (($ord['estado'] ?? '') === 'cancelada' || ($ord['estado_pago'] ?? '') === 'cancelada') {
                    $estadoMapeado = 'cancelada';
                } elseif (($ord['estado_pago'] ?? '') === 'expirada') {
                    $estadoMapeado = 'expirada';
                } elseif (($ord['estado_pago'] ?? '') === 'pagada') {
                    $estadoMapeado = 'confirmada';
                }

                $nombreDisplay = trim((string) ($ord['usuario_nombre'] ?: $ord['usuario_username'] ?: 'Cliente Taquilla'));
                $allReservas[] = [
                    'id_reserva'     => (int) $ord['id'],
                    'codigo'         => (string) $ord['codigo_orden'],
                    'fecha_creacion' => date('c', strtotime((string) ($ord['creado_en'] ?? 'now')) ?: time()),
                    'estado'         => $estadoMapeado,
                    'precio_cobrado' => (float) ($ord['precio_total'] ?? 0),
                    'pesoEquipajeTotal' => (float) ($ord['peso_kg'] ?? 0),
                    'equipajes'      => [['peso_kg' => (float) ($ord['peso_kg'] ?? 0), 'precio_cobrado' => 0.0]],
                    'serviciosExtra' => [],
                    'cancelacion'    => null,
                    'usuario'        => [
                        'id_usuario' => (int) ($ord['usuario_id'] ?? 0),
                        'username'   => $nombreDisplay,
                        'email'      => (string) ($ord['usuario_email'] ?? 'taquilla@rutasexpress.com'),
                    ],
                    'pasajero'       => [
                        'nombre'              => $nombreDisplay,
                        'apellido'            => '',
                        'tipoDocumentoNombre' => 'Orden',
                        'numero_documento'    => (string) $ord['codigo_orden'],
                    ],
                    'viaje'          => [
                        'fecha_hora_salida' => (string) ($ord['fecha_viaje'] ?: $ord['creado_en']),
                        'ruta' => [
                            'id_ruta' => (int) ($ord['ruta_id'] ?? 0),
                            'origen'  => (string) ($ord['origen'] ?: 'Origen'),
                            'destino' => (string) ($ord['destino'] ?: 'Destino'),
                        ],
                        'autobus' => ['placa' => 'Unidad Express'],
                        'modelo'  => ['marca' => 'Marcopolo', 'modelo' => 'G8'],
                    ],
                    'asiento'        => [
                        'numero'      => (string) ($ord['asientos_texto'] ?: ($ord['cantidad_asientos'] . ' as.')),
                        'claseNombre' => str_contains((string) ($ord['asientos_texto'] ?? ''), 'VIP') ? 'VIP' : 'General',
                    ],
                    'pago'           => [
                        'metodoNombre' => $ord['pago_metodo'] ? ucfirst((string) $ord['pago_metodo']) : 'Por pagar',
                        'referencia'   => (string) ($ord['pago_referencia'] ?: 'Pendiente'),
                    ],
                ];
            }

            usort($allReservas, static fn($a, $b) => strtotime((string) $b['fecha_creacion']) <=> strtotime((string) $a['fecha_creacion']));

            $cutoff = $days === 1 ? strtotime('today') : strtotime("-{$days} days");
            $filtered = array_values(array_filter($allReservas, static fn($r) => strtotime($r['fecha_creacion']) >= $cutoff));
            $dataset  = count($filtered) > 0 ? $filtered : $allReservas;

            // Serie temporal real desde RESERVAS
            $buckets = [];
            foreach ($dataset as $r) {
                $ts = strtotime($r['fecha_creacion']);
                $label = $days === 1 ? date('H\h', $ts) : date('d M', $ts);
                if (!isset($buckets[$label])) {
                    $buckets[$label] = ['reservas' => 0, 'ingresos' => 0.0, 'ts' => $ts];
                }
                $buckets[$label]['reservas'] += 1;
                if ($r['estado'] !== 'cancelada') {
                    $buckets[$label]['ingresos'] += (float) $r['precio_cobrado'];
                }
            }
            uasort($buckets, static fn($a, $b) => $a['ts'] <=> $b['ts']);

            $labels   = array_keys($buckets);
            $resSer   = array_map(static fn($b) => $b['reservas'], array_values($buckets));
            $ingSer   = array_map(static fn($b) => round($b['ingresos'], 2), array_values($buckets));

            if (count($labels) === 0) {
                $labels = ['Sin datos'];
                $resSer = [0];
                $ingSer = [0];
            }

            $countsEstado = ['confirmada' => 0, 'pendiente' => 0, 'cancelada' => 0, 'expirada' => 0];
            $rutaCounter  = [];
            $ejecutivos   = 0;

            foreach ($dataset as $r) {
                $est = (string) ($r['estado'] ?? '');
                if ($est === 'confirmada' || $est === 'abordada') {
                    $countsEstado['confirmada']++;
                } elseif ($est === 'pendiente_pago' || $est === 'pendiente') {
                    $countsEstado['pendiente']++;
                } elseif ($est === 'expirada') {
                    $countsEstado['expirada']++;
                } elseif ($est === 'cancelada') {
                    $countsEstado['cancelada']++;
                }

                $orig = explode(' ', $r['viaje']['ruta']['origen'] ?? 'Ruta')[0];
                $dest = explode(' ', $r['viaje']['ruta']['destino'] ?? 'Destino')[0];
                $key  = "{$orig} → {$dest}";
                $rutaCounter[$key] = ($rutaCounter[$key] ?? 0) + 1;

                if (mb_stripos((string) ($r['asiento']['claseNombre'] ?? ''), 'ejecutivo') !== false
                    || mb_stripos((string) ($r['asiento']['claseNombre'] ?? ''), 'vip') !== false) {
                    $ejecutivos++;
                }
            }

            $distribucionEstados = [
                ['key' => 'confirmada', 'label' => 'Confirmadas',    'count' => $countsEstado['confirmada'], 'color' => '#1D7EBD'],
                ['key' => 'pendiente',  'label' => 'Pendiente pago', 'count' => $countsEstado['pendiente'],  'color' => '#F17532'],
                ['key' => 'expirada',   'label' => 'Expiradas',      'count' => $countsEstado['expirada'],   'color' => '#1EC3D8'],
                ['key' => 'cancelada',  'label' => 'Canceladas',     'count' => $countsEstado['cancelada'],  'color' => '#22252A'],
            ];

            $palette = ['#1D7EBD', '#1EC3D8', '#F17532', '#22252A'];
            $distribucionRutas = [];
            $i = 0;
            foreach ($rutaCounter as $lbl => $cnt) {
                $distribucionRutas[] = [
                    'key'   => 'ruta_' . $i,
                    'label' => $lbl,
                    'count' => $cnt,
                    'color' => $palette[$i % count($palette)],
                ];
                $i++;
            }

            // Próximas salidas
            $viajesSql = "
                SELECT v.id_viaje, v.fecha_hora_salida, v.id_ruta, v.id_autobus,
                       ru.origen, ru.destino, ru.duracion_estimada, ru.descripcion_ruta,
                       a.placa, a.id_modelo_autobus, a.id_propietario_bus,
                       m.marca, m.modelo AS modelo_nombre, m.capacidad,
                       pb.propietario_bus
                FROM " . safeTable($T, 'viajes') . " v
                INNER JOIN " . safeTable($T, 'rutas') . " ru ON ru.id_ruta = v.id_ruta
                INNER JOIN " . safeTable($T, 'autobuses') . " a ON a.id_autobus = v.id_autobus
                INNER JOIN " . safeTable($T, 'modelos_autobuses') . " m ON m.id_modelo_autobus = a.id_modelo_autobus
                INNER JOIN " . safeTable($T, 'propietarios_buses') . " pb ON pb.id_propietario_bus = a.id_propietario_bus
                WHERE v.fecha_hora_salida >= DATE_SUB(NOW(), INTERVAL 2 HOUR)
                ORDER BY v.fecha_hora_salida ASC
                LIMIT 4
            ";
            $viajesRaw = $pdo->query($viajesSql)->fetchAll(PDO::FETCH_ASSOC);
            $reservasActivas = array_filter($allReservas, static fn($r) => $r['estado'] !== 'cancelada');
            $viajesProximos = array_map(static fn($v) => computeViajeStats($v, $reservasActivas), $viajesRaw);

            $capTotal  = array_sum(array_column($viajesProximos, 'capacidad')) ?: 1;
            $ocupTotal = array_sum(array_column($viajesProximos, 'asientosOcupados'));

            // Equipajes, servicios y cancelaciones reales
            $pesoTotal = 0.0;
            $ingEquip  = 0.0;
            foreach ($dataset as $r) {
                foreach ($r['equipajes'] as $eq) {
                    $pesoTotal += $eq['peso_kg'];
                    $ingEquip  += $eq['precio_cobrado'];
                }
            }

            $servCount = (int) $pdo->query("SELECT COUNT(*) FROM " . safeTable($T, 'reserva_servicios') . " WHERE estado = 'activo'")->fetchColumn();
            $cancStats = $pdo->query("SELECT COUNT(*) AS cnt, COALESCE(SUM(monto_reembolsado), 0) AS remb FROM " . safeTable($T, 'cancelaciones'))->fetch(PDO::FETCH_ASSOC);

            $rutasActivas = (int) $pdo->query("SELECT COUNT(*) FROM " . safeTable($T, 'rutas') . " WHERE COALESCE(activo, 1) = 1")->fetchColumn();
            $usuariosRegistrados = (int) $pdo->query("SELECT COUNT(*) FROM " . safeTable($T, 'usuarios'))->fetchColumn();
            $boletosEmitidos = (int) $pdo->query("SELECT COUNT(*) FROM reservas_asientos WHERE estado = 'confirmada'")->fetchColumn() + count($allReservas) - count($ordenRows);
            $ingresosPagados = (float) $pdo->query("SELECT COALESCE(SUM(monto_total), 0) FROM pagos_ordenes WHERE estado = 'completado'")->fetchColumn();
            if ($ingresosPagados <= 0) {
                $ingresosPagados = (float) $pdo->query("SELECT COALESCE(SUM(precio_total), 0) FROM ordenes_reserva WHERE estado_pago = 'pagada'")->fetchColumn();
            }

            jsonResponse([
                'ok' => true,
                'rangeKey' => $range,
                'kpis' => [
                    'ingresosTotales'     => $ingresosPagados,
                    'reservasPagadas'     => $countsEstado['confirmada'],
                    'reservasPorPagar'    => $countsEstado['pendiente'],
                    'boletosEmitidos'     => max(0, $boletosEmitidos),
                    'rutasActivas'        => $rutasActivas,
                    'usuariosRegistrados' => $usuariosRegistrados,
                ],
                'series' => [
                    'labels'        => $labels,
                    'reservas'      => $resSer,
                    'ingresos'      => $ingSer,
                    'deltaLabel'    => 'Datos en vivo MySQL',
                    'deltaPositive' => true,
                ],
                'totalIngresosSerie'   => array_sum($ingSer),
                'totalReservasSerie'   => array_sum($resSer),
                'distribucionEstados'  => $distribucionEstados,
                'distribucionRutas'    => $distribucionRutas,
                'totalReservasDetalle' => count($dataset),
                'viajesProximos'       => $viajesProximos,
                'ultimasReservas'      => $allReservas,
                'ocupacion' => [
                    'porcentaje'         => (int) round(($ocupTotal / $capTotal) * 100),
                    'meta'               => (int) $ADMIN_API_CONFIG['default_occupancy_goal'],
                    'asientosVendidos'   => $ocupTotal,
                    'capacidadTotal'     => $capTotal,
                    'ejecutivosVendidos' => $ejecutivos,
                ],
                'resumenOperativo' => [
                    'pesoEquipajeKg'       => $pesoTotal,
                    'ingresosEquipaje'     => $ingEquip,
                    'serviciosAdicionales' => $servCount,
                    'cancelaciones'        => (int) ($cancStats['cnt'] ?? 0),
                    'reembolsado'          => (float) ($cancStats['remb'] ?? 0),
                ],
            ]);
        }

        // --------------------------------------------------------------------
        // RUTAS Y VIAJES
        // --------------------------------------------------------------------
        case 'rutas_viajes': {
            $rutas = $pdo->query("
                SELECT id_ruta, origen, destino, duracion_estimada, descripcion_ruta,
                       precio_base, precio_vip, es_internacional, imagen_url, hora_salida, hora_llegada,
                       COALESCE(activo, 1) AS activo
                FROM " . safeTable($T, 'rutas') . "
                ORDER BY id_ruta DESC
            ")->fetchAll(PDO::FETCH_ASSOC);
            $viajesRaw = $pdo->query("
                SELECT v.id_viaje, v.fecha_hora_salida, v.id_ruta, v.id_autobus,
                       ru.origen, ru.destino, ru.duracion_estimada, ru.descripcion_ruta,
                       a.placa, a.id_modelo_autobus, a.id_propietario_bus,
                       m.marca, m.modelo AS modelo_nombre, m.capacidad,
                       pb.propietario_bus
                FROM " . safeTable($T, 'viajes') . " v
                INNER JOIN " . safeTable($T, 'rutas') . " ru ON ru.id_ruta = v.id_ruta
                INNER JOIN " . safeTable($T, 'autobuses') . " a ON a.id_autobus = v.id_autobus
                INNER JOIN " . safeTable($T, 'modelos_autobuses') . " m ON m.id_modelo_autobus = a.id_modelo_autobus
                INNER JOIN " . safeTable($T, 'propietarios_buses') . " pb ON pb.id_propietario_bus = a.id_propietario_bus
                ORDER BY v.fecha_hora_salida DESC
            ")->fetchAll(PDO::FETCH_ASSOC);

            $resActivas = $pdo->query("SELECT id_viaje FROM " . safeTable($T, 'reservas') . " WHERE estado <> 'cancelada'")->fetchAll(PDO::FETCH_ASSOC);
            $viajes = array_map(static fn($v) => computeViajeStats($v, $resActivas), $viajesRaw);

            $busesRaw = $pdo->query("
                SELECT a.id_autobus, a.placa, a.id_modelo_autobus, a.id_propietario_bus,
                       m.marca, m.modelo AS modelo_nombre, m.capacidad,
                       pb.propietario_bus
                FROM " . safeTable($T, 'autobuses') . " a
                INNER JOIN " . safeTable($T, 'modelos_autobuses') . " m ON m.id_modelo_autobus = a.id_modelo_autobus
                INNER JOIN " . safeTable($T, 'propietarios_buses') . " pb ON pb.id_propietario_bus = a.id_propietario_bus
            ")->fetchAll(PDO::FETCH_ASSOC);

            $autobuses = array_map(static fn($b) => [
                'id_autobus'         => (int) $b['id_autobus'],
                'placa'              => (string) $b['placa'],
                'id_modelo_autobus'  => (int) $b['id_modelo_autobus'],
                'id_propietario_bus' => (int) $b['id_propietario_bus'],
                'modelo' => [
                    'id_modelo_autobus' => (int) $b['id_modelo_autobus'],
                    'marca'             => (string) $b['marca'],
                    'modelo'            => (string) $b['modelo_nombre'],
                    'capacidad'         => (int) $b['capacidad'],
                ],
                'propietario' => [
                    'id_propietario_bus' => (int) $b['id_propietario_bus'],
                    'propietario_bus'    => (string) $b['propietario_bus'],
                ],
            ], $busesRaw);

            jsonResponse([
                'ok'        => true,
                'rutas'     => $rutas,
                'viajes'    => $viajes,
                'autobuses' => $autobuses,
            ]);
        }

        case 'ruta': {
            $body = getJsonBody();
            $tblRutas = safeTable($T, 'rutas');
            if ($method === 'POST') {
                $origen = trim((string) ($body['origen'] ?? ''));
                $destino = trim((string) ($body['destino'] ?? ''));
                $duracion = trim((string) ($body['duracion_estimada'] ?? ''));
                $desc = trim((string) ($body['descripcion_ruta'] ?? ''));
                $precioBase = (float) ($body['precio_base'] ?? 0);
                $precioVip = isset($body['precio_vip']) && $body['precio_vip'] !== '' ? (float) $body['precio_vip'] : ($precioBase + 15.0);
                $esIntl = !empty($body['es_internacional']) ? 1 : 0;
                $horaSalida = trim((string) ($body['hora_salida'] ?? '')) ?: null;
                $horaLlegada = trim((string) ($body['hora_llegada'] ?? '')) ?: null;
                $activo = isset($body['activo']) ? ((int) $body['activo'] ? 1 : 0) : 1;

                if ($origen === '' || $destino === '') {
                    jsonResponse(['ok' => false, 'error' => 'Origen y destino son obligatorios'], 400);
                }

                $stmt = $pdo->prepare("
                    INSERT INTO {$tblRutas}
                        (origen, destino, duracion_estimada, descripcion_ruta, precio_base, precio_vip, es_internacional, hora_salida, hora_llegada, activo)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$origen, $destino, $duracion, $desc, $precioBase, $precioVip, $esIntl, $horaSalida, $horaLlegada, $activo]);
                jsonResponse(['ok' => true, 'id_ruta' => (int) $pdo->lastInsertId()], 201);
            }
            if ($method === 'PUT' || $method === 'PATCH') {
                $idRuta = (int) ($body['id_ruta'] ?? 0);
                if ($idRuta <= 0) {
                    jsonResponse(['ok' => false, 'error' => 'id_ruta inválido'], 400);
                }
                $origen = trim((string) ($body['origen'] ?? ''));
                $destino = trim((string) ($body['destino'] ?? ''));
                $duracion = trim((string) ($body['duracion_estimada'] ?? ''));
                $desc = trim((string) ($body['descripcion_ruta'] ?? ''));
                $precioBase = (float) ($body['precio_base'] ?? 0);
                $precioVip = isset($body['precio_vip']) && $body['precio_vip'] !== '' ? (float) $body['precio_vip'] : ($precioBase + 15.0);
                $esIntl = !empty($body['es_internacional']) ? 1 : 0;
                $horaSalida = trim((string) ($body['hora_salida'] ?? '')) ?: null;
                $horaLlegada = trim((string) ($body['hora_llegada'] ?? '')) ?: null;
                $activo = isset($body['activo']) ? ((int) $body['activo'] ? 1 : 0) : 1;

                $stmt = $pdo->prepare("
                    UPDATE {$tblRutas}
                    SET origen = ?, destino = ?, duracion_estimada = ?, descripcion_ruta = ?,
                        precio_base = ?, precio_vip = ?, es_internacional = ?,
                        hora_salida = ?, hora_llegada = ?, activo = ?
                    WHERE id_ruta = ?
                ");
                $stmt->execute([$origen, $destino, $duracion, $desc, $precioBase, $precioVip, $esIntl, $horaSalida, $horaLlegada, $activo, $idRuta]);
                jsonResponse(['ok' => true, 'id_ruta' => $idRuta]);
            }
            if ($method === 'DELETE') {
                $idRuta = (int) ($_GET['id'] ?? $body['id_ruta'] ?? 0);
                if ($idRuta <= 0) {
                    jsonResponse(['ok' => false, 'error' => 'id_ruta inválido'], 400);
                }
                try {
                    $stmt = $pdo->prepare("DELETE FROM {$tblRutas} WHERE id_ruta = ?");
                    $stmt->execute([$idRuta]);
                    jsonResponse(['ok' => true, 'deleted' => true]);
                } catch (PDOException $ex) {
                    // Si tiene viajes/reservas asociadas, desactivar lógicamente
                    $stmt = $pdo->prepare("UPDATE {$tblRutas} SET activo = 0 WHERE id_ruta = ?");
                    $stmt->execute([$idRuta]);
                    jsonResponse(['ok' => true, 'deleted' => false, 'deactivated' => true, 'message' => 'La ruta tiene viajes asociados y fue desactivada.']);
                }
            }
            jsonResponse(['ok' => false, 'error' => 'Método no permitido'], 405);
        }

        case 'ruta_foto': {
            if ($method !== 'POST') {
                jsonResponse(['ok' => false, 'error' => 'Método no permitido'], 405);
            }
            $idRuta = (int) ($_POST['id_ruta'] ?? 0);
            if ($idRuta <= 0) {
                jsonResponse(['ok' => false, 'error' => 'id_ruta inválido'], 400);
            }
            if (!isset($_FILES['foto']) || !is_array($_FILES['foto'])) {
                jsonResponse(['ok' => false, 'error' => 'No se recibió ningún archivo'], 400);
            }
            $file = $_FILES['foto'];
            if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                jsonResponse(['ok' => false, 'error' => 'Error al subir la imagen (código ' . (int) $file['error'] . ')'], 400);
            }
            $maxBytes = 5 * 1024 * 1024;
            if ((int) ($file['size'] ?? 0) <= 0 || (int) $file['size'] > $maxBytes) {
                jsonResponse(['ok' => false, 'error' => 'La imagen debe pesar máximo 5 MB'], 400);
            }
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = (string) $finfo->file($file['tmp_name']);
            $extMap = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ];
            if (!isset($extMap[$mime])) {
                jsonResponse(['ok' => false, 'error' => 'Formato inválido. Usa JPG, PNG o WebP.'], 400);
            }

            $tblRutas = safeTable($T, 'rutas');
            $curStmt = $pdo->prepare("SELECT imagen_url FROM {$tblRutas} WHERE id_ruta = ? LIMIT 1");
            $curStmt->execute([$idRuta]);
            $currentImg = $curStmt->fetchColumn();
            if ($currentImg === false) {
                jsonResponse(['ok' => false, 'error' => 'Ruta no encontrada'], 404);
            }

            $rootDir = dirname(__DIR__, 2);
            $uploadDir = $rootDir . '/uploads/rutas';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0775, true);
            }
            if (!is_dir($uploadDir) || !is_writable($uploadDir)) {
                error_log('admin/api/api.php: directorio de rutas no escribible: ' . $uploadDir);
                jsonResponse(['ok' => false, 'error' => 'El servidor no tiene permisos para guardar imágenes en este momento'], 500);
            }
            $fileName = 'ruta_' . $idRuta . '_' . bin2hex(random_bytes(6)) . '.' . $extMap[$mime];
            $destPath = $uploadDir . '/' . $fileName;
            if (!@move_uploaded_file($file['tmp_name'], $destPath)) {
                error_log('admin/api/api.php: fallo move_uploaded_file hacia ' . $destPath);
                jsonResponse(['ok' => false, 'error' => 'No se pudo guardar la imagen en el servidor'], 500);
            }
            @chmod($destPath, 0644);

            $relativeUrl = 'uploads/rutas/' . $fileName;
            $updStmt = $pdo->prepare("UPDATE {$tblRutas} SET imagen_url = ? WHERE id_ruta = ?");
            $updStmt->execute([$relativeUrl, $idRuta]);

            // Limpiar imagen anterior si estaba en uploads/rutas/
            if (is_string($currentImg) && str_starts_with($currentImg, 'uploads/rutas/')) {
                $oldPath = $rootDir . '/' . $currentImg;
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }

            jsonResponse(['ok' => true, 'id_ruta' => $idRuta, 'imagen_url' => $relativeUrl]);
        }

        case 'viaje': {
            if ($method !== 'POST') jsonResponse(['ok' => false, 'error' => 'Método no permitido'], 405);
            $body = getJsonBody();
            $fechaSql = date('Y-m-d H:i:s', strtotime((string) ($body['fecha_hora_salida'] ?? 'now')));
            $stmt = $pdo->prepare("INSERT INTO " . safeTable($T, 'viajes') . " (fecha_hora_salida, id_ruta, id_autobus) VALUES (?, ?, ?)");
            $stmt->execute([
                $fechaSql,
                (int) ($body['id_ruta'] ?? 0),
                (int) ($body['id_autobus'] ?? 0),
            ]);
            jsonResponse(['ok' => true, 'id_viaje' => (int) $pdo->lastInsertId()], 201);
        }

        // --------------------------------------------------------------------
        // MAPA DE ASIENTOS DE UN VIAJE (Diseño Detalle de Ruta)
        // --------------------------------------------------------------------
        case 'mapa_asientos': {
            $idViaje = (int) ($_GET['id_viaje'] ?? 0);
            if ($idViaje <= 0) jsonResponse(['ok' => false, 'error' => 'id_viaje inválido'], 400);

            $stmtV = $pdo->prepare("
                SELECT v.id_viaje, v.fecha_hora_salida, v.id_ruta, v.id_autobus,
                       ru.origen, ru.destino, ru.duracion_estimada, ru.descripcion_ruta,
                       a.placa, a.id_modelo_autobus, a.id_propietario_bus,
                       m.marca, m.modelo AS modelo_nombre, m.capacidad,
                       pb.propietario_bus
                FROM " . safeTable($T, 'viajes') . " v
                INNER JOIN " . safeTable($T, 'rutas') . " ru ON ru.id_ruta = v.id_ruta
                INNER JOIN " . safeTable($T, 'autobuses') . " a ON a.id_autobus = v.id_autobus
                INNER JOIN " . safeTable($T, 'modelos_autobuses') . " m ON m.id_modelo_autobus = a.id_modelo_autobus
                INNER JOIN " . safeTable($T, 'propietarios_buses') . " pb ON pb.id_propietario_bus = a.id_propietario_bus
                WHERE v.id_viaje = ?
            ");
            $stmtV->execute([$idViaje]);
            $viajeRow = $stmtV->fetch(PDO::FETCH_ASSOC);
            if (!$viajeRow) jsonResponse(['ok' => false, 'error' => 'Viaje no encontrado'], 404);

            $stmtA = $pdo->prepare("
                SELECT asi.id_asiento, asi.numero, asi.id_clase_asiento, ca.clase_asiento
                FROM " . safeTable($T, 'asientos') . " asi
                INNER JOIN " . safeTable($T, 'clases_asientos') . " ca ON ca.id_clase_asiento = asi.id_clase_asiento
                WHERE asi.id_modelo_autobus = ?
                ORDER BY asi.id_asiento ASC
            ");
            $stmtA->execute([(int) $viajeRow['id_modelo_autobus']]);
            $asientos = $stmtA->fetchAll(PDO::FETCH_ASSOC);

            $allRes = fetchEnrichedReservas($pdo, $T);
            $resByAsiento = [];
            $resActivas   = [];
            foreach ($allRes as $r) {
                if ($r['id_viaje'] === $idViaje && $r['estado'] !== 'cancelada') {
                    $resActivas[] = $r;
                    $resByAsiento[$r['id_asiento']] = $r;
                }
            }

            $asientosMapa = array_map(static function ($a) use ($resByAsiento) {
                $idA = (int) $a['id_asiento'];
                $res = $resByAsiento[$idA] ?? null;
                return [
                    'id_asiento'       => $idA,
                    'numero'           => (string) $a['numero'],
                    'id_clase_asiento' => (int) $a['id_clase_asiento'],
                    'claseNombre'      => (string) $a['clase_asiento'],
                    'ocupado'          => $res !== null,
                    'reserva'          => $res,
                ];
            }, $asientos);

            jsonResponse([
                'ok'       => true,
                'viaje'    => computeViajeStats($viajeRow, $resActivas),
                'asientos' => $asientosMapa,
            ]);
        }

        // --------------------------------------------------------------------
        // RESERVAS, SERVICIOS Y CANCELACIONES
        // --------------------------------------------------------------------
        case 'reservas': {
            if ($method === 'GET') {
                $reservas  = fetchEnrichedReservas($pdo, $T);
                $servicios = $pdo->query("SELECT id_servicio, nombre, descripcion, precio_base, estado FROM " . safeTable($T, 'servicio'))->fetchAll(PDO::FETCH_ASSOC);
                $cancSql   = "
                    SELECT c.id_cancelacion, c.fecha_cancelacion, c.fee_cobrado, c.monto_reembolsado, c.id_reserva,
                           p.nombre, p.apellido
                    FROM " . safeTable($T, 'cancelaciones') . " c
                    INNER JOIN " . safeTable($T, 'reservas') . " r ON r.id_reserva = c.id_reserva
                    INNER JOIN " . safeTable($T, 'pasajero') . " p ON p.id_pasajero = r.id_pasajero
                    ORDER BY c.fecha_cancelacion DESC
                ";
                $cancRows = $pdo->query($cancSql)->fetchAll(PDO::FETCH_ASSOC);
                $cancelaciones = array_map(static fn($c) => [
                    'id_cancelacion'    => (int) $c['id_cancelacion'],
                    'fecha_cancelacion' => date('c', strtotime((string) $c['fecha_cancelacion']) ?: time()),
                    'fee_cobrado'       => (float) $c['fee_cobrado'],
                    'monto_reembolsado' => (float) $c['monto_reembolsado'],
                    'id_reserva'        => (int) $c['id_reserva'],
                    'codigoReserva'     => 'RES-' . $c['id_reserva'],
                    'pasajeroNombre'    => trim($c['nombre'] . ' ' . $c['apellido']),
                ], $cancRows);

                jsonResponse([
                    'ok'            => true,
                    'reservas'      => $reservas,
                    'servicios'     => $servicios,
                    'cancelaciones' => $cancelaciones,
                ]);
            }

            if ($method === 'PATCH' || $method === 'PUT') {
                $body      = getJsonBody();
                $idReserva = (int) ($body['id_reserva'] ?? 0);
                $codigo    = trim((string) ($body['codigo'] ?? ''));
                $source    = trim((string) ($body['source'] ?? ''));
                $estado    = trim((string) ($body['estado'] ?? ''));
                if (($idReserva === 0 && $codigo === '') || $estado === '') {
                    jsonResponse(['ok' => false, 'error' => 'Datos incompletos'], 400);
                }

                // Si es una orden del flujo web (carrito / PayPal)
                if ($source === 'orden' || $idReserva < 0 || str_starts_with($codigo, 'ORD-')) {
                    $ordId = $idReserva < 0 ? abs($idReserva) : (int) ($body['id_orden'] ?? 0);
                    $pdo->beginTransaction();
                    try {
                        if ($codigo === '' && $ordId > 0) {
                            $qCod = $pdo->prepare("SELECT codigo_orden FROM ordenes_reserva WHERE id = ? LIMIT 1");
                            $qCod->execute([$ordId]);
                            $codigo = (string) ($qCod->fetchColumn() ?: '');
                        }
                        if ($codigo === '') {
                            throw new RuntimeException('Orden no encontrada');
                        }
                        $estadoOrden = $estado === 'cancelada' ? 'cancelado' : (($estado === 'confirmada' || $estado === 'abordada') ? 'pagado' : 'pendiente');
                        $updOrd = $pdo->prepare("UPDATE ordenes_reserva SET estado_pago = ? WHERE codigo_orden = ?");
                        $updOrd->execute([$estadoOrden, $codigo]);

                        if ($estado === 'cancelada') {
                            // Liberar asientos reservados en reservas_asientos
                            $updSeats = $pdo->prepare("UPDATE reservas_asientos SET estado = 'cancelado' WHERE codigo_orden = ?");
                            $updSeats->execute([$codigo]);
                        }
                        $pdo->commit();
                    } catch (Throwable $ex) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        jsonResponse(['ok' => false, 'error' => $ex->getMessage()], 400);
                    }
                    jsonResponse(['ok' => true, 'id_reserva' => $idReserva, 'codigo' => $codigo, 'estado' => $estado]);
                }

                $pdo->beginTransaction();
                try {
                    if ($estado === 'cancelada') {
                        $chk = $pdo->prepare("SELECT COUNT(*) FROM " . safeTable($T, 'cancelaciones') . " WHERE id_reserva = ?");
                        $chk->execute([$idReserva]);
                        if ((int) $chk->fetchColumn() === 0) {
                            $pr = $pdo->prepare("SELECT precio_cobrado FROM " . safeTable($T, 'reservas') . " WHERE id_reserva = ?");
                            $pr->execute([$idReserva]);
                            $monto = (float) $pr->fetchColumn();
                            $fee   = round($monto * (float) $ADMIN_API_CONFIG['default_cancel_fee_pct'], 2);
                            $remb  = round($monto - $fee, 2);
                            $ins   = $pdo->prepare("INSERT INTO " . safeTable($T, 'cancelaciones') . " (fecha_cancelacion, fee_cobrado, monto_reembolsado, id_reserva) VALUES (NOW(), ?, ?, ?)");
                            $ins->execute([$fee, $remb, $idReserva]);
                        }
                        $stmt = $pdo->prepare("UPDATE " . safeTable($T, 'reservas') . " SET estado = 'cancelada' WHERE id_reserva = ?");
                        $stmt->execute([$idReserva]);
                    } else {
                        $mapped = $estado === 'pendiente' ? 'pendiente_pago' : $estado;
                        $stmt = $pdo->prepare("UPDATE " . safeTable($T, 'reservas') . " SET estado = ? WHERE id_reserva = ?");
                        $stmt->execute([$mapped, $idReserva]);
                        $estado = $mapped;
                    }
                    $pdo->commit();
                } catch (PDOException $ex) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    jsonResponse(['ok' => false, 'error' => $ex->getMessage()], 400);
                }
                jsonResponse(['ok' => true, 'id_reserva' => $idReserva, 'estado' => $estado]);
            }

            jsonResponse(['ok' => false, 'error' => 'Método no soportado'], 405);
        }

        // --------------------------------------------------------------------
        // FLOTA, AUTOBUSES, MODELOS Y ASIENTOS
        // --------------------------------------------------------------------
        case 'flota': {
            $busesRaw = $pdo->query("
                SELECT a.id_autobus, a.placa, a.id_modelo_autobus, a.id_propietario_bus,
                       m.marca, m.modelo AS modelo_nombre, m.capacidad,
                       pb.propietario_bus
                FROM " . safeTable($T, 'autobuses') . " a
                INNER JOIN " . safeTable($T, 'modelos_autobuses') . " m ON m.id_modelo_autobus = a.id_modelo_autobus
                INNER JOIN " . safeTable($T, 'propietarios_buses') . " pb ON pb.id_propietario_bus = a.id_propietario_bus
                ORDER BY a.id_autobus DESC
            ")->fetchAll(PDO::FETCH_ASSOC);

            $autobuses = array_map(static fn($b) => [
                'id_autobus'         => (int) $b['id_autobus'],
                'placa'              => (string) $b['placa'],
                'id_modelo_autobus'  => (int) $b['id_modelo_autobus'],
                'id_propietario_bus' => (int) $b['id_propietario_bus'],
                'modelo' => [
                    'id_modelo_autobus' => (int) $b['id_modelo_autobus'],
                    'marca'             => (string) $b['marca'],
                    'modelo'            => (string) $b['modelo_nombre'],
                    'capacidad'         => (int) $b['capacidad'],
                ],
                'propietario' => [
                    'id_propietario_bus' => (int) $b['id_propietario_bus'],
                    'propietario_bus'    => (string) $b['propietario_bus'],
                ],
            ], $busesRaw);

            $modelosRaw = $pdo->query("SELECT id_modelo_autobus, marca, modelo, capacidad FROM " . safeTable($T, 'modelos_autobuses'))->fetchAll(PDO::FETCH_ASSOC);
            $asientosRaw = $pdo->query("
                SELECT asi.id_asiento, asi.numero, asi.id_modelo_autobus, asi.id_clase_asiento, ca.clase_asiento
                FROM " . safeTable($T, 'asientos') . " asi
                INNER JOIN " . safeTable($T, 'clases_asientos') . " ca ON ca.id_clase_asiento = asi.id_clase_asiento
                ORDER BY asi.id_asiento ASC
            ")->fetchAll(PDO::FETCH_ASSOC);

            $asientosByMod = [];
            foreach ($asientosRaw as $a) {
                $asientosByMod[(int) $a['id_modelo_autobus']][] = [
                    'id_asiento'       => (int) $a['id_asiento'],
                    'numero'           => (string) $a['numero'],
                    'id_modelo_autobus'=> (int) $a['id_modelo_autobus'],
                    'id_clase_asiento' => (int) $a['id_clase_asiento'],
                    'claseNombre'      => (string) $a['clase_asiento'],
                ];
            }

            $modelos = array_map(static fn($m) => [
                'id_modelo_autobus' => (int) $m['id_modelo_autobus'],
                'marca'             => (string) $m['marca'],
                'modelo'            => (string) $m['modelo'],
                'capacidad'         => (int) $m['capacidad'],
                'asientos'          => $asientosByMod[(int) $m['id_modelo_autobus']] ?? [],
            ], $modelosRaw);

            $propietarios   = $pdo->query("SELECT id_propietario_bus, propietario_bus FROM " . safeTable($T, 'propietarios_buses'))->fetchAll(PDO::FETCH_ASSOC);
            $clasesAsientos = $pdo->query("SELECT id_clase_asiento, clase_asiento FROM " . safeTable($T, 'clases_asientos'))->fetchAll(PDO::FETCH_ASSOC);

            $ocupadosPorBus = [];
            try {
                $occRows = $pdo->query("
                    SELECT v.id_autobus, asi.numero
                    FROM " . safeTable($T, 'reservas') . " r
                    INNER JOIN " . safeTable($T, 'viajes') . " v ON v.id_viaje = r.id_viaje
                    INNER JOIN " . safeTable($T, 'asientos') . " asi ON asi.id_asiento = r.id_asiento
                    WHERE r.estado <> 'cancelada'
                ")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($occRows as $or) {
                    $ocupadosPorBus[(int) $or['id_autobus']][] = (int) $or['numero'];
                }
            } catch (Throwable $e) {}

            $ocupadosOnline = [];
            try {
                $raRows = $pdo->query("SELECT DISTINCT numero_asiento FROM reservas_asientos WHERE estado <> 'cancelado'")->fetchAll(PDO::FETCH_COLUMN);
                $ocupadosOnline = array_values(array_map('intval', $raRows));
            } catch (Throwable $e) {}

            jsonResponse([
                'ok'              => true,
                'autobuses'       => $autobuses,
                'modelos'         => $modelos,
                'propietarios'    => $propietarios,
                'clasesAsientos'  => $clasesAsientos,
                'ocupadosPorBus'  => $ocupadosPorBus,
                'ocupadosOnline'  => $ocupadosOnline,
            ]);
        }

        case 'autobus': {
            $body = getJsonBody();
            if ($method === 'POST') {
                $stmt = $pdo->prepare("INSERT INTO " . safeTable($T, 'autobuses') . " (placa, id_propietario_bus, id_modelo_autobus) VALUES (?, ?, ?)");
                $stmt->execute([
                    strtoupper(trim((string) ($body['placa'] ?? ''))),
                    (int) ($body['id_propietario_bus'] ?? 0),
                    (int) ($body['id_modelo_autobus'] ?? 0),
                ]);
                jsonResponse(['ok' => true, 'id_autobus' => (int) $pdo->lastInsertId()], 201);
            }
            if ($method === 'PUT' || $method === 'PATCH') {
                $stmt = $pdo->prepare("UPDATE " . safeTable($T, 'autobuses') . " SET placa = ?, id_propietario_bus = ?, id_modelo_autobus = ? WHERE id_autobus = ?");
                $stmt->execute([
                    strtoupper(trim((string) ($body['placa'] ?? ''))),
                    (int) ($body['id_propietario_bus'] ?? 0),
                    (int) ($body['id_modelo_autobus'] ?? 0),
                    (int) ($body['id_autobus'] ?? 0),
                ]);
                jsonResponse(['ok' => true]);
            }
            if ($method === 'DELETE') {
                $idBus = (int) ($_GET['id'] ?? $body['id_autobus'] ?? 0);
                $stmt  = $pdo->prepare("DELETE FROM " . safeTable($T, 'autobuses') . " WHERE id_autobus = ?");
                $stmt->execute([$idBus]);
                jsonResponse(['ok' => true]);
            }
            jsonResponse(['ok' => false, 'error' => 'Método no soportado'], 405);
        }

        // --------------------------------------------------------------------
        // PAGOS Y MÉTODOS
        // --------------------------------------------------------------------
        case 'pagos': {
            if ($method === 'GET') {
                $sql = "
                    SELECT pg.id_pago, pg.monto_total, pg.fecha_pago, pg.estado, pg.referencia, pg.id_metodo_pago,
                           mp.datos_enmascarados, tmp.nombre AS tipo_metodo, u.username AS usuario_nombre,
                           r.id_reserva
                    FROM " . safeTable($T, 'pagos') . " pg
                    INNER JOIN " . safeTable($T, 'metodos_pago') . " mp ON mp.id_metodo_pago = pg.id_metodo_pago
                    INNER JOIN " . safeTable($T, 'tipos_metodos_pago') . " tmp ON tmp.id_tipo_metodo_pago = mp.id_tipo_metodo_pago
                    INNER JOIN " . safeTable($T, 'usuarios') . " u ON u.id_usuario = mp.id_usuario
                    LEFT JOIN " . safeTable($T, 'reservas') . " r ON r.id_pago = pg.id_pago
                    ORDER BY pg.fecha_pago DESC
                ";
                $pagosRaw = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
                $pagos = array_map(static fn($p) => [
                    'source'             => 'er',
                    'id_pago'            => (int) $p['id_pago'],
                    'monto_total'        => (float) $p['monto_total'],
                    'fecha_pago'         => date('c', strtotime((string) $p['fecha_pago']) ?: time()),
                    'estado'             => (string) $p['estado'],
                    'referencia'         => (string) $p['referencia'],
                    'id_metodo_pago'     => (int) $p['id_metodo_pago'],
                    'datos_enmascarados' => (string) $p['datos_enmascarados'],
                    'tipo_metodo'        => (string) $p['tipo_metodo'],
                    'usuario_nombre'     => (string) $p['usuario_nombre'],
                    'codigo_reserva'     => $p['id_reserva'] ? 'RES-' . $p['id_reserva'] : 'Servicio Extra',
                    'factura_numero'     => null,
                    'boleto_url'         => null,
                ], $pagosRaw);

                // Incluir pagos online (pagos_ordenes + facturas_fiscales)
                try {
                    $poRows = $pdo->query("
                        SELECT po.id, po.codigo_orden, po.metodo_pago, po.referencia_pago, po.monto, po.estado, po.created_at,
                               o.nombre_pasajero, o.email, u.username,
                               ff.numero_factura
                        FROM pagos_ordenes po
                        LEFT JOIN ordenes_reserva o ON o.codigo_orden = po.codigo_orden
                        LEFT JOIN " . safeTable($T, 'usuarios') . " u ON u.id_usuario = o.usuario_id
                        LEFT JOIN facturas_fiscales ff ON ff.codigo_orden = po.codigo_orden
                        ORDER BY po.created_at DESC
                    ")->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($poRows as $po) {
                        $estPo = strtolower((string) ($po['estado'] ?? 'pagado'));
                        $estadoNorm = ($estPo === 'pagado' || $estPo === 'completado') ? 'completado' : ($estPo === 'fallido' || $estPo === 'cancelado' ? 'rechazado' : 'en_revision');
                        $pagos[] = [
                            'source'             => 'orden',
                            'id_pago'            => -(int) $po['id'],
                            'monto_total'        => (float) ($po['monto'] ?? 0),
                            'fecha_pago'         => date('c', strtotime((string) ($po['created_at'] ?? 'now')) ?: time()),
                            'estado'             => $estadoNorm,
                            'referencia'         => (string) ($po['referencia_pago'] ?: $po['codigo_orden']),
                            'id_metodo_pago'     => 0,
                            'datos_enmascarados' => (string) ($po['email'] ?: 'Checkout Online'),
                            'tipo_metodo'        => strtoupper((string) ($po['metodo_pago'] ?: 'PayPal')),
                            'usuario_nombre'     => (string) ($po['username'] ?: $po['nombre_pasajero'] ?: 'Cliente Web'),
                            'codigo_reserva'     => (string) $po['codigo_orden'],
                            'factura_numero'     => $po['numero_factura'] ?: null,
                            'boleto_url'         => '../boleto.php?codigo=' . urlencode((string) $po['codigo_orden']),
                        ];
                    }
                    usort($pagos, static fn($a, $b) => strtotime((string) $b['fecha_pago']) <=> strtotime((string) $a['fecha_pago']));
                } catch (Throwable $e) {}

                $tiposMetodos = $pdo->query("SELECT id_tipo_metodo_pago, nombre, estado FROM " . safeTable($T, 'tipos_metodos_pago'))->fetchAll(PDO::FETCH_ASSOC);

                jsonResponse(['ok' => true, 'pagos' => $pagos, 'tiposMetodos' => $tiposMetodos]);
            }

            if ($method === 'PATCH' || $method === 'PUT') {
                $body = getJsonBody();
                $idPago = (int) ($body['id_pago'] ?? 0);
                $estado = trim((string) ($body['estado'] ?? ''));
                if ($idPago < 0) {
                    $poId = abs($idPago);
                    $stmt = $pdo->prepare("UPDATE pagos_ordenes SET estado = ? WHERE id = ?");
                    $stmt->execute([$estado === 'completado' ? 'pagado' : $estado, $poId]);
                    jsonResponse(['ok' => true]);
                }
                $stmt = $pdo->prepare("UPDATE " . safeTable($T, 'pagos') . " SET estado = ? WHERE id_pago = ?");
                $stmt->execute([$estado, $idPago]);
                jsonResponse(['ok' => true]);
            }

            jsonResponse(['ok' => false, 'error' => 'Método no soportado'], 405);
        }

        // --------------------------------------------------------------------
        // USUARIOS Y PASAJEROS (Sin 2FA)
        // --------------------------------------------------------------------
        case 'usuarios': {
            if ($method === 'GET') {
                $usuariosSql = "
                    SELECT u.id_usuario, u.username, u.email, u.id_rol, COALESCE(u.rol, IF(u.id_rol = 3, 'admin', 'cliente')) AS rol, ro.rol AS rolNombre,
                           ((SELECT COUNT(*) FROM " . safeTable($T, 'reservas') . " r WHERE r.id_usuario = u.id_usuario)
                            + (SELECT COUNT(*) FROM ordenes_reserva o WHERE o.usuario_id = u.id_usuario)) AS totalReservas
                    FROM " . safeTable($T, 'usuarios') . " u
                    INNER JOIN " . safeTable($T, 'roles') . " ro ON ro.id_rol = u.id_rol
                    ORDER BY u.id_usuario ASC
                ";
                $usuarios = $pdo->query($usuariosSql)->fetchAll(PDO::FETCH_ASSOC);

                // Adjuntar último documento de identidad subido por usuario
                $docsByUser = [];
                try {
                    $docRows = $pdo->query("SELECT id, usuario_id, tipo_documento, numero_documento, archivo_ruta, creado_en FROM documentos_identidad ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($docRows as $d) {
                        $uid = (int) ($d['usuario_id'] ?? 0);
                        if ($uid > 0 && !isset($docsByUser[$uid])) {
                            $docsByUser[$uid] = [
                                'id'               => (int) $d['id'],
                                'tipo_documento'   => (string) $d['tipo_documento'],
                                'numero_documento' => (string) $d['numero_documento'],
                                'nombre_archivo'   => basename((string) ($d['archivo_ruta'] ?? '')),
                                'archivo_ruta'     => (string) ($d['archivo_ruta'] ?? ''),
                                'creado_en'        => (string) ($d['creado_en'] ?? ''),
                                'view_url'         => '../api/ver_documento.php?id=' . (int) $d['id'],
                            ];
                        }
                    }
                } catch (Throwable $e) {}

                foreach ($usuarios as &$uItem) {
                    $uid = (int) $uItem['id_usuario'];
                    $uItem['documento_identidad'] = $docsByUser[$uid] ?? null;
                }
                unset($uItem);

                $pasajerosSql = "
                    SELECT p.id_pasajero, p.nombre, p.apellido, p.numero_documento, p.foto_documento,
                           p.id_tipo_documento, p.id_usuario, td.tipo_documento AS tipoDocumentoNombre,
                           u.username AS usuarioAsociado,
                           (SELECT COUNT(*) FROM " . safeTable($T, 'reservas') . " r WHERE r.id_pasajero = p.id_pasajero) AS totalReservas
                    FROM " . safeTable($T, 'pasajero') . " p
                    INNER JOIN " . safeTable($T, 'tipos_de_documentos') . " td ON td.id_tipo_documento = p.id_tipo_documento
                    LEFT JOIN " . safeTable($T, 'usuarios') . " u ON u.id_usuario = p.id_usuario
                    ORDER BY p.id_pasajero ASC
                ";
                $pasajeros = $pdo->query($pasajerosSql)->fetchAll(PDO::FETCH_ASSOC);

                jsonResponse([
                    'ok'        => true,
                    'usuarios'  => $usuarios,
                    'pasajeros' => $pasajeros,
                ]);
            }

            if ($method === 'PUT' || $method === 'PATCH') {
                $body = getJsonBody();
                $idUsuario = (int) ($body['id_usuario'] ?? 0);
                $idRol = (int) ($body['id_rol'] ?? 1);
                if ($idUsuario <= 0) {
                    jsonResponse(['ok' => false, 'error' => 'id_usuario inválido'], 400);
                }
                if ($sessionAdmin && $idUsuario === (int) ($sessionAdmin['id_usuario'] ?? 0) && $idRol !== 3) {
                    jsonResponse(['ok' => false, 'error' => 'No puedes quitarte el rol de administrador a ti mismo.'], 403);
                }
                $rolEnum = $idRol === 3 ? 'admin' : 'cliente';
                $stmt = $pdo->prepare("UPDATE " . safeTable($T, 'usuarios') . " SET username = ?, email = ?, id_rol = ?, rol = ? WHERE id_usuario = ?");
                $stmt->execute([
                    trim((string) ($body['username'] ?? '')),
                    trim((string) ($body['email'] ?? '')),
                    $idRol,
                    $rolEnum,
                    $idUsuario,
                ]);
                jsonResponse(['ok' => true]);
            }

            if ($method === 'DELETE') {
                $body = getJsonBody();
                $idUsuario = (int) ($_GET['id'] ?? $body['id_usuario'] ?? 0);
                if ($idUsuario <= 0) {
                    jsonResponse(['ok' => false, 'error' => 'id_usuario inválido'], 400);
                }
                if ($sessionAdmin && $idUsuario === (int) ($sessionAdmin['id_usuario'] ?? 0)) {
                    jsonResponse(['ok' => false, 'error' => 'No puedes eliminar tu propia cuenta de administrador.'], 403);
                }
                $stmt = $pdo->prepare("DELETE FROM " . safeTable($T, 'usuarios') . " WHERE id_usuario = ?");
                $stmt->execute([$idUsuario]);
                jsonResponse(['ok' => true]);
            }

            jsonResponse(['ok' => false, 'error' => 'Método no soportado'], 405);
        }

        // --------------------------------------------------------------------
        // PERFIL DEL ADMINISTRADOR (Sin 2FA)
        // --------------------------------------------------------------------
        case 'perfil': {
            if ($sessionAdmin) {
                $stmt = $pdo->prepare("SELECT id_usuario, username, email, id_rol FROM " . safeTable($T, 'usuarios') . " WHERE id_usuario = ?");
                $stmt->execute([$sessionAdmin['id_usuario']]);
                $admin = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $stmt = $pdo->query("SELECT id_usuario, username, email, id_rol FROM " . safeTable($T, 'usuarios') . " WHERE id_rol IN (3, 2) ORDER BY id_rol DESC, id_usuario ASC LIMIT 1");
                $admin = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
            }

            if (!$admin) {
                $admin = ['id_usuario' => 0, 'username' => 'admin_jefe', 'email' => 'admin@rutasexpress.com', 'id_rol' => 3];
            }

            $rolId = (int) $admin['id_rol'];
            jsonResponse([
                'ok'        => true,
                'id_usuario'=> (int) $admin['id_usuario'],
                'username'  => (string) $admin['username'],
                'email'     => (string) $admin['email'],
                'id_rol'    => $rolId,
                'rolNombre' => $rolId === 3 ? 'Jefe (Admin)' : ($rolId === 2 ? 'Vendedor' : 'Cliente'),
                'entorno'   => 'Conectado a MySQL (rutas_express_bdd)',
            ]);
        }

        // --------------------------------------------------------------------
        // NOTIFICACIONES OPERATIVAS REALES
        // --------------------------------------------------------------------
        case 'notificaciones': {
            $pendientes = (int) $pdo->query("SELECT COUNT(*) FROM " . safeTable($T, 'pagos') . " WHERE estado = 'en_revision'")->fetchColumn();
            $salidasHoy = (int) $pdo->query("SELECT COUNT(*) FROM " . safeTable($T, 'viajes') . " WHERE DATE(fecha_hora_salida) = CURDATE()")->fetchColumn();
            $resHoy     = (int) $pdo->query("SELECT COUNT(*) FROM " . safeTable($T, 'reservas') . " WHERE DATE(fecha_creacion) = CURDATE()")->fetchColumn();

            jsonResponse([
                'ok' => true,
                'notificaciones' => [
                    [
                        'id'    => 'n_salidas',
                        'icon'  => 'directions_bus',
                        'title' => "{$salidasHoy} salida(s) programada(s) para hoy",
                        'desc'  => 'Consulta ocupación y mapa de asientos en Rutas y Viajes.',
                        'time'  => 'Base de datos en vivo',
                        'route' => 'rutas',
                    ],
                    [
                        'id'    => 'n_pagos',
                        'icon'  => 'payments',
                        'title' => "{$pendientes} pago(s) en revisión",
                        'desc'  => 'Transacciones pendientes por conciliación administrativa.',
                        'time'  => 'Pagos',
                        'route' => 'pagos',
                    ],
                    [
                        'id'    => 'n_reservas',
                        'icon'  => 'confirmation_number',
                        'title' => "{$resHoy} reserva(s) emitida(s) hoy",
                        'desc'  => 'Revisa boletos, equipaje y facturas desde Reservas.',
                        'time'  => 'Reservas',
                        'route' => 'reservas',
                    ],
                ],
            ]);
        }

        default:
            jsonResponse(['ok' => false, 'error' => 'Recurso no encontrado: ' . $resource], 404);
    }
} catch (PDOException $e) {
    jsonResponse([
        'ok'    => false,
        'error' => 'Error SQL en la consulta administrativa.',
    ], 500);
}
