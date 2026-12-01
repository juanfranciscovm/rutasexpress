import { rutasExpressService } from '../services/rutasExpressService.js';
import { escapeHtml, renderBadge, showToast, validateForm } from '../components/ui.js';
import { openModal } from '../components/modal.js';

/**
 * Modal de detalle y edición de un usuario (sin verificación 2FA).
 */
function openUsuarioModal(usuario, onDone) {
  openModal({
    title: `Usuario — ${usuario.username}`,
    bodyHtml: `
      <form id="formUsuario" class="form-grid">
        <div class="form-field">
          <label for="uUsername">Nombre de usuario</label>
          <input id="uUsername" name="username" value="${escapeHtml(usuario.username)}" required>
        </div>
        <div class="form-field">
          <label for="uEmail">Correo electrónico</label>
          <input id="uEmail" name="email" type="email" value="${escapeHtml(usuario.email)}" required>
        </div>
        <div class="form-field">
          <label for="uRol">Rol del sistema</label>
          <select id="uRol" name="id_rol">
            <option value="1" ${Number(usuario.id_rol) === 1 ? 'selected' : ''}>Cliente / Pasajero</option>
            <option value="2" ${Number(usuario.id_rol) === 2 ? 'selected' : ''}>Vendedor / Taquilla</option>
            <option value="3" ${Number(usuario.id_rol) === 3 ? 'selected' : ''}>Jefe / Administrador</option>
          </select>
        </div>
        <div class="form-field">
          <label>Reservas realizadas</label>
          <div style="display:flex; align-items:center; gap:8px; height:38px;">
            <span class="badge badge-info">${Number(usuario.totalReservas || 0)} boleto(s)</span>
          </div>
        </div>
      </form>
    `,
    footerHtml: `
      <button type="button" class="btn btn-secondary" data-modal-close>Cancelar</button>
      <button type="submit" form="formUsuario" class="btn btn-primary">Guardar cambios</button>
    `,
    onMount: ({ close }) => {
      const form = document.getElementById('formUsuario');
      form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const valid = validateForm(form, {
          username: { required: true, minLength: 3, minLengthMsg: 'El username debe tener al menos 3 caracteres.' },
          email:    { required: true, pattern: /^[^\s@]+@[^\s@]+\.[^\s@]+$/, patternMsg: 'Introduce un email válido.' },
        });
        if (!valid) return;

        const fd = Object.fromEntries(new FormData(form));
        fd.id_rol = Number(fd.id_rol);
        await rutasExpressService.updateUsuario({ ...usuario, ...fd });
        showToast(`Usuario ${fd.username} actualizado correctamente.`, 'success');
        close();
        onDone();
      });
    },
  });
}

/**
 * Modal de detalle de un pasajero.
 */
function openPasajeroModal(pasajero) {
  openModal({
    title: `Pasajero — ${pasajero.nombre} ${pasajero.apellido}`,
    bodyHtml: `
      <div class="detail-grid">
        <div class="detail-box">
          <span class="detail-box-label">Nombre completo</span>
          <div class="detail-box-value">${escapeHtml(pasajero.nombre)} ${escapeHtml(pasajero.apellido)}</div>
        </div>
        <div class="detail-box">
          <span class="detail-box-label">Tipo de documento</span>
          <div class="detail-box-value">${escapeHtml(pasajero.tipoDocumentoNombre)}</div>
        </div>
        <div class="detail-box">
          <span class="detail-box-label">Número de documento</span>
          <div class="detail-box-value num-tabular">${escapeHtml(pasajero.numero_documento)}</div>
        </div>
        <div class="detail-box">
          <span class="detail-box-label">Cuenta vinculada</span>
          <div class="detail-box-value">${pasajero.usuarioAsociado
            ? `<span class="badge badge-info">${escapeHtml(pasajero.usuarioAsociado)}</span>`
            : '<span style="color:var(--re-text-muted); font-weight:400; font-size:0.82rem;">Sin cuenta web</span>'
          }</div>
        </div>
        <div class="detail-box">
          <span class="detail-box-label">Total de reservas</span>
          <div class="detail-box-value num-tabular">${pasajero.totalReservas}</div>
        </div>
        <div class="detail-box">
          <span class="detail-box-label">Foto de documento</span>
          <div class="detail-box-value">${renderBadge(pasajero.foto_documento ? 'activo' : 'pendiente',
            pasajero.foto_documento ? 'Cargada' : 'Pendiente')}</div>
        </div>
      </div>
    `,
    footerHtml: `<button type="button" class="btn btn-secondary" data-modal-close>Cerrar</button>`,
  });
}

