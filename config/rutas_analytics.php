<?php
declare(strict_types=1);

/**
 * Analítica y recomendaciones reales de rutas en MySQL + sesión/cookie.
 * - "Más Vendidos": ordenado por ventas/boletos reales en reservas_asientos.
 * - "Recomendados": personalizado según vistas, búsquedas y reservas del usuario.
 */

function re_ensure_route_history_table(PDO $pdo): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS historial_rutas_usuario (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                usuario_id INT UNSIGNED DEFAULT NULL,
                ruta_id INT UNSIGNED DEFAULT NULL,
                tipo_evento ENUM('vista','busqueda','reserva') NOT NULL DEFAULT 'vista',
                termino_busqueda VARCHAR(120) DEFAULT NULL,
                origen_ref VARCHAR(120) DEFAULT NULL,
                destino_ref VARCHAR(120) DEFAULT NULL,
                es_internacional TINYINT(1) DEFAULT NULL,
                creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_hist_user (usuario_id, creado_en),
                KEY idx_hist_ruta (ruta_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    } catch (Throwable $e) {
        error_log('re_ensure_route_history_table: ' . $e->getMessage());
    }
}

function re_log_route_event(
    ?PDO $pdo,
    ?int $usuarioId,
    string $tipo,
    ?int $rutaId = null,
    ?string $termino = null,
    ?array $rutaMeta = null
): void {
    $tipo = in_array($tipo, ['vista', 'busqueda', 'reserva'], true) ? $tipo : 'vista';
    $origen  = $rutaMeta['origen'] ?? null;
    $destino = $rutaMeta['destino'] ?? null;
    $esIntl  = isset($rutaMeta['tipo'])
        ? ($rutaMeta['tipo'] === 'internacional' ? 1 : 0)
        : (isset($rutaMeta['es_internacional']) ? (int) $rutaMeta['es_internacional'] : null);

    // 1. Guardar en sesión (respaldo inmediato para invitados y usuarios autenticados)
    if (session_status() === PHP_SESSION_ACTIVE) {
        if (!isset($_SESSION['re_route_history']) || !is_array($_SESSION['re_route_history'])) {
            $_SESSION['re_route_history'] = [];
        }
        array_unshift($_SESSION['re_route_history'], [
            'ruta_id'          => $rutaId,
            'tipo_evento'      => $tipo,
            'termino_busqueda' => $termino,
            'origen_ref'       => $origen,
            'destino_ref'      => $destino,
            'es_internacional' => $esIntl,
        ]);
        $_SESSION['re_route_history'] = array_slice($_SESSION['re_route_history'], 0, 12);
    }

    // 2. Persistir en MySQL si hay conexión y usuario autenticado
    if ($pdo !== null && $usuarioId !== null && $usuarioId > 0) {
        try {
            re_ensure_route_history_table($pdo);
            $stmt = $pdo->prepare("
                INSERT INTO historial_rutas_usuario
                    (usuario_id, ruta_id, tipo_evento, termino_busqueda, origen_ref, destino_ref, es_internacional)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $usuarioId,
                $rutaId,
                $tipo,
                $termino !== null && $termino !== '' ? mb_substr($termino, 0, 120) : null,
                $origen,
                $destino,
                $esIntl,
            ]);
        } catch (Throwable $e) {
            error_log('re_log_route_event: ' . $e->getMessage());
        }
    }
}

/**
 * Devuelve ['recommended' => array, 'bestSellers' => array] usando datos reales de MySQL.
 */
