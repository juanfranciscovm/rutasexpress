<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/csrf.php';
require_once __DIR__ . '/config/auth.php';
require_login();

require_once __DIR__ . '/config/puente.php';

$userId = (int) $_SESSION['user_id'];
$success = '';
$error = '';
$pwSuccess = '';
$pwError = '';
$docSuccess = '';
$docError = '';

// ── Cargar datos actuales del usuario ────────────────────────────────
$stmt = $pdo->prepare("SELECT id_usuario, username, email, nombre_completo, telefono, ciudad, direccion, id_rol, rol, creado_en FROM usuarios WHERE id_usuario = ? LIMIT 1");
$stmt->execute([$userId]);
$userData = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$userData) {
    logout_user();
    header('Location: ' . base_url('login.php'));
    exit();
}

// ── Cargar último documento de identidad ─────────────────────────────
$docStmt = $pdo->prepare("SELECT id, tipo_documento, numero_documento, archivo_ruta, mime_type, tamano_bytes, creado_en FROM documentos_identidad WHERE usuario_id = ? ORDER BY id DESC LIMIT 1");
$docStmt->execute([$userId]);
$docData = $docStmt->fetch(PDO::FETCH_ASSOC);

// ── POST: Guardar datos personales ───────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_profile'])) {
    if (!verify_csrf()) {
        $error = 'La sesión del formulario expiró. Intenta de nuevo.';
    } else {
        $newName    = trim((string) ($_POST['nombre_completo'] ?? ''));
        $newUser    = trim((string) ($_POST['username'] ?? ''));
        $newEmail   = trim((string) ($_POST['email'] ?? ''));
        $newPhone   = trim((string) ($_POST['telefono'] ?? ''));
        $newCity    = trim((string) ($_POST['ciudad'] ?? ''));
        $newAddr    = trim((string) ($_POST['direccion'] ?? ''));

        if ($newUser === '' || $newEmail === '') {
            $error = 'Nombre de usuario y correo electrónico son obligatorios.';
        } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            $error = 'Ingresa un correo electrónico válido.';
        } else {
            // Verificar unicidad del email
            $chk = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE email = ? AND id_usuario <> ? LIMIT 1");
            $chk->execute([$newEmail, $userId]);
            if ($chk->fetch()) {
                $error = 'Ese correo electrónico ya pertenece a otra cuenta.';
            } else {
                $upd = $pdo->prepare("UPDATE usuarios SET nombre_completo = ?, username = ?, email = ?, telefono = ?, ciudad = ?, direccion = ? WHERE id_usuario = ?");
                $upd->execute([$newName ?: null, $newUser, $newEmail, $newPhone ?: null, $newCity ?: null, $newAddr ?: null, $userId]);
                // Actualizar sesión de inmediato
                $_SESSION['username'] = $newUser;
                $_SESSION['user_email'] = $newEmail;
                $userData['nombre_completo'] = $newName;
                $userData['username'] = $newUser;
                $userData['email'] = $newEmail;
                $userData['telefono'] = $newPhone;
                $userData['ciudad'] = $newCity;
                $userData['direccion'] = $newAddr;
                $success = 'Datos personales actualizados correctamente.';
            }
        }
    }
}

// ── POST: Cambiar contraseña ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_password'])) {
    if (!verify_csrf()) {
        $pwError = 'La sesión del formulario expiró. Intenta de nuevo.';
    } else {
        $curPw  = (string) ($_POST['current_password'] ?? '');
        $newPw  = (string) ($_POST['new_password'] ?? '');
        $confPw = (string) ($_POST['confirm_password'] ?? '');
        // Obtener hash actual
        $hashStmt = $pdo->prepare("SELECT password_hash FROM usuarios WHERE id_usuario = ? LIMIT 1");
        $hashStmt->execute([$userId]);
        $currentHash = (string) $hashStmt->fetchColumn();

        if (!password_verify($curPw, $currentHash)) {
            $pwError = 'La contraseña actual es incorrecta.';
        } elseif (strlen($newPw) < 6) {
            $pwError = 'La nueva contraseña debe tener al menos 6 caracteres.';
        } elseif ($newPw !== $confPw) {
            $pwError = 'La nueva contraseña y su confirmación no coinciden.';
        } else {
            $newHash = password_hash($newPw, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE usuarios SET password_hash = ? WHERE id_usuario = ?")->execute([$newHash, $userId]);
            $pwSuccess = 'Contraseña actualizada correctamente.';
        }
    }
}

