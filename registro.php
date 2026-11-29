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
        $username = trim($_POST['nombre'] ?? '');
        $email    = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
        $password = trim($_POST['password'] ?? '');
        $terminos = isset($_POST['terminos']);

        if (empty($username) || empty($email) || empty($password)) {
            $error = 'Todos los campos son obligatorios.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Introduce un correo electrónico válido.';
        } elseif (strlen($password) < 8) {
            $error = 'La contraseña debe tener al menos 8 caracteres.';
        } elseif (!$terminos) {
            $error = 'Debes aceptar los términos y condiciones.';
        } else {
            try {
                require_once __DIR__ . '/config/puente.php';
                $stmt = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE email = ? LIMIT 1");
                $stmt->execute([$email]);

                if ($stmt->fetch()) {
                    $error = 'Este correo electrónico ya está registrado.';
                } else {
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                    $idRolCliente = role_id_from_name('cliente');
                    $twoFa = 0;
                    try {
                        $insert = $pdo->prepare("INSERT INTO usuarios (username, email, password_hash, 2FA_activo, id_rol) VALUES (?, ?, ?, ?, ?)");
                        $insert->execute([$username, $email, $passwordHash, $twoFa, $idRolCliente]);
                    } catch (PDOException $e) {
                        $insert = $pdo->prepare("INSERT INTO usuarios (username, email, password_hash, two_fa_activo, id_rol) VALUES (?, ?, ?, ?, ?)");
                        $insert->execute([$username, $email, $passwordHash, $twoFa, $idRolCliente]);
                    }

                    login_user([
                        'id_usuario' => (int) $pdo->lastInsertId(),
                        'username' => $username,
                        'email' => $email,
                        'id_rol' => $idRolCliente,
                    ]);

                    header('Location: ' . base_url('index.php'));
                    exit();
                }
            } catch (PDOException $e) {
                $error = 'No se pudo crear la cuenta en este momento.';
            }
        }
    }
}
?>
<?php
$pageTitle = 'Crea tu cuenta — Rutas Express';
$pageDescription = 'Regístrate en Rutas Express para reservar y gestionar tus viajes.';
$bodyClass = 'auth-page';
$extraCss = ['assets/css/pages/auth.css'];
require_once __DIR__ . '/includes/head.php';
?>

<div class="split-layout">
    <aside class="left-panel">
        <img class="brand-logo" src="<?= e(base_url('assets/LOGO CORTO BLANCO 3.1.svg')) ?>" alt="Rutas Express">

        <div class="hero-text">
            <h1>¡Bienvenido a<br>Rutas Express!</h1>
            <p>Regístrate y viaja con nosotros.</p>
        </div>

        <img class="bus-img" src="<?= e(base_url('assets/bus.png')) ?>" alt="Autobús Rutas Express">
    </aside>

    <main class="right-panel">
        <div class="form-container">
            <div class="form-header">
                <h2>Crea tu cuenta</h2>
                <p>Es gratis y fácil</p>
            </div>

            <?php if ($error): ?>
                <div class="alert-error">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e(base_url('registro.php')) ?>" novalidate>
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="nombre">Nombre completo</label>
                    <div class="input-wrapper">
                        <span class="material-symbols-rounded input-icon" aria-hidden="true">person</span>
                        <input
                            type="text"
                            id="nombre"
                            name="nombre"
                            autocomplete="name"
                            required
                            placeholder="Introduce tu nombre"
                            value="<?= e((string)($_POST['nombre'] ?? '')) ?>"
                        >
                    </div>
                </div>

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
                            minlength="8"
                            autocomplete="new-password"
                            required
                            placeholder="Introduce tu contraseña"
                        >
                        <button type="button" class="toggle-password" onclick="togglePass()" aria-label="Mostrar contraseña">
                            <span class="material-symbols-rounded" id="eyeIcon" aria-hidden="true">visibility_off</span>
                        </button>
                    </div>
                    <span class="helper-text">Debe tener al menos 8 caracteres</span>
                </div>

                <div class="terms-group">
                    <input type="checkbox" id="terminos" name="terminos" required <?= isset($_POST['terminos']) ? 'checked' : '' ?>>
                    <label for="terminos">
                        Al crear una cuenta, aceptas los <strong>Términos y Condiciones</strong>, y nuestra <strong>Política de privacidad</strong>
                    </label>
                </div>

                <button type="submit" class="btn-submit">Registrarse</button>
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
            ¿Ya tienes cuenta? <a href="<?= e(base_url('login.php')) ?>">Inicia sesión</a>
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
