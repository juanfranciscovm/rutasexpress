<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/csrf.php';
require_once __DIR__ . '/config/auth.php';

if (is_logged_in()) {
    header('Location: ' . base_url('index.php'));
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'La sesión del formulario expiró. Intenta nuevamente.';
    } else {
        $email    = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
        $password = trim($_POST['password'] ?? '');

        if (empty($email) || empty($password)) {
            $error = 'Por favor completa todos los campos.';
        } else {
            try {
                require_once __DIR__ . '/config/puente.php';
                $stmt = $pdo->prepare(
                    "SELECT id_usuario, username, email, password_hash, id_rol, 
                            COALESCE(2FA_activo, two_fa_activo, 0) AS two_fa_activo
                     FROM usuarios WHERE email = ? LIMIT 1"
                );
                $stmt->execute([$email]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user && password_verify($password, $user['password_hash'])) {
                    login_user($user);
                    if ((int)($user['two_fa_activo'] ?? 0) === 1) {
                        $_SESSION['pending_2fa'] = true;
                        $_SESSION['2fa_verified'] = false;
                        header('Location: ' . base_url('2fa.php'));
                        exit();
                    }
                    $_SESSION['2fa_verified'] = true;
                    header('Location: ' . base_url('index.php'));
                    exit();
                }
                $error = 'Credenciales inválidas';
            } catch (PDOException $e) {
                try {
                    require_once __DIR__ . '/config/puente.php';
                    $stmt = $pdo->prepare("SELECT id_usuario, username, email, password_hash, id_rol FROM usuarios WHERE email = ? LIMIT 1");
                    $stmt->execute([$email]);
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($user && password_verify($password, $user['password_hash'])) {
                        login_user($user);
                        $_SESSION['2fa_verified'] = true;
                        header('Location: ' . base_url('index.php'));
                        exit();
                    }
                    $error = 'Credenciales inválidas';
                } catch (PDOException $e2) {
                    $error = 'Error de conexión con el servidor.';
                }
            }
        }
    }
}
?>

<?php
$pageTitle = 'Iniciar sesión — Rutas Express';
$pageDescription = 'Accede a tu cuenta de Rutas Express para gestionar tus reservas.';
$bodyClass = 'auth-page';
$extraCss = ['assets/css/pages/auth.css'];
require_once __DIR__ . '/includes/head.php';
?>

<div class="split-layout">
    <aside class="left-panel">
        <img class="brand-logo" src="<?= e(base_url('assets/LOGO CORTO BLANCO 3.1.svg')) ?>" alt="Rutas Express">

        <div class="hero-text">
            <h1>¡Bienvenido a<br>Rutas Express!</h1>
            <p><?= e(APP_SLOGAN) ?>.</p>
        </div>

        <img class="bus-img" src="<?= e(base_url('assets/bus.png')) ?>" alt="Autobús Rutas Express">
    </aside>

    <main class="right-panel">
        <div class="form-container">
            <div class="form-header">
                <h2>¡Hola de nuevo!</h2>
                <p>Busca tu mejor destino al mejor precio</p>
            </div>

            <?php if ($error): ?>
                <div class="alert-error">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e(base_url('login.php')) ?>" novalidate>
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="email">Correo electrónico o teléfono</label>
                    <div class="input-wrapper">
                        <span class="material-symbols-rounded input-icon" aria-hidden="true">mail</span>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            autocomplete="email"
                            required
                            placeholder="Introduce tu correo o teléfono"
                            value="<?= e((string)($_POST['email'] ?? '')) ?>"
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <div class="input-wrapper password-wrapper">
                        <span class="material-symbols-rounded input-icon" aria-hidden="true">lock</span>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            autocomplete="current-password"
                            required
                            placeholder="Introduce tu contraseña"
                        >
                        <button type="button" class="toggle-password" onclick="togglePass()" aria-label="Mostrar contraseña">
                            <span class="material-symbols-rounded" id="eyeIcon" aria-hidden="true">visibility_off</span>
                        </button>
                    </div>
                    <a href="#" class="forgot-link">¿Olvidaste tu contraseña?</a>
                </div>

                <button type="submit" class="btn-submit">Iniciar sesión</button>
            </form>

            <div class="divider">
                <span>o accede con otra cuenta</span>
            </div>

            <button type="button" class="btn-google">
                <img width="16" height="16" src="<?= e(base_url('assets/google.png')) ?>" alt="Google">
                Iniciar sesión con Google
            </button>
        </div>

        <p class="bottom-text">
            ¿No tienes cuenta? <a href="<?= e(base_url('registro.php')) ?>">Regístrate</a>
        </p>
    </main>
</div>

<script>
function togglePass() {
    const input = document.getElementById('password');
    const eye = document.getElementById('eyeIcon');
    if (input.type === 'password') {
        input.type = 'text';
        if (eye) eye.textContent = 'visibility';
    } else {
        input.type = 'password';
        if (eye) eye.textContent = 'visibility_off';
    }
}
</script>
<script src="<?= e(asset_url('assets/js/main.js')) ?>" defer></script>
</body>
</html>