// ── POST: Subir / reemplazar documento de identidad ──────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_document'])) {
    if (!verify_csrf()) {
        $docError = 'La sesión del formulario expiró. Intenta de nuevo.';
    } else {
        $docTipo   = trim((string) ($_POST['doc_tipo'] ?? ''));
        $docNumero = trim((string) ($_POST['doc_numero'] ?? ''));
        $hasFile   = !empty($_FILES['doc_archivo']) && ($_FILES['doc_archivo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        if (!in_array($docTipo, ['Cédula / DNI', 'Pasaporte'], true)) {
            $docError = 'Selecciona un tipo de documento válido.';
        } elseif (strlen($docNumero) < 5 || strlen($docNumero) > 40) {
            $docError = 'Ingresa un número de documento válido (entre 5 y 40 caracteres).';
        } elseif (!$hasFile && !$docData) {
            $docError = 'Selecciona un archivo de imagen o PDF de tu documento.';
        } elseif (!$hasFile && $docData) {
            // Solo actualizar tipo y número manteniendo el archivo existente
            $pdo->prepare("UPDATE documentos_identidad SET tipo_documento = ?, numero_documento = ? WHERE id = ? AND usuario_id = ?")
                ->execute([$docTipo, $docNumero, (int) $docData['id'], $userId]);
            $docStmt->execute([$userId]);
            $docData = $docStmt->fetch(PDO::FETCH_ASSOC);
            $docSuccess = 'Datos del documento de identidad actualizados correctamente.';
        } elseif (($_FILES['doc_archivo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $docError = 'Error al recibir el archivo. Verifica que no supere los 5 MB.';
        } else {
            $file = $_FILES['doc_archivo'];
            $maxBytes = 5 * 1024 * 1024;
            if ((int) $file['size'] <= 0 || (int) $file['size'] > $maxBytes) {
                $docError = 'El archivo no puede superar los 5 MB.';
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = (string) $finfo->file($file['tmp_name']);
                $extMap = [
                    'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf',
                ];
                if (!isset($extMap[$mime])) {
                    $docError = 'Formato no permitido. Usa JPG, PNG, WebP o PDF.';
                } else {
                    $uploadDir = __DIR__ . '/uploads/documentos';
                    if (!is_dir($uploadDir)) {
                        @mkdir($uploadDir, 0775, true);
                    }
                    if (!is_dir($uploadDir) || !is_writable($uploadDir)) {
                        error_log('perfil.php: directorio de documentos no escribible: ' . $uploadDir);
                        $docError = 'El servidor no tiene permisos para guardar el documento en este momento. Intenta más tarde.';
                    } else {
                        $fileName = 'doc_' . $userId . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $extMap[$mime];
                        $destPath = $uploadDir . '/' . $fileName;
                        if (!@move_uploaded_file($file['tmp_name'], $destPath)) {
                            error_log('perfil.php: fallo move_uploaded_file hacia ' . $destPath);
                            $docError = 'No se pudo guardar el archivo en el servidor.';
                        } else {
                            @chmod($destPath, 0644);
                            $relPath = 'uploads/documentos/' . $fileName;
                            // Eliminar archivo anterior del disco
                            if ($docData && !empty($docData['archivo_ruta'])) {
                                $oldPath = __DIR__ . '/' . $docData['archivo_ruta'];
                                if (is_file($oldPath)) @unlink($oldPath);
                            }
                            // Insertar nuevo registro (o reemplazar)
                            if ($docData) {
                                $pdo->prepare("UPDATE documentos_identidad SET tipo_documento = ?, numero_documento = ?, archivo_ruta = ?, mime_type = ?, tamano_bytes = ?, creado_en = NOW() WHERE id = ?")
                                    ->execute([$docTipo, $docNumero, $relPath, $mime, (int) $file['size'], (int) $docData['id']]);
                                $_SESSION['re_last_doc_id'] = (int) $docData['id'];
                            } else {
                                $pdo->prepare("INSERT INTO documentos_identidad (usuario_id, tipo_documento, numero_documento, archivo_ruta, mime_type, tamano_bytes) VALUES (?, ?, ?, ?, ?, ?)")
                                    ->execute([$userId, $docTipo, $docNumero, $relPath, $mime, (int) $file['size']]);
                                $_SESSION['re_last_doc_id'] = (int) $pdo->lastInsertId();
                            }
                            // Recargar datos del documento
                            $docStmt->execute([$userId]);
                            $docData = $docStmt->fetch(PDO::FETCH_ASSOC);
                            $docSuccess = 'Documento de identidad actualizado correctamente.';
                        }
                    }
                }
            }
        }
    }
}

// ── Preparar vista ───────────────────────────────────────────────────
$displayName = $userData['nombre_completo'] ?: $userData['username'];
$initials = '';
$parts = preg_split('/\s+/', $displayName);
if (count($parts) >= 2) {
    $initials = mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
} else {
    $initials = mb_strtoupper(mb_substr($displayName, 0, 2));
}

$rolLabel = match ((int) $userData['id_rol']) {
    3 => 'Administrador',
    2 => 'Vendedor',
    default => 'Cliente',
};

$pageTitle = 'Mi perfil | Rutas Express';
$bodyClass = 'page-perfil';
$extraCss = ['assets/css/pages/public.css', 'assets/css/pages/perfil.css'];
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/header.php';
?>
<main id="contenido" class="site-main">
  <div class="container perfil-layout">

    <!-- ═══ Columna izquierda: Resumen ═══ -->
    <aside class="perfil-sidebar">
      <div class="card perfil-card-summary">
        <div class="perfil-avatar" aria-hidden="true"><?= e($initials) ?></div>
        <h1 class="perfil-name"><?= e($displayName) ?></h1>
        <p class="perfil-email"><?= e($userData['email']) ?></p>
        <span class="perfil-role-badge"><?= e($rolLabel) ?></span>
        <p class="perfil-since">Miembro desde <?= date('d/m/Y', strtotime((string) $userData['creado_en'])) ?></p>

        <nav class="perfil-quick-links">
          <a class="btn btn-secondary perfil-quick-btn" href="<?= e(base_url('mis-reservas.php')) ?>">
            <span class="material-symbols-rounded" aria-hidden="true">confirmation_number</span>
            Mis reservas
          </a>
        </nav>

        <hr class="perfil-divider">

        <a class="btn perfil-logout-btn" href="<?= e(base_url('logout.php')) ?>">
          <span class="material-symbols-rounded" aria-hidden="true">logout</span>
          Cerrar sesión
        </a>
      </div>
    </aside>

    <!-- ═══ Columna derecha: Secciones editables ═══ -->
    <div class="perfil-main">

      <!-- ── 1. Información personal ────────────────────── -->
      <section class="card perfil-section" aria-labelledby="sec-info">
        <h2 id="sec-info" class="perfil-section-title">
          <span class="material-symbols-rounded" aria-hidden="true">person</span>
          Información personal y dirección
        </h2>

        <?php if ($success): ?>
          <div class="perfil-alert is-success" role="alert"><?= e($success) ?></div>
        <?php elseif ($error): ?>
          <div class="perfil-alert is-error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" class="perfil-form" autocomplete="off">
          <?= csrf_field() ?>
          <input type="hidden" name="action_profile" value="1">

          <div class="perfil-form-grid">
            <div class="perfil-field">
              <label for="pNombreCompleto">Nombre completo</label>
              <input id="pNombreCompleto" name="nombre_completo" type="text" value="<?= e($userData['nombre_completo'] ?? '') ?>" placeholder="Ej. Juan Pérez">
            </div>
            <div class="perfil-field">
              <label for="pUsername">Nombre de usuario <span class="perfil-req">*</span></label>
              <input id="pUsername" name="username" type="text" required value="<?= e($userData['username']) ?>">
            </div>
            <div class="perfil-field">
              <label for="pEmail">Correo electrónico <span class="perfil-req">*</span></label>
              <input id="pEmail" name="email" type="email" required value="<?= e($userData['email']) ?>">
            </div>
            <div class="perfil-field">
              <label for="pTelefono">Teléfono de contacto</label>
              <input id="pTelefono" name="telefono" type="tel" value="<?= e($userData['telefono'] ?? '') ?>" placeholder="Ej. +58 412-1234567">
            </div>
            <div class="perfil-field">
              <label for="pCiudad">Ciudad / Estado</label>
              <input id="pCiudad" name="ciudad" type="text" value="<?= e($userData['ciudad'] ?? '') ?>" placeholder="Ej. Puerto La Cruz, Anzoátegui">
            </div>
            <div class="perfil-field is-full">
              <label for="pDireccion">Dirección de domicilio</label>
              <input id="pDireccion" name="direccion" type="text" value="<?= e($userData['direccion'] ?? '') ?>" placeholder="Ej. Av. Municipal, Edif. Torre Norte, Piso 3">
            </div>
          </div>

          <div class="perfil-form-actions">
            <button type="submit" class="btn btn-primary">
              <span class="material-symbols-rounded" aria-hidden="true">save</span>
              Guardar cambios
            </button>
          </div>
        </form>
      </section>

      <!-- ── 2. Documento de identidad ──────────────────── -->
      <section class="card perfil-section" aria-labelledby="sec-doc">
        <h2 id="sec-doc" class="perfil-section-title">
          <span class="material-symbols-rounded" aria-hidden="true">badge</span>
          Documento de identidad (DNI / Pasaporte)
        </h2>

        <?php if ($docSuccess): ?>
          <div class="perfil-alert is-success" role="alert"><?= e($docSuccess) ?></div>
        <?php elseif ($docError): ?>
          <div class="perfil-alert is-error" role="alert"><?= e($docError) ?></div>
        <?php endif; ?>

        <?php if ($docData):
          $docUrl = base_url('api/ver_documento.php?id=' . (int) $docData['id']);
          $docDownloadUrl = base_url('api/ver_documento.php?id=' . (int) $docData['id'] . '&download=1');
          $isImageDoc = str_starts_with((string) $docData['mime_type'], 'image/');
        ?>
          <span class="perfil-doc-status is-ok">
            <span class="material-symbols-rounded" aria-hidden="true">verified</span>
            Documento cargado y listo para comprar boletos
          </span>

          <div class="perfil-doc-current">
            <div class="perfil-doc-preview">
              <?php if ($isImageDoc): ?>
                <a href="<?= e($docUrl) ?>" class="perfil-doc-thumb-link" data-doc-modal-trigger="<?= e($docUrl) ?>" aria-label="Ampliar documento de identidad">
                  <img src="<?= e($docUrl) ?>" alt="Documento de identidad" class="perfil-doc-thumb">
                </a>
              <?php else: ?>
                <div class="perfil-doc-pdf-icon">
                  <span class="material-symbols-rounded" aria-hidden="true">picture_as_pdf</span>
                  <span>PDF</span>
                </div>
              <?php endif; ?>
            </div>
            <div class="perfil-doc-info">
              <div class="perfil-doc-meta">
                <p><strong>Tipo:</strong> <?= e($docData['tipo_documento']) ?></p>
                <p><strong>Número:</strong> <?= e($docData['numero_documento']) ?></p>
                <p><strong>Cargado:</strong> <?= date('d/m/Y H:i', strtotime((string) $docData['creado_en'])) ?></p>
                <p><strong>Tamaño:</strong> <?= number_format((int) $docData['tamano_bytes'] / 1024, 1) ?> KB</p>
              </div>
              <div class="perfil-doc-actions">
                <?php if ($isImageDoc): ?>
                  <a class="btn btn-secondary" href="<?= e($docUrl) ?>" target="_blank" rel="noopener" data-doc-modal-trigger="<?= e($docUrl) ?>">
                    <span class="material-symbols-rounded" aria-hidden="true">visibility</span>
                    Ver documento
                  </a>
                <?php else: ?>
                  <a class="btn btn-secondary" href="<?= e($docUrl) ?>" target="_blank" rel="noopener">
                    <span class="material-symbols-rounded" aria-hidden="true">open_in_new</span>
                    Abrir PDF
                  </a>
                  <a class="btn btn-ghost" href="<?= e($docDownloadUrl) ?>">
                    <span class="material-symbols-rounded" aria-hidden="true">download</span>
                    Descargar PDF
                  </a>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <hr class="perfil-divider">
          <p class="perfil-doc-replace-label">Actualizar datos o reemplazar archivo:</p>
        <?php else: ?>
          <span class="perfil-doc-status is-missing">
            <span class="material-symbols-rounded" aria-hidden="true">info</span>
            Sin documento cargado
          </span>
          <p class="perfil-doc-empty">Aún no has subido un documento de identidad. Es necesario para comprar boletos.</p>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="perfil-form">
          <?= csrf_field() ?>
          <input type="hidden" name="action_document" value="1">

          <div class="perfil-form-grid">
            <div class="perfil-field">
              <label for="pDocTipo">Tipo de documento</label>
              <select id="pDocTipo" name="doc_tipo" required>
                <option value="">Seleccionar...</option>
                <option value="Cédula / DNI" <?= ($docData && $docData['tipo_documento'] === 'Cédula / DNI') ? 'selected' : '' ?>>Cédula / DNI</option>
                <option value="Pasaporte" <?= ($docData && $docData['tipo_documento'] === 'Pasaporte') ? 'selected' : '' ?>>Pasaporte</option>
              </select>
            </div>
            <div class="perfil-field">
              <label for="pDocNumero">Número de documento</label>
              <input id="pDocNumero" name="doc_numero" type="text" required value="<?= e($docData['numero_documento'] ?? '') ?>" placeholder="Ej. V-26.418.920">
            </div>
            <div class="perfil-field is-full">
              <label for="pDocArchivo"><?= $docData ? 'Nuevo archivo (opcional para reemplazar · JPG, PNG, WebP o PDF · máx 5 MB)' : 'Archivo (JPG, PNG, WebP o PDF · máx 5 MB)' ?></label>
              <input id="pDocArchivo" name="doc_archivo" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" <?= $docData ? '' : 'required' ?>>
            </div>
          </div>

          <div class="perfil-form-actions">
            <button type="submit" class="btn btn-primary">
              <span class="material-symbols-rounded" aria-hidden="true">upload_file</span>
              <?= $docData ? 'Actualizar documento' : 'Subir documento' ?>
            </button>
          </div>
        </form>
      </section>

      <!-- ── 3. Seguridad y contraseña ──────────────────── -->
      <section class="card perfil-section" aria-labelledby="sec-pw">
        <h2 id="sec-pw" class="perfil-section-title">
          <span class="material-symbols-rounded" aria-hidden="true">lock</span>
          Seguridad — Cambio de contraseña
        </h2>

        <?php if ($pwSuccess): ?>
          <div class="perfil-alert is-success" role="alert"><?= e($pwSuccess) ?></div>
        <?php elseif ($pwError): ?>
          <div class="perfil-alert is-error" role="alert"><?= e($pwError) ?></div>
        <?php endif; ?>

        <form method="post" class="perfil-form" autocomplete="off">
          <?= csrf_field() ?>
          <input type="hidden" name="action_password" value="1">

          <div class="perfil-form-grid perfil-form-grid-narrow">
            <div class="perfil-field is-full">
              <label for="pCurPw">Contraseña actual</label>
              <div class="perfil-pw-wrap">
                <input id="pCurPw" name="current_password" type="password" required autocomplete="current-password">
                <button type="button" class="perfil-pw-toggle" data-toggle-pw="pCurPw" aria-label="Mostrar contraseña">
                  <span class="material-symbols-rounded" aria-hidden="true">visibility</span>
                </button>
              </div>
            </div>
            <div class="perfil-field">
              <label for="pNewPw">Nueva contraseña</label>
              <div class="perfil-pw-wrap">
                <input id="pNewPw" name="new_password" type="password" required minlength="6" autocomplete="new-password">
                <button type="button" class="perfil-pw-toggle" data-toggle-pw="pNewPw" aria-label="Mostrar contraseña">
                  <span class="material-symbols-rounded" aria-hidden="true">visibility</span>
                </button>
              </div>
            </div>
            <div class="perfil-field">
              <label for="pConfPw">Confirmar nueva contraseña</label>
              <div class="perfil-pw-wrap">
                <input id="pConfPw" name="confirm_password" type="password" required minlength="6" autocomplete="new-password">
                <button type="button" class="perfil-pw-toggle" data-toggle-pw="pConfPw" aria-label="Mostrar contraseña">
                  <span class="material-symbols-rounded" aria-hidden="true">visibility</span>
                </button>
              </div>
            </div>
          </div>

          <div class="perfil-form-actions">
            <button type="submit" class="btn btn-primary">
              <span class="material-symbols-rounded" aria-hidden="true">key</span>
              Actualizar contraseña
            </button>
          </div>
        </form>
      </section>
    </div>
  </div>
</main>

<div id="perfilDocModal" class="perfil-doc-modal" hidden role="dialog" aria-modal="true" aria-labelledby="perfilDocModalTitle">
  <div class="perfil-doc-modal-card">
    <div class="perfil-doc-modal-head">
      <h3 id="perfilDocModalTitle">Documento de identidad</h3>
      <button type="button" class="perfil-doc-modal-close" data-doc-modal-close aria-label="Cerrar vista previa">
        <span class="material-symbols-rounded" aria-hidden="true">close</span>
      </button>
    </div>
    <div class="perfil-doc-modal-body">
      <img id="perfilDocModalImg" src="" alt="Vista previa del documento de identidad">
    </div>
    <div class="perfil-doc-modal-foot">
      <a id="perfilDocModalExternal" class="btn btn-secondary btn-sm" href="#" target="_blank" rel="noopener">Abrir en pestaña nueva</a>
      <button type="button" class="btn btn-ghost btn-sm" data-doc-modal-close>Cerrar</button>
    </div>
  </div>
</div>

<script>
document.querySelectorAll('[data-toggle-pw]').forEach(btn => {
  btn.addEventListener('click', () => {
    const input = document.getElementById(btn.dataset.togglePw);
    if (!input) return;
    const isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';
    btn.querySelector('.material-symbols-rounded').textContent = isPassword ? 'visibility_off' : 'visibility';
  });
});

(function () {
  const modal = document.getElementById('perfilDocModal');
  const modalImg = document.getElementById('perfilDocModalImg');
  const modalExt = document.getElementById('perfilDocModalExternal');
  if (!modal || !modalImg || !modalExt) return;

  function closeModal() {
    modal.hidden = true;
    modalImg.src = '';
  }

  document.querySelectorAll('[data-doc-modal-trigger]').forEach(el => {
    el.addEventListener('click', (e) => {
      e.preventDefault();
      const url = el.getAttribute('data-doc-modal-trigger');
      if (!url) return;
      modalImg.src = url;
      modalExt.href = url;
      modal.hidden = false;
    });
  });

  modal.querySelectorAll('[data-doc-modal-close]').forEach(btn => {
    btn.addEventListener('click', closeModal);
  });

  modal.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !modal.hidden) closeModal();
  });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
