import { rutasExpressService } from '../services/rutasExpressService.js';
import { openModal } from '../components/modal.js';
import { openTripSeatMapModal } from '../components/seatMap.js';
import { escapeHtml, formatDateTime, renderBadge, showToast } from '../components/ui.js';

export async function renderRutasViajesView(container, { state }) {
  const { rutas, viajes, autobuses } = await rutasExpressService.listRutasYViajes();

  const openNuevaRutaModal = () => {
    openModal({
      title: 'Registrar Nueva Ruta',
      bodyHtml: `
        <form id="formNuevaRuta" class="form-grid">
          <div class="form-field">
            <label for="rutaOrigen">Origen</label>
            <input id="rutaOrigen" name="origen" required placeholder="Ej. Caracas (La Bandera)">
          </div>
          <div class="form-field">
            <label for="rutaDestino">Destino</label>
            <input id="rutaDestino" name="destino" required placeholder="Ej. San Cristóbal">
          </div>
          <div class="form-field">
            <label for="rutaDuracion">Duración estimada</label>
            <input id="rutaDuracion" name="duracion_estimada" required placeholder="Ej. 08h 30m">
          </div>
          <div class="form-field is-full">
            <label for="rutaDesc">Descripción de la ruta</label>
            <textarea id="rutaDesc" name="descripcion_ruta" rows="3" required placeholder="Paradas técnicas, autopista o corredor vial..."></textarea>
          </div>
        </form>
      `,
      footerHtml: `
        <button type="button" class="btn btn-secondary" data-modal-close>Cancelar</button>
        <button type="submit" form="formNuevaRuta" class="btn btn-primary">Guardar ruta</button>
      `,
      onMount: ({ close }) => {
        document.getElementById('formNuevaRuta')?.addEventListener('submit', async (e) => {
          e.preventDefault();
          const fd = new FormData(e.target);
          await rutasExpressService.createRuta(Object.fromEntries(fd.entries()));
          showToast('Ruta creada en el entorno de prueba.', 'success');
          close();
          renderRutasViajesView(container, { state });
        });
      },
    });
  };

  const openNuevoViajeModal = () => {
    const defaultDate = new Date(Date.now() + 24 * 3600 * 1000).toISOString().slice(0, 16);
    openModal({
      title: 'Programar Nuevo Viaje',
      bodyHtml: `
        <form id="formNuevoViaje" class="form-grid">
          <div class="form-field is-full">
            <label for="viajeRuta">Ruta asignada</label>
            <select id="viajeRuta" name="id_ruta" required>
              ${rutas.map((r) => `<option value="${r.id_ruta}">${escapeHtml(r.origen)} → ${escapeHtml(r.destino)} (${escapeHtml(r.duracion_estimada)})</option>`).join('')}
            </select>
          </div>
          <div class="form-field">
            <label for="viajeAutobus">Autobús asignado</label>
            <select id="viajeAutobus" name="id_autobus" required>
              ${autobuses.map((b) => `<option value="${b.id_autobus}">${escapeHtml(b.placa)} · ${escapeHtml(b.modelo?.marca)} (${b.modelo?.capacidad} asientos)</option>`).join('')}
            </select>
          </div>
          <div class="form-field">
            <label for="viajeFecha">Fecha y hora de salida</label>
            <input id="viajeFecha" name="fecha_hora_salida" type="datetime-local" required value="${defaultDate}">
          </div>
        </form>
      `,
      footerHtml: `
        <button type="button" class="btn btn-secondary" data-modal-close>Cancelar</button>
        <button type="submit" form="formNuevoViaje" class="btn btn-primary">Programar salida</button>
      `,
      onMount: ({ close }) => {
        document.getElementById('formNuevoViaje')?.addEventListener('submit', async (e) => {
          e.preventDefault();
          const fd = new FormData(e.target);
          await rutasExpressService.createViaje(Object.fromEntries(fd.entries()));
          showToast('Salida programada correctamente en el estado local.', 'success');
          close();
          renderRutasViajesView(container, { state });
        });
      },
    });
  };

  container.innerHTML = `
    <header class="page-header">
      <div class="page-header-copy">
        <h1>Rutas y Viajes Programados</h1>
        <p>Catálogo de corredores y salidas asignadas a unidades de flota.</p>
      </div>
      <div class="page-header-actions">
        <button type="button" id="btnNuevaRuta" class="btn btn-secondary">
          <span class="material-symbols-rounded" aria-hidden="true">alt_route</span> Nueva ruta
        </button>
        <button type="button" id="btnNuevoViaje" class="btn btn-primary">
          <span class="material-symbols-rounded" aria-hidden="true">add</span> Programar viaje
        </button>
      </div>
    </header>

    <div class="kpi-strip">
      <div class="kpi-mini-card">
        <div>
          <div class="kpi-mini-label">Rutas Activas</div>
          <div class="kpi-mini-value">${rutas.length}</div>
        </div>
        <span class="kpi-mini-icon is-blue"><span class="material-symbols-rounded" aria-hidden="true">map</span></span>
      </div>
      <div class="kpi-mini-card">
        <div>
          <div class="kpi-mini-label">Viajes Registrados</div>
          <div class="kpi-mini-value">${viajes.length}</div>
        </div>
        <span class="kpi-mini-icon is-cyan"><span class="material-symbols-rounded" aria-hidden="true">departure_board</span></span>
      </div>
      <div class="kpi-mini-card">
        <div>
          <div class="kpi-mini-label">Salidas Próximas</div>
          <div class="kpi-mini-value">${viajes.filter((v) => v.estadoOperativo !== 'completado').length}</div>
        </div>
        <span class="kpi-mini-icon is-orange"><span class="material-symbols-rounded" aria-hidden="true">schedule</span></span>
      </div>
      <div class="kpi-mini-card">
        <div>
          <div class="kpi-mini-label">Unidades Asignadas</div>
          <div class="kpi-mini-value">${autobuses.length}</div>
        </div>
        <span class="kpi-mini-icon is-dark"><span class="material-symbols-rounded" aria-hidden="true">directions_bus</span></span>
      </div>
    </div>

    <div class="grid-2-cols">
      <article class="card">
        <div class="card-header">
          <div>
            <h2 class="card-title">Agenda de Viajes</h2>
            <p class="card-subtitle">Ocupación y asignación de autobús por salida</p>
          </div>
          <input type="search" id="searchViajes" class="input-field" placeholder="Filtrar ruta o placa..." aria-label="Filtrar viajes" value="${escapeHtml(state.globalQuery || '')}">
        </div>
        <div class="table-scroll">
          <table class="data-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Ruta</th>
                <th>Salida</th>
                <th>Unidad</th>
                <th>Ocupación</th>
                <th>Estado</th>
                <th>Mapa</th>
              </tr>
            </thead>
            <tbody id="viajesTbody"></tbody>
          </table>
        </div>
      </article>

      <article class="card">
        <div class="card-header">
          <div>
            <h2 class="card-title">Catálogo de Rutas</h2>
            <p class="card-subtitle">Origen, destino y duración estimada</p>
          </div>
        </div>
        <div class="table-scroll">
          <table class="data-table">
            <thead>
              <tr>
                <th>Origen → Destino</th>
                <th>Duración</th>
                <th>Descripción</th>
              </tr>
            </thead>
            <tbody>
              ${rutas
                .map(
                  (r) => `
                  <tr>
                    <td>
                      <span class="cell-primary">${escapeHtml(r.origen)}</span>
                      <span class="cell-secondary">→ ${escapeHtml(r.destino)}</span>
                    </td>
                    <td class="num-tabular">${escapeHtml(r.duracion_estimada)}</td>
                    <td style="font-size:0.75rem; color:var(--re-text-muted);">${escapeHtml(r.descripcion_ruta)}</td>
                  </tr>`
                )
                .join('')}
            </tbody>
          </table>
        </div>
      </article>
    </div>
  `;

  document.getElementById('btnNuevaRuta')?.addEventListener('click', openNuevaRutaModal);
  document.getElementById('btnNuevoViaje')?.addEventListener('click', openNuevoViajeModal);

  const searchInput = document.getElementById('searchViajes');
  const tbody = document.getElementById('viajesTbody');

  const renderViajes = () => {
    const q = (searchInput?.value || '').trim().toLowerCase();
    const list = viajes.filter((v) => {
      const hay = `${v.id_viaje} ${v.ruta?.origen} ${v.ruta?.destino} ${v.autobus?.placa}`.toLowerCase();
      return !q || hay.includes(q);
    });

    tbody.innerHTML = list.length
      ? list
          .map(
            (v) => `
            <tr>
              <td class="num-tabular">#${v.id_viaje}</td>
              <td>
                <span class="cell-primary">${escapeHtml(v.ruta?.origen.split(' ')[0])} → ${escapeHtml(v.ruta?.destino.split(' ')[0])}</span>
                <span class="cell-secondary">${escapeHtml(v.ruta?.duracion_estimada)}</span>
              </td>
              <td>${escapeHtml(formatDateTime(v.fecha_hora_salida))}</td>
              <td>
                <span class="cell-primary">${escapeHtml(v.autobus?.placa)}</span>
                <span class="cell-secondary">${escapeHtml(v.modelo?.marca)}</span>
              </td>
              <td class="num-tabular">${v.asientosOcupados}/${v.capacidad} (${v.ocupacionPct}%)</td>
              <td>${renderBadge(v.estadoOperativo)}</td>
              <td>
                <button type="button" class="btn btn-secondary btn-sm" data-open-seats="${v.id_viaje}" aria-label="Ver mapa de asientos del viaje #${v.id_viaje}">
                  <span class="material-symbols-rounded" style="font-size:15px;" aria-hidden="true">event_seat</span>
                  Asientos
                </button>
              </td>
            </tr>`
          )
          .join('')
      : `<tr><td colspan="7"><div class="empty-state" style="padding:20px;"><h3>Sin viajes</h3><p>Ajusta tu búsqueda o programa un nuevo viaje.</p></div></td></tr>`;

    tbody.querySelectorAll('[data-open-seats]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        try {
          const seatData = await rutasExpressService.getMapaAsientosViaje(btn.dataset.openSeats);
          openTripSeatMapModal(seatData);
        } catch (err) {
          showToast(err.message || 'No se pudo cargar el mapa de asientos.', 'error');
        }
      });
    });
  };

  searchInput?.addEventListener('input', renderViajes);
  renderViajes();
}
