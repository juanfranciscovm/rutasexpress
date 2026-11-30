import { rutasExpressService } from '../services/rutasExpressService.js';
import { escapeHtml, showToast, validateForm } from '../components/ui.js';
import { openModal } from '../components/modal.js';
import { buildBusCabinHtml } from '../components/seatMap.js';

/**
 * Abre el modal de Crear / Editar Autobús.
 * @param {object|null} bus  - null = crear, objeto = editar
 * @param {object[]}    modelos
 * @param {object[]}    propietarios
 * @param {function}    onDone  - callback para refrescar la vista
 */
function openBusModal(bus, modelos, propietarios, onDone) {
  const isEdit = !!bus;
  openModal({
    title: isEdit ? `Editar Autobús — ${bus.placa}` : 'Registrar Nuevo Autobús',
    bodyHtml: `
      <form id="formBus" class="form-grid">
        <div class="form-field">
          <label for="busPlaca">Placa</label>
          <input id="busPlaca" name="placa" placeholder="AB-123-CD" value="${escapeHtml(bus?.placa || '')}" ${isEdit ? 'readonly' : 'required'}>
        </div>
        <div class="form-field">
          <label for="busModelo">Modelo del vehículo</label>
          <select id="busModelo" name="id_modelo_autobus" required>
            ${modelos.map((m) =>
              `<option value="${m.id_modelo_autobus}" ${bus?.id_modelo_autobus === m.id_modelo_autobus ? 'selected' : ''}>
                ${escapeHtml(m.marca)} ${escapeHtml(m.modelo)} (${m.capacidad} pax)
              </option>`
            ).join('')}
          </select>
        </div>
        <div class="form-field is-full">
          <label for="busPropietario">Propietario / Aliado</label>
          <select id="busPropietario" name="id_propietario_bus" required>
            ${propietarios.map((p) =>
              `<option value="${p.id_propietario_bus}" ${bus?.id_propietario_bus === p.id_propietario_bus ? 'selected' : ''}>
                ${escapeHtml(p.propietario_bus)}
              </option>`
            ).join('')}
          </select>
        </div>
      </form>
    `,
    footerHtml: `
      <button type="button" class="btn btn-secondary" data-modal-close>Cancelar</button>
      <button type="submit" form="formBus" class="btn btn-primary">
        ${isEdit ? 'Guardar cambios' : 'Registrar autobús'}
      </button>
    `,
    onMount: ({ close }) => {
      const form = document.getElementById('formBus');
      form?.addEventListener('submit', async (e) => {
        e.preventDefault();

        const valid = validateForm(form, {
          placa: {
            required: !isEdit,
            pattern: /^[A-Za-z0-9\-]{4,10}$/,
            patternMsg: 'La placa debe tener entre 4 y 10 caracteres alfanuméricos.',
          },
        });
        if (!valid) return;

        const fd = Object.fromEntries(new FormData(form));
        fd.id_modelo_autobus   = Number(fd.id_modelo_autobus);
        fd.id_propietario_bus  = Number(fd.id_propietario_bus);

        if (isEdit) {
          await rutasExpressService.updateAutobus({ ...bus, ...fd });
          showToast(`Autobús ${bus.placa} actualizado.`, 'success');
        } else {
          await rutasExpressService.createAutobus(fd);
          showToast(`Autobús ${fd.placa} registrado correctamente.`, 'success');
        }
        close();
        onDone();
      });
    },
  });
}

/**
 * Confirma y ejecuta la eliminación de un autobús.
 */
