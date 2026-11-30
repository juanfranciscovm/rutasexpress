import { rutasExpressService } from './services/rutasExpressService.js';
import { initModalListeners, openModal } from './components/modal.js';
import { escapeHtml, showToast } from './components/ui.js';
import { renderDashboardView } from './views/dashboardView.js';
import { renderRutasViajesView } from './views/rutasViajesView.js';
import { renderReservasView } from './views/reservasView.js';
import { renderFlotaView } from './views/flotaView.js';
import { renderPagosView } from './views/pagosView.js';
import { renderUsuariosView } from './views/usuariosView.js';
import { renderPerfilView, renderConfiguracionView } from './views/cuentaView.js';

const ROUTES = {
  dashboard: { title: 'Dashboard', render: renderDashboardView },
  rutas: { title: 'Rutas y Viajes', render: renderRutasViajesView },
  reservas: { title: 'Reservas y Equipaje', render: renderReservasView },
  flota: { title: 'Flota y Asientos', render: renderFlotaView },
  pagos: { title: 'Pagos', render: renderPagosView },
  usuarios: { title: 'Usuarios y Pasajeros', render: renderUsuariosView },
  perfil: { title: 'Perfil', render: renderPerfilView },
  configuracion: { title: 'Configuración', render: renderConfiguracionView },
};

const appState = {
  activeRoute: 'dashboard',
  dateRange: '7d',
  globalQuery: '',
};

function getRouteFromHash() {
  const hash = window.location.hash.replace('#', '').trim();
  return ROUTES[hash] ? hash : 'dashboard';
}

function setSidebarOpen(open) {
  const sidebar = document.getElementById('adminSidebar');
  const backdrop = document.getElementById('sidebarBackdrop');
  const menuBtn = document.getElementById('mobileMenuBtn');
  if (!sidebar || !backdrop) return;

  sidebar.classList.toggle('is-open', open);
  backdrop.classList.toggle('is-open', open);
  menuBtn?.setAttribute('aria-expanded', String(open));
}

async function renderCurrentRoute() {
  const mainEl = document.getElementById('viewContainer');
  const breadcrumbEl = document.getElementById('topbarActiveSection');
  const routeDef = ROUTES[appState.activeRoute] || ROUTES.dashboard;

  if (breadcrumbEl) {
    breadcrumbEl.textContent = routeDef.title;
  }

  document.querySelectorAll('[data-route]').forEach((btn) => {
    const isActive = btn.dataset.route === appState.activeRoute;
    btn.classList.toggle('is-active', isActive);
    if (isActive) {
      btn.setAttribute('aria-current', 'page');
    } else {
      btn.removeAttribute('aria-current');
    }
  });

  if (mainEl) {
    await routeDef.render(mainEl, {
      state: appState,
      navigateTo,
    });
  }
}

export function navigateTo(routeKey) {
  if (!ROUTES[routeKey]) return;
  appState.activeRoute = routeKey;
  if (window.location.hash !== `#${routeKey}`) {
    window.location.hash = `#${routeKey}`;
  } else {
    renderCurrentRoute();
  }
  setSidebarOpen(false);
}

async function hydrateShellMetadata() {
  const admin = await rutasExpressService.getAdminProfile();
  const conn = rutasExpressService.getConnectionStatus();

  const initials = admin.username
    .split(/[\s_]+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((p) => p[0].toUpperCase())
    .join('');

  const avatarEl = document.getElementById('topbarProfileAvatar');
  const nameEl = document.getElementById('topbarProfileName');
  if (avatarEl) avatarEl.textContent = initials || 'AD';
  if (nameEl) nameEl.textContent = admin.username;

  const envPillText = document.querySelector('.sidebar-env-pill span:last-child');
  const envDot = document.querySelector('.sidebar-env-dot');
  if (envPillText) {
    envPillText.textContent = conn.activeSource === 'api'
      ? `MySQL En Vivo · ${conn.database}`
      : 'Preview Local · API Lista';
  }
  if (envDot) {
    envDot.style.backgroundColor = conn.activeSource === 'api' ? '#16A34A' : 'var(--re-celeste)';
  }

  const notifs = await rutasExpressService.getNotificaciones();
  const countEl = document.getElementById('notifCountBadge');
  const listEl = document.getElementById('notifList');
  if (countEl) countEl.textContent = String(notifs.length);
  if (listEl) {
    listEl.innerHTML = notifs
      .map(
        (n) => `
        <li class="popover-item" tabindex="0" data-notif-route="${escapeHtml(n.route)}">
          <span class="nav-icon-box" style="width:32px; height:32px; background:var(--re-azul-ruta-soft); color:var(--re-azul-ruta);">
            <span class="material-symbols-rounded" style="font-size:18px;" aria-hidden="true">${escapeHtml(n.icon)}</span>
          </span>
          <div>
            <div class="popover-item-title">${escapeHtml(n.title)}</div>
            <div class="popover-item-desc">${escapeHtml(n.desc)}</div>
            <div class="popover-item-time">${escapeHtml(n.time)}</div>
          </div>
        </li>`
      )
      .join('');

    listEl.querySelectorAll('[data-notif-route]').forEach((item) => {
      const go = () => {
        document.getElementById('notifPopover').hidden = true;
        document.getElementById('notifBtn')?.setAttribute('aria-expanded', 'false');
        navigateTo(item.dataset.notifRoute);
      };
      item.addEventListener('click', go);
      item.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          go();
        }
      });
    });
  }
}

