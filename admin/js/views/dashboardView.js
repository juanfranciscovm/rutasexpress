import { rutasExpressService } from '../services/rutasExpressService.js';
import { renderSmoothLineChart, renderDonutChart } from '../components/charts.js';
import { openModal } from '../components/modal.js';
import { openFacturaModal } from '../components/facturaModal.js';
import { openTripSeatMapModal } from '../components/seatMap.js';
import {
  escapeHtml,
  formatCurrency,
  formatDateTime,
  getGreetingByHour,
  renderBadge,
  showToast,
} from '../components/ui.js';

export function openReservaDetailModal(reserva, onStateChanged) {
  const equipajeTexto = reserva.equipajes.length
    ? `${reserva.pesoEquipajeTotal.toFixed(1)} kg (${formatCurrency(reserva.equipajes.reduce((s, e) => s + e.precio_cobrado, 0))})`
    : 'Sin equipaje facturado';

  const serviciosTexto = reserva.serviciosExtra.length
    ? reserva.serviciosExtra.map((s) => s.servicio?.nombre || 'Servicio').join(', ')
    : 'Ninguno';

  const cancelacionHtml = reserva.cancelacion
    ? `
      <div class="detail-box" style="grid-column:1 / -1; background: var(--re-danger-bg); border-color: #FCA5A5;">
        <span class="detail-box-label" style="color: var(--re-danger-text);">Registro de Cancelación</span>
        <div class="detail-box-value" style="color: var(--re-danger-text);">
          Fecha: ${escapeHtml(formatDateTime(reserva.cancelacion.fecha_cancelacion))} ·
          Fee cobrado: ${formatCurrency(reserva.cancelacion.fee_cobrado)} ·
          Reembolsado: ${formatCurrency(reserva.cancelacion.monto_reembolsado)}
        </div>
      </div>
    `
    : '';

  openModal({
    title: `Detalle de Reserva ${reserva.codigo}`,
    bodyHtml: `
      <div class="detail-grid">
        <div class="detail-box">
          <span class="detail-box-label">Pasajero</span>
          <div class="detail-box-value">${escapeHtml(reserva.pasajero?.nombre)} ${escapeHtml(reserva.pasajero?.apellido)}</div>
          <span class="cell-secondary">${escapeHtml(reserva.pasajero?.tipoDocumentoNombre)}: ${escapeHtml(reserva.pasajero?.numero_documento)}</span>
        </div>
        <div class="detail-box">
          <span class="detail-box-label">Comprador</span>
          <div class="detail-box-value">${escapeHtml(reserva.usuario?.username || 'Taquilla')}</div>
          <span class="cell-secondary">${escapeHtml(reserva.usuario?.email || 'Venta presencial')}</span>
        </div>
        <div class="detail-box">
          <span class="detail-box-label">Ruta y Salida</span>
          <div class="detail-box-value">${escapeHtml(reserva.viaje?.ruta?.origen)} → ${escapeHtml(reserva.viaje?.ruta?.destino)}</div>
          <span class="cell-secondary">${escapeHtml(formatDateTime(reserva.viaje?.fecha_hora_salida))} · Bus ${escapeHtml(reserva.viaje?.autobus?.placa)}</span>
        </div>
        <div class="detail-box">
          <span class="detail-box-label">Asiento y Clase</span>
          <div class="detail-box-value">Asiento ${escapeHtml(reserva.asiento?.numero || '—')} · ${escapeHtml(reserva.asiento?.claseNombre || 'Estándar')}</div>
          <span class="cell-secondary">${escapeHtml(reserva.viaje?.modelo?.marca)} ${escapeHtml(reserva.viaje?.modelo?.modelo)}</span>
        </div>
        <div class="detail-box">
          <span class="detail-box-label">Equipaje y Servicios</span>
          <div class="detail-box-value">${escapeHtml(equipajeTexto)}</div>
          <span class="cell-secondary">Extras: ${escapeHtml(serviciosTexto)}</span>
        </div>
        <div class="detail-box">
          <span class="detail-box-label">Pago y Estado</span>
          <div class="detail-box-value">${formatCurrency(reserva.precio_cobrado)} · ${renderBadge(reserva.estado)}</div>
          <span class="cell-secondary">${escapeHtml(reserva.pago?.metodoNombre || 'Pendiente')} (${escapeHtml(reserva.pago?.referencia || 'Sin ref.')})</span>
        </div>
        ${cancelacionHtml}
      </div>
      <div style="margin-top: 16px;">
        <label for="modalReservaEstado" style="display:block; font-size:0.75rem; font-weight:700; color:var(--re-text-label); margin-bottom:6px;">
          Actualizar estado operativo
        </label>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
          <select id="modalReservaEstado" class="select-field" style="flex:1; min-width:180px;">
            <option value="confirmada" ${reserva.estado === 'confirmada' ? 'selected' : ''}>Confirmada</option>
            <option value="pendiente_pago" ${reserva.estado === 'pendiente_pago' || reserva.estado === 'pendiente' ? 'selected' : ''}>Pendiente de pago</option>
            <option value="abordada" ${reserva.estado === 'abordada' ? 'selected' : ''}>Abordada</option>
            <option value="cancelada" ${reserva.estado === 'cancelada' ? 'selected' : ''}>Cancelada</option>
            <option value="expirada" ${reserva.estado === 'expirada' ? 'selected' : ''}>Expirada</option>
          </select>
          <button type="button" id="btnGuardarEstadoReserva" class="btn btn-brand">Guardar estado</button>
        </div>
      </div>
    `,
    footerHtml: `
      <button type="button" class="btn btn-secondary" data-modal-close>Cerrar</button>
      <button type="button" id="btnAbrirFacturaReserva" class="btn btn-primary">
        <span class="material-symbols-rounded" style="font-size:17px;" aria-hidden="true">receipt_long</span>
        Ver Factura
      </button>
    `,
    onMount: ({ close }) => {
      const btn = document.getElementById('btnGuardarEstadoReserva');
      const select = document.getElementById('modalReservaEstado');
      btn?.addEventListener('click', async () => {
        await rutasExpressService.updateReservaEstado(reserva.id_reserva, select.value);
        showToast(`Reserva ${reserva.codigo} actualizada a "${select.value}".`, 'success');
        close();
        if (typeof onStateChanged === 'function') onStateChanged();
      });
      document.getElementById('btnAbrirFacturaReserva')?.addEventListener('click', () => {
        openFacturaModal(reserva);
      });
    },
  });
}