function openDeleteBusModal(bus, onDone) {
  openModal({
    title: 'Eliminar Autobús',
    bodyHtml: `
      <p style="color:var(--re-text-body); line-height:1.6;">
        ¿Estás seguro de que deseas eliminar el autobús
        <strong>${escapeHtml(bus.placa)}</strong>?
      </p>
      <div class="info-banner" style="background:var(--re-danger-bg); border-color:#FCA5A5; margin-top:12px;">
        <span class="material-symbols-rounded" style="color:var(--re-danger-text);" aria-hidden="true">warning</span>
        <div style="font-size:0.78rem; color:var(--re-danger-text);">
          Esta acción solo aplica al estado local (mock). No afecta la base de datos real.
        </div>
      </div>
    `,
    footerHtml: `
      <button type="button" class="btn btn-secondary" data-modal-close>Cancelar</button>
      <button type="button" id="btnConfirmDeleteBus" class="btn btn-danger" style="background:var(--re-danger-dot); color:#fff;">Eliminar</button>
    `,
    onMount: ({ close }) => {
      document.getElementById('btnConfirmDeleteBus')?.addEventListener('click', async () => {
        await rutasExpressService.deleteAutobus(bus.id_autobus);
        showToast(`Autobús ${bus.placa} eliminado del estado local.`, 'warning');
        close();
        onDone();
      });
    },
  });
}

