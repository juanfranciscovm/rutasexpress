<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/csrf.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/totp.php';
require_login();

$user = current_user();
$feedback = ''; $feedbackType = 'success';
if (isset($_GET['2fa']) && $_GET['2fa'] === 'ok') { $feedback = 'Autenticación en dos factores activada correctamente.'; }

$twoFaActive = !empty($_SESSION['2fa_active_fallback']);
$email = $user['email'];
try {
    require __DIR__ . '/config/puente.php';
    $stmt = $pdo->prepare("SELECT email, COALESCE(two_fa_activo,2FA_activo,0) AS activo FROM usuarios WHERE id_usuario=? LIMIT 1");
    $stmt->execute([$user['id']]);
    $r = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($r) { $email = $r['email']; $twoFaActive = (int)$r['activo'] === 1; }
} catch (Throwable $e) {}

if (!isset($_SESSION['devices'])) {
    $_SESSION['devices'] = [
        ['id'=>'dev1','name'=>'Este dispositivo','ua'=>substr((string)($_SERVER['HTTP_USER_AGENT'] ?? 'Navegador web'),0,60),'time'=>date('Y-m-d H:i'),'current'=>true],
    ];
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $feedback='Sesión expirada.'; $feedbackType='error'; }
    else {
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'change_password') {
            $cur = (string)($_POST['current_password'] ?? '');
            $new = (string)($_POST['new_password'] ?? '');
            $conf = (string)($_POST['confirm_password'] ?? '');
            if (strlen($new) < 8 || $new !== $conf) { $feedback='La nueva contraseña debe tener al menos 8 caracteres y coincidir.'; $feedbackType='error'; }
            else {
                try {
                    require __DIR__ . '/config/puente.php';
                    $stmt = $pdo->prepare("SELECT password_hash FROM usuarios WHERE id_usuario=? LIMIT 1");
                    $stmt->execute([$user['id']]);
                    $row = $stmt->fetch(PDO::FETCH_ASSOC);
                    if (!$row || !password_verify($cur, $row['password_hash'])) { $feedback='La contraseña actual no es correcta.'; $feedbackType='error'; }
                    else { $pdo->prepare("UPDATE usuarios SET password_hash=? WHERE id_usuario=?")->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]); $feedback='Contraseña actualizada.'; }
                } catch (Throwable $e) { $feedback='No se pudo actualizar la contraseña en este entorno.'; $feedbackType='error'; }
            }
        } elseif ($action === 'change_email') {
            $newEmail = filter_var(trim((string)($_POST['new_email'] ?? '')), FILTER_SANITIZE_EMAIL);
            $pass = (string)($_POST['email_password'] ?? '');
            if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) { $feedback='Correo electrónico inválido.'; $feedbackType='error'; }
            else {
                try {
                    require __DIR__ . '/config/puente.php';
                    $stmt = $pdo->prepare("SELECT password_hash FROM usuarios WHERE id_usuario=? LIMIT 1");
                    $stmt->execute([$user['id']]); $row = $stmt->fetch(PDO::FETCH_ASSOC);
                    if (!$row || !password_verify($pass, $row['password_hash'])) { $feedback='Contraseña incorrecta para confirmar cambio de correo.'; $feedbackType='error'; }
                    else { $pdo->prepare("UPDATE usuarios SET email=? WHERE id_usuario=?")->execute([$newEmail,$user['id']]); $_SESSION['user_email']=$newEmail; $email=$newEmail; $feedback='Correo actualizado.'; }
                } catch (Throwable $e) { $feedback='No se pudo actualizar el correo.'; $feedbackType='error'; }
            }
        } elseif ($action === 'disable_2fa') {
            try { require __DIR__ . '/config/puente.php'; $pdo->prepare("UPDATE usuarios SET two_fa_activo=0, two_fa_secret=NULL WHERE id_usuario=?")->execute([$user['id']]); } catch (Throwable $e) {}
            $_SESSION['2fa_active_fallback'] = false; $_SESSION['2fa_secret_fallback'] = ''; $twoFaActive = false; $feedback='2FA desactivada.';
        } elseif ($action === 'logout_device') {
            $dev = (string)($_POST['device_id'] ?? '');
            $_SESSION['devices'] = array_values(array_filter($_SESSION['devices'], fn($d)=>$d['id']!==$dev || !empty($d['current'])));
            $feedback = 'Sesión del dispositivo cerrada.';
        }
    }
}