function handleLogoutPreview() {
  openModal({
    title: 'Cerrar sesión del Panel',
    bodyHtml: `
      <p style="color:var(--re-text-body); margin-bottom:10px;">
        El panel administrativo está encapsulado en <code>rutasexpress/admin/</code> para no generar conflictos al hacer <code>git pull</code>.
      </p>
      <p style="font-size:0.8rem; color:var(--re-text-muted);">
        Al activar <code>require_admin_session =&gt; true</code> en <code>admin/api/api.php</code> y conectar <code>login.php</code>, este botón cerrará la sesión PHP y redirigirá a <code>../login.php</code>.
      </p>
    `,
    footerHtml: `
      <button type="button" class="btn btn-secondary" data-modal-close>Seguir trabajando</button>
      <button type="button" id="btnConfirmPreviewLogout" class="btn btn-primary">Reiniciar vista local</button>
    `,
    onMount: ({ close }) => {
      document.getElementById('btnConfirmPreviewLogout')?.addEventListener('click', () => {
        close();
        appState.globalQuery = '';
        const search = document.getElementById('globalSearchInput');
        if (search) search.value = '';
        navigateTo('dashboard');
        showToast('Vista del Dashboard reiniciada.', 'info');
      });
    },
  });
}

function bindShellEvents() {
  initModalListeners();

  // Navegación del sidebar
  document.querySelectorAll('[data-route]').forEach((btn) => {
    btn.addEventListener('click', () => navigateTo(btn.dataset.route));
  });

  document.getElementById('btnLogoutSidebar')?.addEventListener('click', handleLogoutPreview);
  document.getElementById('profileChipBtn')?.addEventListener('click', () => navigateTo('perfil'));

  // Sidebar móvil
  document.getElementById('mobileMenuBtn')?.addEventListener('click', () => setSidebarOpen(true));
  document.getElementById('sidebarCloseBtn')?.addEventListener('click', () => setSidebarOpen(false));
  document.getElementById('sidebarBackdrop')?.addEventListener('click', () => setSidebarOpen(false));

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      setSidebarOpen(false);
      const pop = document.getElementById('notifPopover');
      if (pop && !pop.hidden) {
        pop.hidden = true;
        document.getElementById('notifBtn')?.setAttribute('aria-expanded', 'false');
      }
    }
  });

  // Popover de notificaciones
  const notifBtn = document.getElementById('notifBtn');
  const notifPopover = document.getElementById('notifPopover');
  notifBtn?.addEventListener('click', (e) => {
    e.stopPropagation();
    if (!notifPopover) return;
    const willOpen = notifPopover.hidden;
    notifPopover.hidden = !willOpen;
    notifBtn.setAttribute('aria-expanded', String(willOpen));
  });

  document.addEventListener('click', (e) => {
    if (notifPopover && !notifPopover.hidden && !notifPopover.contains(e.target) && e.target !== notifBtn) {
      notifPopover.hidden = true;
      notifBtn?.setAttribute('aria-expanded', 'false');
    }
  });

  // Buscador rápido en Topbar
  const globalSearch = document.getElementById('globalSearchInput');
  globalSearch?.addEventListener('input', () => {
    appState.globalQuery = globalSearch.value;
    renderCurrentRoute();
  });

  window.addEventListener('hashchange', () => {
    appState.activeRoute = getRouteFromHash();
    renderCurrentRoute();
  });

  // ── Dark Mode Toggle ──────────────────────────────────────
  const darkToggle = document.getElementById('darkModeToggle');
  const darkIcon   = document.getElementById('darkModeIcon');

  function applyDarkMode(enabled) {
    document.body.classList.toggle('dark-mode', enabled);
    if (darkIcon) darkIcon.textContent = enabled ? 'light_mode' : 'dark_mode';
    darkToggle?.setAttribute('aria-label', enabled ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro');
    darkToggle?.setAttribute('title', enabled ? 'Modo claro' : 'Modo oscuro');
  }

  // Cargar preferencia guardada
  const savedDark = localStorage.getItem('re_darkMode') === 'true';
  applyDarkMode(savedDark);

  darkToggle?.addEventListener('click', () => {
    const enabled = !document.body.classList.contains('dark-mode');
    applyDarkMode(enabled);
    localStorage.setItem('re_darkMode', String(enabled));
  });

  // ── Ripple en botones del sidebar ─────────────────────────
  document.querySelectorAll('.nav-item-btn').forEach((btn) => {
    btn.addEventListener('click', (e) => {
      const rect = btn.getBoundingClientRect();
      const size = Math.max(btn.offsetWidth, btn.offsetHeight);
      const x    = e.clientX - rect.left - size / 2;
      const y    = e.clientY - rect.top  - size / 2;

      const ripple = document.createElement('span');
      ripple.className = 'ripple-wave';
      ripple.style.cssText = `width:${size}px; height:${size}px; left:${x}px; top:${y}px;`;
      btn.appendChild(ripple);
      setTimeout(() => ripple.remove(), 500);
    });
  });
}

// ── Polling de notificaciones (cada 60 s en mock) ─────────────
let notifPollingInterval = null;

function startNotificationPolling() {
  if (notifPollingInterval) return;
  notifPollingInterval = setInterval(async () => {
    try {
      const notifs  = await rutasExpressService.getNotificaciones();
      const countEl = document.getElementById('notifCountBadge');
      if (countEl) countEl.textContent = String(notifs.length);
    } catch (_) { /* silencioso en modo mock */ }
  }, 60_000);
}

async function bootstrap() {
  appState.activeRoute = getRouteFromHash();
  bindShellEvents();
  await hydrateShellMetadata();
  await renderCurrentRoute();
  startNotificationPolling();
}

bootstrap();
