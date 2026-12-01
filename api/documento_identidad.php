<?php
declare(strict_types=1);

require_once __DIR__ . '/_asientos_bootstrap.php';
booking_ensure_session();

$user = current_user();
$usuarioId = $user ? (int) $user['id'] : null;

$pdo = re_get_pdo_or_null();
if ($pdo === null) {
    re_json_response(['ok' => false, 'message' => 'Base de datos no disponible.'], 503);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $doc = null;
    if ($usuarioId !== null) {
        $st = $pdo->prepare(
            "SELECT id, tipo_documento, numero_documento, archivo_ruta, mime_type, tamano_bytes, creado_en
             FROM documentos_identidad
             WHERE usuario_id = ?
             ORDER BY id DESC LIMIT 1"
        );
        $st->execute([$usuarioId]);
        $doc = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    } elseif (!empty($_SESSION['re_last_doc_id'])) {
        $st = $pdo->prepare(
            "SELECT id, tipo_documento, numero_documento, archivo_ruta, mime_type, tamano_bytes, creado_en
             FROM documentos_identidad
             WHERE id = ?
             LIMIT 1"
        );
        $st->execute([(int) $_SESSION['re_last_doc_id']]);
        $doc = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    re_json_response(['ok' => true, 'documento' => $doc]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    re_json_response(['ok' => false, 'message' => 'Método no permitido.'], 405);
}

$tipo = trim((string) ($_POST['tipo_documento'] ?? ''));
$numero = trim((string) ($_POST['numero_documento'] ?? ''));

$allowedTipos = ['Cédula / DNI', 'Pasaporte'];
if (!in_array($tipo, $allowedTipos, true)) {
    re_json_response(['ok' => false, 'message' => 'Selecciona un tipo de documento válido (Cédula / DNI o Pasaporte).'], 422);
}

if (strlen($numero) < 5 || strlen($numero) > 40) {
    re_json_response(['ok' => false, 'message' => 'Ingresa un número de documento válido (entre 5 y 40 caracteres).'], 422);
}

if (empty($_FILES['documento_archivo']) || ($_FILES['documento_archivo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    re_json_response(['ok' => false, 'message' => 'Debes adjuntar la foto o PDF de tu documento de identidad.'], 422);
}

$file = $_FILES['documento_archivo'];
$maxBytes = 5 * 1024 * 1024; // 5 MB
if ((int) $file['size'] <= 0 || (int) $file['size'] > $maxBytes) {
    re_json_response(['ok' => false, 'message' => 'El archivo debe pesar máximo 5 MB.'], 422);
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = $finfo ? (string) finfo_file($finfo, $file['tmp_name']) : '';
if ($finfo) {
    finfo_close($finfo);
}

$mimeToExt = [
    'image/jpeg'      => 'jpg',
    'image/png'       => 'png',
    'image/webp'      => 'webp',
    'application/pdf' => 'pdf',
];

if (!isset($mimeToExt[$mime])) {
    re_json_response([
        'ok'      => false,
        'message' => 'Formato no permitido. Sube una imagen JPG, PNG, WebP o un archivo PDF.',
    ], 422);
}

$uploadDir = ROOT_PATH . '/uploads/documentos';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0775, true);
}
if (!is_dir($uploadDir) || !is_writable($uploadDir)) {
    error_log('documento_identidad.php: directorio no escribible: ' . $uploadDir);
    re_json_response(['ok' => false, 'message' => 'El servidor no tiene permisos para guardar documentos en este momento.'], 500);
}

$ext = $mimeToExt[$mime];
$safeName = 'doc_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
$destPath = $uploadDir . '/' . $safeName;
$relPath = 'uploads/documentos/' . $safeName;

if (!@move_uploaded_file($file['tmp_name'], $destPath)) {
    error_log('documento_identidad.php: fallo move_uploaded_file hacia ' . $destPath);
    re_json_response(['ok' => false, 'message' => 'No se pudo guardar el archivo en el servidor.'], 500);
}
@chmod($destPath, 0644);

$ins = $pdo->prepare(
    "INSERT INTO documentos_identidad
     (usuario_id, tipo_documento, numero_documento, archivo_ruta, mime_type, tamano_bytes)
     VALUES (?, ?, ?, ?, ?, ?)"
);
$ins->execute([
    $usuarioId,
    $tipo,
    $numero,
    $relPath,
    $mime,
    (int) $file['size'],
]);
$docId = (int) $pdo->lastInsertId();
$_SESSION['re_last_doc_id'] = $docId;

re_json_response([
    'ok'        => true,
    'message'   => 'Documento de identidad verificado y guardado correctamente.',
    'documento' => [
        'id'               => $docId,
        'tipo_documento'   => $tipo,
        'numero_documento' => $numero,
        'archivo_ruta'     => $relPath,
        'mime_type'        => $mime,
        'tamano_bytes'     => (int) $file['size'],
    ],
], 201);
