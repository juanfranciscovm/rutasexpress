(() => {
  const root = document.documentElement;
  const themeButtons = Array.from(document.querySelectorAll('[data-theme-toggle]'));
  const mobileMenu = document.querySelector('[data-mobile-menu]');
  const menuOpen = document.querySelector('[data-menu-open]');
  const menuCloseButtons = Array.from(document.querySelectorAll('[data-menu-close]'));

  const applyTheme = (theme) => {
    const dark = theme === 'dark';
    root.setAttribute('data-theme', theme);
    themeButtons.forEach((btn) => {
      btn.setAttribute('aria-checked', String(dark));
      btn.setAttribute('aria-label', dark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro');
      const icon = btn.querySelector('[data-theme-icon]');
      if (icon) icon.textContent = dark ? 'light_mode' : 'dark_mode';
    });
  };

  const stored = localStorage.getItem('re-theme');
  applyTheme(stored || root.getAttribute('data-theme') || 'light');

  themeButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      localStorage.setItem('re-theme', next);
      applyTheme(next);
    });
  });

  const setMenu = (open) => {
    if (!mobileMenu) return;
    mobileMenu.classList.toggle('is-open', open);
    mobileMenu.setAttribute('aria-hidden', String(!open));
    menuOpen?.setAttribute('aria-expanded', String(open));
    document.body.classList.toggle('menu-open', open);
  };

  menuOpen?.addEventListener('click', () => setMenu(true));
  menuCloseButtons.forEach((btn) => btn.addEventListener('click', () => setMenu(false)));
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') setMenu(false);
  });
  mobileMenu?.addEventListener('click', (e) => {
    if (e.target.closest('a.mobile-menu-link')) setMenu(false);
  });

  // Fase 2: filtros modal
  const filtersModal = document.querySelector('#filters-modal');
  const openFilters = document.querySelectorAll('[data-open-filters]');
  const closeFilters = document.querySelectorAll('[data-close-filters]');
  const setFilters = (open) => {
    if (!filtersModal) return;
    filtersModal.classList.toggle('is-open', open);
    filtersModal.setAttribute('aria-hidden', String(!open));
    document.body.classList.toggle('menu-open', open);
  };
  openFilters.forEach((b) => b.addEventListener('click', () => setFilters(true)));
  closeFilters.forEach((b) => b.addEventListener('click', () => setFilters(false)));
  filtersModal?.addEventListener('click', (e) => { if (e.target === filtersModal) setFilters(false); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setFilters(false); });

  // Fase 2: FAQ maestro-detalle
  const faq = document.querySelector('[data-faq]');
  if (faq) {
    const buttons = Array.from(faq.querySelectorAll('[data-faq-id]'));
    const title = faq.querySelector('[data-faq-answer-title]');
    const body = faq.querySelector('[data-faq-answer-body]');
    const panel = faq.querySelector('#faq-panel');
    buttons.forEach((btn) => {
      btn.addEventListener('click', () => {
        buttons.forEach((b) => {
          b.classList.remove('is-active');
          b.setAttribute('aria-selected', 'false');
          const icon = b.querySelector('.faq-q-icon');
          if (icon) icon.textContent = '+';
        });
        btn.classList.add('is-active');
        btn.setAttribute('aria-selected', 'true');
        const icon = btn.querySelector('.faq-q-icon');
        if (icon) icon.textContent = '–';
        if (title) title.textContent = btn.dataset.faqTitle || '';
        if (body) body.innerHTML = btn.dataset.faqAnswer || '';
        if (panel) panel.setAttribute('aria-labelledby', btn.id);
      });
    });
  }

  // Fase 3: selector de asientos
  const seatForm = document.querySelector('[data-seat-form]');
  if (seatForm) {
    const base = parseFloat(seatForm.dataset.base || '0');
    const seatBtns = Array.from(seatForm.querySelectorAll('.seat-btn:not(:disabled)'));
    const seatInput = seatForm.querySelector('[data-seat-number]');
    const classInput = seatForm.querySelector('[data-seat-class]');
    const label = seatForm.querySelector('[data-seat-label]');
    const price = seatForm.querySelector('[data-seat-price]');
    const summary = seatForm.querySelector('[data-seat-summary]');
    const toast = seatForm.querySelector('[data-seat-toast]');
    const addBtn = seatForm.querySelector('[data-add-seat]');
    const kgInput = seatForm.querySelector('[data-kg-input]');
    const kgMinus = seatForm.querySelector('[data-kg-minus]');
    const kgPlus = seatForm.querySelector('[data-kg-plus]');
    const luggageCost = seatForm.querySelector('[data-luggage-cost]');
    let selected = null;

    const formatUsd = (n) => '$' + n.toFixed(2);
    const getKg = () => Math.max(0, Math.min(50, parseInt(kgInput?.value || '0', 10) || 0));
    const updatePrice = () => {
      const cls = selected?.dataset.class || 'General';
      const vip = cls === 'VIP' ? 15 : 0;
      const kg = getKg();
      const lug = kg * 1.5;
      if (price) price.textContent = formatUsd(base + vip + lug);
      if (luggageCost) luggageCost.textContent = formatUsd(lug);
      if (classInput) classInput.value = cls;
    };

    seatBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        seatBtns.forEach((b) => b.classList.remove('is-selected'));
        btn.classList.add('is-selected');
        selected = btn;
        const seat = btn.dataset.seat || '';
        const cls = btn.dataset.class || 'General';
        if (seatInput) seatInput.value = seat;
        if (classInput) classInput.value = cls;
        if (label) label.textContent = `N.° ${seat} · ${cls}`;
        if (summary) summary.textContent = summary.textContent.replace(/· .*/, `· Asiento ${seat} (${cls})`);
        if (toast) toast.hidden = false;
        if (addBtn) addBtn.disabled = false;
        updatePrice();
      });
    });

    kgMinus?.addEventListener('click', () => { if (kgInput) { kgInput.value = String(Math.max(0, getKg() - 1)); updatePrice(); } });
    kgPlus?.addEventListener('click', () => { if (kgInput) { kgInput.value = String(Math.min(50, getKg() + 1)); updatePrice(); } });
    kgInput?.addEventListener('input', updatePrice);

    seatForm.querySelectorAll('[data-focus-class]').forEach((tab) => {
      tab.addEventListener('click', () => {
        seatForm.querySelectorAll('[data-focus-class]').forEach((t) => t.classList.remove('is-active'));
        tab.classList.add('is-active');
        const cls = tab.dataset.focusClass;
        const target = seatBtns.find((b) => b.dataset.class === cls && !b.classList.contains('is-selected'));
        target?.scrollIntoView({ block: 'nearest', inline: 'nearest' });
      });
    });

    seatForm.addEventListener('submit', (e) => {
      if (!seatInput?.value) {
        e.preventDefault();
        if (addBtn) addBtn.disabled = true;
      }
    });
  }
})();