export async function renderDashboardView(container, { state, navigateTo }) {
  const admin = await rutasExpressService.getAdminProfile();
  const data = await rutasExpressService.getDashboardData(state.dateRange);

  const rangeOptions = [
    { key: 'hoy', label: 'Hoy' },
    { key: '7d', label: '7 días' },
    { key: '30d', label: '30 días' },
    { key: '90d', label: 'Trimestre' },
  ];

  container.innerHTML = `
    <header class="page-header">
      <div class="page-header-copy">
        <h1>Panel Administrativo</h1>
        <p>${escapeHtml(getGreetingByHour())}, <strong>${escapeHtml(admin.username)}</strong> — Monitoreo operativo de rutas, flota y boletos.</p>
      </div>
      <div class="page-header-actions">
        <div class="segmented-control" role="group" aria-label="Selector de rango de fechas">
          ${rangeOptions
            .map(
              (opt) => `
              <button
                type="button"
                class="segmented-btn ${state.dateRange === opt.key ? 'is-active' : ''}"
                data-range="${opt.key}"
                aria-pressed="${state.dateRange === opt.key}"
              >${opt.label}</button>`
            )
            .join('')}
        </div>
      </div>
    </header>

    <!-- Fila KPI: Métricas reales y accesos rápidos -->
    <section class="kpi-strip" aria-label="Métricas clave" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(175px, 1fr)); gap:14px; margin-bottom:18px;">
      <article class="card" style="padding:16px 18px; display:flex; flex-direction:column; gap:6px;">
        <span class="cell-secondary" style="margin:0;">Ingresos Confirmados</span>
        <strong style="font-size:1.35rem; color:var(--re-text-dark);">${formatCurrency(data.kpis?.ingresosTotales ?? data.totalIngresosSerie)}</strong>
        <button type="button" class="card-link-btn" data-nav="pagos" style="justify-content:flex-start; padding:0;">Ver pagos →</button>
      </article>
      <article class="card" style="padding:16px 18px; display:flex; flex-direction:column; gap:6px;">
        <span class="cell-secondary" style="margin:0;">Pagadas vs Por Pagar</span>
        <strong style="font-size:1.35rem; color:var(--re-text-dark);">${data.kpis?.reservasPagadas ?? 0} / ${data.kpis?.reservasPorPagar ?? 0}</strong>
        <button type="button" class="card-link-btn" data-nav="reservas" style="justify-content:flex-start; padding:0;">Ver reservas →</button>
      </article>
      <article class="card" style="padding:16px 18px; display:flex; flex-direction:column; gap:6px;">
        <span class="cell-secondary" style="margin:0;">Boletos Emitidos</span>
        <strong style="font-size:1.35rem; color:var(--re-text-dark);">${data.kpis?.boletosEmitidos ?? 0}</strong>
        <a class="card-link-btn" href="../taquilla/index.php" style="justify-content:flex-start; padding:0; text-decoration:none;">Taquilla POS →</a>
      </article>
      <article class="card" style="padding:16px 18px; display:flex; flex-direction:column; gap:6px;">
        <span class="cell-secondary" style="margin:0;">Rutas Activas</span>
        <strong style="font-size:1.35rem; color:var(--re-text-dark);">${data.kpis?.rutasActivas ?? 0}</strong>
        <button type="button" class="card-link-btn" data-nav="rutas" style="justify-content:flex-start; padding:0;">Gestionar rutas →</button>
      </article>
      <article class="card" style="padding:16px 18px; display:flex; flex-direction:column; gap:6px;">
        <span class="cell-secondary" style="margin:0;">Usuarios Registrados</span>
        <strong style="font-size:1.35rem; color:var(--re-text-dark);">${data.kpis?.usuariosRegistrados ?? 0}</strong>
        <button type="button" class="card-link-btn" data-nav="usuarios" style="justify-content:flex-start; padding:0;">Ver usuarios →</button>
      </article>
    </section>

    <!-- Fila superior: 3 tarjetas equilibradas -->
    <section class="bento-top-row" aria-label="Indicadores principales">
      <!-- Tarjeta 1: Gráfico de líneas suavizadas -->
      <article class="card">
        <div class="card-header">
          <div>
            <h2 class="card-title">Reservas e Ingresos</h2>
            <p class="card-subtitle">Evolución del período seleccionado</p>
          </div>
          <button type="button" class="card-link-btn" data-nav="pagos">
            Ver más <span class="material-symbols-rounded" style="font-size:15px;" aria-hidden="true">arrow_forward</span>
          </button>
        </div>
        <div class="chart-headline">
          <div>
            <div class="chart-big-num">${formatCurrency(data.totalIngresosSerie)}</div>
            <div class="card-subtitle">${data.totalReservasSerie} reservas contabilizadas</div>
          </div>
          <span class="chart-delta ${data.series.deltaPositive ? 'is-up' : 'is-down'}">
            <span class="material-symbols-rounded" style="font-size:15px;" aria-hidden="true">trending_up</span>
            ${escapeHtml(data.series.deltaLabel)}
          </span>
        </div>
        <div id="dashLineChart"></div>
      </article>

      <!-- Tarjeta 2: Gráfico de dona con KPI central -->
      <article class="card">
        <div class="card-header">
          <div>
            <h2 class="card-title">Distribución Operativa</h2>
            <p class="card-subtitle">Participación sobre reservas del período</p>
          </div>
          <div class="segmented-control" role="group" aria-label="Modo de distribución">
            <button type="button" class="segmented-btn is-active" data-donut-mode="estados">Estados</button>
            <button type="button" class="segmented-btn" data-donut-mode="rutas">Rutas</button>
          </div>
        </div>
        <div id="dashDonutChart"></div>
      </article>

      <!-- Tarjeta 3: Próximas salidas programadas -->
      <article class="card">
        <div class="card-header">
          <div>
            <h2 class="card-title">Próximas Salidas</h2>
            <p class="card-subtitle">Viajes programados con unidad asignada</p>
          </div>
          <button type="button" class="card-link-btn" data-nav="rutas">
            Agenda <span class="material-symbols-rounded" style="font-size:15px;" aria-hidden="true">schedule</span>
          </button>
        </div>
        <ul class="departures-list" id="dashDeparturesList">
          ${data.viajesProximos.length
            ? data.viajesProximos
                .map(
                  (v) => `
                  <li class="departure-item" tabindex="0" data-viaje-id="${v.id_viaje}">
                    <div>
                      <div class="departure-route">${escapeHtml(v.ruta?.origen.split(' ')[0])} → ${escapeHtml(v.ruta?.destino.split(' ')[0])}</div>
                      <div class="departure-meta">${escapeHtml(formatDateTime(v.fecha_hora_salida))} · ${escapeHtml(v.autobus?.placa)}</div>
                    </div>
                    <div class="departure-right">
                      ${renderBadge(v.estadoOperativo)}
                      <div class="departure-seats">${v.asientosOcupados}/${v.capacidad} asientos</div>
                    </div>
                  </li>`
                )
                .join('')
            : '<li class="empty-state" style="padding:20px;">No hay salidas próximas registradas.</li>'}
        </ul>
      </article>
    </section>

    <!-- Fila inferior: 2 columnas asimétricas (2/3 izquierda + 1/3 derecha apilada) -->
    <section class="bento-bottom-row" aria-label="Actividad reciente y metas operativas">
      <!-- Columna izquierda: Tabla amplia de últimas reservas -->
      <article class="card">
        <div class="card-header" style="flex-wrap:wrap;">
          <div>
            <h2 class="card-title">Últimas Reservas y Boletos</h2>
            <p class="card-subtitle">Haz clic en cualquier fila para inspeccionar su trazabilidad completa</p>
          </div>
          <div class="toolbar-filters">
            <input
              type="search"
              id="dashReservaSearch"
              class="input-field"
              placeholder="Buscar pasajero, código o ruta..."
              aria-label="Buscar en últimas reservas"
              value="${escapeHtml(state.globalQuery || '')}"
              style="min-width: 205px;"
            >
            <select id="dashReservaEstado" class="select-field" aria-label="Filtrar por estado de reserva">
              <option value="todos">Todos los estados</option>
              <option value="confirmada">Confirmada</option>
              <option value="abordada">Abordada</option>
              <option value="pendiente">Pendiente</option>
              <option value="cancelada">Cancelada</option>
            </select>
            <button type="button" class="card-link-btn" data-nav="reservas">Historial completo</button>
          </div>
        </div>
        <div class="table-scroll">
          <table class="data-table">
            <thead>
              <tr>
                <th>Reserva</th>
                <th>Pasajero</th>
                <th>Ruta y Viaje</th>
                <th>Asiento</th>
                <th>Monto</th>
                <th>Estado</th>
              </tr>
            </thead>
            <tbody id="dashReservasTbody"></tbody>
          </table>
        </div>
      </article>

      <!-- Columna derecha apilada -->
      <div class="bento-side-stack">
        <!-- Tarjeta progreso / meta operativa -->
        <article class="card">
          <div class="card-header">
            <div>
              <h2 class="card-title">Meta de Ocupación</h2>
              <p class="card-subtitle">Asientos vendidos en salidas próximas</p>
            </div>
            <span class="badge badge-info">Meta ${data.ocupacion.meta}%</span>
          </div>
          <div class="occupancy-header">
            <span class="occupancy-pct">${data.ocupacion.porcentaje}%</span>
            <span class="card-subtitle">${data.ocupacion.asientosVendidos} de ${data.ocupacion.capacidadTotal} asientos</span>
          </div>
          <div class="progress-track" role="progressbar" aria-valuenow="${data.ocupacion.porcentaje}" aria-valuemin="0" aria-valuemax="100" aria-label="Ocupación de flota">
            <div class="progress-fill" style="width: ${Math.min(100, data.ocupacion.porcentaje)}%;"></div>
          </div>
          <div class="occupancy-breakdown">
            <div class="mini-stat-box">
              <span>Clase Ejecutiva</span>
              <strong>${data.ocupacion.ejecutivosVendidos} boletos</strong>
            </div>
            <div class="mini-stat-box">
              <span>Capacidad Flota</span>
              <strong>${data.ocupacion.capacidadTotal} plazas</strong>
            </div>
          </div>
        </article>

        <!-- Tarjeta resumen rápido / acceso a reportes -->
        <article class="card">
          <div class="card-header">
            <div>
              <h2 class="card-title">Resumen Operativo</h2>
              <p class="card-subtitle">Equipaje, servicios extra y cancelaciones</p>
            </div>
            <button type="button" class="card-link-btn" data-nav="flota">Flota</button>
          </div>
          <ul class="quick-ops-list">
            <li class="quick-ops-row">
              <div class="quick-ops-left">
                <span class="quick-ops-icon kpi-mini-icon is-blue"><span class="material-symbols-rounded" aria-hidden="true">luggage</span></span>
                <div>
                  <div class="quick-ops-label">Equipaje Facturado</div>
                  <div class="quick-ops-sub">${data.resumenOperativo.pesoEquipajeKg.toFixed(1)} kg declarados</div>
                </div>
              </div>
              <span class="quick-ops-val">${formatCurrency(data.resumenOperativo.ingresosEquipaje)}</span>
            </li>
            <li class="quick-ops-row">
              <div class="quick-ops-left">
                <span class="quick-ops-icon kpi-mini-icon is-cyan"><span class="material-symbols-rounded" aria-hidden="true">add_task</span></span>
                <div>
                  <div class="quick-ops-label">Servicios Adicionales</div>
                  <div class="quick-ops-sub">Seguro, WiFi y Embarque</div>
                </div>
              </div>
              <span class="quick-ops-val">${data.resumenOperativo.serviciosAdicionales} activos</span>
            </li>
            <li class="quick-ops-row">
              <div class="quick-ops-left">
                <span class="quick-ops-icon kpi-mini-icon is-orange"><span class="material-symbols-rounded" aria-hidden="true">event_busy</span></span>
                <div>
                  <div class="quick-ops-label">Cancelaciones</div>
                  <div class="quick-ops-sub">${data.resumenOperativo.cancelaciones} registradas</div>
                </div>
              </div>
              <span class="quick-ops-val">${formatCurrency(data.resumenOperativo.reembolsado)}</span>
            </li>
          </ul>
        </article>
      </div>
    </section>
  `;

  // Renderizar gráficos
  renderSmoothLineChart(document.getElementById('dashLineChart'), data.series);

  // Persistir y restaurar preferencia del modo donut
  const DONUT_PREF_KEY = 're_dashDonutMode';
  let donutMode = localStorage.getItem(DONUT_PREF_KEY) || 'estados';

  const updateDonut = () => {
    const items = donutMode === 'estados' ? data.distribucionEstados : data.distribucionRutas;
    renderDonutChart(document.getElementById('dashDonutChart'), {
      items,
      centerValue: String(data.totalReservasDetalle),
      centerLabel: donutMode === 'estados' ? 'Reservas' : 'Por Ruta',
    });
  };

  // Sincronizar botones activos con la preferencia guardada
  container.querySelectorAll('[data-donut-mode]').forEach((btn) => {
    btn.classList.toggle('is-active', btn.dataset.donutMode === donutMode);
  });
  updateDonut();

  container.querySelectorAll('[data-donut-mode]').forEach((btn) => {
    btn.addEventListener('click', () => {
      donutMode = btn.dataset.donutMode;
      localStorage.setItem(DONUT_PREF_KEY, donutMode);
      container.querySelectorAll('[data-donut-mode]').forEach((b) => b.classList.toggle('is-active', b === btn));
      updateDonut();
    });
  });

  // Rango de fechas
  container.querySelectorAll('[data-range]').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.dateRange = btn.dataset.range;
      renderDashboardView(container, { state, navigateTo });
    });
  });

  // Enlaces internos de tarjetas
  container.querySelectorAll('[data-nav]').forEach((btn) => {
    btn.addEventListener('click', () => navigateTo(btn.dataset.nav));
  });

  // Clic en próximas salidas -> abrir mapa de asientos del viaje
  container.querySelectorAll('[data-viaje-id]').forEach((el) => {
    const go = async () => {
      try {
        const seatData = await rutasExpressService.getMapaAsientosViaje(el.dataset.viajeId);
        openTripSeatMapModal(seatData);
      } catch (err) {
        showToast(err.message || 'No se pudo cargar el mapa de asientos.', 'error');
      }
    };
    el.addEventListener('click', go);
    el.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        go();
      }
    });
  });

  // Renderizado y filtrado de tabla de últimas reservas
  const searchInput = document.getElementById('dashReservaSearch');
  const estadoSelect = document.getElementById('dashReservaEstado');
  const tbody = document.getElementById('dashReservasTbody');

  const renderRows = () => {
    const q = (searchInput?.value || '').trim().toLowerCase();
    const est = estadoSelect?.value || 'todos';
    const filtered = data.ultimasReservas.filter((r) => {
      const matchEstado = est === 'todos' || r.estado === est;
      const haystack = `${r.codigo} ${r.pasajero?.nombre} ${r.pasajero?.apellido} ${r.pasajero?.numero_documento} ${r.viaje?.ruta?.origen} ${r.viaje?.ruta?.destino}`.toLowerCase();
      return matchEstado && (!q || haystack.includes(q));
    }).slice(0, 6);

    if (!filtered.length) {
      tbody.innerHTML = `
        <tr>
          <td colspan="6">
            <div class="empty-state" style="padding:24px 12px;">
              <h3>Sin coincidencias</h3>
              <p>No se encontraron reservas con los filtros actuales.</p>
            </div>
          </td>
        </tr>
      `;
      return;
    }

    tbody.innerHTML = filtered
      .map(
        (r) => `
        <tr class="is-clickable" data-reserva-id="${r.id_reserva}" tabindex="0" aria-label="Ver detalle de ${r.codigo}">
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
            <span class="cell-secondary">Bus ${escapeHtml(r.viaje?.autobus?.placa)}</span>
          </td>
          <td>
            <span class="cell-primary">${escapeHtml(r.asiento?.numero || '—')}</span>
            <span class="cell-secondary">${escapeHtml(r.asiento?.claseNombre)}</span>
          </td>
          <td class="num-tabular">${formatCurrency(r.precio_cobrado)}</td>
          <td>${renderBadge(r.estado)}</td>
        </tr>`
      )
      .join('');

    tbody.querySelectorAll('[data-reserva-id]').forEach((row) => {
      const open = () => {
        const target = data.ultimasReservas.find((item) => item.id_reserva === Number(row.dataset.reservaId));
        if (target) {
          openReservaDetailModal(target, () => renderDashboardView(container, { state, navigateTo }));
        }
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

  searchInput?.addEventListener('input', () => {
    state.globalQuery = searchInput.value;
    renderRows();
  });
  estadoSelect?.addEventListener('change', renderRows);
  renderRows();
}