$pageTitle = 'Acceso y seguridad | Rutas Express';
$bodyClass = 'page-account';
$extraCss = ['assets/css/pages/public.css', 'assets/css/pages/account.css'];
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/header.php';
?>
<main id="contenido" class="site-main">
  <div class="container account-layout">
    <?php $accountActive='seguridad'; require __DIR__ . '/includes/account-sidebar.php'; ?>
    <section class="account-main card">
      <div class="account-head"><div><h1>Acceso y seguridad</h1><p class="muted">Gestiona tu contraseña, correo, 2FA y dispositivos.</p></div></div>
      <?php if ($feedback): ?><div class="form-feedback <?= e($feedbackType) ?>" role="status"><?= e($feedback) ?></div><?php endif; ?>

      <div class="security-block">
        <h2>Inicio de sesión</h2>
        <div class="security-row">
          <div><strong>Contraseña</strong><p class="muted">Actualiza tu contraseña periódicamente.</p></div>
          <details><summary class="btn btn-ghost btn-sm">Cambiar contraseña</summary>
            <form method="post" class="form-stack" style="margin-top:1rem;min-width:min(320px,100%);"><?= csrf_field() ?><input type="hidden" name="action" value="change_password">
              <div class="field"><label for="current_password">Contraseña actual</label><input id="current_password" name="current_password" type="password" required></div>
              <div class="field"><label for="new_password">Nueva contraseña</label><input id="new_password" name="new_password" type="password" minlength="8" required></div>
              <div class="field"><label for="confirm_password">Confirmar nueva contraseña</label><input id="confirm_password" name="confirm_password" type="password" minlength="8" required></div>
              <button class="btn btn-primary btn-sm" type="submit">Guardar contraseña</button>
            </form>
          </details>
        </div>
        <div class="security-row">
          <div><strong>Correo electrónico asociado</strong><p class="muted"><?= e($email) ?></p></div>
          <details><summary class="btn btn-ghost btn-sm">Cambiar correo electrónico</summary>
            <form method="post" class="form-stack" style="margin-top:1rem;min-width:min(320px,100%);"><?= csrf_field() ?><input type="hidden" name="action" value="change_email">
              <div class="field"><label for="new_email">Nuevo correo</label><input id="new_email" name="new_email" type="email" required></div>
              <div class="field"><label for="email_password">Contraseña actual</label><input id="email_password" name="email_password" type="password" required></div>
              <button class="btn btn-primary btn-sm" type="submit">Guardar correo</button>
            </form>
          </details>
        </div>
        <div class="security-row">
          <div><strong>Autenticación en dos factores (2FA)</strong><p class="muted">Estado: <span style="color:<?= $twoFaActive ? '#22C55E' : '#B45309' ?>;font-weight:700;"><?= $twoFaActive ? 'Activado' : 'Desactivado' ?></span></p></div>
          <?php if ($twoFaActive): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="disable_2fa"><button class="btn btn-ghost btn-sm" type="submit">Desactivar 2FA</button></form>
          <?php else: ?>
            <a class="btn btn-primary btn-sm" href="<?= e(base_url('2fa.php?setup=1')) ?>">Configurar 2FA</a>
          <?php endif; ?>
        </div>
      </div>

      <div class="security-block">
        <h2>Historial de dispositivos</h2>
        <?php foreach ($_SESSION['devices'] as $dev): ?>
          <div class="security-row">
            <div><strong><?= e($dev['name']) ?></strong><p class="muted"><?= e($dev['ua']) ?> · <?= e($dev['time']) ?></p></div>
            <?php if (empty($dev['current'])): ?>
              <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="logout_device"><input type="hidden" name="device_id" value="<?= e($dev['id']) ?>"><button class="btn btn-ghost btn-sm" type="submit">Cerrar sesión</button></form>
            <?php else: ?><span class="muted" style="font-size:.85rem;">Sesión actual</span><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
