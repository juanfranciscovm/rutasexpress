import { rutasExpressService, API_CONFIG } from '../services/rutasExpressService.js';
import { escapeHtml, renderBadge, showToast } from '../components/ui.js';

export async function renderPerfilView(container) {
  const admin = await rutasExpressService.getAdminProfile();
  const conn = rutasExpressService.getConnectionStatus();

  container.innerHTML = `
    <header class="page-header">
      <div class="page-header-copy">
        <h1>Perfil del Administrador</h1>
        <p>Cuenta administrativa (rol <strong>admin</strong>, <code>id_rol = 2</code>) conectada a la sesión de Rutas Express.</p>
      </div>
    </header>

    <div class="grid-2-cols">
      <article class="card">
        <div class="card-header">
          <div>
            <h2 class="card-title">Identidad y Rol</h2>
            <p class="card-subtitle">Registro vinculado a usuario #${escapeHtml(admin.id_usuario)}</p>
          </div>
          ${renderBadge('admin', 'Rol: Admin')}
        </div>
        <div class="detail-grid">
          <div class="detail-box">
            <span class="detail-box-label">Nombre de Usuario</span>
            <div class="detail-box-value">${escapeHtml(admin.username)}</div>
          </div>
          <div class="detail-box">
            <span class="detail-box-label">Correo Electrónico</span>
            <div class="detail-box-value">${escapeHtml(admin.email)}</div>
          </div>
          <div class="detail-box">
            <span class="detail-box-label">Fuente de Datos</span>
            <div class="detail-box-value">${conn.activeSource === 'api' ? 'MySQL en vivo (PDO)' : 'Vista Previa Local'}</div>
          </div>
          <div class="detail-box">
            <span class="detail-box-label">Base de Datos Destino</span>
            <div class="detail-box-value">${escapeHtml(conn.database || 'rutas_express_bdd')}</div>
          </div>
        </div>
      </article>

      <article class="card">
        <div class="card-header">
          <div>
            <h2 class="card-title">Enlace con la Base de Datos</h2>
            <p class="card-subtitle">Integración contenida 100% dentro de <code>admin/api/</code></p>
          </div>
          ${renderBadge(conn.connected && conn.schemaReady ? 'activo' : 'pendiente', conn.connected && conn.schemaReady ? 'BD Lista' : 'Pendiente BD')}
        </div>
        <p style="font-size:0.82rem; color:var(--re-text-body); margin-bottom:12px;">
          El endpoint unificado <code>admin/api/api.php</code> se conecta directamente a MySQL mediante <code>config/puente.php</code> sin modificar los archivos raíz del proyecto.
        </p>
        <p style="font-size:0.78rem; color:var(--re-text-muted); margin-bottom:14px;">
          Estado actual: <strong>${escapeHtml(conn.message)}</strong>
        </p>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
          <button type="button" id="btnTestDbProfile" class="btn btn-brand">
            <span class="material-symbols-rounded" style="font-size:17px;" aria-hidden="true">database</span>
            Verificar conexión MySQL
          </button>
        </div>
      </article>
    </div>
  `;

  document.getElementById('btnTestDbProfile')?.addEventListener('click', async () => {
    const status = await rutasExpressService.testDatabaseConnection();
    showToast(status.message, status.connected && status.schemaReady ? 'success' : 'warning');
    renderPerfilView(container);
  });
}

