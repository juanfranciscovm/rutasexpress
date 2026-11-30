/**
 * Controlador de modal accesible con manejo de foco y tecla Escape.
 */

let lastFocusedElement = null;

export function openModal({ title, bodyHtml, footerHtml = '', size = '', onMount = null }) {
  const overlay = document.getElementById('modalOverlay');
  const dialog = overlay?.querySelector('.modal-dialog');
  const titleEl = document.getElementById('modalTitle');
  const bodyEl = document.getElementById('modalBody');
  const footerEl = document.getElementById('modalFooter');
  const closeBtn = document.getElementById('modalCloseBtn');

  if (!overlay || !titleEl || !bodyEl || !footerEl) return;

  lastFocusedElement = document.activeElement;
  if (dialog) {
    dialog.classList.toggle('is-lg', size === 'lg');
  }
  titleEl.textContent = title;
  bodyEl.innerHTML = bodyHtml;
  footerEl.innerHTML = footerHtml || '<button type="button" class="btn btn-secondary" data-modal-close>Cerrar</button>';

  overlay.hidden = false;
  document.body.style.overflow = 'hidden';

  if (typeof onMount === 'function') {
    onMount({ overlay, bodyEl, footerEl, close: closeModal });
  }

  // Enfocar botón cerrar al abrir para navegación por teclado
  requestAnimationFrame(() => closeBtn?.focus());
}

export function closeModal() {
  const overlay = document.getElementById('modalOverlay');
  if (!overlay || overlay.hidden) return;

  overlay.hidden = true;
  document.body.style.overflow = '';

  if (lastFocusedElement && typeof lastFocusedElement.focus === 'function') {
    lastFocusedElement.focus();
  }
}

export function initModalListeners() {
  const overlay = document.getElementById('modalOverlay');
  if (!overlay) return;

  overlay.addEventListener('click', (event) => {
    if (event.target === overlay || event.target.closest('[data-modal-close]')) {
      closeModal();
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !overlay.hidden) {
      closeModal();
    }
  });
}
