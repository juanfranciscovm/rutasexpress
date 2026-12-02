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
$extraCss = [];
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

<style>

/* ==========================================================================
   Design Tokens — Rutas Express (Modo Claro por defecto + Modo Oscuro)
   ========================================================================== */
:root {
    --re-blue: #1877BE;
    --re-cyan: #19B5D8;
    --re-cyan-hover: #109CB8;
    --re-orange: #EC732B;
    --re-orange-hover: #C65A1E;

    --re-bg: #FFFFFF;
    --re-header-bg: #FFFFFF;
    --re-card-bg: #FFFFFF;

    --re-text-heading: #0A0D12;
    --re-text-subtitle: #475569;
    --re-text-label: #475569;
    --re-text-muted: #475569;
    --re-link-accent: #0F6FB4;

    --re-input-bg: #EEF1F5;
    --re-input-border: #DCE2EA;
    --re-input-text: #1A202C;
    --re-input-placeholder: #9AA3B0;
    --re-input-icon: #2C333D;

    --re-card-shadow: 0 14px 40px rgba(15, 23, 42, 0.14), 0 4px 12px rgba(15, 23, 42, 0.06);
    --re-logo-shadow: 0 10px 26px rgba(15, 23, 42, 0.18);
    --re-pill-shadow: 0 8px 20px rgba(15, 23, 42, 0.18);
    --re-pill-ink: #212429;

    --re-toggle-desktop-bg: rgba(255, 255, 255, 0.18);
    --re-toggle-desktop-border: rgba(255, 255, 255, 0.38);
    --re-toggle-desktop-color: #FFFFFF;

    --re-toggle-mobile-bg: rgba(15, 23, 42, 0.06);
    --re-toggle-mobile-border: rgba(15, 23, 42, 0.14);
    --re-toggle-mobile-color: #242931;

    --re-font: 'Alexandria', sans-serif;
    --re-ease: cubic-bezier(0.22, 1, 0.36, 1);
}

:root[data-theme="dark"],
[data-theme="dark"] {
    --re-bg: #22252B;
    --re-header-bg: #22252B;
    --re-card-bg: #FFFFFF;

    --re-card-shadow: 0 20px 50px rgba(0, 0, 0, 0.45), 0 6px 16px rgba(0, 0, 0, 0.25);
    --re-logo-shadow: 0 12px 30px rgba(0, 0, 0, 0.4);
    --re-pill-shadow: 0 10px 24px rgba(0, 0, 0, 0.32);
    --re-pill-ink: #212429;

    --re-toggle-mobile-bg: rgba(255, 255, 255, 0.1);
    --re-toggle-mobile-border: rgba(255, 255, 255, 0.22);
    --re-toggle-mobile-color: #F3F6FA;
}

/* ==========================================================================
   Reset seguro acotado a la vista de autenticación
   ========================================================================== */
html,
html[data-theme],
body.auth-page,
html[data-theme] body.auth-page {
    margin: 0;
    padding: 0;
    min-height: 100vh;
    background-color: var(--re-bg);
    font-family: var(--re-font);
    color: var(--re-text-heading);
    -webkit-font-smoothing: antialiased;
    transition: background-color 0.25s var(--re-ease);
}

.re-auth-shell *,
.re-auth-shell *::before,
.re-auth-shell *::after {
    box-sizing: border-box;
}

/* ==========================================================================
   Contenedor Principal y Capas Vectoriales de Fondo (Escritorio)
   ========================================================================== */
.re-auth-shell {
    position: relative;
    min-height: 100vh;
    width: 100%;
    overflow-x: clip;
    background-color: var(--re-bg);
    transition: background-color 0.25s var(--re-ease);
}

.re-bg-desktop {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
    z-index: 0;
}

.re-bg-desktop svg {
    display: block;
    width: 100%;
    height: 100%;
}

.re-bg-mobile-wave,
.re-bg-mobile-ribbon {
    display: none;
    pointer-events: none;
}

