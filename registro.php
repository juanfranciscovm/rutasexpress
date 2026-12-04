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
        $terminos = isset($_POST['acepta_terminos']);

        if (empty($username) || empty($email) || empty($password)) {
            $error = 'Todos los campos son obligatorios.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Introduce un correo electrónico válido.';
        } elseif (strlen($password) < 8) {
            $error = 'La contraseña debe tener al menos 8 caracteres.';
        } elseif (!$terminos) {
            $error = 'Debes leer y aceptar los Términos y Condiciones de Rutas Express.';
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
$extraCss = ['assets/css/pages/registro.css'];
require_once __DIR__ . '/includes/head.php';
?>

<script>
/* Inicialización inmediata y persistente del tema (aislada de scripts globales) */
(function () {
    var KEY = 're-theme';

    function readCookie(name) {
        try {
            var match = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
            return match ? decodeURIComponent(match[1]) : null;
        } catch (e) {
            return null;
        }
    }

    function writeCookie(name, value) {
        try {
            document.cookie = name + '=' + encodeURIComponent(value) + '; path=/; max-age=31536000; SameSite=Lax';
        } catch (e) {}
    }

    function getStoredTheme() {
        var val = null;
        try { val = localStorage.getItem(KEY); } catch (e) {}
        if (val === 'dark' || val === 'light') return val;

        try { val = sessionStorage.getItem(KEY); } catch (e) {}
        if (val === 'dark' || val === 'light') return val;

        val = readCookie(KEY);
        if (val === 'dark' || val === 'light') return val;

        return null;
    }

    function saveTheme(theme) {
        try { localStorage.setItem(KEY, theme); } catch (e) {}
        try { sessionStorage.setItem(KEY, theme); } catch (e) {}
        writeCookie(KEY, theme);
    }

    function resolveTheme() {
        var saved = getStoredTheme();
        if (saved) return saved;
        try {
            return (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
        } catch (e) {
            return 'light';
        }
    }

    function applyTheme(theme, persist) {
        var normalized = (theme === 'dark') ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', normalized);
        var shell = document.querySelector('.re-auth-shell');
        if (shell) shell.setAttribute('data-theme', normalized);
        if (persist) saveTheme(normalized);
        return normalized;
    }

    window.__reTheme = {
        key: KEY,
        resolve: resolveTheme,
        apply: applyTheme
    };

    applyTheme(resolveTheme(), false);
})();
</script>

<div class="re-auth-shell">
    <a href="<?= e(base_url('index.php')) ?>" class="re-back-btn" aria-label="Volver al inicio" title="Volver al inicio">
        <span class="material-symbols-rounded" aria-hidden="true">arrow_back</span>
    </a>

    <div class="re-theme-wrap">
        <button
            class="theme-switch"
            type="button"
            data-theme-toggle
            role="switch"
            aria-checked="false"
            aria-label="Cambiar a modo oscuro"
            title="Alternar modo claro / oscuro"
        >
            <span class="theme-switch-icon theme-switch-sun material-symbols-rounded" aria-hidden="true">light_mode</span>
            <span class="theme-switch-thumb" aria-hidden="true"></span>
            <span class="theme-switch-icon theme-switch-moon material-symbols-rounded" aria-hidden="true">dark_mode</span>
        </button>
    </div>

    <!-- Fondo vectorial para escritorio (onda azul superior + cinta diagonal turquesa) -->
    <div class="re-bg-desktop" aria-hidden="true">
        <svg viewBox="0 0 1440 900" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M0,0 H1440 V325 C1190,220 845,235 495,335 C270,398 110,418 0,412 Z" fill="#1877BE"/>
            <path d="M0,410 C195,470 385,645 520,900 L390,900 C260,675 125,545 0,498 Z" fill="#19B5D8"/>
        </svg>
    </div>

    <!-- Fondos vectoriales para móvil -->
    <div class="re-bg-mobile-wave" aria-hidden="true">
        <svg viewBox="0 0 430 185" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M0,26 Q115,34 245,10 Q355,-8 430,14 L430,148 Q315,92 185,126 Q75,156 0,122 Z" fill="#1877BE"/>
        </svg>
    </div>

    <div class="re-bg-mobile-ribbon" aria-hidden="true">
        <svg viewBox="0 0 430 680" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M0,28 C105,215 270,415 430,585 L430,680 L295,680 C185,535 80,415 0,335 Z" fill="#19B5D8"/>
        </svg>
    </div>

    <div class="re-auth-grid">
        <!-- Panel visual izquierdo (Escritorio) / Encabezado + Pestañas + Autobús (Móvil) -->
        <aside class="re-visual-col">
            <header class="re-brand-box">
                <a href="<?= e(base_url('index.php')) ?>" class="re-brand-link" aria-label="Rutas Express, ir al inicio">
                    <img
                        src="<?= e(base_url('assets/LOGO COMPLETO A COLOR.png')) ?>"
                        alt="Rutas Express"
                    >
                </a>
            </header>

            <nav class="re-nav-pills" aria-label="Navegación de acceso">
                <a
                    href="<?= e(base_url('registro.php')) ?>"
                    class="re-pill re-pill-register re-pill--active"
                    aria-current="page"
                >
                    <span class="re-pill-label">REGÍSTRATE</span>
                    <span class="re-pill-icon" aria-hidden="true">
                        <span class="material-symbols-rounded">person_add</span>
                    </span>
                </a>

                <a
                    href="<?= e(base_url('login.php')) ?>"
                    class="re-pill re-pill-login re-pill--inactive"
                >
                    <span class="re-pill-label">INICIAR SESIÓN</span>
                    <span class="re-pill-icon" aria-hidden="true">
                        <span class="material-symbols-rounded">person</span>
                    </span>
                </a>
            </nav>

            <div class="re-bus-stage">
                <img
                    class="re-bus-img"
                    src="<?= e(base_url('assets/bus.png')) ?>"
                    alt="Autobús Rutas Express"
                >
            </div>
        </aside>

        <!-- Panel del formulario -->
        <main class="re-form-col">
            <section class="re-form-card" aria-labelledby="register-heading">
                <div class="re-form-header">
                    <h1 id="register-heading">Crea tu cuenta</h1>
                    <p>Es gratis y fácil</p>
                </div>

                <?php if ($error): ?>
                    <div class="re-alert-error" role="alert" aria-live="polite">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" y1="8" x2="12" y2="12"/>
                            <line x1="12" y1="16" x2="12.01" y2="16"/>
                        </svg>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                <?php endif; ?>

                <form class="re-form" method="post" action="<?= e(base_url('registro.php')) ?>" novalidate>
                    <?= csrf_field() ?>

                    <div class="re-field">
                        <label for="nombre">Nombre completo</label>
                        <div class="re-input-box">
                            <span class="re-input-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                    <circle cx="12" cy="7" r="4"/>
                                </svg>
                            </span>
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

                    <div class="re-field">
                        <label for="email">Correo electrónico o teléfono</label>
                        <div class="re-input-box">
                            <span class="re-input-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                                    <path d="m3 7 9 6 9-6"/>
                                </svg>
                            </span>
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

                    <div class="re-field">
                        <label for="password">Contraseña</label>
                        <div class="re-input-box re-password-box">
                            <span class="re-input-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="5" y="11" width="14" height="10" rx="2"/>
                                    <path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                                </svg>
                            </span>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                minlength="8"
                                autocomplete="new-password"
                                required
                                placeholder="Introduce tu contraseña"
                            >
                            <button
                                type="button"
                                class="re-toggle-password"
                                id="togglePassBtn"
                                onclick="togglePass()"
                                aria-label="Mostrar contraseña"
                                aria-pressed="false"
                            >
                                <svg id="eyeIconOff" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M17.94 17.94A10.94 10.94 0 0 1 12 20C7 20 2.73 16.89 1 12a11.08 11.08 0 0 1 4.21-5.26"/>
                                    <path d="M9.9 4.24A10.94 10.94 0 0 1 12 4c5 0 9.27 3.11 11 8a11.06 11.06 0 0 1-2.16 3.19"/>
                                    <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/>
                                    <line x1="1" y1="1" x2="23" y2="23"/>
                                </svg>
                                <svg id="eyeIconOn" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none" aria-hidden="true">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>
                        <span class="re-helper-text">Debe tener al menos 8 caracteres</span>
                    </div>

                    <div class="re-terms-group">
                        <input
                            type="checkbox"
                            id="acepta_terminos"
                            name="acepta_terminos"
                            required
                            <?= isset($_POST['acepta_terminos']) ? 'checked' : '' ?>
                        >
                        <label for="acepta_terminos">
                            He leído y acepto los <button type="button" class="re-terms-link" data-open-terms>Términos y Condiciones</button> de Rutas Express.
                        </label>
                    </div>
                    <p id="termsClientError" class="re-helper-text" role="alert" style="display:none; color:#DC2626; text-align:center; font-weight:600;"></p>

                    <button type="submit" class="re-btn-submit">Registrarse</button>
                </form>

                <p class="re-bottom-text">
                    ¿Ya tienes cuenta? <a href="<?= e(base_url('login.php')) ?>">Inicia sesión</a>
                </p>
            </section>
        </main>
    </div>
</div>

<script>
function togglePass() {
    var input = document.getElementById('password');
    var eyeOff = document.getElementById('eyeIconOff');
    var eyeOn = document.getElementById('eyeIconOn');
    var btn = document.getElementById('togglePassBtn');
    if (!input) return;

    var isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';

    if (eyeOff && eyeOn) {
        eyeOff.style.display = isHidden ? 'none' : 'block';
        eyeOn.style.display = isHidden ? 'block' : 'none';
    }
    if (btn) {
        btn.setAttribute('aria-label', isHidden ? 'Ocultar contraseña' : 'Mostrar contraseña');
        btn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
    }
}

(function () {
    var api = window.__reTheme;
    var shell = document.querySelector('.re-auth-shell');
    if (api && shell) {
        shell.setAttribute('data-theme', api.apply(api.resolve(), false));
    }
    if (shell && typeof MutationObserver !== 'undefined') {
        new MutationObserver(function () {
            var theme = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            shell.setAttribute('data-theme', theme);
        }).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
    }
})();
</script>
<script>
(function () {
    var form = document.querySelector('.re-form');
    var chk = document.getElementById('acepta_terminos');
    var errEl = document.getElementById('termsClientError');
    if (!form || !chk) return;

    chk.addEventListener('change', function () {
        if (chk.checked && errEl) {
            errEl.style.display = 'none';
            errEl.textContent = '';
        }
    });

    form.addEventListener('submit', function (e) {
        if (!chk.checked) {
            e.preventDefault();
            if (errEl) {
                errEl.textContent = 'Debes aceptar los Términos y Condiciones de Rutas Express para crear tu cuenta.';
                errEl.style.display = 'block';
            }
            chk.focus();
        }
    });
})();
</script>
<?php require_once __DIR__ . '/includes/terminos_modal.php'; ?>
<script src="<?= e(asset_url('assets/js/auth-transition.js')) ?>" defer></script>
<script src="<?= e(asset_url('assets/js/main.js')) ?>" defer></script>
</body>
</html>
