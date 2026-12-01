<?php
declare(strict_types=1);

require_once __DIR__ . '/_asientos_bootstrap.php';
booking_ensure_session();

$docId = (int) ($_GET['id'] ?? 0);
if ($docId <= 0) {
    http_response_code(400);
    exit('Documento inválido.');
}

$user = current_user();
$usuarioId = $user ? (int) $user['id'] : null;
$isAdmin = function_exists('is_admin') && is_admin();
$sessDocId = (int) ($_SESSION['re_last_doc_id'] ?? 0);

$pdo = re_get_pdo_or_null();
if ($pdo === null) {
    http_response_code(503);
    exit('Base de datos no disponible.');
}

$st = $pdo->prepare("SELECT * FROM documentos_identidad WHERE id = ? LIMIT 1");
$st->execute([$docId]);
$doc = $st->fetch(PDO::FETCH_ASSOC);

if (!$doc) {
    http_response_code(404);
    exit('Documento no encontrado.');
}

$isOwner = ($usuarioId !== null && (int) $doc['usuario_id'] === $usuarioId) || ($sessDocId === $docId);
if (!$isAdmin && !$isOwner) {
    http_response_code(403);
    exit('Acceso denegado.');
}

$rel = ltrim((string) $doc['archivo_ruta'], '/');
if (!str_starts_with($rel, 'uploads/documentos/')) {
    http_response_code(403);
    exit('Ruta inválida.');
}

$fullPath = ROOT_PATH . '/' . $rel;
if (!is_file($fullPath)) {
    http_response_code(404);
    exit('Archivo no encontrado en disco.');
}

$disposition = !empty($_GET['download']) ? 'attachment' : 'inline';
header('Content-Type: ' . ($doc['mime_type'] ?: 'application/octet-stream'));
header('Content-Length: ' . filesize($fullPath));
header('Content-Disposition: ' . $disposition . '; filename="' . basename($fullPath) . '"');
header('X-Content-Type-Options: nosniff');
readfile($fullPath);
exit;