/* ==========================================================================
   Botón Discreto de Alternancia de Tema (Claro / Oscuro)
   ========================================================================== */
.re-theme-toggle {
    position: fixed;
    top: 16px;
    right: 18px;
    z-index: 50;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    padding: 0;
    border-radius: 999px;
    border: 1px solid var(--re-toggle-desktop-border);
    background-color: var(--re-toggle-desktop-bg);
    color: var(--re-toggle-desktop-color);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    cursor: pointer;
    transition: background-color 0.2s ease, transform 0.2s var(--re-ease), border-color 0.2s ease;
}

.re-theme-toggle:hover {
    transform: scale(1.06);
    background-color: rgba(255, 255, 255, 0.28);
}

.re-theme-toggle:focus-visible {
    outline: 2px solid #FFFFFF;
    outline-offset: 3px;
}

.re-theme-toggle svg {
    width: 19px;
    height: 19px;
    display: block;
}

.re-theme-toggle .re-icon-sun {
    display: none;
}

.re-theme-toggle .re-icon-moon {
    display: block;
}

[data-theme="dark"] .re-theme-toggle .re-icon-sun {
    display: block;
}

[data-theme="dark"] .re-theme-toggle .re-icon-moon {
    display: none;
}

/* ==========================================================================
   Grid de Dos Columnas (Escritorio)
   ========================================================================== */
.re-auth-grid {
    position: relative;
    z-index: 2;
    min-height: 100vh;
    display: grid;
    grid-template-columns: 50% 50%;
    align-items: stretch;
}

/* --- Columna Izquierda: Logo, Pestañas y Autobús --- */
.re-visual-col {
    position: relative;
    z-index: 5;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    padding: 0;
    pointer-events: none;
}

.re-brand-box {
    background-color: var(--re-header-bg);
    border-radius: 0 0 22px 0;
    padding: 24px 44px 24px 34px;
    box-shadow: var(--re-logo-shadow);
    width: 94%;
    max-width: 680px;
    pointer-events: auto;
    transition: background-color 0.25s var(--re-ease), box-shadow 0.25s var(--re-ease);
}

.re-brand-box img {
    display: block;
    width: 100%;
    max-width: 560px;
    height: auto;
    object-fit: contain;
}

.re-brand-link {
    display: inline-block;
    text-decoration: none;
    border-radius: 12px;
}

