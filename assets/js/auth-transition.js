(function () {
  if (window.__reAuthTransitionInit) return;
  window.__reAuthTransitionInit = true;

  const isReducedMotion = () =>
    window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  const isAuthLink = (anchor) => {
    if (!anchor || !anchor.href) return false;
    try {
      const u = new URL(anchor.href, window.location.origin);
      if (u.origin !== window.location.origin) return false;
      return /\/(login|registro)\.php$/i.test(u.pathname);
    } catch (_) {
      return false;
    }
  };

  function bindTermsModalIfNeeded() {
    const backdrop = document.getElementById('reTermsBackdrop');
    if (!backdrop || backdrop.dataset.reTermsBound === '1') return;
    backdrop.dataset.reTermsBound = '1';

    const closeBtn = document.getElementById('reTermsCloseBtn');
    const cancelBtn = document.getElementById('reTermsCancelBtn');
    const acceptBtn = document.getElementById('reTermsAcceptBtn');
    let lastTrigger = null;

    const openModal = (trigger) => {
      lastTrigger = trigger || document.activeElement;
      backdrop.hidden = false;
      document.body.style.overflow = 'hidden';
      closeBtn?.focus();
    };

    const closeModal = () => {
      backdrop.hidden = true;
      document.body.style.overflow = '';
      if (lastTrigger && typeof lastTrigger.focus === 'function') {
        lastTrigger.focus();
      }
    };

    document.addEventListener('click', (e) => {
      const trigger = e.target.closest('[data-open-terms]');
      if (trigger) {
        e.preventDefault();
        openModal(trigger);
      }
    });

    closeBtn?.addEventListener('click', closeModal);
    cancelBtn?.addEventListener('click', closeModal);
    acceptBtn?.addEventListener('click', () => {
      const checkbox = document.getElementById('acepta_terminos');
      if (checkbox) {
        checkbox.checked = true;
        checkbox.dispatchEvent(new Event('change', { bubbles: true }));
      }
      closeModal();
    });

    backdrop.addEventListener('click', (e) => {
      if (e.target === backdrop) closeModal();
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !backdrop.hidden) {
        closeModal();
      }
    });
  }

  function bindFormBehaviors(card) {
    if (!card) return;
    const form = card.querySelector('.re-form');
    const chk = card.querySelector('#acepta_terminos');
    const errEl = card.querySelector('#termsClientError');
    if (form && chk && form.dataset.termsValidationBound !== '1') {
      form.dataset.termsValidationBound = '1';
      chk.addEventListener('change', () => {
        if (chk.checked && errEl) {
          errEl.style.display = 'none';
          errEl.textContent = '';
        }
      });
      form.addEventListener('submit', (e) => {
        if (!chk.checked) {
          e.preventDefault();
          if (errEl) {
            errEl.textContent = 'Debes aceptar los Términos y Condiciones de Rutas Express para crear tu cuenta.';
            errEl.style.display = 'block';
          }
          chk.focus();
        }
      });
    }
  }

  function ensureStage(card) {
    let stage = card.querySelector(':scope > .re-form-stage');
    if (!stage) {
      stage = document.createElement('div');
      stage.className = 're-form-stage';
      while (card.firstChild) {
        stage.appendChild(card.firstChild);
      }
      card.appendChild(stage);
    }
    return stage;
  }

  function syncTermsModalFromDoc(doc) {
    if (document.getElementById('reTermsBackdrop')) return;
    const remoteBackdrop = doc.getElementById('reTermsBackdrop');
    if (!remoteBackdrop) return;

    // Copiar estilos del modal si venimos desde login.php
    const remoteStyles = Array.from(doc.querySelectorAll('style'));
    for (const st of remoteStyles) {
      if (st.textContent && st.textContent.includes('.re-terms-backdrop')) {
        const cloned = document.createElement('style');
        cloned.textContent = st.textContent;
        document.head.appendChild(cloned);
      }
    }
    document.body.appendChild(document.importNode(remoteBackdrop, true));
    bindTermsModalIfNeeded();
  }

  let busy = false;

  async function swapAuthView(targetUrl, pushHistory = true) {
    if (busy) return;
    const card = document.querySelector('.re-form-card');
    const nav = document.querySelector('.re-nav-pills');
    if (!card || !nav) {
      window.location.href = targetUrl;
      return;
    }

    busy = true;
    const goingToRegister = /\/registro\.php/i.test(new URL(targetUrl, window.location.origin).pathname);

    try {
      const res = await fetch(targetUrl, {
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'fetch' },
      });
      if (!res.ok || !/\/(login|registro)\.php/i.test(new URL(res.url).pathname)) {
        window.location.href = res.url || targetUrl;
        return;
      }

      const html = await res.text();
      const doc = new DOMParser().parseFromString(html, 'text/html');
      const newCard = doc.querySelector('.re-form-card');
      const newNav = doc.querySelector('.re-nav-pills');
      if (!newCard || !newNav) {
        window.location.href = targetUrl;
        return;
      }

      syncTermsModalFromDoc(doc);

      const stage = ensureStage(card);
      const reduced = isReducedMotion();

      if (reduced) {
        nav.innerHTML = newNav.innerHTML;
        stage.innerHTML = newCard.innerHTML;
        card.dataset.authMode = goingToRegister ? 'register' : 'login';
        document.title = doc.title;
        if (pushHistory) history.pushState({ authUrl: targetUrl }, '', targetUrl);
        bindFormBehaviors(card);
        busy = false;
        return;
      }

      const startH = card.getBoundingClientRect().height;
      card.style.height = `${startH}px`;
      card.style.overflow = 'hidden';

      const outX = goingToRegister ? '-22px' : '22px';
      const inX = goingToRegister ? '22px' : '-22px';

      stage.style.transition = 'opacity 170ms ease, transform 170ms cubic-bezier(0.22, 1, 0.36, 1)';
      stage.style.opacity = '0';
      stage.style.transform = `translateX(${outX})`;

      await new Promise((r) => setTimeout(r, 175));

      nav.innerHTML = newNav.innerHTML;
      stage.innerHTML = newCard.innerHTML;
      card.dataset.authMode = goingToRegister ? 'register' : 'login';
      document.title = doc.title;

      // Preparar entrada y medir altura real destino
      stage.style.transition = 'none';
      stage.style.opacity = '0';
      stage.style.transform = `translateX(${inX})`;

      card.style.height = 'auto';
      const endH = card.getBoundingClientRect().height;
      card.style.height = `${startH}px`;
      void card.offsetHeight;

      card.style.transition = 'height 300ms cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.25s cubic-bezier(0.22, 1, 0.36, 1)';
      card.style.height = `${endH}px`;

      requestAnimationFrame(() => {
        stage.style.transition = 'opacity 260ms ease, transform 280ms cubic-bezier(0.22, 1, 0.36, 1)';
        stage.style.opacity = '1';
        stage.style.transform = 'translateX(0)';
      });

      if (pushHistory) {
        history.pushState({ authUrl: targetUrl }, '', targetUrl);
      }

      bindFormBehaviors(card);

      setTimeout(() => {
        card.style.height = '';
        card.style.overflow = '';
        card.style.transition = '';
        stage.style.transition = '';
        stage.style.transform = '';
        busy = false;
      }, 310);
    } catch (_) {
      busy = false;
      window.location.href = targetUrl;
    }
  }

  document.addEventListener('click', (e) => {
    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
    const anchor = e.target.closest('.re-nav-pills a, .re-bottom-text a');
    if (!anchor || !isAuthLink(anchor)) return;
    if (anchor.classList.contains('re-pill--active')) {
      e.preventDefault();
      return;
    }
    e.preventDefault();
    swapAuthView(anchor.href, true);
  });

  window.addEventListener('popstate', () => {
    if (/\/(login|registro)\.php$/i.test(window.location.pathname)) {
      swapAuthView(window.location.href, false);
    }
  });

  // Inicialización en carga inicial
  const initCard = document.querySelector('.re-form-card');
  if (initCard) {
    initCard.dataset.authMode = /\/registro\.php/i.test(window.location.pathname) ? 'register' : 'login';
    ensureStage(initCard);
    bindFormBehaviors(initCard);
  }
})();
