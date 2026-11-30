import { openModal } from './modal.js';
import { openFacturaModal } from './facturaModal.js';
import { escapeHtml, formatCurrency, formatDateTime, renderBadge } from './ui.js';

/**
 * Normaliza etiquetas de clase de asiento para alinear el esquema ER
 * (Ejecutivo / Semi-cama / Estándar) con los tabs visuales del sitio público (VIP / General).
 */
function matchesClassFilter(claseNombre, filterKey) {
  if (filterKey === 'todos') return true;
  const norm = String(claseNombre || '').toLowerCase();
  if (filterKey === 'vip') return norm.includes('ejecutivo') || norm.includes('vip');
  if (filterKey === 'semicama') return norm.includes('semi');
  if (filterKey === 'general') return norm.includes('estándar') || norm.includes('estandar') || norm.includes('general');
  return true;
}

/**
 * Genera el HTML del plano de cabina 2+2 con Conductor, Acceso y Pasillo.
 */
export function buildBusCabinHtml({
  title = 'Mapa de asientos',
  subtitle = '',
  asientos = [],
  selectedId = null,
  filterKey = 'todos',
  interactive = true,
}) {
  const filtered = asientos.filter((a) => matchesClassFilter(a.claseNombre, filterKey));
  const rows = [];
  for (let i = 0; i < filtered.length; i += 4) {
    rows.push(filtered.slice(i, i + 4));
  }

  const renderSeatBtn = (seat) => {
    if (!seat) return '<span class="bus-seat-spacer" aria-hidden="true"></span>';
    const isSelected = Number(selectedId) === Number(seat.id_asiento);
    const isOccupied = Boolean(seat.ocupado);
    const normClass = String(seat.claseNombre || '').toLowerCase();
    const classMod = normClass.includes('ejecutivo') || normClass.includes('vip')
      ? 'is-vip'
      : normClass.includes('semi')
        ? 'is-semicama'
        : 'is-general';

    const stateCls = isSelected ? 'is-selected' : isOccupied ? 'is-occupied' : 'is-available';
    const tag = interactive ? 'button' : 'div';
    const attrs = interactive
      ? `type="button" data-seat-id="${seat.id_asiento}" aria-label="Asiento ${escapeHtml(seat.numero)} (${escapeHtml(seat.claseNombre)}) — ${isOccupied ? 'Ocupado' : 'Disponible'}"`
      : `title="Asiento ${escapeHtml(seat.numero)} · ${escapeHtml(seat.claseNombre)}"`;

    return `
      <${tag} class="bus-seat-btn ${stateCls} ${classMod}" ${attrs}>
        <span class="bus-seat-num">${escapeHtml(seat.numero)}</span>
      </${tag}>
    `;
  };

  return `
    <div class="bus-cabin-card">
      <div class="bus-cabin-title">${escapeHtml(title)}</div>
      ${subtitle ? `<div class="bus-cabin-subtitle">${escapeHtml(subtitle)}</div>` : ''}

      <div class="bus-cabin-shell">
        <div class="bus-cabin-front">
          <span class="bus-cabin-front-item">
            <span class="material-symbols-rounded" aria-hidden="true">adjust</span>
            Conductor
          </span>
          <span class="bus-cabin-front-item">
            Acceso
            <span class="material-symbols-rounded" aria-hidden="true">sensor_door</span>
          </span>
        </div>

        <div class="bus-cabin-grid-wrap">
          <div class="bus-cabin-aisle-label" aria-hidden="true">Pasillo</div>
          <div class="bus-cabin-rows">
            ${rows.length
              ? rows
                  .map(
                    (row) => `
                    <div class="bus-cabin-row">
                      <div class="bus-cabin-pair">
                        ${renderSeatBtn(row[0])}
                        ${renderSeatBtn(row[1])}
                      </div>
                      <div class="bus-cabin-aisle-gap"></div>
                      <div class="bus-cabin-pair">
                        ${renderSeatBtn(row[2])}
                        ${renderSeatBtn(row[3])}
                      </div>
                    </div>`
                  )
                  .join('')
              : '<div class="cell-secondary" style="text-align:center; padding:16px;">Sin asientos en esta categoría</div>'}
          </div>
        </div>
      </div>

      <div class="bus-cabin-legend">
        <span><i class="legend-dot is-available"></i> Disponible</span>
        <span><i class="legend-dot is-occupied"></i> Ocupado</span>
        <span><i class="legend-dot is-selected"></i> Seleccionado</span>
      </div>
    </div>
  `;
}