.re-back-btn {
    position: fixed;
    top: 18px;
    left: 18px;
    z-index: 30;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: var(--color-route-blue, #1877BE);
    color: var(--color-white, #FFFFFF);
    display: inline-grid;
    place-items: center;
    text-decoration: none;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.22);
    transition: transform 0.2s ease, background-color 0.2s ease;
}

.re-back-btn:hover {
    transform: translateY(-1px);
    background: var(--color-sky-cyan, #19B5D8);
}

.re-back-btn .material-symbols-rounded {
    font-size: 22px;
    color: var(--color-white, #FFFFFF);
}

.re-theme-wrap {
    position: fixed;
    top: 18px;
    right: 18px;
    z-index: 30;
}

.re-pill-icon .material-symbols-rounded {
    font-size: 32px;
    color: var(--color-white, #FFFFFF);
}

/* Pestañas de navegación tipo píldora (REGÍSTRATE arriba activo, INICIAR SESIÓN debajo) */
.re-nav-pills {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 8px;
    width: 100%;
    margin-top: 20px;
    position: relative;
    z-index: 7;
    pointer-events: auto;
}

.re-pill {
    display: inline-flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    text-decoration: none;
    color: var(--re-pill-ink);
    font-weight: 800;
    letter-spacing: 0.02em;
    text-transform: uppercase;
    border-radius: 0 999px 999px 0;
    box-shadow: var(--re-pill-shadow);
    transition: transform 0.22s var(--re-ease), filter 0.2s ease, box-shadow 0.22s ease;
    white-space: nowrap;
}

.re-pill-register {
    background-color: var(--re-orange);
    order: 1;
}

.re-pill-login {
    background-color: var(--re-cyan);
    order: 2;
}

.re-pill--active {
    width: min(520px, 84%);
    min-height: 82px;
    padding: 10px 26px 10px 44px;
    font-size: clamp(1.35rem, 1.7vw, 1.75rem);
    cursor: default;
}

.re-pill--inactive {
    width: min(360px, 58%);
    min-height: 64px;
    padding: 8px 20px 8px 32px;
    font-size: clamp(1.05rem, 1.25vw, 1.3rem);
}

.re-pill--inactive:hover {
    transform: translateX(6px);
    filter: brightness(1.04);
}

.re-pill:focus-visible {
    outline: 3px solid #FFFFFF;
    outline-offset: 2px;
}

.re-pill-label {
    flex: 1;
    text-align: center;
}

.re-pill-icon {
    flex-shrink: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.re-pill--active .re-pill-icon svg {
    width: 54px;
    height: 54px;
}

.re-pill--inactive .re-pill-icon svg {
    width: 40px;
    height: 40px;
}

/* Autobús absoluto sobre ambas columnas para sobreponerse sin estirar el alto */
.re-bus-stage {
    position: absolute;
    left: 0;
    bottom: 0;
    width: 200%;
    height: 82vh;
    overflow: hidden;
    z-index: 6;
    pointer-events: none;
}

.re-bus-img {
    position: absolute;
    left: calc(-0.185 * min(76.5%, 148vh));
    bottom: 0;
    transform: translateY(15%);
    display: block;
    width: min(76.5%, 148vh);
    max-width: none;
    height: auto;
    object-fit: contain;
    filter: drop-shadow(0 16px 24px rgba(0, 0, 0, 0.24));
}

/* --- Columna Derecha: Tarjeta Blanca del Formulario --- */
.re-form-col {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    padding: 26px clamp(24px, 3.8vw, 60px) 26px clamp(10px, 1.4vw, 24px);
    position: relative;
    z-index: 3;
}

.re-form-card {
    width: 100%;
    max-width: 760px;
    min-height: min(88vh, 720px);
    display: flex;
    flex-direction: column;
    justify-content: center;
    background-color: var(--re-card-bg);
    border-radius: 16px;
    padding: clamp(28px, 3.8vh, 44px) clamp(44px, 5.2vw, 86px) clamp(24px, 3.2vh, 38px);
    box-shadow: var(--re-card-shadow);
    transition: box-shadow 0.25s var(--re-ease);
}

.re-form-header {
    text-align: center;
    margin-bottom: clamp(20px, 2.8vh, 30px);
}

.re-form-header h1 {
    margin: 0 0 8px;
    font-size: clamp(1.85rem, 2.5vw, 2.5rem);
    font-weight: 800;
    letter-spacing: 0.02em;
    line-height: 1.15;
    color: var(--re-text-heading);
    text-transform: uppercase;
}

.re-form-header p {
    margin: 0;
    font-size: clamp(0.96rem, 1.1vw, 1.12rem);
    font-weight: 500;
    color: var(--re-text-subtitle);
    line-height: 1.45;
}

/* Alerta de error PHP */
.re-alert-error {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin-bottom: 16px;
    padding: 12px 14px;
    border-radius: 10px;
    background-color: #FEF2F2;
    border: 1px solid #FECACA;
    color: #991B1B;
    font-size: 0.88rem;
    font-weight: 600;
    line-height: 1.4;
}

.re-alert-error svg {
    width: 18px;
    height: 18px;
    flex-shrink: 0;
    margin-top: 1px;
}

/* Campos del Formulario */
.re-form {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.re-field {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.re-field label {
    font-size: 0.94rem;
    font-weight: 700;
    color: var(--re-text-label);
}

.re-input-box {
    position: relative;
    display: flex;
    align-items: center;
}

.re-input-icon {
    position: absolute;
    left: 14px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: var(--re-input-icon);
    pointer-events: none;
}

.re-input-icon svg {
    width: 19px;
    height: 19px;
}

.re-input-box input {
    width: 100%;
    height: 46px;
    padding: 0 14px 0 44px;
    border: 1.5px solid var(--re-input-border);
    border-radius: 9px;
    background-color: var(--re-input-bg);
    color: var(--re-input-text);
    font-family: var(--re-font);
    font-size: 0.95rem;
    font-weight: 500;
    transition: border-color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease;
}

.re-input-box.re-password-box input {
    padding-right: 48px;
}

.re-input-box input::placeholder {
    color: var(--re-input-placeholder);
    font-weight: 400;
}

.re-input-box input:focus {
    outline: none;
    background-color: #FFFFFF;
    border-color: var(--re-orange);
    box-shadow: 0 0 0 3px rgba(236, 115, 43, 0.2);
}

.re-toggle-password {
    position: absolute;
    right: 6px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: var(--tap);
    height: var(--tap);
    padding: 0;
    border: none;
    border-radius: 6px;
    background: transparent;
    color: var(--re-input-icon);
    cursor: pointer;
    transition: background-color 0.15s ease, color 0.15s ease;
}

.re-toggle-password:hover {
    background-color: rgba(15, 23, 42, 0.06);
}

.re-toggle-password:focus-visible {
    outline: 2px solid var(--re-blue);
    outline-offset: 1px;
}

.re-toggle-password svg {
    width: 20px;
    height: 20px;
}

.re-helper-text {
    font-size: 0.8rem;
    color: var(--re-text-subtitle);
    margin-top: 1px;
}

/* Casilla de Términos y Condiciones */
.re-terms-group {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    margin: 2px 0;
}

.re-terms-group input[type="checkbox"] {
    appearance: none;
    -webkit-appearance: none;
    width: 22px;
    height: 22px;
    flex-shrink: 0;
    margin: 0;
    border: 2px solid #525B68;
    border-radius: 6px;
    background-color: #FFFFFF;
    cursor: pointer;
    display: grid;
    place-content: center;
    transition: background-color 0.15s ease, border-color 0.15s ease;
}

.re-terms-group input[type="checkbox"]::after {
    content: '';
    width: 10px;
    height: 5px;
    border-left: 2.2px solid #FFFFFF;
    border-bottom: 2.2px solid #FFFFFF;
    transform: rotate(-45deg) scale(0);
    margin-top: -2px;
    transition: transform 0.14s var(--re-ease);
}

.re-terms-group input[type="checkbox"]:checked {
    background-color: var(--re-orange);
    border-color: var(--re-orange);
}

.re-terms-group input[type="checkbox"]:checked::after {
    transform: rotate(-45deg) scale(1);
}

.re-terms-group input[type="checkbox"]:focus-visible {
    outline: 2px solid var(--re-blue);
    outline-offset: 2px;
}

.re-terms-group label {
    font-size: 0.82rem;
    line-height: 1.4;
    color: var(--re-text-muted);
    cursor: pointer;
}

.re-terms-group strong {
    color: var(--re-link-accent);
    font-weight: 700;
}

.re-forgot-link {
    margin-left: auto;
    font-size: 0.82rem;
    font-weight: 600;
    color: var(--re-link-accent);
    text-decoration: none;
    transition: color 0.15s ease;
}

.re-forgot-link:hover {
    text-decoration: underline;
}

/* Botón Principal de Envío (Naranja en Registrarse, Cyan en Login) */
.re-btn-submit {
    width: 100%;
    height: 50px;
    margin-top: 6px;
    border: none;
    border-radius: 10px;
    background-color: var(--re-orange);
    color: #FFFFFF;
    font-family: var(--re-font);
    font-size: 1.08rem;
    font-weight: 700;
    letter-spacing: 0.01em;
    cursor: pointer;
    box-shadow: 0 6px 16px rgba(236, 115, 43, 0.3);
    transition: background-color 0.2s ease, transform 0.18s var(--re-ease), box-shadow 0.2s ease;
}

.re-btn-submit:hover {
    background-color: var(--re-orange-hover);
    transform: translateY(-1px);
    box-shadow: 0 8px 20px rgba(236, 115, 43, 0.38);
}

.re-form-card[data-auth-mode="login"] .re-btn-submit {
    background-color: var(--re-cyan);
    box-shadow: 0 6px 16px rgba(25, 181, 216, 0.28);
}

.re-form-card[data-auth-mode="login"] .re-btn-submit:hover {
    background-color: var(--re-cyan-hover);
    box-shadow: 0 8px 20px rgba(25, 181, 216, 0.36);
}

.re-btn-submit:active {
    transform: translateY(0);
}

.re-btn-submit:focus-visible {
    outline: 3px solid var(--re-blue);
    outline-offset: 2px;
}

/* Pie del formulario */
.re-bottom-text {
    margin: 20px 0 0;
    text-align: center;
    font-size: 0.88rem;
    color: var(--re-text-muted);
}

.re-bottom-text a {
    color: var(--re-link-accent);
    font-weight: 700;
    text-decoration: none;
}

.re-bottom-text a:hover {
    text-decoration: underline;
}

.re-bottom-text a:focus-visible {
    outline: 2px solid var(--re-blue);
    outline-offset: 2px;
    border-radius: 4px;
}

/* ==========================================================================
   Ajuste Intermedio (Tablets apaisadas / Portátiles pequeños)
   ========================================================================== */
@media (max-width: 1180px) and (min-width: 961px) {
    .re-brand-box {
        padding: 20px 32px 20px 26px;
    }

    .re-pill--active {
        font-size: 1.25rem;
        min-height: 70px;
        padding-left: 32px;
    }

    .re-pill--inactive {
        font-size: 1rem;
        min-height: 56px;
        padding-left: 24px;
    }

    .re-pill--active .re-pill-icon svg {
        width: 44px;
        height: 44px;
    }

    .re-pill--inactive .re-pill-icon svg {
        width: 34px;
        height: 34px;
    }

    .re-form-col {
        padding: 20px 24px 20px 10px;
    }

    .re-form-card {
        min-height: min(88vh, 660px);
        padding: 30px 36px 26px;
    }
}

/* ==========================================================================
   Diseño Móvil (Replica exacta de las referencias 6.jpg y 7.jpg)
   ========================================================================== */
@media (max-width: 960px) {
    .re-bg-desktop {
        display: none;
    }

    .re-bg-mobile-wave {
        display: block;
        position: absolute;
        top: 84px;
        left: 0;
        width: 100%;
        height: 185px;
        z-index: 1;
    }

    .re-bg-mobile-wave svg {
        display: block;
        width: 100%;
        height: 100%;
    }

    .re-bg-mobile-ribbon {
        display: block;
        position: absolute;
        top: 250px;
        left: 0;
        width: 100%;
        height: calc(100% - 250px);
        min-height: 540px;
        z-index: 0;
    }

    .re-bg-mobile-ribbon svg {
        display: block;
        width: 100%;
        height: 100%;
    }

    .re-theme-toggle {
        position: absolute;
        top: 14px;
        right: 14px;
        width: var(--tap);
        height: var(--tap);
        background-color: var(--re-toggle-mobile-bg);
        border-color: var(--re-toggle-mobile-border);
        color: var(--re-toggle-mobile-color);
        backdrop-filter: none;
    }

    .re-theme-toggle:hover {
        background-color: var(--re-toggle-mobile-bg);
    }

    .re-theme-toggle:focus-visible {
        outline-color: var(--re-blue);
    }

    .re-auth-grid {
        display: flex;
        flex-direction: column;
        align-items: stretch;
        min-height: 100vh;
    }

    .re-visual-col {
        display: contents;
    }

    /* 1. Encabezado superior con logo completo */
    .re-brand-box {
        order: 1;
        width: 100%;
        max-width: none;
        border-radius: 0;
        box-shadow: none;
        padding: 20px 58px 22px 24px;
        display: flex;
        justify-content: center;
        position: relative;
        z-index: 3;
        background-color: var(--re-header-bg);
    }

    .re-brand-box img {
        width: 100%;
        max-width: 290px;
    }

    /* 2. Pestañas enfrentadas (REGÍSTRATE izquierda activa, INICIAR SESIÓN derecha) */
    .re-nav-pills {
        order: 2;
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-top: 24px;
        z-index: 5;
    }

    .re-pill-register {
        order: 1;
        border-radius: 0 999px 999px 0;
    }

    .re-pill-login {
        order: 2;
        flex-direction: row-reverse;
        border-radius: 999px 0 0 999px;
    }

    .re-pill--active {
        width: auto;
        flex: 0 0 54%;
        min-height: 54px;
        padding: 10px 16px 10px 16px;
        font-size: 0.96rem;
        gap: 8px;
    }

    .re-pill--inactive {
        width: auto;
        flex: 0 0 43%;
        min-height: 44px;
        padding: 8px 12px 8px 14px;
        font-size: 0.82rem;
        gap: 6px;
    }

    .re-pill--inactive:hover {
        transform: none;
    }

    .re-pill--active .re-pill-icon svg {
        width: 28px;
        height: 26px;
    }

    .re-pill--inactive .re-pill-icon svg {
        width: 21px;
        height: 21px;
    }

    /* 3. Tarjeta blanca del formulario solapada bajo las pestañas */
    .re-form-col {
        order: 3;
        justify-content: center;
        padding: 0 18px;
        margin-top: -18px;
        z-index: 3;
    }

    .re-form-card {
        width: 100%;
        max-width: 440px;
        min-height: auto;
        border-radius: 16px;
        padding: 38px 24px 36px;
    }

    .re-form-header {
        margin-bottom: 20px;
    }

    .re-form-header h1 {
        font-size: 1.7rem;
    }

    .re-form-header p {
        font-size: 0.95rem;
    }

    .re-form {
        gap: 15px;
    }

    .re-field label {
        font-size: 0.92rem;
    }

    .re-input-box input {
        height: 46px;
        font-size: 0.95rem;
    }

    .re-terms-group label {
        font-size: 0.82rem;
    }

    .re-btn-submit {
        height: 48px;
        font-size: 1.05rem;
    }

    .re-bottom-text {
        margin-top: 20px;
        font-size: 0.88rem;
    }

    /* 4. Autobús inferior solapado sobre el borde inferior de la tarjeta */
    .re-bus-stage {
        position: relative;
        inset: auto;
        order: 4;
        margin: -22px auto 12px;
        padding: 0 12px;
        width: 100%;
        max-width: 440px;
        height: auto;
        overflow: visible;
        z-index: 4;
    }

    .re-bus-img {
        position: static;
        left: auto;
        bottom: auto;
        transform: none;
        width: 96%;
        max-width: 400px;
        margin: 0 auto;
    }
}

@media (max-width: 390px) {
    .re-pill--active {
        font-size: 0.84rem;
        padding: 8px 12px;
    }

    .re-pill--inactive {
        font-size: 0.74rem;
        padding: 6px 10px;
    }

    .re-form-card {
        padding: 34px 18px 30px;
    }
}

@view-transition {
    navigation: auto;
}

@keyframes reAuthEnter {
    from { opacity: 0; transform: translateY(10px) scale(0.99); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
}

.re-form-card {
    view-transition-name: re-auth-card;
    animation: reAuthEnter 0.28s var(--re-ease) both;
}

.re-nav-pills {
    view-transition-name: re-auth-nav;
}

.re-form-card.re-is-leaving {
    opacity: 0;
    transform: translateY(8px) scale(0.985);
    transition: opacity 0.2s ease, transform 0.2s var(--re-ease);
}

/* Accesibilidad: respetar preferencia de movimiento reducido */
@media (prefers-reduced-motion: reduce) {
    *,
    *::before,
    *::after {
        transition-duration: 0.01ms !important;
        animation-duration: 0.01ms !important;
    }
}
</style>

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