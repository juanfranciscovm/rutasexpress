<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/csrf.php';
require_once __DIR__ . '/config/auth.php';
require_login();

$user = current_user();
$feedback = ''; $feedbackType = 'success';
$profile = ['username'=>$user['username'],'nombre_real'=>$user['username'],'telefono'=>'','email'=>$user['email'],'direccion'=>'','documento'=>''];

try {
    require __DIR__ . '/config/puente.php';
    $stmt = $pdo->prepare("SELECT username,email,telefono,direccion,nombre_real,documento_identidad FROM usuarios WHERE id_usuario=? LIMIT 1");
    $stmt->execute([$user['id']]);
    $r = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($r) {
        $profile = array_merge($profile, [
            'username' => $r['username'] ?: $profile['username'],
            'nombre_real' => $r['nombre_real'] ?: ($r['username'] ?: ''),
            'telefono' => $r['telefono'] ?: '',
            'email' => $r['email'] ?: $profile['email'],
            'direccion' => $r['direccion'] ?: '',
            'documento' => $r['documento_identidad'] ?: '',
        ]);
    }
} catch (Throwable $e) {
    $profile = array_merge($profile, $_SESSION['profile_fallback'] ?? []);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $feedback='Sesión expirada. Intenta nuevamente.'; $feedbackType='error'; }
    else {
        $profile['username'] = trim((string)($_POST['username'] ?? ''));
        $profile['nombre_real'] = trim((string)($_POST['nombre_real'] ?? ''));
        $profile['telefono'] = trim((string)($_POST['telefono'] ?? ''));
        $profile['email'] = filter_var(trim((string)($_POST['email'] ?? '')), FILTER_SANITIZE_EMAIL);
        $profile['direccion'] = trim((string)($_POST['direccion'] ?? ''));
        $docPath = $profile['documento'];
        if (!empty($_FILES['documento']['name'])) {
            $allowed = ['pdf'=>'application/pdf','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png'];
            $ext = strtolower(pathinfo($_FILES['documento']['name'], PATHINFO_EXTENSION));
            $size = (int)$_FILES['documento']['size'];
            $mime = mime_content_type($_FILES['documento']['tmp_name']) ?: '';
            if (!isset($allowed[$ext]) || $size > 5*1024*1024) { $feedback='Documento inválido. Usa PDF/JPG/PNG hasta 5MB.'; $feedbackType='error'; }
            elseif ($_FILES['documento']['error'] !== UPLOAD_ERR_OK) { $feedback='No se pudo subir el documento.'; $feedbackType='error'; }
            else {
                $dir = __DIR__ . '/storage/documentos';
                if (!is_dir($dir)) @mkdir($dir, 0775, true);
                if (!is_dir($dir) || !is_writable($dir)) {
                    error_log('cuenta-datos.php: directorio no escribible: ' . $dir);
                    $feedback = 'No se pudo guardar el documento en el servidor.'; $feedbackType = 'error';
                } else {
                    $name = 'doc_' . $user['id'] . '_' . time() . '.' . $ext;
                    if (@move_uploaded_file($_FILES['documento']['tmp_name'], $dir . '/' . $name)) {
                        @chmod($dir . '/' . $name, 0644);
                        $docPath = 'storage/documentos/' . $name;
                    } else {
                        error_log('cuenta-datos.php: fallo move_uploaded_file hacia ' . $dir . '/' . $name);
                        $feedback = 'No se pudo guardar el documento en el servidor.'; $feedbackType = 'error';
                    }
                }
            }
        }
        if ($feedbackType !== 'error') {
            if ($profile['username']==='' || $profile['nombre_real']==='' || $profile['telefono']==='' || $profile['email']==='' || $profile['direccion']==='') {
                $feedback='Completa todos los campos obligatorios (*).'; $feedbackType='error';
            } elseif (!filter_var($profile['email'], FILTER_VALIDATE_EMAIL)) {
                $feedback='Introduce un correo electrónico válido.'; $feedbackType='error';
            } else {
                try {
                    require __DIR__ . '/config/puente.php';
                    $upd = $pdo->prepare("UPDATE usuarios SET username=?, nombre_real=?, telefono=?, email=?, direccion=?, documento_identidad=? WHERE id_usuario=?");
                    $upd->execute([$profile['username'],$profile['nombre_real'],$profile['telefono'],$profile['email'],$profile['direccion'],$docPath,$user['id']]);
                } catch (Throwable $e) { $_SESSION['profile_fallback'] = $profile; }
                $profile['documento'] = $docPath;
                $_SESSION['username'] = $profile['username']; $_SESSION['user_email'] = $profile['email'];
                $feedback = 'Datos actualizados correctamente.';
            }
        }
    }
}

$pageTitle = 'Datos personales | Rutas Express';
$bodyClass = 'page-account';
$extraCss = ['assets/css/pages/public.css', 'assets/css/pages/account.css'];
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/header.php';
?>
<main id="contenido" class="site-main">
  <div class="container account-layout">
    <?php $accountActive='datos'; require __DIR__ . '/includes/account-sidebar.php'; ?>
    <section class="account-main card">
      <div class="account-head">
        <div><h1>Datos personales</h1><p class="account-note">LOS CAMPOS CON (*) SON OBLIGATORIOS.</p><p class="muted">Datos de la cuenta</p></div>
        <a class="btn btn-ghost btn-sm" href="<?= e(base_url('cuenta-datos.php')) ?>">Ver perfil</a>
      </div>
      <?php if ($feedback): ?><div class="form-feedback <?= e($feedbackType) ?>" role="status"><?= e($feedback) ?></div><?php endif; ?>
      <form method="post" action="<?= e(base_url('cuenta-datos.php')) ?>" enctype="multipart/form-data" class="form-stack" novalidate>
        <?= csrf_field() ?>
        <div class="form-row">
          <div class="field"><label for="username">NOMBRE DE USUARIO (*)</label><input id="username" name="username" required value="<?= e($profile['username']) ?>"></div>
          <div class="field"><label for="nombre_real">NOMBRE REAL (*)</label><input id="nombre_real" name="nombre_real" required value="<?= e($profile['nombre_real']) ?>"></div>
        </div>
        <div class="form-row">
          <div class="field"><label for="telefono">TELÉFONO (*)</label><input id="telefono" name="telefono" required value="<?= e($profile['telefono']) ?>"></div>
          <div class="field"><label for="email">CORREO ELECTRÓNICO (*)</label><input id="email" name="email" type="email" required value="<?= e($profile['email']) ?>"></div>
        </div>
        <div class="field"><label for="direccion">TU DIRECCIÓN (*)</label><textarea id="direccion" name="direccion" required><?= e($profile['direccion']) ?></textarea></div>
        <div class="field">
          <p class="upload-title">CARGAR DOCUMENTO DE IDENTIDAD (CÉDULA/PASAPORTE) (*)</p>
          <label class="upload-inline" for="documento"><span class="material-symbols-rounded">upload_file</span><span>+ Selecciona tu documento (PDF/JPG/PNG)</span><input id="documento" name="documento" type="file" accept=".pdf,.jpg,.jpeg,.png"></label>
          <?php if ($profile['documento']): ?><p class="muted text-small">Documento cargado: <?= e(basename($profile['documento'])) ?></p><?php endif; ?>
        </div>
        <div class="account-actions">
          <button type="submit" class="btn btn-primary">Actualizar datos</button>
          <button type="reset" class="btn btn-ghost">× Borrar todo</button>
        </div>
      </form>
    </section>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