export async function renderConfiguracionView(container) {
  const conn = rutasExpressService.getConnectionStatus();

  container.innerHTML = `
    <header class="page-header">
      <div class="page-header-copy">
        <h1>Configuración y Conexión BD</h1>
        <p>Parámetros listos para conectar el Panel Administrativo con MySQL y los nuevos módulos visuales.</p>
      </div>
    </header>

    <div class="info-banner">
      <span class="material-symbols-rounded" aria-hidden="true">hub</span>
      <div>
        <strong>Carpeta aislada para pull seguro:</strong> Todo el código del panel vive en <code>rutasexpress/admin/</code>.
        Fuente activa: <code>${escapeHtml(conn.activeSource)}</code> (modo configurado: <code>${escapeHtml(API_CONFIG.mode)}</code>) — ${escapeHtml(conn.message)}
      </div>
    </div>

    <div class="grid-2-cols">
      <article class="card">
        <div class="card-header">
          <div>
            <h2 class="card-title">Parámetros de Conexión y Operación</h2>
            <p class="card-subtitle">Selectores de fuente de datos y reglas de negocio</p>
          </div>
        </div>
        <form id="formConfigOps" class="form-grid">
          <div class="form-field">
            <label for="cfgApiMode">Modo de fuente de datos</label>
            <select id="cfgApiMode" name="apiMode">
              <option value="auto" ${API_CONFIG.mode === 'auto' ? 'selected' : ''}>Auto (MySQL si está lista, sino Preview)</option>
              <option value="api" ${API_CONFIG.mode === 'api' ? 'selected' : ''}>API Real (MySQL vía admin/api/api.php)</option>
              <option value="mock" ${API_CONFIG.mode === 'mock' ? 'selected' : ''}>Solo Preview Local</option>
            </select>
          </div>
          <div class="form-field">
            <label for="cfgEndpointBase">Endpoint unificado PHP</label>
            <input id="cfgEndpointBase" type="text" value="${escapeHtml(API_CONFIG.baseUrl)}" readonly>
          </div>
          <div class="form-field">
            <label for="cfgEquipajeBase">Equipaje incluido sin costo (kg)</label>
            <input id="cfgEquipajeBase" type="number" value="20" min="0" max="50">
          </div>
          <div class="form-field">
            <label for="cfgFeeCancel">Fee estándar de cancelación (%)</label>
            <input id="cfgFeeCancel" type="number" value="15" min="0" max="100">
          </div>
          <div class="form-field is-full" style="flex-direction:row; gap:10px; flex-wrap:wrap;">
            <button type="submit" class="btn btn-primary">Aplicar configuración</button>
            <button type="button" id="btnCheckDbConn" class="btn btn-secondary">
              <span class="material-symbols-rounded" style="font-size:17px;" aria-hidden="true">sync</span>
              Probar conexión MySQL
            </button>
          </div>
        </form>
      </article>

      <article class="card">
        <div class="card-header">
          <div>
            <h2 class="card-title">Checklist de Conexión Final (Post-Pull)</h2>
            <p class="card-subtitle">Pasos exactos cuando el equipo suba la BD y las vistas públicas</p>
          </div>
        </div>
        <ul class="quick-ops-list">
          <li class="quick-ops-row">
            <div class="quick-ops-left">
              <span class="quick-ops-icon kpi-mini-icon is-blue"><span class="material-symbols-rounded" aria-hidden="true">database</span></span>
              <div>
                <div class="quick-ops-label">1. Importar esquema en rutas_express_bdd</div>
                <div class="quick-ops-sub"><code>admin/api/api.php</code> detecta las 19 tablas ER automáticamente vía <code>config/puente.php</code></div>
              </div>
            </div>
          </li>
          <li class="quick-ops-row">
            <div class="quick-ops-left">
              <span class="quick-ops-icon kpi-mini-icon is-cyan"><span class="material-symbols-rounded" aria-hidden="true">security</span></span>
              <div>
                <div class="quick-ops-label">2. Activar sesión obligatoria de Admin</div>
                <div class="quick-ops-sub">Cambiar <code>require_admin_session =&gt; true</code> en <code>admin/api/api.php</code></div>
              </div>
            </div>
          </li>
          <li class="quick-ops-row">
            <div class="quick-ops-left">
              <span class="quick-ops-icon kpi-mini-icon is-orange"><span class="material-symbols-rounded" aria-hidden="true">merge</span></span>
              <div>
                <div class="quick-ops-label">3. Enlazar redirección en login.php (al final)</div>
                <div class="quick-ops-sub">Redirigir <code>id_rol == 2</code> a <code>admin/</code> después de hacer <code>git pull</code></div>
              </div>
            </div>
          </li>
        </ul>
      </article>
    </div>
  `;

  document.getElementById('formConfigOps')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const mode = document.getElementById('cfgApiMode')?.value || 'auto';
    rutasExpressService.setMode(mode);
    const status = await rutasExpressService.testDatabaseConnection();
    showToast(`Modo cambiado a "${mode}". ${status.message}`, status.connected && status.schemaReady ? 'success' : 'info');
    renderConfiguracionView(container);
  });

  document.getElementById('btnCheckDbConn')?.addEventListener('click', async () => {
    const status = await rutasExpressService.testDatabaseConnection();
    const missingText = status.missingTables?.length
      ? ` Faltan tablas: ${status.missingTables.slice(0, 4).join(', ')}${status.missingTables.length > 4 ? '...' : ''}`
      : '';
    showToast(`${status.message}${missingText}`, status.connected && status.schemaReady ? 'success' : 'warning');
    renderConfiguracionView(container);
  });
}
