<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/csrf.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/totp.php';

$user = current_user();
if (!$user) {
    header('Location: ' . base_url('login.php'));
    exit();
}

$error = '';
$setupSecret = $_SESSION['2fa_setup_secret'] ?? '';
$mode = 'verify';

try {
    require __DIR__ . '/config/puente.php';
    $stmt = $pdo->prepare("SELECT COALESCE(two_fa_secret,2FA_secret,'') AS secret, COALESCE(two_fa_activo,2FA_activo,0) AS activo FROM usuarios WHERE id_usuario=? LIMIT 1");
    $stmt->execute([$user['id']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['secret'=>'', 'activo'=>0];
    $dbSecret = (string)$row['secret'];
    $dbActive = (int)$row['activo'] === 1;
} catch (Throwable $e) {
    $dbSecret = (string)($_SESSION['2fa_secret_fallback'] ?? '');
    $dbActive = !empty($_SESSION['2fa_active_fallback']);
}

if (isset($_GET['setup'])) {
    $mode = 'setup';
    if ($setupSecret === '') {
        $setupSecret = totp_generate_secret();
        $_SESSION['2fa_setup_secret'] = $setupSecret;
    }
}

if ($mode !== 'setup' && !$dbActive && empty($_SESSION['pending_2fa'])) {
    header('Location: ' . base_url('cuenta-seguridad.php'));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'La sesión del formulario expiró. Intenta nuevamente.';
    } else {
        $code = preg_replace('/\D/', '', (string)($_POST['code'] ?? ''));
        $action = (string)($_POST['action'] ?? 'verify');
        if ($action === 'activate') {
            $secret = (string)($_SESSION['2fa_setup_secret'] ?? '');
            if ($secret === '' || !totp_verify($secret, $code)) {
                $error = 'El código no es válido. Verifica el código e intenta de nuevo.';
                $mode = 'setup';
                $setupSecret = $secret;
            } else {
                try {
                    require __DIR__ . '/config/puente.php';
                    try {
                        $upd = $pdo->prepare("UPDATE usuarios SET two_fa_secret=?, two_fa_activo=1 WHERE id_usuario=?");
                        $upd->execute([$secret, $user['id']]);
                    } catch (Throwable $e) {
                        $upd = $pdo->prepare("UPDATE usuarios SET 2FA_secret=?, 2FA_activo=1 WHERE id_usuario=?");
                        $upd->execute([$secret, $user['id']]);
                    }
                } catch (Throwable $e) {
                    $_SESSION['2fa_secret_fallback'] = $secret;
                    $_SESSION['2fa_active_fallback'] = true;
                }
                unset($_SESSION['2fa_setup_secret'], $_SESSION['pending_2fa']);
                header('Location: ' . base_url('cuenta-seguridad.php?2fa=ok'));
                exit();
            }
        } else {
            $secret = $dbSecret ?: (string)($_SESSION['2fa_secret_fallback'] ?? '');
            if ($secret === '' || !totp_verify($secret, $code)) {
                $error = 'Código incorrecto. Intenta nuevamente.';
            } else {
                $_SESSION['2fa_verified'] = true;
                unset($_SESSION['pending_2fa']);
                $to = (string)($_SESSION['2fa_redirect'] ?? base_url('index.php'));
                unset($_SESSION['2fa_redirect']);
                header('Location: ' . $to);
                exit();
            }
        }
    }
}

$pageTitle = ($mode === 'setup' ? 'Configurar 2FA' : 'Verificación 2FA') . ' | Rutas Express';
$bodyClass = 'auth-page';
$extraCss = ['login.css'];
require_once __DIR__ . '/includes/head.php';
$otpUrl = $mode === 'setup' ? totp_otpauth_url($setupSecret, $user['email']) : '';
$qrUrl = $otpUrl ? 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' . urlencode($otpUrl) : '';
?>
<div class="split-layout">
  <aside class="left-panel">
    <img class="brand-logo" src="assets/LOGO CORTO BLANCO 3.1.svg" alt="Rutas Express">
    <div class="hero-text">
      <h1>Seguridad<br>en tu cuenta</h1>
      <p><?= $mode === 'setup' ? 'Activa la autenticación en dos factores para proteger tus reservas.' : 'Confirma tu identidad para continuar.' ?></p>
    </div>
    <img class="bus-img" src="assets/bus.png" alt="Autobús Rutas Express">
  </aside>
  <main class="right-panel">
    <div class="form-container">
      <div class="form-header">
        <h2><?= $mode === 'setup' ? 'Configurar 2FA' : 'Verificación en dos pasos' ?></h2>
        <p><?= $mode === 'setup' ? 'Escanea el QR con tu app de autenticación e introduce el código.' : 'Introduce el código de 6 dígitos de tu app de autenticación.' ?></p>
      </div>
      <?php if ($error): ?><div class="alert-error"><?= e($error) ?></div><?php endif; ?>
      <?php if ($mode === 'setup'): ?>
        <div style="text-align:center;margin-bottom:1rem;">
          <?php if ($qrUrl): ?><img src="<?= e($qrUrl) ?>" alt="Código QR 2FA" width="180" height="180" style="margin:0 auto;border-radius:12px;background:#fff;padding:8px;"><?php endif; ?>
          <p style="font-size:.8rem;color:#6B7280;margin-top:.5rem;word-break:break-all;">Secreto: <?= e($setupSecret) ?></p>
        </div>
      <?php endif; ?>
      <form method="post" action="<?= e(base_url('2fa.php' . ($mode === 'setup' ? '?setup=1' : ''))) ?>" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $mode === 'setup' ? 'activate' : 'verify' ?>">
        <div class="form-group">
          <label for="code">Código de verificación</label>
          <div class="input-wrapper">
            <span class="material-symbols-rounded input-icon" aria-hidden="true">pin</span>
            <input type="text" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required placeholder="000000" style="letter-spacing:.3em;font-weight:700;text-align:center;">
          </div>
        </div>
        <button type="submit" class="btn-submit"><?= $mode === 'setup' ? 'Activar 2FA' : 'Verificar código' ?></button>
      </form>
      <p class="bottom-text"><a href="<?= e(base_url($mode === 'setup' ? 'cuenta-seguridad.php' : 'logout.php')) ?>"><?= $mode === 'setup' ? 'Volver a seguridad' : 'Cerrar sesión' ?></a></p>
    </div>
  </main>
</div>
<script src="<?= e(asset_url('assets/js/main.js')) ?>" defer></script>
</body>
</html>
