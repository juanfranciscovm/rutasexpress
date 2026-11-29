<?php
// TEMPORAL: siembra sesión para capturas de auditoría visual. Borrar al terminar.
session_set_cookie_params(['lifetime' => 7200, 'path' => '/']);
session_start();

$role = $_GET['role'] ?? 'cliente';
$idRol = $role === 'jefe' ? 3 : ($role === 'vendedor' ? 2 : 1);

$_SESSION['loggedin'] = true;
$_SESSION['user_id'] = 2;
$_SESSION['username'] = 'Juan Villarroel';
$_SESSION['user_email'] = 'juanfranciscov.m23@gmail.com';
$_SESSION['id_rol'] = $idRol;
$_SESSION['role_name'] = $role;
$_SESSION['login_time'] = time();
$_SESSION['2fa_verified'] = true;
unset($_SESSION['pending_2fa']);

$items = [
    [
        'cart_id' => 'a1b2c3d4e5f60708',
        'route_id' => 1,
        'origen' => 'Puerto La Cruz',
        'destino' => 'Caracas',
        'fecha' => '2026-12-15',
        'salida' => '06:30 AM',
        'seat' => '04A',
        'class' => 'General',
        'kg' => 20,
        'doc_type' => 'cedula',
        'base' => 25.00,
        'vip' => 0.00,
        'luggage' => 30.00,
        'total' => 55.00,
    ],
    [
        'cart_id' => '1122334455667788',
        'route_id' => 2,
        'origen' => 'Caracas',
        'destino' => 'Maracaibo',
        'fecha' => '2026-12-16',
        'salida' => '08:00 PM',
        'seat' => '01A',
        'class' => 'VIP',
        'kg' => 10,
        'doc_type' => 'cedula',
        'base' => 45.00,
        'vip' => 15.00,
        'luggage' => 15.00,
        'total' => 75.00,
    ],
];

$_SESSION['cart'] = $items;
$_SESSION['cart_count'] = count($items);
$_SESSION['my_bookings'] = [
    [
        'id' => 'RE-2026-100001-04A',
        'booking_id' => 'RE-2026-100001',
        'origen' => 'Puerto La Cruz',
        'destino' => 'Caracas',
        'fecha' => '2026-12-15',
        'salida' => '06:30 AM',
        'seat' => '04A',
        'class' => 'General',
        'kg' => 20,
        'doc_type' => 'cedula',
        'total' => 55.00,
        'status' => 'confirmada',
        'departure_ts' => strtotime('2026-12-15 12:00:00'),
        'user_id' => 2,
    ],
    [
        'id' => 'RE-2026-100002-01A',
        'booking_id' => 'RE-2026-100002',
        'origen' => 'Caracas',
        'destino' => 'Maracaibo',
        'fecha' => '2026-12-16',
        'salida' => '08:00 PM',
        'seat' => '01A',
        'class' => 'VIP',
        'kg' => 10,
        'doc_type' => 'cedula',
        'total' => 75.00,
        'status' => 'pendiente_pago',
        'departure_ts' => strtotime('2026-12-16 12:00:00'),
        'user_id' => 2,
    ],
];
$_SESSION['last_booking'] = [
    'id' => 'RE-2026-100001',
    'status' => 'confirmada',
    'items' => $items,
    'total' => 130.00,
    'date' => '2026-11-28 10:00',
    'customer' => [
        'name' => 'Juan Villarroel',
        'email' => 'juanfranciscov.m23@gmail.com',
        'address' => 'Puerto La Cruz, Venezuela',
    ],
    'method' => 'tarjeta',
];

$to = (string) ($_GET['to'] ?? 'mis-reservas.php');
header('Location: /' . ltrim($to, '/'));
exit;
