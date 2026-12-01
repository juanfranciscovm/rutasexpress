import { rutasExpressService } from '../services/rutasExpressService.js';
import { escapeHtml, showToast, validateForm } from '../components/ui.js';
import { openModal } from '../components/modal.js';
import { mountBus3DViewer } from '../components/bus3DViewer.js';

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
  const { autobuses, modelos, propietarios, clasesAsientos, ocupadosPorBus = {}, ocupadosOnline = [] } = await rutasExpressService.listFlota();

  const refresh = () => renderFlotaView(container);

  if (window.__reAdminBus3DViewer) {
    try { window.__reAdminBus3DViewer.destroy(); } catch (e) {}
    window.__reAdminBus3DViewer = null;
  }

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
              ${autobuses.length ? autobuses.map((bus, idx) => `
                <tr class="is-clickable ${idx === 0 ? 'is-selected-row' : ''}" data-select-bus="${bus.id_autobus}" tabindex="0">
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
              ).join('') : `<tr><td colspan="5"><div class="empty-state" style="padding:20px;"><h3>Sin unidades</h3><p>Registra un autobús para comenzar.</p></div></td></tr>`}
            </tbody>
          </table>
        </div>
      </article>

      <article class="card">
        <div class="card-header" style="flex-wrap:wrap;">
          <div>
            <h2 class="card-title">Distribución de Asientos por Modelo (3D)</h2>
            <p class="card-subtitle" id="flotaBusSubtitle">Marcopolo G8 Paradiso 1800 DD · Piso 1 General (1–20) / Piso 2 VIP (21–40)</p>
          </div>
          <select id="flotaModelSelect" class="select-field" aria-label="Seleccionar unidad o modelo">
            ${autobuses.length
              ? autobuses.map((b) => `<option value="bus:${b.id_autobus}">${escapeHtml(b.placa)} · ${escapeHtml(b.modelo?.marca)} ${escapeHtml(b.modelo?.modelo)}</option>`).join('')
              : modelos.map((m) => `<option value="mod:${m.id_modelo_autobus}">${escapeHtml(m.marca)} ${escapeHtml(m.modelo)} (${m.capacidad} pax)</option>`).join('')}
          </select>
        </div>

        <div class="tabs-bar" id="flotaSeatTabs" style="margin-bottom:14px;">
          <button type="button" class="tab-btn is-active" data-flota-filter="general">Asiento General (Piso 1)</button>
          <button type="button" class="tab-btn" data-flota-filter="vip">Asiento VIP (Piso 2)</button>
          <button type="button" class="tab-btn" data-flota-filter="todos">Todos (2 Pisos)</button>
        </div>

        <div id="flotaBus3DStage" class="admin-bus-3d-stage">
          <span class="admin-bus-cam-hint">Arrastra para rotar · Rueda para zoom</span>
          <div class="admin-bus-cam-controls" aria-label="Controles de cámara 3D">
            <button type="button" class="btn btn-secondary btn-sm" data-bus-cam="in" aria-label="Acercar">+</button>
            <button type="button" class="btn btn-secondary btn-sm" data-bus-cam="out" aria-label="Alejar">&minus;</button>
            <button type="button" class="btn btn-secondary btn-sm" data-bus-cam="reset">Centrar vista</button>
          </div>
        </div>

        <div class="admin-bus-legend">
          <span><i class="legend-dot is-general"></i> General (Piso 1)</span>
          <span><i class="legend-dot is-vip"></i> VIP (Piso 2)</span>
          <span><i class="legend-dot is-occupied"></i> Ocupado</span>
          <span><i class="legend-dot is-selected"></i> Seleccionado</span>
        </div>

        <div id="flotaSeatInfo" class="admin-bus-seat-info">
          Haz clic en cualquier asiento del autobús 3D para inspeccionar su número, piso y estado en tiempo real.
        </div>
      </article>
    </div>
  `;

  const modelSelect = document.getElementById('flotaModelSelect');
  const stageEl = document.getElementById('flotaBus3DStage');
  const seatInfoEl = document.getElementById('flotaSeatInfo');
  const subtitleEl = document.getElementById('flotaBusSubtitle');

  const getOccupiedForSelection = () => {
    const val = String(modelSelect?.value || '');
    if (val.startsWith('bus:')) {
      const idBus = Number(val.split(':')[1]);
      const busOcc = ocupadosPorBus[idBus] || [];
      return [...new Set([...busOcc, ...ocupadosOnline])];
    }
    return ocupadosOnline;
  };

  const viewer = mountBus3DViewer(stageEl, {
    initialFloor: 'general',
    occupiedSeats: getOccupiedForSelection(),
    onSeatClick: (info) => {
      if (!seatInfoEl) return;
      seatInfoEl.innerHTML = `
        <strong>Asiento #${info.numero}</strong> · Piso ${info.piso} · Clase <strong>${escapeHtml(info.clase)}</strong> ·
        Estado: <span class="badge ${info.ocupado ? 'badge-danger' : 'badge-success'}">${info.ocupado ? 'Ocupado' : 'Disponible'}</span>
      `;
    },
  });
  window.__reAdminBus3DViewer = viewer;

  modelSelect?.addEventListener('change', () => {
    viewer?.setOccupiedSeats(getOccupiedForSelection());
    const val = String(modelSelect.value || '');
    if (val.startsWith('bus:')) {
      const idBus = Number(val.split(':')[1]);
      const bus = autobuses.find((b) => Number(b.id_autobus) === idBus);
      if (bus && subtitleEl) {
        subtitleEl.textContent = `Unidad ${bus.placa} · ${bus.modelo?.marca || ''} ${bus.modelo?.modelo || ''} · ${getOccupiedForSelection().length} asiento(s) ocupado(s)`;
      }
      container.querySelectorAll('[data-select-bus]').forEach((r) => {
        r.classList.toggle('is-selected-row', Number(r.dataset.selectBus) === idBus);
      });
    }
  });

  container.querySelectorAll('[data-flota-filter]').forEach((tab) => {
    tab.addEventListener('click', () => {
      container.querySelectorAll('[data-flota-filter]').forEach((t) => t.classList.toggle('is-active', t === tab));
      viewer?.setFloor(tab.dataset.flotaFilter);
    });
  });

  container.querySelectorAll('[data-bus-cam]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const act = btn.dataset.busCam;
      if (act === 'reset') viewer?.resetCamera();
      else viewer?.zoom(act);
    });
  });

  container.querySelectorAll('[data-select-bus]').forEach((row) => {
    row.addEventListener('click', (e) => {
      if (e.target.closest('button')) return;
      const idBus = row.dataset.selectBus;
      if (modelSelect) {
        modelSelect.value = `bus:${idBus}`;
        modelSelect.dispatchEvent(new Event('change'));
      }
    });
  });

  // Botón Nuevo autobús
  document.getElementById('btnNuevoBus')?.addEventListener('click', () => {
    openBusModal(null, modelos, propietarios, refresh);
  });

  // Botones Editar
  container.querySelectorAll('[data-edit-bus]').forEach((btn) => {
    btn.addEventListener('click', (e) => {
      e.stopPropagation();
      const bus = autobuses.find((b) => b.id_autobus === Number(btn.dataset.editBus));
      if (bus) openBusModal(bus, modelos, propietarios, refresh);
    });
  });

  // Botones Eliminar
  container.querySelectorAll('[data-delete-bus]').forEach((btn) => {
    btn.addEventListener('click', (e) => {
      e.stopPropagation();
      const bus = autobuses.find((b) => b.id_autobus === Number(btn.dataset.deleteBus));
      if (bus) openDeleteBusModal(bus, refresh);
    });
  });
}
