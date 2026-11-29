<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/csrf.php';

$pageTitle = 'Contáctanos | Rutas Express';
$pageDescription = 'Comunícate con Rutas Express para dudas sobre reservas, equipaje o servicios especiales.';
$bodyClass = 'page-contact';
$extraCss = ['assets/css/pages/public.css'];

$feedback = null;
$feedbackType = 'success';
$values = ['asunto' => '', 'nombre' => '', 'email' => '', 'descripcion' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $feedback = 'La sesión del formulario expiró. Intenta nuevamente.';
        $feedbackType = 'error';
    } else {
        $values['asunto'] = trim((string) ($_POST['asunto'] ?? ''));
        $values['nombre'] = trim((string) ($_POST['nombre'] ?? ''));
        $values['email'] = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_SANITIZE_EMAIL);
        $values['descripcion'] = trim((string) ($_POST['descripcion'] ?? ''));

        if ($values['asunto'] === '' || $values['nombre'] === '' || $values['email'] === '') {
            $feedback = 'Completa asunto, nombre y correo electrónico para enviar tu solicitud.';
            $feedbackType = 'error';
        } elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $feedback = 'Introduce un correo electrónico válido.';
            $feedbackType = 'error';
        } else {
            $feedback = 'Tu solicitud fue recibida. Nuestro equipo de atención te responderá pronto.';
            $feedbackType = 'success';
            $values = ['asunto' => '', 'nombre' => '', 'email' => '', 'descripcion' => ''];
        }
    }
}

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/header.php';
?>
<main id="contenido" class="site-main">
  <div class="container contact-grid">
    <section class="contact-copy" aria-labelledby="contact-title">
      <p class="eyebrow">Atención al cliente</p>
      <h1 id="contact-title">Contáctanos</h1>
      <p>¿Tienes dudas sobre reservas, equipaje, métodos de pago o servicios especiales como la <strong>Chiva Rumbera</strong>? Escríbenos y te ayudaremos a planificar tu viaje con Rutas Express.</p>

      <?php if ($feedback): ?>
        <div class="form-feedback <?= e($feedbackType) ?>" role="status"><?= e($feedback) ?></div>
      <?php endif; ?>

      <form class="form-stack" method="post" action="<?= e(base_url('contacto.php')) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="field">
          <label for="asunto">Asunto</label>
          <select id="asunto" name="asunto" required>
            <option value="">Selecciona un asunto</option>
            <?php foreach (['Reservas','Equipaje','Pagos y facturación','Servicios especiales','Otro'] as $opt): ?>
              <option value="<?= e($opt) ?>" <?= $values['asunto'] === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-row">
          <div class="field">
            <label for="nombre">Tu nombre</label>
            <input id="nombre" name="nombre" type="text" autocomplete="name" required value="<?= e($values['nombre']) ?>" placeholder="Nombre completo">
          </div>
          <div class="field">
            <label for="email">Correo electrónico</label>
            <input id="email" name="email" type="email" autocomplete="email" required value="<?= e($values['email']) ?>" placeholder="correo@ejemplo.com">
          </div>
        </div>
        <div class="field">
          <label for="descripcion">Descripción (opcional)</label>
          <textarea id="descripcion" name="descripcion" placeholder="Cuéntanos cómo podemos ayudarte"><?= e($values['descripcion']) ?></textarea>
        </div>
        <div>
          <button type="submit" class="btn btn-primary">ENVIAR SOLICITUD</button>
        </div>
      </form>
    </section>

    <aside class="contact-visual" aria-label="Centro de atención al cliente">
      <div class="contact-visual-content">
        <span class="material-symbols-rounded" aria-hidden="true">support_agent</span>
        <h2>Centro de Atención al Cliente</h2>
        <p>Estamos disponibles para ayudarte antes, durante y después de tu viaje. Puerto La Cruz, Venezuela.</p>
      </div>
    </aside>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
