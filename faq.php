<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';

$pageTitle = 'Preguntas frecuentes | Rutas Express';
$pageDescription = 'Respuestas sobre reservas, pagos, equipaje, cancelaciones y documentos en Rutas Express.';
$bodyClass = 'page-faq';
$extraCss = ['assets/css/pages/public.css'];

$faqs = [
    ['id' => 'reservas', 'q' => '¿Con cuánta anticipación puedo reservar y pagar?', 'a' => '<p>Puedes reservar tu viaje desde <strong>20 días antes</strong> de la salida. Si la salida es en más de 24 horas, puedes reservar y pagar después, pero debes completar el pago al menos <strong>24 horas antes</strong> de la salida o la reserva expirará automáticamente.</p>'],
    ['id' => 'comida', 'q' => '¿El autobús vende comida a bordo?', 'a' => '<p>No vendemos comida a bordo. Sin embargo, realizamos <strong>paradas programadas</strong> para que puedas comer y descansar durante el trayecto. Te recomendamos llevar lo necesario para tu comodidad.</p>'],
    ['id' => 'cancelacion', 'q' => '¿Puedo cancelar mi reserva y recibir reembolso?', 'a' => '<p>Sí. Puedes cancelar hasta <strong>4 horas antes</strong> de la salida. Se aplica una comisión del <strong>10%</strong> y se reembolsa el <strong>90%</strong> del valor pagado. Con menos de 4 horas antes de la salida, la cancelación no está disponible.</p>'],
    ['id' => 'documentos', 'q' => '¿Qué documentos necesito para viajar?', 'a' => '<p>Para rutas nacionales necesitas <strong>Cédula o DNI</strong>. Para rutas internacionales es obligatorio el <strong>Pasaporte vigente</strong>. Puedes cargar tus documentos desde tu perfil para agilizar futuras reservas.</p>'],
    ['id' => 'equipaje', 'q' => '¿Cómo funciona la política de equipaje?', 'a' => '<p>Durante la reserva puedes indicar el peso de tu equipaje. El costo adicional se calcula por kilogramo según la tarifa configurada y se muestra antes de confirmar el pago.</p>'],
    ['id' => 'terminos', 'q' => '¿Dónde puedo ver los términos y condiciones?', 'a' => '<p>Al registrarte y comprar aceptas los términos y condiciones de Rutas Express. Estos incluyen las reglas de reserva, pago, cancelación, equipaje y responsabilidad del pasajero. Para atención personalizada, contáctanos en <a href="mailto:atencionalcliente@rutasexpress.com">atencionalcliente@rutasexpress.com</a>.</p>'],
];

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/header.php';
?>
<main id="contenido" class="site-main">
  <section class="section">
    <div class="container">
      <div class="section-head center">
        <p class="eyebrow">Centro de ayuda</p>
        <h1>Preguntas frecuentes</h1>
        <p>Respuestas claras sobre reservas, pagos, equipaje, cancelaciones y documentos.</p>
      </div>

      <div class="faq-layout" data-faq>
        <div class="faq-list" role="tablist" aria-label="Preguntas frecuentes">
          <?php foreach ($faqs as $i => $faq): ?>
            <button
              class="faq-question <?= $i === 0 ? 'is-active' : '' ?>"
              role="tab"
              aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"
              aria-controls="faq-panel"
              id="faq-tab-<?= e($faq['id']) ?>"
              data-faq-id="<?= e($faq['id']) ?>"
              data-faq-title="<?= e($faq['q']) ?>"
              data-faq-answer="<?= e($faq['a']) ?>">
              <span class="faq-q-icon" aria-hidden="true"><?= $i === 0 ? '–' : '+' ?></span>
              <span><?= e($faq['q']) ?></span>
            </button>
          <?php endforeach; ?>
        </div>
        <div class="faq-answer" role="tabpanel" id="faq-panel" aria-labelledby="faq-tab-<?= e($faqs[0]['id']) ?>">
          <h2 data-faq-answer-title><?= e($faqs[0]['q']) ?></h2>
          <div data-faq-answer-body><?= $faqs[0]['a'] ?></div>
        </div>
      </div>

      <div class="faq-mobile">
        <?php foreach ($faqs as $faq): ?>
          <article class="faq-item" id="<?= e($faq['id']) ?>">
            <h3><span class="faq-q-icon" aria-hidden="true">+</span> <?= e($faq['q']) ?></h3>
            <?= $faq['a'] ?>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
