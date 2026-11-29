<footer class="site-footer">
  <div class="container">
    <div class="footer-brand">
      <a class="brand footer-brand-link" href="<?= e(base_url('index.php')) ?>" aria-label="Rutas Express inicio">
        <img src="<?= e(base_url('assets/LOGO COLOR RUTASEXPRESS.png')) ?>" alt="" class="brand-mark" width="44" height="44">
        <span class="brand-wordmark"><span class="brand-rutas">RUTAS</span><span class="brand-express">EXPRESS</span></span>
      </a>
    </div>

    <div class="footer-grid">
      <section class="footer-col">
        <h3 class="footer-title">Contacto</h3>
        <p><a href="mailto:hola@rutasexpress.example">hola@rutasexpress.example</a></p>
        <p>Puerto La Cruz, Venezuela</p>
        <div class="socials" aria-label="Redes sociales">
          <a href="https://facebook.com" target="_blank" rel="noopener noreferrer" aria-label="Facebook" class="social-link"><span class="material-symbols-rounded" aria-hidden="true">public</span></a>
          <a href="https://www.linkedin.com" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn" class="social-link"><span class="material-symbols-rounded" aria-hidden="true">work</span></a>
          <a href="https://x.com" target="_blank" rel="noopener noreferrer" aria-label="X" class="social-link"><span class="material-symbols-rounded" aria-hidden="true">close</span></a>
          <a href="https://instagram.com" target="_blank" rel="noopener noreferrer" aria-label="Instagram" class="social-link"><span class="material-symbols-rounded" aria-hidden="true">photo_camera</span></a>
        </div>
      </section>

      <section class="footer-col">
        <h3 class="footer-title">Rutas</h3>
        <ul class="footer-links">
          <li><a href="<?= e(base_url('rutas.php?tipo=nacional')) ?>">Nacionales</a></li>
          <li><a href="<?= e(base_url('rutas.php?tipo=internacional')) ?>">Internacionales</a></li>
          <li><a href="<?= e(base_url('rutas.php?q=Puerto+La+Cruz+-+Caracas')) ?>">Rutas Frecuentes (Puerto La Cruz - Caracas)</a></li>
          <li><a href="<?= e(base_url('rutas.php?tipo=especial')) ?>">Servicios Especiales (Chiva Rumbera)</a></li>
        </ul>
      </section>

      <section class="footer-col">
        <h3 class="footer-title">Nosotros</h3>
        <ul class="footer-links">
          <li><a href="<?= e(base_url('nosotros.php')) ?>">ADN Corporativo</a></li>
          <li><a href="<?= e(base_url('faq.php#cancelacion')) ?>">Términos de Cancelación</a></li>
          <li><a href="<?= e(base_url('faq.php')) ?>">Preguntas Frecuentes</a></li>
          <li><a href="<?= e(base_url('faq.php#equipaje')) ?>">Política de Equipaje</a></li>
          <li><a href="<?= e(base_url('faq.php#terminos')) ?>">Términos y Condiciones</a></li>
        </ul>
      </section>
    </div>

    <div class="footer-bottom">
      <label class="lang-select" for="site-lang">Idioma
        <select id="site-lang" aria-label="Seleccionar idioma">
          <option value="es" selected>Español</option>
          <option value="en" disabled>English</option>
        </select>
      </label>
      <p>© Rutas Express 2026. Todos los derechos reservados.</p>
    </div>
  </div>
</footer>
<?php require_once __DIR__ . '/fab-tickets.php'; ?>
<script src="<?= e(asset_url('assets/js/main.js')) ?>" defer></script>
<?php foreach (($extraJs ?? []) as $js): ?>
<script src="<?= e(asset_url($js)) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
