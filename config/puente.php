<?php
$host = 'db';
$port = '3306';
$db   = 'rutas_express_bdd';
$user = 'root';
$pass = 'root_password';

$hosts = [
    [$host, $port],
    ['127.0.0.1', '3307'], // fallback local (docker mapped port)
];

$pdo = null;
$lastError = null;
foreach ($hosts as [$h, $p]) {
    try {
        $pdo = new PDO("mysql:host=$h;port=$p;dbname=$db;charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        ]);
        break;
    } catch (PDOException $e) {
        $lastError = $e;
    }
}
if (!$pdo) {
    throw new PDOException('Error de conexión a la base de datos: ' . ($lastError ? $lastError->getMessage() : 'desconocido'));
}
