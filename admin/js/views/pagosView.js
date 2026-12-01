import { rutasExpressService } from '../services/rutasExpressService.js';
import { escapeHtml, formatCurrency, formatDateTime, renderBadge, showToast } from '../components/ui.js';

export async function renderPagosView(container, { state }) {
  const { pagos, tiposMetodos } = await rutasExpressService.listPagos();

  const aprobados = pagos.filter((p) => p.estado === 'aprobado');
  const enRevision = pagos.filter((p) => p.estado === 'en_revision');
  const totalRecaudado = aprobados.reduce((acc, p) => acc + Number(p.monto_total), 0);

  container.innerHTML = `
    <header class="page-header">
      <div class="page-header-copy">
        <h1>Pagos y Recaudación</h1>
        <p>Conciliación de transacciones, instrumentos registrados y canales de cobro habilitados.</p>
      </div>
    </header>

    <div class="kpi-strip">
      <div class="kpi-mini-card">
        <div>
          <div class="kpi-mini-label">Recaudación Aprobada</div>
          <div class="kpi-mini-value">${formatCurrency(totalRecaudado)}</div>
        </div>
        <span class="kpi-mini-icon is-blue"><span class="material-symbols-rounded" aria-hidden="true">account_balance_wallet</span></span>
      </div>
      <div class="kpi-mini-card">
        <div>
          <div class="kpi-mini-label">Pagos Aprobados</div>
          <div class="kpi-mini-value">${aprobados.length}</div>
        </div>
        <span class="kpi-mini-icon is-cyan"><span class="material-symbols-rounded" aria-hidden="true">verified</span></span>
      </div>
      <div class="kpi-mini-card">
        <div>
          <div class="kpi-mini-label">En Revisión</div>
          <div class="kpi-mini-value">${enRevision.length}</div>
        </div>
        <span class="kpi-mini-icon is-orange"><span class="material-symbols-rounded" aria-hidden="true">hourglass_top</span></span>
      </div>
      <div class="kpi-mini-card">
        <div>
          <div class="kpi-mini-label">Métodos Habilitados</div>
          <div class="kpi-mini-value">${tiposMetodos.length}</div>
        </div>
        <span class="kpi-mini-icon is-dark"><span class="material-symbols-rounded" aria-hidden="true">credit_card</span></span>
      </div>
    </div>

    <article class="card">
      <div class="card-header" style="flex-wrap:wrap;">
        <div>
          <h2 class="card-title">Transacciones Registradas</h2>
          <p class="card-subtitle">Valida referencias en revisión o consulta el método enmascarado</p>
        </div>
        <div class="toolbar-filters">
          <input type="search" id="pagosSearch" class="input-field" placeholder="Referencia, usuario o método..." aria-label="Buscar pagos" value="${escapeHtml(state.globalQuery || '')}">
          <select id="pagosEstado" class="select-field" aria-label="Filtrar estado de pago">
            <option value="todos">Todos los estados</option>
            <option value="aprobado">Aprobado</option>
            <option value="en_revision">En revisión</option>
            <option value="reembolsado">Reembolsado</option>
          </select>
        </div>
      </div>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>Referencia</th>
              <th>Origen</th>
              <th>Usuario</th>
              <th>Método</th>
              <th>Fecha</th>
              <th>Monto</th>
              <th>Estado</th>
              <th>Acción</th>
            </tr>
          </thead>
          <tbody id="pagosTbody"></tbody>
        </table>
      </div>
    </article>
  `;

  const searchInput = document.getElementById('pagosSearch');
  const estadoSelect = document.getElementById('pagosEstado');
  const tbody = document.getElementById('pagosTbody');

  const renderRows = () => {
    const q = (searchInput?.value || '').trim().toLowerCase();
    const est = estadoSelect?.value || 'todos';
    const filtered = pagos.filter((p) => {
      const matchEst = est === 'todos' || p.estado === est;
      const hay = `${p.referencia} ${p.usuario_nombre} ${p.datos_enmascarados} ${p.tipo_metodo} ${p.codigo_reserva}`.toLowerCase();
      return matchEst && (!q || hay.includes(q));
    });

    tbody.innerHTML = filtered.length
      ? filtered
          .map(
            (p) => `
            <tr>
              <td class="cell-primary">${escapeHtml(p.referencia)}</td>
              <td><span class="badge badge-neutral">${escapeHtml(p.codigo_reserva)}</span></td>
              <td>${escapeHtml(p.usuario_nombre)}</td>
              <td>
                <span class="cell-primary">${escapeHtml(p.tipo_metodo)}</span>
                <span class="cell-secondary">${escapeHtml(p.datos_enmascarados)}</span>
              </td>
              <td>${escapeHtml(formatDateTime(p.fecha_pago))}</td>
              <td class="num-tabular">${formatCurrency(p.monto_total)}</td>
              <td>${renderBadge(p.estado)}</td>
              <td>
                <div style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
                  ${p.estado === 'en_revision'
                    ? `<button type="button" class="btn btn-brand btn-sm" data-aprobar-pago="${p.id_pago}">Aprobar</button>`
                    : '<span class="cell-secondary">Conciliado</span>'}
                  ${p.boleto_url ? `<a class="btn btn-secondary btn-sm" href="${escapeHtml(p.boleto_url)}" target="_blank" rel="noopener">${escapeHtml(p.factura_numero || 'Boleto')}</a>` : ''}
                </div>
              </td>
            </tr>`
          )
          .join('')
      : `<tr><td colspan="8"><div class="empty-state"><h3>Sin transacciones</h3><p>No hay pagos que coincidan con la búsqueda.</p></div></td></tr>`;

    tbody.querySelectorAll('[data-aprobar-pago]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        await rutasExpressService.updatePagoEstado(btn.dataset.aprobarPago, 'aprobado');
        showToast('Pago marcado como aprobado en estado local.', 'success');
        renderPagosView(container, { state });
      });
    });
  };

  searchInput?.addEventListener('input', renderRows);
  estadoSelect?.addEventListener('change', renderRows);
  renderRows();
}