/**
 * Abre el modal interactivo de Detalle de Viaje y Mapa de Asientos en vivo
 * (alineado con el diseño "Elige tu asiento / Detalle de ruta" de Rutas Express).
 */
export function openTripSeatMapModal({ viaje, asientos }) {
  let activeFilter = 'todos';
  const firstOccupied = asientos.find((a) => a.ocupado) || asientos[0] || null;
  let selectedSeatId = firstOccupied ? firstOccupied.id_asiento : null;

  const renderPanelContent = () => {
    const selected = asientos.find((a) => Number(a.id_asiento) === Number(selectedSeatId)) || null;
    const ocupadosCount = asientos.filter((a) => a.ocupado).length;
    const disponiblesCount = Math.max(0, asientos.length - ocupadosCount);

    const routeShort = `${viaje.ruta?.origen?.split(' ')[0] || ''} → ${viaje.ruta?.destino?.split(' ')[0] || ''}`;

    const detailHtml = selected
      ? selected.ocupado && selected.reserva
        ? `
          <div class="seat-detail-heading">Asiento N.º ${escapeHtml(selected.numero)} · ${escapeHtml(selected.claseNombre)}</div>
          <div class="seat-detail-price">${formatCurrency(selected.reserva.precio_cobrado)}</div>
          <div class="seat-detail-meta">
            ${escapeHtml(routeShort)} · Asiento ${escapeHtml(selected.numero)} · ${escapeHtml(selected.claseNombre)} ·
            ${selected.reserva.pesoEquipajeTotal > 0 ? `${selected.reserva.pesoEquipajeTotal.toFixed(1)} kg` : 'Equipaje de mano'}
          </div>
          <div class="seat-detail-pill-row">
            <span class="badge badge-neutral">N.º ${escapeHtml(selected.numero)}</span>
            ${renderBadge(selected.reserva.estado)}
          </div>
          <div class="detail-box" style="margin-top:12px;">
            <span class="detail-box-label">Pasajero asignado</span>
            <div class="detail-box-value">${escapeHtml(selected.reserva.pasajero?.nombre)} ${escapeHtml(selected.reserva.pasajero?.apellido)}</div>
            <span class="cell-secondary">${escapeHtml(selected.reserva.pasajero?.tipoDocumentoNombre)}: ${escapeHtml(selected.reserva.pasajero?.numero_documento)}</span>
          </div>
          <div class="detail-box" style="margin-top:10px;">
            <span class="detail-box-label">Equipaje registrado</span>
            <div class="detail-box-value">${selected.reserva.equipajes?.length ? `${selected.reserva.pesoEquipajeTotal.toFixed(1)} kg declarados` : 'Solo equipaje de mano (20 kg máx.)'}</div>
            <span class="cell-secondary">Código: ${escapeHtml(selected.reserva.codigo)}</span>
          </div>
          <div style="margin-top:14px; display:flex; gap:8px; flex-wrap:wrap;">
            <button type="button" id="btnSeatOpenFactura" class="btn btn-primary">
              <span class="material-symbols-rounded" style="font-size:17px;" aria-hidden="true">receipt_long</span>
              Ver Factura del Boleto
            </button>
          </div>
        `
        : `
          <div class="seat-detail-heading">Asiento N.º ${escapeHtml(selected.numero)} · ${escapeHtml(selected.claseNombre)}</div>
          <div class="seat-detail-meta">
            ${escapeHtml(routeShort)} · Bus ${escapeHtml(viaje.autobus?.placa)} · ${escapeHtml(viaje.modelo?.marca)} ${escapeHtml(viaje.modelo?.modelo)}
          </div>
          <div class="seat-detail-pill-row" style="margin-top:10px;">
            ${renderBadge('activo', 'Disponible')}
            <span class="badge badge-info">${escapeHtml(selected.claseNombre)}</span>
          </div>
          <div class="detail-box" style="margin-top:12px;">
            <span class="detail-box-label">Equipaje permitido</span>
            <div class="detail-box-value">Hasta 20 kg incluidos</div>
            <span class="cell-secondary">Equipaje adicional configurable al reservar</span>
          </div>
          <div class="seat-available-banner">
            <span class="material-symbols-rounded" aria-hidden="true">check_circle</span>
            Asiento disponible para asignación en taquilla o web
          </div>
        `
      : '<p class="cell-secondary">Selecciona un asiento en el mapa para ver su detalle.</p>';

    return `
      <div class="seat-modal-layout">
        <div class="seat-modal-left">
          <div class="seat-cabin-backdrop">
            ${buildBusCabinHtml({
              title: 'Mapa de asientos',
              subtitle: routeShort,
              asientos,
              selectedId: selectedSeatId,
              filterKey: activeFilter,
              interactive: true,
            })}
          </div>
          <div class="tabs-bar seat-class-tabs" role="tablist" aria-label="Filtrar clase de asiento">
            <button type="button" class="tab-btn ${activeFilter === 'todos' ? 'is-active' : ''}" data-seat-filter="todos">Todos (${asientos.length})</button>
            <button type="button" class="tab-btn ${activeFilter === 'vip' ? 'is-active' : ''}" data-seat-filter="vip">Asiento VIP / Ejecutivo</button>
            <button type="button" class="tab-btn ${activeFilter === 'semicama' ? 'is-active' : ''}" data-seat-filter="semicama">Semi-cama</button>
            <button type="button" class="tab-btn ${activeFilter === 'general' ? 'is-active' : ''}" data-seat-filter="general">Asiento General</button>
          </div>
        </div>

        <div class="seat-modal-right">
          <div class="seat-trip-summary">
            <span class="badge badge-info">Salida ${escapeHtml(formatDateTime(viaje.fecha_hora_salida))}</span>
            <span class="badge badge-neutral">${disponiblesCount} disp. · ${ocupadosCount} ocup.</span>
          </div>
          ${detailHtml}
          <div class="detail-box" style="margin-top:14px;">
            <span class="detail-box-label">Descripción de ruta</span>
            <div style="font-size:0.78rem; color:var(--re-text-body); margin-top:4px;">
              ${escapeHtml(viaje.ruta?.descripcion_ruta || `${viaje.ruta?.origen} → ${viaje.ruta?.destino} (${viaje.ruta?.duracion_estimada})`)}
            </div>
          </div>
        </div>
      </div>
    `;
  };

  openModal({
    title: `Detalle de Viaje y Asientos — ${viaje.ruta?.origen?.split(' ')[0] || ''} → ${viaje.ruta?.destino?.split(' ')[0] || ''}`,
    size: 'lg',
    bodyHtml: `<div id="tripSeatModalRoot">${renderPanelContent()}</div>`,
    onMount: () => {
      const root = document.getElementById('tripSeatModalRoot');
      const bindEvents = () => {
        root?.querySelectorAll('[data-seat-id]').forEach((btn) => {
          btn.addEventListener('click', () => {
            selectedSeatId = Number(btn.dataset.seatId);
            root.innerHTML = renderPanelContent();
            bindEvents();
          });
        });
        root?.querySelectorAll('[data-seat-filter]').forEach((tab) => {
          tab.addEventListener('click', () => {
            activeFilter = tab.dataset.seatFilter;
            root.innerHTML = renderPanelContent();
            bindEvents();
          });
        });
        document.getElementById('btnSeatOpenFactura')?.addEventListener('click', () => {
          const selected = asientos.find((a) => Number(a.id_asiento) === Number(selectedSeatId));
          if (selected?.reserva) {
            openFacturaModal(selected.reserva);
          }
        });
      };
      bindEvents();
    },
  });
}
