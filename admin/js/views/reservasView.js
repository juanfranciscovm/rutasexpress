import { rutasExpressService } from '../services/rutasExpressService.js';
import { openReservaDetailModal } from './dashboardView.js';
import { openFacturaModal } from '../components/facturaModal.js';
import { escapeHtml, formatCurrency, formatDateTime, renderBadge } from '../components/ui.js';

export async function renderReservasView(container, { state }) {
  const { reservas, servicios, cancelaciones } = await rutasExpressService.listReservasCompleto();

  const totalMonto = reservas
    .filter((r) => r.estado !== 'cancelada')
    .reduce((acc, r) => acc + Number(r.precio_cobrado), 0);
  const totalKg = reservas.reduce((acc, r) => acc + r.pesoEquipajeTotal, 0);

  container.innerHTML = `
    <header class="page-header">
      <div class="page-header-copy">
        <h1>Reservas, Equipajes y Servicios</h1>
        <p>Trazabilidad completa de boletos, equipaje facturado, cancelaciones y servicios adicionales.</p>
      </div>
    </header>

    <div class="kpi-strip">
      <div class="kpi-mini-card">
        <div>
          <div class="kpi-mini-label">Total Boletos</div>
          <div class="kpi-mini-value">${reservas.length}</div>
        </div>
        <span class="kpi-mini-icon is-blue"><span class="material-symbols-rounded" aria-hidden="true">confirmation_number</span></span>
      </div>
      <div class="kpi-mini-card">
        <div>
          <div class="kpi-mini-label">Valor Facturado</div>
          <div class="kpi-mini-value">${formatCurrency(totalMonto)}</div>
        </div>
        <span class="kpi-mini-icon is-cyan"><span class="material-symbols-rounded" aria-hidden="true">payments</span></span>
      </div>
      <div class="kpi-mini-card">
        <div>
          <div class="kpi-mini-label">Equipaje Total</div>
          <div class="kpi-mini-value">${totalKg.toFixed(1)} kg</div>
        </div>
        <span class="kpi-mini-icon is-orange"><span class="material-symbols-rounded" aria-hidden="true">luggage</span></span>
      </div>
      <div class="kpi-mini-card">
        <div>
          <div class="kpi-mini-label">Cancelaciones</div>
          <div class="kpi-mini-value">${cancelaciones.length}</div>
        </div>
        <span class="kpi-mini-icon is-dark"><span class="material-symbols-rounded" aria-hidden="true">cancel</span></span>
      </div>
    </div>

    <div class="tabs-bar" role="tablist" aria-label="Subsecciones de reservas">
      <button type="button" class="tab-btn is-active" data-tab="boletos" role="tab" aria-selected="true">Boletos (${reservas.length})</button>
      <button type="button" class="tab-btn" data-tab="servicios" role="tab" aria-selected="false">Servicios Extra (${servicios.length})</button>
      <button type="button" class="tab-btn" data-tab="cancelaciones" role="tab" aria-selected="false">Cancelaciones (${cancelaciones.length})</button>
    </div>

    <section id="tabPanelBoletos" class="card">
      <div class="card-header" style="flex-wrap:wrap;">
        <div>
          <h2 class="card-title">Historial de Reservas</h2>
          <p class="card-subtitle">Selecciona una reserva para ver su detalle o emitir la factura</p>
        </div>
        <div class="toolbar-filters">
          <input type="search" id="resSearch" class="input-field" placeholder="Pasajero, documento o código..." aria-label="Buscar reservas" value="${escapeHtml(state.globalQuery || '')}">
          <select id="resEstadoFilter" class="select-field" aria-label="Filtrar por estado">
            <option value="todos">Todos los estados</option>
            <option value="confirmada">Confirmada</option>
            <option value="abordada">Abordada</option>
            <option value="pendiente">Pendiente</option>
            <option value="cancelada">Cancelada</option>
          </select>
        </div>
      </div>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>Código</th>
              <th>Pasajero</th>
              <th>Ruta</th>
              <th>Asiento / Clase</th>
              <th>Equipaje</th>
              <th>Pago</th>
              <th>Estado</th>
              <th>Factura</th>
            </tr>
          </thead>
          <tbody id="resTbody"></tbody>
        </table>
      </div>
    </section>

    <section id="tabPanelServicios" class="card" hidden>
      <div class="card-header">
        <div>
          <h2 class="card-title">Catálogo de Servicios Adicionales</h2>
          <p class="card-subtitle">Complementos disponibles vinculados a la compra del pasajero</p>
        </div>
      </div>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>Servicio</th>
              <th>Descripción</th>
              <th>Precio Base</th>
              <th>Estado</th>
            </tr>
          </thead>
          <tbody>
            ${servicios
              .map(
                (s) => `
                <tr>
                  <td class="cell-primary">${escapeHtml(s.nombre)}</td>
                  <td style="font-size:0.78rem; color:var(--re-text-muted);">${escapeHtml(s.descripcion)}</td>
                  <td class="num-tabular">${formatCurrency(s.precio_base)}</td>
                  <td>${renderBadge(s.estado)}</td>
                </tr>`
              )
              .join('')}
          </tbody>
        </table>
      </div>
    </section>

    <section id="tabPanelCancelaciones" class="card" hidden>
      <div class="card-header">
        <div>
          <h2 class="card-title">Registro de Cancelaciones</h2>
          <p class="card-subtitle">Control de penalizaciones por cargo administrativo y reembolsos emitidos</p>
        </div>
      </div>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Reserva</th>
              <th>Pasajero</th>
              <th>Fecha Cancelación</th>
              <th>Fee Cobrado</th>
              <th>Reembolsado</th>
            </tr>
          </thead>
          <tbody>
            ${cancelaciones.length
              ? cancelaciones
                  .map(
                    (c) => `
                    <tr>
                      <td class="num-tabular">#${c.id_cancelacion}</td>
                      <td class="cell-primary">${escapeHtml(c.codigoReserva)}</td>
                      <td>${escapeHtml(c.pasajeroNombre)}</td>
                      <td>${escapeHtml(formatDateTime(c.fecha_cancelacion))}</td>
                      <td class="num-tabular">${formatCurrency(c.fee_cobrado)}</td>
                      <td class="num-tabular">${formatCurrency(c.monto_reembolsado)}</td>
                    </tr>`
                  )
                  .join('')
              : '<tr><td colspan="6"><div class="empty-state"><h3>Sin cancelaciones</h3></div></td></tr>'}
          </tbody>
        </table>
      </div>
    </section>
  `;

  // Cambio de tabs
  const panels = {
    boletos: document.getElementById('tabPanelBoletos'),
    servicios: document.getElementById('tabPanelServicios'),
    cancelaciones: document.getElementById('tabPanelCancelaciones'),
  };
  container.querySelectorAll('[data-tab]').forEach((tab) => {
    tab.addEventListener('click', () => {
      const key = tab.dataset.tab;
      container.querySelectorAll('[data-tab]').forEach((t) => {
        const active = t === tab;
        t.classList.toggle('is-active', active);
        t.setAttribute('aria-selected', String(active));
      });
      Object.entries(panels).forEach(([pKey, el]) => {
        if (el) el.hidden = pKey !== key;
      });
    });
  });

  // Filtros tabla boletos
  const searchEl = document.getElementById('resSearch');
  const estadoEl = document.getElementById('resEstadoFilter');
  const tbody = document.getElementById('resTbody');

  const drawTable = () => {
    const q = (searchEl?.value || '').trim().toLowerCase();
    const est = estadoEl?.value || 'todos';
    const filtered = reservas.filter((r) => {
      const matchEst = est === 'todos' || r.estado === est;
      const hay = `${r.codigo} ${r.pasajero?.nombre} ${r.pasajero?.apellido} ${r.pasajero?.numero_documento} ${r.viaje?.ruta?.origen} ${r.viaje?.ruta?.destino}`.toLowerCase();
      return matchEst && (!q || hay.includes(q));
    });

    tbody.innerHTML = filtered.length
      ? filtered
          .map(
            (r) => `
            <tr class="is-clickable" data-res-id="${r.id_reserva}" tabindex="0">
              <td>
                <span class="cell-primary">${escapeHtml(r.codigo)}</span>
                <span class="cell-secondary">${escapeHtml(formatDateTime(r.fecha_creacion))}</span>
              </td>
              <td>
                <span class="cell-primary">${escapeHtml(r.pasajero?.nombre)} ${escapeHtml(r.pasajero?.apellido)}</span>
                <span class="cell-secondary">${escapeHtml(r.pasajero?.numero_documento)}</span>
              </td>
              <td>
                <span class="cell-primary">${escapeHtml(r.viaje?.ruta?.origen.split(' ')[0])} → ${escapeHtml(r.viaje?.ruta?.destino.split(' ')[0])}</span>
                <span class="cell-secondary">${escapeHtml(formatDateTime(r.viaje?.fecha_hora_salida))}</span>
              </td>
              <td>
                <span class="cell-primary">${escapeHtml(r.asiento?.numero || '—')}</span>
                <span class="cell-secondary">${escapeHtml(r.asiento?.claseNombre)}</span>
              </td>
              <td>${r.pesoEquipajeTotal > 0 ? `${r.pesoEquipajeTotal.toFixed(1)} kg` : 'De mano'}</td>
              <td class="num-tabular">${formatCurrency(r.precio_cobrado)}</td>
              <td>${renderBadge(r.estado)}</td>
              <td>
                <div style="display:flex; gap:4px; flex-wrap:wrap;">
                  <button type="button" class="btn btn-secondary btn-sm" data-factura-id="${r.id_reserva}" aria-label="Ver factura de ${escapeHtml(r.codigo)}">
                    <span class="material-symbols-rounded" style="font-size:15px;" aria-hidden="true">receipt_long</span>
                    Factura
                  </button>
                  ${r.documento_identidad?.view_url ? `<a class="btn btn-secondary btn-sm" href="${escapeHtml(r.documento_identidad.view_url)}" target="_blank" rel="noopener" onclick="event.stopPropagation()" title="Ver documento de identidad">Doc</a>` : ''}
                  ${r.boleto_url ? `<a class="btn btn-secondary btn-sm" href="${escapeHtml(r.boleto_url)}" target="_blank" rel="noopener" onclick="event.stopPropagation()" title="Ver boleto y factura fiscal">Boleto</a>` : ''}
                </div>
              </td>
            </tr>`
          )
          .join('')
      : `<tr><td colspan="8"><div class="empty-state"><h3>Sin resultados</h3><p>No hay reservas que coincidan con el filtro aplicado.</p></div></td></tr>`;

    tbody.querySelectorAll('[data-factura-id]').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const found = reservas.find((item) => Number(item.id_reserva) === Number(btn.dataset.facturaId));
        if (found) openFacturaModal(found);
      });
    });

    tbody.querySelectorAll('[data-res-id]').forEach((row) => {
      const open = () => {
        const found = reservas.find((item) => item.id_reserva === Number(row.dataset.resId));
        if (found) openReservaDetailModal(found, () => renderReservasView(container, { state }));
      };
      row.addEventListener('click', open);
      row.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          open();
        }
      });
    });
  };

  searchEl?.addEventListener('input', drawTable);
  estadoEl?.addEventListener('change', drawTable);
  drawTable();
}