function re_get_recommended_and_bestsellers(?PDO $pdo, array $allRoutes, ?int $usuarioId): array
{
    if (count($allRoutes) === 0) {
        return ['recommended' => [], 'bestSellers' => []];
    }

    // ── 1. Más Vendidos (ordenado por ventas reales en reservas_asientos) ──
    $salesByRoute = [];
    if ($pdo !== null) {
        try {
            $salesStmt = $pdo->query("
                SELECT r.id_ruta,
                       COUNT(CASE WHEN ra.estado = 'confirmada' THEN 1 END) AS boletos_vendidos,
                       COUNT(ra.id) AS reservas_totales
                FROM rutas r
                LEFT JOIN reservas_asientos ra ON ra.ruta_id = r.id_ruta
                WHERE COALESCE(r.activo, 1) = 1
                GROUP BY r.id_ruta
            ");
            foreach ($salesStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $salesByRoute[(int) $row['id_ruta']] = [
                    'vendidos' => (int) $row['boletos_vendidos'],
                    'totales'  => (int) $row['reservas_totales'],
                ];
            }
        } catch (Throwable $e) {
            error_log('re_get_recommended_and_bestsellers (sales): ' . $e->getMessage());
        }
    }

    $bestSellers = $allRoutes;
    usort($bestSellers, static function (array $a, array $b) use ($salesByRoute): int {
        $sa = $salesByRoute[(int) $a['id']] ?? ['vendidos' => 0, 'totales' => 0];
        $sb = $salesByRoute[(int) $b['id']] ?? ['vendidos' => 0, 'totales' => 0];
        if ($sb['vendidos'] !== $sa['vendidos']) {
            return $sb['vendidos'] <=> $sa['vendidos'];
        }
        if ($sb['totales'] !== $sa['totales']) {
            return $sb['totales'] <=> $sa['totales'];
        }
        return ((int) $a['id']) <=> ((int) $b['id']);
    });
    $bestSellers = array_slice($bestSellers, 0, 8);

    // ── 2. Recomendados (basado en historial real del usuario) ──
    $events = [];
    if ($pdo !== null && $usuarioId !== null && $usuarioId > 0) {
        try {
            re_ensure_route_history_table($pdo);
            $hStmt = $pdo->prepare("
                SELECT ruta_id, tipo_evento, termino_busqueda, origen_ref, destino_ref, es_internacional
                FROM historial_rutas_usuario
                WHERE usuario_id = ?
                ORDER BY id DESC
                LIMIT 15
            ");
            $hStmt->execute([$usuarioId]);
            $events = $hStmt->fetchAll(PDO::FETCH_ASSOC);

            // También considerar reservas previas del usuario en ordenes_reserva
            $oStmt = $pdo->prepare("
                SELECT o.ruta_id, 'reserva' AS tipo_evento, NULL AS termino_busqueda,
                       r.origen AS origen_ref, r.destino AS destino_ref, r.es_internacional
                FROM ordenes_reserva o
                INNER JOIN rutas r ON r.id_ruta = o.ruta_id
                WHERE o.usuario_id = ?
                ORDER BY o.id DESC
                LIMIT 5
            ");
            $oStmt->execute([$usuarioId]);
            $events = array_merge($events, $oStmt->fetchAll(PDO::FETCH_ASSOC));
        } catch (Throwable $e) {
            error_log('re_get_recommended_and_bestsellers (history): ' . $e->getMessage());
        }
    }
    if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['re_route_history'])) {
        $events = array_merge($_SESSION['re_route_history'], $events);
    }

    $recommended = $allRoutes;
    if (count($events) > 0) {
        $scores = [];
        foreach ($allRoutes as $r) {
            $rid = (int) $r['id'];
            $score = 0;
            $rOrig = mb_strtolower((string) $r['origen']);
            $rDest = mb_strtolower((string) $r['destino']);
            $rIsIntl = (($r['tipo'] ?? '') === 'internacional') ? 1 : 0;

            foreach ($events as $idx => $ev) {
                $recencyWeight = max(1, 15 - $idx);
                $evRutaId = (int) ($ev['ruta_id'] ?? 0);
                $evOrig = mb_strtolower((string) ($ev['origen_ref'] ?? ''));
                $evDest = mb_strtolower((string) ($ev['destino_ref'] ?? ''));
                $evTerm = mb_strtolower(trim((string) ($ev['termino_busqueda'] ?? '')));
                $evIntl = $ev['es_internacional'] !== null ? (int) $ev['es_internacional'] : null;

                if ($evRutaId > 0 && $evRutaId === $rid) {
                    $score += 25 + $recencyWeight;
                }
                if ($evOrig !== '' && ($rOrig === $evOrig || $rDest === $evOrig)) {
                    $score += 35 + $recencyWeight;
                }
                if ($evDest !== '' && ($rDest === $evDest || $rOrig === $evDest)) {
                    $score += 35 + $recencyWeight;
                }
                if ($evTerm !== '' && (str_contains($rOrig, $evTerm) || str_contains($rDest, $evTerm))) {
                    $score += 45 + $recencyWeight;
                }
                if ($evIntl !== null && $evIntl === $rIsIntl) {
                    $score += 15;
                }
            }
            // Pequeño desempate por ventas para variedad
            $score += ($salesByRoute[$rid]['vendidos'] ?? 0);
            $scores[$rid] = $score;
        }

        usort($recommended, static function (array $a, array $b) use ($scores): int {
            $sa = $scores[(int) $a['id']] ?? 0;
            $sb = $scores[(int) $b['id']] ?? 0;
            if ($sb !== $sa) {
                return $sb <=> $sa;
            }
            return ((int) $a['id']) <=> ((int) $b['id']);
        });
    } else {
        // Usuario nuevo sin historial: mezclar nacional e internacional destacadas
        usort($recommended, static function (array $a, array $b) use ($salesByRoute): int {
            $ia = (($a['tipo'] ?? '') === 'internacional') ? 1 : 0;
            $ib = (($b['tipo'] ?? '') === 'internacional') ? 1 : 0;
            if ($ib !== $ia) {
                return $ib <=> $ia;
            }
            $sa = $salesByRoute[(int) $a['id']]['vendidos'] ?? 0;
            $sb = $salesByRoute[(int) $b['id']]['vendidos'] ?? 0;
            return $sb <=> $sa;
        });
    }

    return [
        'recommended' => array_slice($recommended, 0, 8),
        'bestSellers' => $bestSellers,
    ];
}
