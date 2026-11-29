<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';

function booking_ensure_session(): void {
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    $_SESSION['cart_count'] = count($_SESSION['cart']);
}

function booking_catalog(): array {
    return [
        1 => ['id'=>1,'origen'=>'Puerto La Cruz','destino'=>'Caracas','duracion'=>'5 h aprox.','precio'=>25.00,'tipo'=>'nacional','salida'=>'06:30 AM','fecha'=>'2026-12-15','descripcion'=>'Servicio diurno con paradas programadas para descanso y alimentación.'],
        2 => ['id'=>2,'origen'=>'Caracas','destino'=>'Maracaibo','duracion'=>'10 h aprox.','precio'=>45.00,'tipo'=>'nacional','salida'=>'08:00 PM','fecha'=>'2026-12-16','descripcion'=>'Servicio nocturno con cabina climatizada y asientos reclinables.'],
        3 => ['id'=>3,'origen'=>'Valencia','destino'=>'Puerto Ordaz','duracion'=>'9 h aprox.','precio'=>38.00,'tipo'=>'nacional','salida'=>'07:00 AM','fecha'=>'2026-12-17','descripcion'=>'Ruta ejecutiva con comodidad para larga distancia.'],
        4 => ['id'=>4,'origen'=>'Caracas','destino'=>'Bogotá','duracion'=>'Ruta internacional','precio'=>120.00,'tipo'=>'internacional','salida'=>'05:00 AM','fecha'=>'2026-12-18','descripcion'=>'Ruta internacional con control documental. Se exige pasaporte vigente.'],
    ];
}

function booking_get_route(int $id): ?array {
    $catalog = booking_catalog();
    $route = $catalog[$id] ?? null;
    try {
        require __DIR__ . '/puente.php';
        $stmt = $pdo->prepare("SELECT id_ruta, origen, destino, duracion_estimada, descripcion_ruta, precio_base, es_internacional FROM rutas WHERE id_ruta = ? LIMIT 1");
        $stmt->execute([$id]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($r) {
            $route = [
                'id' => (int) $r['id_ruta'],
                'origen' => (string) $r['origen'],
                'destino' => (string) $r['destino'],
                'duracion' => $r['duracion_estimada'] ?: 'Duración estimada',
                'precio' => (float) $r['precio_base'],
                'tipo' => ((int) $r['es_internacional'] === 1) ? 'internacional' : 'nacional',
                'salida' => '06:30 AM',
                'fecha' => date('Y-m-d', strtotime('+5 days')),
                'descripcion' => $r['descripcion_ruta'] ?: 'Viaje cómodo y seguro con Rutas Express.',
            ];
        }
    } catch (Throwable $e) {
        // fallback demo
    }
    return $route;
}

function booking_seat_map(): array {
    $vip = ['01A','01B','01C','01D','02A','02B','02C','02D','03A','03B','03C','03D'];
    $general = [];
    foreach (['04','05','06','07','08','09','10','11','12'] as $row) {
        foreach (['A','B','C','D'] as $col) $general[] = $row.$col;
    }
    $occupied = ['01C','02B','04D','05A','07C','08B','10D'];
    return ['vip' => $vip, 'general' => $general, 'occupied' => $occupied];
}

function booking_calc_price(float $base, string $class, float $kg): array {
    $vip = $class === 'VIP' ? 15.00 : 0.00;
    $kg = max(0, $kg);
    $luggage = $kg * 1.50;
    $total = $base + $vip + $luggage;
    return ['base' => $base, 'vip' => $vip, 'luggage' => $luggage, 'kg' => $kg, 'total' => $total];
}

function booking_add_item(array $item): void {
    booking_ensure_session();
    $_SESSION['cart'][] = $item;
    $_SESSION['cart_count'] = count($_SESSION['cart']);
}

function booking_remove_item(string $id): void {
    booking_ensure_session();
    $_SESSION['cart'] = array_values(array_filter($_SESSION['cart'], fn($i) => ($i['cart_id'] ?? '') !== $id));
    $_SESSION['cart_count'] = count($_SESSION['cart']);
}

function booking_total(): float {
    booking_ensure_session();
    $total = 0.0;
    foreach ($_SESSION['cart'] as $i) $total += (float) ($i['total'] ?? 0);
    return $total;
}
