(() => {
  const ensureOverlay = (logoLightUrl, logoDarkUrl) => {
    let el = document.getElementById('re-post-overlay');
    if (el) {
      // Actualizar logo según tema actual si se reutiliza el overlay
      const isDarkNow = document.documentElement.getAttribute('data-theme') === 'dark';
      const logos = el.querySelectorAll('.re-confirm-logo');
      logos.forEach((img) => {
        img.src = isDarkNow ? logoDarkUrl : logoLightUrl;
      });
      return el;
    }

    el = document.createElement('div');
    el.id = 're-post-overlay';
    el.className = 're-post-overlay';
    el.setAttribute('role', 'dialog');
    el.setAttribute('aria-modal', 'true');
    el.setAttribute('aria-label', 'Estado de la reserva');

    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    const logoSrc = isDark ? logoDarkUrl : logoLightUrl;

    el.innerHTML = `
      <div class="re-bus-stage-wrap" data-pc-bus-stage>
        <p class="re-driving-caption" data-pc-caption>Procesando tu reserva...</p>
        <div class="re-bus-runner" data-pc-runner>
          <div class="re-smoke-emitter" data-pc-smoke></div>
          <svg class="re-bus-svg-body" viewBox="0 0 280 118" width="280" height="118" aria-hidden="true">
            <ellipse cx="140" cy="111" rx="122" ry="5" fill="rgba(0,0,0,0.22)"/>
            <rect x="6" y="88" width="14" height="5" rx="2" fill="#475569"/>
            <path d="M18 22 C18 12 26 8 40 8 L234 8 C252 8 264 20 268 42 L272 78 C272 88 264 94 252 94 L24 94 C18 94 14 89 14 82 Z" fill="#212429"/>
            <path d="M22 14 L234 14 C244 14 252 19 256 26 L18 26 Z" fill="#1877BE"/>
            <path d="M18 52 L268 52 L269 62 L18 62 Z" fill="#19B5D8"/>
            <path d="M24 62 L210 62 L192 70 L24 70 Z" fill="#EC732B"/>
            <rect x="28" y="29" width="38" height="17" rx="4" fill="#0F172A" stroke="#38BDF8" stroke-width="1"/>
            <rect x="72" y="29" width="42" height="17" rx="4" fill="#0F172A" stroke="#38BDF8" stroke-width="1"/>
            <rect x="120" y="29" width="42" height="17" rx="4" fill="#0F172A" stroke="#38BDF8" stroke-width="1"/>
            <rect x="168" y="29" width="42" height="17" rx="4" fill="#0F172A" stroke="#38BDF8" stroke-width="1"/>
            <path d="M218 28 L254 28 C261 36 264 46 265 56 L218 56 Z" fill="#0E2A47" stroke="#19B5D8" stroke-width="1.4"/>
            <rect x="262" y="74" width="9" height="7" rx="3" fill="#FEF08A"/>
            <circle cx="72" cy="94" r="19" fill="#0F172A"/>
            <circle cx="216" cy="94" r="19" fill="#0F172A"/>
            <g class="re-bus-wheel">
              <circle cx="72" cy="94" r="15" fill="#1E293B" stroke="#0B0F17" stroke-width="4"/>
              <circle cx="72" cy="94" r="7" fill="#94A3B8"/>
              <line x1="72" y1="87" x2="72" y2="101" stroke="#334155" stroke-width="2"/>
              <line x1="65" y1="94" x2="79" y2="94" stroke="#334155" stroke-width="2"/>
            </g>
            <g class="re-bus-wheel">
              <circle cx="216" cy="94" r="15" fill="#1E293B" stroke="#0B0F17" stroke-width="4"/>
              <circle cx="216" cy="94" r="7" fill="#94A3B8"/>
              <line x1="216" y1="87" x2="216" y2="101" stroke="#334155" stroke-width="2"/>
              <line x1="209" y1="94" x2="223" y2="94" stroke="#334155" stroke-width="2"/>
            </g>
          </svg>
        </div>
        <div class="re-road-track" aria-hidden="true">
          <div class="re-road-dashes"></div>
        </div>
      </div>

      <!-- Fase 2A: Compra / Reserva Exitosa -->
      <div class="re-confirm-stage" data-pc-confirm>
        <img class="re-confirm-logo" src="${logoSrc}" alt="Rutas Express">
        <div class="re-confirm-check" aria-hidden="true">
          <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
            <path d="M20 6L9 17l-5-5"/>
          </svg>
        </div>
        <h2 class="re-confirm-title" data-pc-confirm-title>¡Compra exitosa!</h2>
        <p class="re-confirm-sub" data-pc-confirm-sub>Boleto confirmado. Redirigiendo a tu pase de abordo...</p>
        <span class="re-confirm-code" data-pc-code>ORD-000000</span>
        <div class="re-confirm-conditions" data-pc-conditions hidden>
          <strong>Condiciones de pago diferido:</strong> Tienes hasta <strong>24 horas antes</strong> de la salida para pagar en línea desde <em>Mis reservas</em> o en taquilla. Si no se completa el pago en ese plazo, el asiento se libera automáticamente. Cancelaciones permitidas hasta 4h antes (comisión 10%).
        </div>
        <div class="re-error-actions" data-pc-decision-actions>
          <a class="re-confirm-cta" href="#" data-pc-link>Ver mi boleto ahora</a>
          <a class="re-error-btn-secondary" href="#" data-pc-later hidden>Pagar después</a>
        </div>
      </div>

      <!-- Fase 2B: Error en la Reserva -->
      <div class="re-confirm-stage" data-pc-error role="alert">
        <img class="re-confirm-logo" src="${logoSrc}" alt="Rutas Express">
        <div class="re-error-icon" aria-hidden="true">
          <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="9"/>
            <path d="M15 9l-6 6M9 9l6 6"/>
          </svg>
        </div>
        <h2 class="re-confirm-title">No se pudo realizar tu reserva</h2>
        <p class="re-error-msg" data-pc-error-msg>Ocurrió un inconveniente al procesar tu solicitud.</p>
        <div class="re-error-actions">
          <button type="button" class="re-error-btn-primary" data-pc-retry>Intentar de nuevo</button>
          <button type="button" class="re-error-btn-secondary" data-pc-back>Volver a la ruta / Elegir otros asientos</button>
        </div>
      </div>
    `;

    document.body.appendChild(el);
    return el;
  };

  const resetAndStartBus = (overlay, reduced) => {
    const busStage = overlay.querySelector('[data-pc-bus-stage]');
    const runner = overlay.querySelector('[data-pc-runner]');
    const smokeBox = overlay.querySelector('[data-pc-smoke]');
    const confirmStage = overlay.querySelector('[data-pc-confirm]');
    const errorStage = overlay.querySelector('[data-pc-error]');

    confirmStage?.classList.remove('is-visible');
    errorStage?.classList.remove('is-visible');
    overlay.classList.remove('is-driving');

    if (smokeBox) smokeBox.innerHTML = '';

    if (reduced) {
      busStage?.classList.add('is-hidden');
      return null;
    }

    busStage?.classList.remove('is-hidden');
    // Reiniciar animación CSS limpiamente
    if (runner) void runner.offsetWidth;
    overlay.classList.add('is-driving');

    return setInterval(() => {
      if (!smokeBox) return;
      const puff = document.createElement('span');
      puff.className = 're-smoke-puff';
      puff.style.top = `${Math.random() * 8 - 4}px`;
      smokeBox.appendChild(puff);
      setTimeout(() => puff.remove(), 750);
    }, 95);
  };

  const closeOverlay = (overlay) => {
    overlay.classList.remove('is-active', 'is-driving');
    document.body.style.overflow = '';
  };

  window.RutasExpressPostCompra = {
    /**
     * Ejecuta la animación del autobús en paralelo con la petición al backend
     * y bifurca la Fase 2 entre éxito (redirección al boleto) o error (recuperación).
     */
    async runWithTask(taskFn, { logoLightUrl, logoDarkUrl, onRetry, onBack } = {}) {
      const overlay = ensureOverlay(
        logoLightUrl || 'assets/LOGO COMPLETO A COLOR.png',
        logoDarkUrl || 'assets/LOGO COMPLETO BLANCO.png'
      );

      const busStage = overlay.querySelector('[data-pc-bus-stage]');
      const confirmStage = overlay.querySelector('[data-pc-confirm]');
      const confirmTitleEl = overlay.querySelector('[data-pc-confirm-title]');
      const confirmSubEl = overlay.querySelector('[data-pc-confirm-sub]');
      const conditionsEl = overlay.querySelector('[data-pc-conditions]');
      const errorStage = overlay.querySelector('[data-pc-error]');
      const codeEl = overlay.querySelector('[data-pc-code]');
      const linkEl = overlay.querySelector('[data-pc-link]');
      const laterEl = overlay.querySelector('[data-pc-later]');
      const errMsgEl = overlay.querySelector('[data-pc-error-msg]');
      const retryBtn = overlay.querySelector('[data-pc-retry]');
      const backBtn = overlay.querySelector('[data-pc-back]');

      const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      overlay.classList.add('is-active');
      document.body.style.overflow = 'hidden';

      const smokeTimer = resetAndStartBus(overlay, reduced);
      const minMs = reduced ? 120 : 1600;
      const minWait = new Promise((res) => setTimeout(res, minMs));

      let result;
      try {
        const [, taskRes] = await Promise.all([minWait, Promise.resolve().then(taskFn)]);
        result = taskRes || { ok: false, message: 'Respuesta inválida del servidor.' };
      } catch (e) {
        await minWait;
        result = { ok: false, message: 'Error de conexión con el servidor. Verifica tu red e intenta nuevamente.' };
      }

      if (smokeTimer) clearInterval(smokeTimer);
      busStage?.classList.add('is-hidden');

      if (result.ok) {
        if (result.isPendingDecision) {
          // Reserva emitida en estado POR PAGAR: decisión Pagar de una vez vs Pagar después
          if (confirmTitleEl) confirmTitleEl.textContent = '¡Reserva emitida!';
          if (confirmSubEl) confirmSubEl.textContent = 'Estado: POR PAGAR · Elige cómo deseas continuar:';
          if (codeEl) codeEl.textContent = result.codigoOrden || 'ORD-PENDIENTE';
          if (conditionsEl) conditionsEl.hidden = false;
          if (linkEl) {
            linkEl.textContent = 'Pagar de una vez';
            linkEl.href = result.payNowUrl || `carrito.php?orden=${encodeURIComponent(result.codigoOrden || '')}`;
          }
          if (laterEl) {
            laterEl.hidden = false;
            laterEl.href = result.payLaterUrl || `mis-reservas.php?tab=por-pagar&nueva=${encodeURIComponent(result.codigoOrden || '')}`;
          }
          confirmStage?.classList.add('is-visible');
          return;
        }

        // Pago completado: pantalla ¡Compra exitosa! y redirección automática al boleto
        if (confirmTitleEl) confirmTitleEl.textContent = '¡Compra exitosa!';
        if (confirmSubEl) confirmSubEl.textContent = 'Boleto confirmado. Redirigiendo a tu pase de abordo...';
        if (conditionsEl) conditionsEl.hidden = true;
        if (laterEl) laterEl.hidden = true;

        const redirectUrl = result.redirectUrl || `boleto.php?codigo=${encodeURIComponent(result.codigoOrden || '')}`;
        if (codeEl) codeEl.textContent = result.codigoOrden || 'RE-CONFIRMADO';
        if (linkEl) {
          linkEl.textContent = 'Ver mi boleto ahora';
          linkEl.href = redirectUrl;
        }

        confirmStage?.classList.add('is-visible');

        let redirected = false;
        const go = () => {
          if (redirected) return;
          redirected = true;
          window.location.href = redirectUrl;
        };

        linkEl?.addEventListener('click', (e) => {
          e.preventDefault();
          go();
        }, { once: true });

        setTimeout(go, 1450);
        return;
      }

      // Caso fallido: mostrar pantalla de error sin redirigir
      if (errMsgEl) {
        errMsgEl.textContent = result.message || 'No pudimos completar tu reserva en este momento.';
      }
      errorStage?.classList.add('is-visible');
      retryBtn?.focus();

      if (retryBtn) {
        retryBtn.onclick = () => {
          closeOverlay(overlay);
          if (typeof onRetry === 'function') onRetry(result);
        };
      }
      if (backBtn) {
        backBtn.onclick = () => {
          closeOverlay(overlay);
          if (typeof onBack === 'function') onBack(result);
        };
      }
    },

    /**
     * Modo directo para pantallas que ya confirmaron (ej. checkout.php -> boleto.php?anim=1).
     */
    play({ codigoOrden, redirectUrl, logoLightUrl, logoDarkUrl }) {
      this.runWithTask(
        async () => ({ ok: true, codigoOrden, redirectUrl }),
        { logoLightUrl, logoDarkUrl }
      );
    },
  };
})();
