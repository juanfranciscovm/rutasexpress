(() => {
  const root = document.documentElement;
  const themeButtons = Array.from(document.querySelectorAll('[data-theme-toggle]'));
  const mobileMenu = document.querySelector('[data-mobile-menu]');
  const menuOpen = document.querySelector('[data-menu-open]');
  const menuCloseButtons = Array.from(document.querySelectorAll('[data-menu-close]'));

  const focusableIn = (panel) => Array.from(panel.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])')).filter((el) => !el.hidden && el.getClientRects().length > 0);
  let activeOverlay = null;
  let overlayTrigger = null;
  document.addEventListener('keydown', (e) => {
    if (!activeOverlay || e.key !== 'Tab') return;
    const items = focusableIn(activeOverlay);
    if (!items.length) return;
    const first = items[0];
    const last = items[items.length - 1];
    if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
  });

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

  const dropdown = document.querySelector('[data-mobile-dropdown]');
  const dropdownToggle = document.querySelector('[data-mobile-dropdown-toggle]');
  const setDropdown = (open) => {
    if (!dropdown || !dropdownToggle) return;
    dropdown.classList.toggle('is-open', open);
    dropdown.setAttribute('aria-hidden', String(!open));
    dropdownToggle.setAttribute('aria-expanded', String(open));
  };

  dropdownToggle?.addEventListener('click', (e) => {
    e.stopPropagation();
    const isOpen = dropdown?.classList.contains('is-open');
    setDropdown(!isOpen);
  });

  document.addEventListener('click', (e) => {
    if (!dropdown?.classList.contains('is-open')) return;
    if (!dropdown.contains(e.target) && !dropdownToggle?.contains(e.target)) {
      setDropdown(false);
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') setDropdown(false);
  });

  dropdown?.addEventListener('click', (e) => {
    if (e.target.closest('a')) setDropdown(false);
  });

  const setMenu = (open) => {
    if (!mobileMenu) return;
    mobileMenu.classList.toggle('is-open', open);
    mobileMenu.setAttribute('aria-hidden', String(!open));
    menuOpen?.setAttribute('aria-expanded', String(open));
    document.body.classList.toggle('menu-open', open);
    if (open) {
      overlayTrigger = document.activeElement;
      activeOverlay = mobileMenu;
      mobileMenu.querySelector('.mobile-menu-panel')?.focus();
    } else if (activeOverlay === mobileMenu) {
      activeOverlay = null;
      overlayTrigger?.focus();
    }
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
    if (open) {
      overlayTrigger = document.activeElement;
      activeOverlay = filtersModal;
      focusableIn(filtersModal)[0]?.focus();
    } else if (activeOverlay === filtersModal) {
      activeOverlay = null;
      overlayTrigger?.focus();
    }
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
        seatBtns.forEach((b) => { b.classList.remove('is-selected'); b.setAttribute('aria-pressed', 'false'); });
        btn.classList.add('is-selected');
        btn.setAttribute('aria-pressed', 'true');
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
        seatForm.querySelectorAll('[data-focus-class]').forEach((t) => {
          t.classList.remove('is-active');
          t.setAttribute('aria-pressed', 'false');
        });
        tab.classList.add('is-active');
        tab.setAttribute('aria-pressed', 'true');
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

  const carouselStates = new Map();
  document.querySelectorAll('[data-carousel-dots]').forEach((dotsEl) => {
    const targetId = dotsEl.getAttribute('data-carousel-dots') || '';
    const track = document.getElementById(targetId);
    if (!track) return;
    const total = track.children.length;
    if (total === 0) return;

    const state = { index: 0, total, dotsEl, track };
    carouselStates.set(targetId, state);

    const renderDots = () => {
      dotsEl.innerHTML = '';
      for (let i = 0; i < state.total; i++) {
        const dot = document.createElement('button');
        dot.type = 'button';
        dot.className = 'dot' + (i === state.index ? ' is-active' : '');
        dot.setAttribute('aria-label', `Ir a la tarjeta ${i + 1} de ${state.total}`);
        dot.addEventListener('click', () => goTo(i));
        dotsEl.appendChild(dot);
      }
    };

    const goTo = (nextIdx) => {
      if (state.total < 2) return;
      const target = ((nextIdx % state.total) + state.total) % state.total;
      let steps = (target - state.index + state.total) % state.total;
      while (steps > 0) {
        track.appendChild(track.firstElementChild);
        steps--;
      }
      state.index = target;
      dotsEl.querySelectorAll('.dot').forEach((d, idx) => {
        d.classList.toggle('is-active', idx === state.index);
      });
    };

    state.goTo = goTo;
    renderDots();
  });

  const getVisibleLimit = () => {
    if (window.innerWidth <= 767) return 1;
    if (window.innerWidth <= 1023) return 2;
    return 4;
  };

  const syncCarouselVisibility = (track) => {
    if (!track) return;
    const limit = getVisibleLimit();
    Array.from(track.children).forEach((card, idx) => {
      card.style.display = idx < limit ? '' : 'none';
    });
  };

  const popularTrack = document.getElementById('popular-routes');
  if (popularTrack) {
    syncCarouselVisibility(popularTrack);
    window.addEventListener('resize', () => syncCarouselVisibility(popularTrack));
  }

  document.querySelectorAll('[data-carousel]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetId = btn.dataset.carouselTarget || '';
      const track = document.getElementById(targetId);
      if (!track || track.children.length < 2) return;
      const state = carouselStates.get(targetId);
      if (state) {
        const delta = btn.dataset.carousel === 'next' ? 1 : -1;
        state.goTo(state.index + delta);
      } else {
        const cards = Array.from(track.children);
        if (btn.dataset.carousel === 'next') track.appendChild(cards[0]);
        else track.insertBefore(cards[cards.length - 1], cards[0]);
      }
      if (track.id === 'popular-routes') {
        syncCarouselVisibility(track);
      }
    });
  });

  const seatModal = document.getElementById('seat-modal');
  if (seatModal && seatModal.getAttribute('aria-hidden') !== 'true') {
    activeOverlay = seatModal;
    seatModal.querySelector('[data-seat]:not(:disabled)')?.focus();
    document.addEventListener('keydown', (e) => {
      if (e.key !== 'Escape') return;
      seatModal.classList.remove('is-open');
      seatModal.setAttribute('aria-hidden', 'true');
      activeOverlay = null;
      document.body.classList.remove('menu-open');
      document.querySelector('[data-open-seats], a[href*="reservar=1"]')?.focus();
    });
  } else if (!activeOverlay) {
    const dialog = document.querySelector('[role="dialog"][aria-modal="true"]:not([aria-hidden="true"])');
    if (dialog) {
      activeOverlay = dialog;
      dialog.querySelector('a, button, input')?.focus();
    }
  }

  function initSlidingNavPill() {
    const navLinks = document.querySelector('.nav-links');
    const pill = navLinks?.querySelector('.nav-pill-indicator');
    if (!navLinks || !pill) return;

    const STORAGE_KEY = 'rx_nav_pill';
    const links = Array.from(navLinks.querySelectorAll('.nav-link'));
    const getActive = () => navLinks.querySelector('.nav-link.is-active, .nav-link.active');
    const isDesktopVisible = () => navLinks.offsetParent !== null;

    const movePill = (targetEl, instant = false) => {
      if (!targetEl) {
        pill.style.opacity = '0';
        return;
      }
      const left = targetEl.offsetLeft;
      const width = targetEl.offsetWidth;
      const height = targetEl.offsetHeight;
      if (instant) {
        pill.style.transition = 'none';
      } else {
        pill.style.transition = '';
      }
      pill.style.width = width + 'px';
      pill.style.height = height + 'px';
      pill.style.transform = `translate3d(${left}px, -50%, 0)`;
      pill.style.opacity = '1';
      if (instant) {
        void pill.offsetWidth;
        pill.style.transition = '';
      }
    };

    const syncInitial = () => {
      const active = getActive();
      if (!active || !isDesktopVisible()) {
        pill.style.opacity = '0';
        return;
      }
      navLinks.classList.add('has-sliding-pill');
      let saved = null;
      try {
        const raw = sessionStorage.getItem(STORAGE_KEY);
        if (raw) {
          saved = JSON.parse(raw);
          sessionStorage.removeItem(STORAGE_KEY);
        }
      } catch (e) {}

      if (saved && typeof saved.left === 'number' && typeof saved.width === 'number' && typeof saved.height === 'number') {
        pill.style.transition = 'none';
        pill.style.width = saved.width + 'px';
        pill.style.height = saved.height + 'px';
        pill.style.transform = `translate3d(${saved.left}px, -50%, 0)`;
        pill.style.opacity = '1';
        void pill.offsetWidth;
        pill.style.transition = '';
        requestAnimationFrame(() => movePill(active, false));
      } else {
        movePill(active, true);
      }
    };

    links.forEach((link) => {
      link.addEventListener('mouseenter', () => {
        if (isDesktopVisible()) movePill(link, false);
      });
      link.addEventListener('click', () => {
        if (!isDesktopVisible()) return;
        try {
          sessionStorage.setItem(STORAGE_KEY, JSON.stringify({
            left: link.offsetLeft,
            width: link.offsetWidth,
            height: link.offsetHeight
          }));
        } catch (e) {}
      });
    });

    navLinks.addEventListener('mouseleave', () => {
      if (!isDesktopVisible()) return;
      const active = getActive();
      if (active) movePill(active, false);
      else pill.style.opacity = '0';
    });

    syncInitial();
    document.fonts?.ready.then(() => {
      const active = getActive();
      if (active && isDesktopVisible()) movePill(active, true);
    });
    window.addEventListener('resize', () => {
      const active = getActive();
      if (active && isDesktopVisible()) movePill(active, true);
      else pill.style.opacity = '0';
    });
  }

  initSlidingNavPill();
})();