export async function renderFlotaView(container) {
  const { autobuses, modelos, propietarios, clasesAsientos } = await rutasExpressService.listFlota();

  const refresh = () => renderFlotaView(container);

  container.innerHTML = `
    <header class="page-header">
      <div class="page-header-copy">
        <h1>Flota, Modelos y Asientos</h1>
        <p>Administración de unidades, propietarios aliados, modelos homologados y configuración de asientos.</p>
      </div>
      <div class="page-header-actions">
        <button type="button" id="btnNuevoBus" class="btn btn-primary">
          <span class="material-symbols-rounded" aria-hidden="true">add</span> Registrar autobús
        </button>
      </div>
    </header>

    <div class="kpi-strip">
      <div class="kpi-mini-card">
        <div>
          <div class="kpi-mini-label">Autobuses Activos</div>
          <div class="kpi-mini-value">${autobuses.length}</div>
        </div>
        <span class="kpi-mini-icon is-blue"><span class="material-symbols-rounded" aria-hidden="true">directions_bus</span></span>
      </div>
      <div class="kpi-mini-card">
        <div>
          <div class="kpi-mini-label">Modelos Homologados</div>
          <div class="kpi-mini-value">${modelos.length}</div>
        </div>
        <span class="kpi-mini-icon is-cyan"><span class="material-symbols-rounded" aria-hidden="true">commute</span></span>
      </div>
      <div class="kpi-mini-card">
        <div>
          <div class="kpi-mini-label">Propietarios / Aliados</div>
          <div class="kpi-mini-value">${propietarios.length}</div>
        </div>
        <span class="kpi-mini-icon is-orange"><span class="material-symbols-rounded" aria-hidden="true">domain</span></span>
      </div>
      <div class="kpi-mini-card">
        <div>
          <div class="kpi-mini-label">Clases de Asiento</div>
          <div class="kpi-mini-value">${clasesAsientos.length}</div>
        </div>
        <span class="kpi-mini-icon is-dark"><span class="material-symbols-rounded" aria-hidden="true">airline_seat_recline_extra</span></span>
      </div>
    </div>

    <div class="grid-2-cols">
      <article class="card">
        <div class="card-header">
          <div>
            <h2 class="card-title">Unidades Registradas</h2>
            <p class="card-subtitle">Placa, modelo, capacidad y propietario</p>
          </div>
        </div>
        <div class="table-scroll">
          <table class="data-table">
            <thead>
              <tr>
                <th>Placa</th>
                <th>Marca y Modelo</th>
                <th>Capacidad</th>
                <th>Propietario</th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody>
              ${autobuses.map((bus) => `
                <tr>
                  <td><span class="badge badge-info">${escapeHtml(bus.placa)}</span></td>
                  <td>
                    <span class="cell-primary">${escapeHtml(bus.modelo?.marca)}</span>
                    <span class="cell-secondary">${escapeHtml(bus.modelo?.modelo)}</span>
                  </td>
                  <td class="num-tabular">${bus.modelo?.capacidad || 0} plazas</td>
                  <td style="font-size:0.78rem;">${escapeHtml(bus.propietario?.propietario_bus)}</td>
                  <td>
                    <div style="display:flex; gap:6px;">
                      <button
                        type="button"
                        class="btn btn-secondary"
                        style="padding:5px 10px; font-size:0.74rem;"
                        data-edit-bus="${bus.id_autobus}"
                        aria-label="Editar ${escapeHtml(bus.placa)}"
                      >
                        <span class="material-symbols-rounded" style="font-size:15px;" aria-hidden="true">edit</span>
                      </button>
                      <button
                        type="button"
                        class="btn"
                        style="padding:5px 10px; font-size:0.74rem; background:var(--re-danger-bg); color:var(--re-danger-text); border:1px solid #FCA5A5;"
                        data-delete-bus="${bus.id_autobus}"
                        aria-label="Eliminar ${escapeHtml(bus.placa)}"
                      >
                        <span class="material-symbols-rounded" style="font-size:15px;" aria-hidden="true">delete</span>
                      </button>
                    </div>
                  </td>
                </tr>`
              ).join('')}
            </tbody>
          </table>
        </div>
      </article>

      <article class="card">
        <div class="card-header" style="flex-wrap:wrap;">
          <div>
            <h2 class="card-title">Distribución de Asientos por Modelo</h2>
            <p class="card-subtitle">Plano de cabina 2+2 alineado con Detalle de Ruta</p>
          </div>
          <select id="flotaModelSelect" class="select-field" aria-label="Seleccionar modelo de autobús">
            ${modelos
              .map(
                (m) => `<option value="${m.id_modelo_autobus}">${escapeHtml(m.marca)} ${escapeHtml(m.modelo)} (${m.capacidad} pax)</option>`
              )
              .join('')}
          </select>
        </div>

        <div class="tabs-bar" id="flotaSeatTabs" style="margin-bottom:14px;">
          <button type="button" class="tab-btn is-active" data-flota-filter="todos">Todos</button>
          <button type="button" class="tab-btn" data-flota-filter="vip">Asiento VIP / Ejecutivo</button>
          <button type="button" class="tab-btn" data-flota-filter="semicama">Semi-cama</button>
          <button type="button" class="tab-btn" data-flota-filter="general">Asiento General</button>
        </div>

        <div id="flotaCabinContainer" class="seat-cabin-backdrop"></div>
      </article>
    </div>
  `;

  // Renderizado dinámico de cabina por modelo y clase
  const modelSelect = document.getElementById('flotaModelSelect');
  const cabinWrap = document.getElementById('flotaCabinContainer');
  let activeSeatFilter = 'todos';

  const drawCabin = () => {
    const modelId = Number(modelSelect?.value || modelos[0]?.id_modelo_autobus);
    const modelo = modelos.find((m) => Number(m.id_modelo_autobus) === modelId) || modelos[0];
    if (!cabinWrap || !modelo) return;

    cabinWrap.innerHTML = buildBusCabinHtml({
      title: `${modelo.marca} ${modelo.modelo}`,
      subtitle: `Capacidad homologada: ${modelo.capacidad} asientos`,
      asientos: modelo.asientos || [],
      filterKey: activeSeatFilter,
      interactive: false,
    });
  };

  modelSelect?.addEventListener('change', drawCabin);
  container.querySelectorAll('[data-flota-filter]').forEach((tab) => {
    tab.addEventListener('click', () => {
      activeSeatFilter = tab.dataset.flotaFilter;
      container.querySelectorAll('[data-flota-filter]').forEach((t) => t.classList.toggle('is-active', t === tab));
      drawCabin();
    });
  });
  drawCabin();

  // Botón Nuevo autobús
  document.getElementById('btnNuevoBus')?.addEventListener('click', () => {
    openBusModal(null, modelos, propietarios, refresh);
  });

  // Botones Editar
  container.querySelectorAll('[data-edit-bus]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const bus = autobuses.find((b) => b.id_autobus === Number(btn.dataset.editBus));
      if (bus) openBusModal(bus, modelos, propietarios, refresh);
    });
  });

  // Botones Eliminar
  container.querySelectorAll('[data-delete-bus]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const bus = autobuses.find((b) => b.id_autobus === Number(btn.dataset.deleteBus));
      if (bus) openDeleteBusModal(bus, refresh);
    });
  });
}