export async function renderUsuariosView(container, { state }) {
  const { usuarios, pasajeros } = await rutasExpressService.listUsuariosYPasajeros();
  const pasajerosConCuenta = pasajeros.filter((p) => Boolean(p.usuarioAsociado)).length;

  const refresh = () => renderUsuariosView(container, { state });

  container.innerHTML = `
    <header class="page-header">
      <div class="page-header-copy">
        <h1>Usuarios y Pasajeros</h1>
        <p>Cuentas de acceso por rol y fichas de identificación de pasajeros.</p>
      </div>
    </header>

    <div class="kpi-strip">
      <div class="kpi-mini-card">
        <div>
          <div class="kpi-mini-label">Usuarios Registrados</div>
          <div class="kpi-mini-value">${usuarios.length}</div>
        </div>
        <span class="kpi-mini-icon is-blue"><span class="material-symbols-rounded" aria-hidden="true">group</span></span>
      </div>
      <div class="kpi-mini-card">
        <div>
          <div class="kpi-mini-label">Pasajeros en Padrón</div>
          <div class="kpi-mini-value">${pasajeros.length}</div>
        </div>
        <span class="kpi-mini-icon is-cyan"><span class="material-symbols-rounded" aria-hidden="true">badge</span></span>
      </div>
      <div class="kpi-mini-card">
        <div>
          <div class="kpi-mini-label">Con Cuenta Web</div>
          <div class="kpi-mini-value">${pasajerosConCuenta}</div>
        </div>
        <span class="kpi-mini-icon is-orange"><span class="material-symbols-rounded" aria-hidden="true">person_check</span></span>
      </div>
      <div class="kpi-mini-card">
        <div>
          <div class="kpi-mini-label">Jefes / Vendedores</div>
          <div class="kpi-mini-value">${usuarios.filter((u) => Number(u.id_rol) >= 2).length}</div>
        </div>
        <span class="kpi-mini-icon is-dark"><span class="material-symbols-rounded" aria-hidden="true">admin_panel_settings</span></span>
      </div>
    </div>

    <div class="tabs-bar" role="tablist" aria-label="Listados de usuarios y pasajeros">
      <button type="button" class="tab-btn is-active" data-utab="pasajeros" role="tab" aria-selected="true">Pasajeros (${pasajeros.length})</button>
      <button type="button" class="tab-btn" data-utab="usuarios" role="tab" aria-selected="false">Cuentas de Usuario (${usuarios.length})</button>
    </div>

    <section id="tabPanelPasajeros" class="card">
      <div class="card-header" style="flex-wrap:wrap;">
        <div>
          <h2 class="card-title">Directorio de Pasajeros</h2>
          <p class="card-subtitle">Documentos de identidad y cuenta vinculada</p>
        </div>
        <input type="search" id="pasajerosSearch" class="input-field" placeholder="Nombre o número de documento..." aria-label="Buscar pasajeros" value="${escapeHtml(state.globalQuery || '')}">
      </div>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>Pasajero</th>
              <th>Tipo Documento</th>
              <th>Número</th>
              <th>Cuenta Vinculada</th>
              <th>Reservas</th>
              <th>Doc.</th>
              <th>Detalle</th>
            </tr>
          </thead>
          <tbody id="pasajerosTbody"></tbody>
        </table>
      </div>
    </section>

    <section id="tabPanelUsuarios" class="card" hidden>
      <div class="card-header" style="flex-wrap:wrap;">
        <div>
          <h2 class="card-title">Cuentas del Sistema</h2>
          <p class="card-subtitle">Usuarios registrados por rol (tabla USUARIOS)</p>
        </div>
        <input type="search" id="usuariosSearch" class="input-field" placeholder="Buscar usuario o email..." aria-label="Buscar usuarios" value="${escapeHtml(state.globalQuery || '')}">
      </div>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Usuario</th>
              <th>Correo</th>
              <th>Rol</th>
              <th>Reservas</th>
              <th>Gestión</th>
            </tr>
          </thead>
          <tbody id="usuariosTbody"></tbody>
        </table>
      </div>
    </section>
  `;

  // ── Tabs ──────────────────────────────────────────────────
  const panelPas = document.getElementById('tabPanelPasajeros');
  const panelUsr = document.getElementById('tabPanelUsuarios');
  container.querySelectorAll('[data-utab]').forEach((tab) => {
    tab.addEventListener('click', () => {
      const showPas = tab.dataset.utab === 'pasajeros';
      container.querySelectorAll('[data-utab]').forEach((t) => {
        const active = t === tab;
        t.classList.toggle('is-active', active);
        t.setAttribute('aria-selected', String(active));
      });
      if (panelPas) panelPas.hidden = !showPas;
      if (panelUsr) panelUsr.hidden = showPas;
    });
  });

  // ── Tabla de pasajeros ────────────────────────────────────
  const pasSearch = document.getElementById('pasajerosSearch');
  const pasTbody  = document.getElementById('pasajerosTbody');

  const drawPasajeros = () => {
    const q = (pasSearch?.value || '').trim().toLowerCase();
    const list = pasajeros.filter((p) => {
      const hay = `${p.nombre} ${p.apellido} ${p.numero_documento} ${p.usuarioAsociado || ''}`.toLowerCase();
      return !q || hay.includes(q);
    });

    pasTbody.innerHTML = list.length
      ? list.map((p) => `
          <tr class="is-clickable" data-pasajero-id="${p.id_pasajero}" tabindex="0" aria-label="Ver detalle de ${escapeHtml(p.nombre)} ${escapeHtml(p.apellido)}">
            <td class="cell-primary">${escapeHtml(p.nombre)} ${escapeHtml(p.apellido)}</td>
            <td>${escapeHtml(p.tipoDocumentoNombre)}</td>
            <td class="num-tabular">${escapeHtml(p.numero_documento)}</td>
            <td>${p.usuarioAsociado
              ? `<span class="badge badge-info">${escapeHtml(p.usuarioAsociado)}</span>`
              : '<span class="cell-secondary">Sin cuenta web</span>'}</td>
            <td class="num-tabular">${p.totalReservas}</td>
            <td>${p.foto_documento ? renderBadge('activo', 'Cargada') : renderBadge('pendiente', 'Pendiente')}</td>
            <td>
              <button type="button" class="btn btn-secondary" style="padding:5px 10px; font-size:0.74rem;" data-ver-pasajero="${p.id_pasajero}" aria-label="Ver detalle">
                <span class="material-symbols-rounded" style="font-size:15px;" aria-hidden="true">visibility</span>
              </button>
            </td>
          </tr>`
        ).join('')
      : `<tr><td colspan="7"><div class="empty-state"><h3>Sin pasajeros</h3><p>No se encontraron registros.</p></div></td></tr>`;

    pasTbody.querySelectorAll('[data-ver-pasajero]').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const p = pasajeros.find((x) => Number(x.id_pasajero) === Number(btn.dataset.verPasajero));
        if (p) openPasajeroModal(p);
      });
    });
    pasTbody.querySelectorAll('[data-pasajero-id]').forEach((row) => {
      const handler = () => {
        const p = pasajeros.find((x) => Number(x.id_pasajero) === Number(row.dataset.pasajeroId));
        if (p) openPasajeroModal(p);
      };
      row.addEventListener('click', handler);
      row.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); handler(); } });
    });
  };

  pasSearch?.addEventListener('input', drawPasajeros);
  drawPasajeros();

  // ── Tabla de usuarios ─────────────────────────────────────
  const usrSearch = document.getElementById('usuariosSearch');
  const usrTbody  = document.getElementById('usuariosTbody');

  const drawUsuarios = () => {
    const q = (usrSearch?.value || '').trim().toLowerCase();
    const list = usuarios.filter((u) => {
      const hay = `${u.username} ${u.email} ${u.rolNombre || ''}`.toLowerCase();
      return !q || hay.includes(q);
    });

    usrTbody.innerHTML = list.length
      ? list.map((u) => `
          <tr>
            <td class="num-tabular">#${u.id_usuario}</td>
            <td class="cell-primary">${escapeHtml(u.username)}</td>
            <td>${escapeHtml(u.email)}</td>
            <td>${renderBadge(u.rolNombre || (Number(u.id_rol) === 3 ? 'jefe' : Number(u.id_rol) === 2 ? 'vendedor' : 'cliente'), u.rolNombre)}</td>
            <td class="num-tabular">${Number(u.totalReservas || 0)}</td>
            <td>
              <div style="display:flex; gap:6px; align-items:center;">
                ${u.documento_identidad?.view_url ? `<a class="btn btn-secondary" style="padding:5px 8px; font-size:0.74rem;" href="${escapeHtml(u.documento_identidad.view_url)}" target="_blank" rel="noopener" title="Ver documento de identidad">Doc</a>` : ''}
                <button type="button" class="btn btn-secondary" style="padding:5px 10px; font-size:0.74rem;" data-edit-usuario="${u.id_usuario}" aria-label="Editar ${escapeHtml(u.username)}">
                  <span class="material-symbols-rounded" style="font-size:15px;" aria-hidden="true">manage_accounts</span>
                </button>
                <button type="button" class="btn btn-secondary" style="padding:5px 8px; font-size:0.74rem;" data-del-usuario="${u.id_usuario}" aria-label="Eliminar ${escapeHtml(u.username)}">
                  <span class="material-symbols-rounded" style="font-size:15px;" aria-hidden="true">delete</span>
                </button>
              </div>
            </td>
          </tr>`
        ).join('')
      : `<tr><td colspan="6"><div class="empty-state"><h3>Sin usuarios</h3><p>No se encontraron cuentas.</p></div></td></tr>`;

    usrTbody.querySelectorAll('[data-edit-usuario]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const u = usuarios.find((x) => Number(x.id_usuario) === Number(btn.dataset.editUsuario));
        if (u) openUsuarioModal(u, refresh);
      });
    });

    usrTbody.querySelectorAll('[data-del-usuario]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        if (!confirm('¿Eliminar esta cuenta de usuario?')) return;
        try {
          await rutasExpressService.deleteUsuario(btn.dataset.delUsuario);
          showToast('Usuario eliminado.', 'success');
          refresh();
        } catch (err) {
          showToast(err.message || 'No se pudo eliminar el usuario.', 'error');
        }
      });
    });
  };

  usrSearch?.addEventListener('input', drawUsuarios);
  drawUsuarios();
}
