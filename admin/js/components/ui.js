/**
 * Helpers compartidos de formato, saneamiento HTML y componentes visuales.
 */

const HTML_ESCAPE_MAP = {
  '&': '&amp;',
  '<': '&lt;',
  '>': '&gt;',
  '"': '&quot;',
  "'": '&#39;',
};

export function escapeHtml(value) {
  if (value === null || value === undefined) return '';
  return String(value).replace(/[&<>"']/g, (ch) => HTML_ESCAPE_MAP[ch]);
}

export function formatCurrency(amount) {
  const num = Number(amount || 0);
  return `$${num.toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

export function formatDateTime(isoString) {
  if (!isoString) return '—';
  const d = new Date(isoString);
  if (Number.isNaN(d.getTime())) return '—';
  return d.toLocaleString('es-VE', {
    day: '2-digit',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
  });
}

export function formatDateOnly(isoString) {
  if (!isoString) return '—';
  const d = new Date(isoString);
  if (Number.isNaN(d.getTime())) return '—';
  return d.toLocaleDateString('es-VE', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  });
}

const BADGE_VARIANTS = {
  confirmada:     { cls: 'badge-info',      label: 'Confirmada'     },
  abordada:       { cls: 'badge-success',   label: 'Abordada'       },
  pendiente:      { cls: 'badge-warning',   label: 'Pendiente'      },
  pendiente_pago: { cls: 'badge-warning',   label: 'Pendiente pago' },
  cancelada:      { cls: 'badge-danger',    label: 'Cancelada'      },
  expirada:       { cls: 'badge-danger',    label: 'Expirada'       },
  programado:     { cls: 'badge-info',      label: 'Programado'     },
  abordando:      { cls: 'badge-warning',   label: 'Abordando'      },
  completado:     { cls: 'badge-success',   label: 'Completado'     },
  aprobado:       { cls: 'badge-success',   label: 'Aprobado'       },
  en_revision:    { cls: 'badge-warning',   label: 'En revisión'    },
  reembolsado:    { cls: 'badge-danger',    label: 'Reembolsado'    },
  activo:         { cls: 'badge-success',   label: 'Activo'         },
  inactivo:       { cls: 'badge-neutral',   label: 'Inactivo'       },
  // Roles corporativos Rutas Express
  jefe:           { cls: 'badge-admin',     label: 'Jefe (Admin)'   },
  vendedor:       { cls: 'badge-info',      label: 'Vendedor'       },
  cliente:        { cls: 'badge-passenger', label: 'Cliente'        },
  admin:          { cls: 'badge-admin',     label: 'Admin'          },
  user:           { cls: 'badge-passenger', label: 'Pasajero'       },
  administrador:  { cls: 'badge-admin',     label: 'Admin'          },
  pasajero:       { cls: 'badge-passenger', label: 'Pasajero'       },
};

export function renderBadge(statusKey, customLabel = null) {
  const normalized = String(statusKey || '').toLowerCase();
  const variant = BADGE_VARIANTS[normalized] || { cls: 'badge-neutral', label: statusKey || 'N/A' };
  const text = customLabel || variant.label;
  return `<span class="badge ${variant.cls}"><span class="badge-dot" aria-hidden="true"></span>${escapeHtml(text)}</span>`;
}

const TOAST_ICONS = {
  success: 'check_circle',
  warning: 'warning',
  error:   'error',
  info:    'info',
};

export function showToast(message, tone = 'info') {
  const container = document.getElementById('toastContainer');
  if (!container) return;

  const el = document.createElement('div');
  el.className = `toast is-${tone}`;
  el.setAttribute('role', 'status');
  el.innerHTML = `
    <span class="material-symbols-rounded" aria-hidden="true">${TOAST_ICONS[tone] || 'info'}</span>
    <span>${escapeHtml(message)}</span>
  `;
  container.appendChild(el);

  // Animación de entrada
  el.style.opacity = '0';
  el.style.transform = 'translateX(20px)';
  el.style.transition = 'opacity 220ms ease, transform 220ms ease';
  requestAnimationFrame(() => {
    el.style.opacity = '1';
    el.style.transform = 'translateX(0)';
  });

  setTimeout(() => {
    el.style.opacity = '0';
    el.style.transform = 'translateX(20px)';
    setTimeout(() => el.remove(), 220);
  }, 3800);
}

export function getGreetingByHour() {
  const hour = new Date().getHours();
  if (hour < 12) return 'Buenos días';
  if (hour < 19) return 'Buenas tardes';
  return 'Buenas noches';
}

/**
 * Validación de formularios — utilidad reutilizable.
 * Recibe un elemento <form> y un mapa de reglas.
 * Retorna true si válido, false si hay errores (pinta mensajes en el DOM).
 *
 * Reglas soportadas: required, minLength, maxLength, min, max, pattern, custom(value)=>string|null
 */
export function validateForm(formEl, rules = {}) {
  let valid = true;

  // Limpiar errores previos
  formEl.querySelectorAll('.form-field-error').forEach((el) => el.remove());
  formEl.querySelectorAll('.is-error').forEach((el) => el.classList.remove('is-error'));

  for (const [fieldName, fieldRules] of Object.entries(rules)) {
    const input = formEl.elements[fieldName];
    if (!input) continue;

    const value = input.value.trim();
    let errorMsg = null;

    if (fieldRules.required && !value) {
      errorMsg = fieldRules.requiredMsg || 'Este campo es obligatorio.';
    } else if (fieldRules.minLength && value.length < fieldRules.minLength) {
      errorMsg = fieldRules.minLengthMsg || `Mínimo ${fieldRules.minLength} caracteres.`;
    } else if (fieldRules.maxLength && value.length > fieldRules.maxLength) {
      errorMsg = fieldRules.maxLengthMsg || `Máximo ${fieldRules.maxLength} caracteres.`;
    } else if (fieldRules.min !== undefined && Number(value) < fieldRules.min) {
      errorMsg = fieldRules.minMsg || `El valor mínimo es ${fieldRules.min}.`;
    } else if (fieldRules.max !== undefined && Number(value) > fieldRules.max) {
      errorMsg = fieldRules.maxMsg || `El valor máximo es ${fieldRules.max}.`;
    } else if (fieldRules.pattern && !fieldRules.pattern.test(value)) {
      errorMsg = fieldRules.patternMsg || 'Formato no válido.';
    } else if (typeof fieldRules.custom === 'function') {
      errorMsg = fieldRules.custom(value);
    }

    if (errorMsg) {
      valid = false;
      input.classList.add('is-error');
      const errEl = document.createElement('div');
      errEl.className = 'form-field-error';
      errEl.textContent = errorMsg;
      input.closest('.form-field')?.appendChild(errEl) || input.insertAdjacentElement('afterend', errEl);
    }
  }

  return valid;
}
