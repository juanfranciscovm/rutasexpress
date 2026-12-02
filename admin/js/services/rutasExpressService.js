import { INITIAL_DB } from './mockDatabase.js';

/**
 * Capa de servicios unificada para el Panel Administrativo de Rutas Express.
 *
 * Modos soportados:
 *  - 'auto' (por defecto): verifica ./api/api.php?resource=health. Si MySQL + esquema ER
 *    están listos, opera 100% contra la base de datos real; si aún no están cargados,
 *    usa la vista previa local (mockDatabase.js) sin romper la interfaz.
 *  - 'api' : fuerza conexión directa a ./api/api.php (PDO -> config/puente.php).
 *  - 'mock': fuerza datos locales de desarrollo.
 */
const savedMode = typeof localStorage !== 'undefined' ? localStorage.getItem('re_apiMode') : null;

export const API_CONFIG = {
  mode: ['auto', 'api', 'mock'].includes(savedMode) ? savedMode : 'auto',
  baseUrl: './api/api.php',
};

const connectionState = {
  activeSource: API_CONFIG.mode === 'mock' ? 'mock' : 'pending', // 'api' | 'mock' | 'pending'
  connected: false,
  schemaReady: false,
  database: 'rutas_express_bdd',
  missingTables: [],
  message: 'Verificando conexión...',
  checkedAt: null,
};

let probePromise = null;

// Estado en memoria (usado únicamente cuando activeSource === 'mock')
const db = structuredClone(INITIAL_DB);

const byId = (list, key, id) => list.find((item) => item[key] === id) || null;

async function requestApi(resource, options = {}) {
  const [resName, ...extraParts] = String(resource).split('&');
  const separator = API_CONFIG.baseUrl.includes('?') ? '&' : '?';
  const extraQuery = extraParts.length ? `&${extraParts.join('&')}` : '';
  const url = `${API_CONFIG.baseUrl}${separator}resource=${encodeURIComponent(resName)}${extraQuery}`;
  const fetchOptions = {
    credentials: 'include',
    headers: {
      'Content-Type': 'application/json',
      ...(options.headers || {}),
    },
    ...options,
  };

  const resp = await fetch(url, fetchOptions);
  const contentType = resp.headers.get('content-type') || '';
  if (!contentType.includes('application/json')) {
    throw new Error('El servidor no devolvió JSON (es posible que PHP no esté activo en este servidor local).');
  }

  const data = await resp.json();
  if (!resp.ok || data.ok === false) {
    throw new Error(data.error || `Error HTTP ${resp.status}`);
  }
  return data;
}

async function resolveDataSource() {
  if (API_CONFIG.mode === 'mock') {
    connectionState.activeSource = 'mock';
    connectionState.message = 'Modo preview local seleccionado manualmente.';
    return 'mock';
  }

  if (API_CONFIG.mode === 'api') {
    connectionState.activeSource = 'api';
    return 'api';
  }

  if (connectionState.activeSource !== 'pending') {
    return connectionState.activeSource;
  }

  await rutasExpressService.testDatabaseConnection();
  return connectionState.activeSource === 'api' ? 'api' : 'mock';
}

function enrichViaje(viaje) {
  const ruta = byId(db.rutas, 'id_ruta', viaje.id_ruta);
  const autobus = byId(db.autobuses, 'id_autobus', viaje.id_autobus);
  const modelo = autobus ? byId(db.modelos_autobuses, 'id_modelo_autobus', autobus.id_modelo_autobus) : null;
  const propietario = autobus ? byId(db.propietarios_buses, 'id_propietario_bus', autobus.id_propietario_bus) : null;

  const reservasViaje = db.reservas.filter((r) => r.id_viaje === viaje.id_viaje && r.estado !== 'cancelada');
  const capacidad = modelo ? modelo.capacidad : 40;
  const asientosOcupados = Math.min(capacidad, reservasViaje.length);

  const salidaDate = new Date(viaje.fecha_hora_salida);
  const now = new Date();
  let estadoOperativo = 'programado';
  const diffHours = (salidaDate - now) / (1000 * 60 * 60);
  if (diffHours < -1) estadoOperativo = 'completado';
  else if (diffHours <= 2 && diffHours >= -1) estadoOperativo = 'abordando';

  return {
    ...viaje,
    ruta,
    autobus,
    modelo,
    propietario,
    capacidad,
    asientosOcupados,
    ocupacionPct: Math.round((asientosOcupados / capacidad) * 100),
    estadoOperativo,
  };
}

function enrichReserva(reserva) {
  const usuario = byId(db.usuarios, 'id_usuario', reserva.id_usuario);
  const pasajero = byId(db.pasajeros, 'id_pasajero', reserva.id_pasajero);
  const tipoDoc = pasajero ? byId(db.tipos_de_documentos, 'id_tipo_documento', pasajero.id_tipo_documento) : null;
  const viajeRaw = byId(db.viajes, 'id_viaje', reserva.id_viaje);
  const viaje = viajeRaw ? enrichViaje(viajeRaw) : null;
  const asiento = byId(db.asientos, 'id_asiento', reserva.id_asiento);
  const claseAsiento = asiento ? byId(db.clases_asientos, 'id_clase_asiento', asiento.id_clase_asiento) : null;
  const pago = reserva.id_pago ? byId(db.pagos, 'id_pago', reserva.id_pago) : null;
  const metodoPago = pago ? byId(db.metodos_pago, 'id_metodo_pago', pago.id_metodo_pago) : null;
  const tipoMetodo = metodoPago ? byId(db.tipos_metodos_pago, 'id_tipo_metodo_pago', metodoPago.id_tipo_metodo_pago) : null;
  const equipajes = db.equipajes.filter((e) => e.id_reserva === reserva.id_reserva);
  const cancelacion = db.cancelaciones.find((c) => c.id_reserva === reserva.id_reserva) || null;
  const serviciosUsuario = db.reserva_servicios
    .filter((rs) => rs.id_pago && rs.id_pago === reserva.id_pago)
    .map((rs) => ({ ...rs, servicio: byId(db.servicios, 'id_servicio', rs.id_servicio) }));

  return {
    ...reserva,
    codigo: `RES-${reserva.id_reserva}`,
    usuario,
    pasajero: pasajero ? { ...pasajero, tipoDocumentoNombre: tipoDoc?.tipo_documento || 'Documento' } : null,
    viaje,
    asiento: asiento ? { ...asiento, claseNombre: claseAsiento?.clase_asiento || 'Estándar' } : null,
    pago: pago ? { ...pago, metodoNombre: tipoMetodo?.nombre || 'Pago', datosEnmascarados: metodoPago?.datos_enmascarados || '—' } : null,
    equipajes,
    pesoEquipajeTotal: equipajes.reduce((acc, item) => acc + Number(item.peso_kg), 0),
    cancelacion,
    serviciosExtra: serviciosUsuario,
  };
}

function getRangeDays(rangeKey) {
  switch (rangeKey) {
    case 'hoy': return 1;
    case '7d': return 7;
    case '30d': return 30;
    case '90d': return 90;
    default: return 7;
  }
}

function isWithinRange(isoDate, rangeDays) {
  const target = new Date(isoDate);
  const now = new Date();
  if (rangeDays === 1) {
    return target.toDateString() === now.toDateString();
  }
  const start = new Date();
  start.setDate(now.getDate() - rangeDays);
  start.setHours(0, 0, 0, 0);
  return target >= start;
}

function buildLineSeries(rangeKey) {
  const seriesByRange = {
    hoy: {
      labels: ['06h', '09h', '12h', '15h', '18h', '21h'],
      reservas: [6, 14, 19, 24, 17, 11],
      ingresos: [165, 390, 540, 710, 485, 320],
      deltaLabel: '+12.4% vs ayer',
      deltaPositive: true,
    },
    '7d': {
      labels: ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'],
      reservas: [32, 41, 38, 49, 64, 72, 58],
      ingresos: [980, 1240, 1150, 1510, 2040, 2290, 1820],
      deltaLabel: '+18.2% vs semana ant.',
      deltaPositive: true,
    },
    '30d': {
      labels: ['Sem 1', 'Sem 2', 'Sem 3', 'Sem 4'],
      reservas: [215, 248, 276, 314],
      ingresos: [6420, 7380, 8290, 9460],
      deltaLabel: '+14.7% vs mes ant.',
      deltaPositive: true,
    },
    '90d': {
      labels: ['Mes 1', 'Mes 2', 'Mes 3'],
      reservas: [780, 895, 1053],
      ingresos: [23400, 27150, 31550],
      deltaLabel: '+21.5% trimestral',
      deltaPositive: true,
    },
  };
  return seriesByRange[rangeKey] || seriesByRange['7d'];
}

export const rutasExpressService = {
  getConnectionStatus() {
    return { ...connectionState, configuredMode: API_CONFIG.mode };
  },

  setMode(newMode) {
    if (!['auto', 'api', 'mock'].includes(newMode)) return;
    API_CONFIG.mode = newMode;
    if (typeof localStorage !== 'undefined') {
      localStorage.setItem('re_apiMode', newMode);
    }
    connectionState.activeSource = newMode === 'mock' ? 'mock' : 'pending';
    probePromise = null;
  },

  async testDatabaseConnection() {
    if (probePromise) return probePromise;
    probePromise = (async () => {
      try {
        const res = await requestApi('health', { method: 'GET' });
        connectionState.connected = Boolean(res.connected);
        connectionState.schemaReady = Boolean(res.schema_ready);
        connectionState.database = res.database || 'rutas_express_bdd';
        connectionState.missingTables = res.missing_tables || [];
        connectionState.checkedAt = new Date().toISOString();

        if (res.connected && res.schema_ready) {
          connectionState.activeSource = API_CONFIG.mode === 'mock' ? 'mock' : 'api';
          connectionState.message = `Conectado a MySQL (${connectionState.database})`;
        } else {
          connectionState.activeSource = 'mock';
          connectionState.message = `BD conectada pero faltan tablas ER (${connectionState.missingTables.length}). Usando preview local.`;
        }
      } catch (err) {
        connectionState.connected = false;
        connectionState.schemaReady = false;
        connectionState.missingTables = [];
        connectionState.checkedAt = new Date().toISOString();
        connectionState.activeSource = API_CONFIG.mode === 'api' ? 'api' : 'mock';
        connectionState.message = err.message || 'Sin acceso a PHP/MySQL; operando en preview local.';
      } finally {
        probePromise = null;
      }
      return this.getConnectionStatus();
    })();
    return probePromise;
  },

  async getDashboardData(rangeKey = '7d') {
    const source = await resolveDataSource();
    if (source === 'api') {
      return requestApi(`dashboard&range=${encodeURIComponent(rangeKey)}`);
    }

    const days = getRangeDays(rangeKey);
    const reservasEnriquecidas = db.reservas.map(enrichReserva);
    const reservasFiltradas = reservasEnriquecidas.filter((r) => isWithinRange(r.fecha_creacion, days));
    const datasetBase = reservasFiltradas.length > 0 ? reservasFiltradas : reservasEnriquecidas;

    const series = buildLineSeries(rangeKey);
    const totalIngresosSerie = series.ingresos.reduce((acc, v) => acc + v, 0);
    const totalReservasSerie = series.reservas.reduce((acc, v) => acc + v, 0);

    const countsByEstado = { confirmada: 0, abordada: 0, pendiente: 0, cancelada: 0 };
    datasetBase.forEach((r) => {
      if (countsByEstado[r.estado] !== undefined) countsByEstado[r.estado] += 1;
    });

    const distribucionEstados = [
      { key: 'confirmada', label: 'Confirmadas', count: countsByEstado.confirmada, color: '#1D7EBD' },
      { key: 'abordada', label: 'Abordadas', count: countsByEstado.abordada, color: '#1EC3D8' },
      { key: 'pendiente', label: 'Pendientes', count: countsByEstado.pendiente, color: '#F17532' },
      { key: 'cancelada', label: 'Canceladas', count: countsByEstado.cancelada, color: '#22252A' },
    ];

    const rutaCounter = new Map();
    datasetBase.forEach((r) => {
      const nombreRuta = r.viaje?.ruta ? `${r.viaje.ruta.origen.split(' ')[0]} → ${r.viaje.ruta.destino.split(' ')[0]}` : 'Otra';
      rutaCounter.set(nombreRuta, (rutaCounter.get(nombreRuta) || 0) + 1);
    });
    const palette = ['#1D7EBD', '#1EC3D8', '#F17532', '#22252A'];
    const distribucionRutas = Array.from(rutaCounter.entries()).map(([label, count], idx) => ({
      key: `ruta_${idx}`,
      label,
      count,
      color: palette[idx % palette.length],
    }));

    const viajesProximos = db.viajes
      .map(enrichViaje)
      .filter((v) => new Date(v.fecha_hora_salida) >= new Date(Date.now() - 2 * 3600 * 1000))
      .sort((a, b) => new Date(a.fecha_hora_salida) - new Date(b.fecha_hora_salida))
      .slice(0, 4);

    const capacidadTotal = viajesProximos.reduce((acc, v) => acc + v.capacidad, 0) || 1;
    const ocupadosTotal = viajesProximos.reduce((acc, v) => acc + v.asientosOcupados, 0);
    const ocupacionPromedio = Math.round((ocupadosTotal / capacidadTotal) * 100);

    const equipajesPeriodo = db.equipajes.filter((e) => datasetBase.some((r) => r.id_reserva === e.id_reserva));
    const pesoTotalKg = equipajesPeriodo.reduce((acc, e) => acc + Number(e.peso_kg), 0);
    const serviciosActivosCount = db.reserva_servicios.filter((rs) => rs.estado === 'activo').length;
    const cancelacionesCount = db.cancelaciones.length;

    const ingresosConfirmados = reservasEnriquecidas
      .filter((r) => r.estado === 'confirmada' || r.estado === 'abordada')
      .reduce((acc, r) => acc + Number(r.precio_cobrado || 0), 0);

    return {
      rangeKey,
      kpis: {
        ingresosTotales: totalIngresosSerie || ingresosConfirmados,
        reservasPagadas: countsByEstado.confirmada + countsByEstado.abordada,
        reservasPorPagar: countsByEstado.pendiente,
        boletosEmitidos: reservasEnriquecidas.filter((r) => r.estado !== 'cancelada').length,
        rutasActivas: db.rutas.filter((r) => r.activo !== false).length || viajesProximos.length,
        usuariosRegistrados: db.usuarios.length,
      },
      series,
      totalIngresosSerie,
      totalReservasSerie,
      distribucionEstados,
      distribucionRutas,
      totalReservasDetalle: datasetBase.length,
      viajesProximos,
      ultimasReservas: reservasEnriquecidas.sort((a, b) => new Date(b.fecha_creacion) - new Date(a.fecha_creacion)),
      ocupacion: {
        porcentaje: ocupacionPromedio,
        meta: 85,
        asientosVendidos: ocupadosTotal,
        capacidadTotal,
        ejecutivosVendidos: datasetBase.filter((r) => r.asiento?.claseNombre === 'Ejecutivo').length,
      },
      resumenOperativo: {
        pesoEquipajeKg: pesoTotalKg,
        ingresosEquipaje: equipajesPeriodo.reduce((acc, e) => acc + Number(e.precio_cobrado), 0),
        serviciosAdicionales: serviciosActivosCount,
        cancelaciones: cancelacionesCount,
        reembolsado: db.cancelaciones.reduce((acc, c) => acc + Number(c.monto_reembolsado), 0),
      },
    };
  },

  async listRutasYViajes() {
    const source = await resolveDataSource();
    if (source === 'api') {
      return requestApi('rutas_viajes');
    }

    return {
      rutas: [...db.rutas],
      viajes: db.viajes.map(enrichViaje).sort((a, b) => new Date(b.fecha_hora_salida) - new Date(a.fecha_hora_salida)),
      autobuses: db.autobuses.map((bus) => ({
        ...bus,
        modelo: byId(db.modelos_autobuses, 'id_modelo_autobus', bus.id_modelo_autobus),
        propietario: byId(db.propietarios_buses, 'id_propietario_bus', bus.id_propietario_bus),
      })),
    };
  },

  async getMapaAsientosViaje(id_viaje) {
    const source = await resolveDataSource();
    if (source === 'api') {
      return requestApi(`mapa_asientos&id_viaje=${encodeURIComponent(id_viaje)}`);
    }

    const viajeRaw = byId(db.viajes, 'id_viaje', Number(id_viaje));
    if (!viajeRaw) throw new Error('Viaje no encontrado');
    const viaje = enrichViaje(viajeRaw);

    const reservasViaje = db.reservas
      .filter((r) => r.id_viaje === viaje.id_viaje && r.estado !== 'cancelada')
      .map(enrichReserva);
    const resByAsiento = new Map(reservasViaje.map((r) => [r.id_asiento, r]));

    const asientos = db.asientos
      .filter((a) => a.id_modelo_autobus === viaje.autobus?.id_modelo_autobus)
      .map((a) => {
        const res = resByAsiento.get(a.id_asiento) || null;
        return {
          ...a,
          claseNombre: byId(db.clases_asientos, 'id_clase_asiento', a.id_clase_asiento)?.clase_asiento || 'Estándar',
          ocupado: Boolean(res),
          reserva: res,
        };
      });

    return { viaje, asientos };
  },

  async createRuta(payload) {
    const source = await resolveDataSource();
    if (source === 'api') {
      return requestApi('ruta', {
        method: 'POST',
        body: JSON.stringify(payload),
      });
    }

    const nextId = Math.max(0, ...db.rutas.map((r) => r.id_ruta)) + 1;
    const nueva = {
      id_ruta: nextId,
      origen: String(payload.origen || '').trim(),
      destino: String(payload.destino || '').trim(),
      duracion_estimada: String(payload.duracion_estimada || '').trim(),
      descripcion_ruta: String(payload.descripcion_ruta || '').trim(),
      precio_base: Number(payload.precio_base || 0),
      precio_vip: Number(payload.precio_vip || 0),
      es_internacional: Number(payload.es_internacional || 0),
      hora_salida: payload.hora_salida || null,
      hora_llegada: payload.hora_llegada || null,
      activo: 1,
    };
    db.rutas.unshift(nueva);
    return nueva;
  },

  async updateRuta(payload) {
    const source = await resolveDataSource();
    if (source === 'api') {
      return requestApi('ruta', {
        method: 'PUT',
        body: JSON.stringify(payload),
      });
    }
    const target = byId(db.rutas, 'id_ruta', Number(payload.id_ruta));
    if (target) Object.assign(target, payload);
    return target;
  },

  async deleteUsuario(id_usuario) {
    const source = await resolveDataSource();
    if (source === 'api') {
      return requestApi(`usuarios&id=${encodeURIComponent(id_usuario)}`, { method: 'DELETE' });
    }
    const idx = db.usuarios.findIndex((u) => u.id_usuario === Number(id_usuario));
    if (idx !== -1) db.usuarios.splice(idx, 1);
    return { ok: true };
  },

  async deleteRuta(id_ruta) {
    const source = await resolveDataSource();
    if (source === 'api') {
      return requestApi(`ruta&id=${encodeURIComponent(id_ruta)}`, { method: 'DELETE' });
    }
    const idx = db.rutas.findIndex((r) => r.id_ruta === Number(id_ruta));
    if (idx !== -1) db.rutas.splice(idx, 1);
    return { ok: true };
  },

  async uploadRutaFoto(id_ruta, file) {
    const fd = new FormData();
    fd.append('id_ruta', String(id_ruta));
    fd.append('foto', file);
    const res = await fetch(`${API_CONFIG.baseUrl}?resource=ruta_foto`, {
      method: 'POST',
      credentials: 'same-origin',
      body: fd,
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok || data?.ok === false) {
      throw new Error(data?.error || `Error ${res.status} al subir foto`);
    }
    return data;
  },

  async createViaje({ id_ruta, id_autobus, fecha_hora_salida }) {
    const source = await resolveDataSource();
    if (source === 'api') {
      return requestApi('viaje', {
        method: 'POST',
        body: JSON.stringify({ id_ruta, id_autobus, fecha_hora_salida }),
      });
    }

    const nextId = Math.max(100, ...db.viajes.map((v) => v.id_viaje)) + 1;
    const nuevo = {
      id_viaje: nextId,
      id_ruta: Number(id_ruta),
      id_autobus: Number(id_autobus),
      fecha_hora_salida: new Date(fecha_hora_salida).toISOString(),
    };
    db.viajes.unshift(nuevo);
    return enrichViaje(nuevo);
  },

  async listReservasCompleto() {
    const source = await resolveDataSource();
    if (source === 'api') {
      return requestApi('reservas');
    }

    return {
      reservas: db.reservas.map(enrichReserva).sort((a, b) => new Date(b.fecha_creacion) - new Date(a.fecha_creacion)),
      servicios: [...db.servicios],
      cancelaciones: db.cancelaciones.map((c) => {
        const res = byId(db.reservas, 'id_reserva', c.id_reserva);
        const pas = res ? byId(db.pasajeros, 'id_pasajero', res.id_pasajero) : null;
        return { ...c, codigoReserva: `RES-${c.id_reserva}`, pasajeroNombre: pas ? `${pas.nombre} ${pas.apellido}` : '—' };
      }),
    };
  },

  async updateReservaEstado(id_reserva, nuevoEstado, meta = {}) {
    const source = await resolveDataSource();
    if (source === 'api') {
      return requestApi('reservas', {
        method: 'PATCH',
        body: JSON.stringify({
          id_reserva: Number(id_reserva),
          estado: nuevoEstado,
          codigo: meta.codigo || '',
          source: meta.source || '',
        }),
      });
    }

    const target = byId(db.reservas, 'id_reserva', Number(id_reserva));
    if (!target) throw new Error('Reserva no encontrada');
    target.estado = nuevoEstado;
    if (nuevoEstado === 'cancelada' && !db.cancelaciones.some((c) => c.id_reserva === target.id_reserva)) {
      const fee = Number((target.precio_cobrado * 0.15).toFixed(2));
      const reembolso = Number((target.precio_cobrado - fee).toFixed(2));
      db.cancelaciones.unshift({
        id_cancelacion: Math.max(300, ...db.cancelaciones.map((c) => c.id_cancelacion)) + 1,
        fecha_cancelacion: new Date().toISOString(),
        fee_cobrado: fee,
        monto_reembolsado: reembolso,
        id_reserva: target.id_reserva,
      });
    }
    return enrichReserva(target);
  },

  async listFlota() {
    const source = await resolveDataSource();
    if (source === 'api') {
      return requestApi('flota');
    }

    return {
      autobuses: db.autobuses.map((bus) => ({
        ...bus,
        modelo: byId(db.modelos_autobuses, 'id_modelo_autobus', bus.id_modelo_autobus),
        propietario: byId(db.propietarios_buses, 'id_propietario_bus', bus.id_propietario_bus),
      })),
      modelos: db.modelos_autobuses.map((m) => ({
        ...m,
        asientos: db.asientos
          .filter((a) => a.id_modelo_autobus === m.id_modelo_autobus)
          .map((a) => ({ ...a, claseNombre: byId(db.clases_asientos, 'id_clase_asiento', a.id_clase_asiento)?.clase_asiento || 'Estándar' })),
      })),
      propietarios: [...db.propietarios_buses],
      clasesAsientos: [...db.clases_asientos],
    };
  },

  async listPagos() {
    const source = await resolveDataSource();
    if (source === 'api') {
      return requestApi('pagos');
    }

    const pagos = db.pagos
      .map((p) => {
        const metodo = byId(db.metodos_pago, 'id_metodo_pago', p.id_metodo_pago);
        const tipo = metodo ? byId(db.tipos_metodos_pago, 'id_tipo_metodo_pago', metodo.id_tipo_metodo_pago) : null;
        const usuario = metodo ? byId(db.usuarios, 'id_usuario', metodo.id_usuario) : null;
        const reserva = db.reservas.find((r) => r.id_pago === p.id_pago) || null;
        return {
          ...p,
          datos_enmascarados: metodo?.datos_enmascarados || '—',
          tipo_metodo: tipo?.nombre || 'Otro',
          usuario_nombre: usuario?.username || '—',
          codigo_reserva: reserva ? `RES-${reserva.id_reserva}` : 'Servicio Extra',
        };
      })
      .sort((a, b) => new Date(b.fecha_pago) - new Date(a.fecha_pago));

    return {
      pagos,
      tiposMetodos: [...db.tipos_metodos_pago],
    };
  },

  async updatePagoEstado(id_pago, nuevoEstado) {
    const source = await resolveDataSource();
    if (source === 'api') {
      return requestApi('pagos', {
        method: 'PATCH',
        body: JSON.stringify({ id_pago: Number(id_pago), estado: nuevoEstado }),
      });
    }

    const target = byId(db.pagos, 'id_pago', Number(id_pago));
    if (!target) throw new Error('Pago no encontrado');
    target.estado = nuevoEstado;
    return target;
  },

  async deleteUsuario(id_usuario) {
    const source = await resolveDataSource();
    if (source === 'api') {
      return requestApi(`usuarios&id=${encodeURIComponent(id_usuario)}`, { method: 'DELETE' });
    }
    const idx = db.usuarios.findIndex((u) => u.id_usuario === Number(id_usuario));
    if (idx !== -1) db.usuarios.splice(idx, 1);
    return { ok: true };
  },

  async listUsuariosYPasajeros() {
    const source = await resolveDataSource();
    if (source === 'api') {
      return requestApi('usuarios');
    }

    const usuarios = db.usuarios.map((u) => ({
      ...u,
      rolNombre: byId(db.roles, 'id_rol', u.id_rol)?.rol || 'user',
      totalReservas: db.reservas.filter((r) => r.id_usuario === u.id_usuario).length,
    }));

    const pasajeros = db.pasajeros.map((p) => ({
      ...p,
      tipoDocumentoNombre: byId(db.tipos_de_documentos, 'id_tipo_documento', p.id_tipo_documento)?.tipo_documento || 'Documento',
      usuarioAsociado: p.id_usuario ? byId(db.usuarios, 'id_usuario', p.id_usuario)?.username : null,
      totalReservas: db.reservas.filter((r) => r.id_pasajero === p.id_pasajero).length,
    }));

    return { usuarios, pasajeros };
  },

  async getAdminProfile() {
    const source = await resolveDataSource();
    if (source === 'api') {
      return requestApi('perfil');
    }

    const admin = db.usuarios.find((u) => u.id_rol === 3) || db.usuarios.find((u) => u.id_rol === 2) || db.usuarios[0];
    return {
      ...admin,
      rolNombre: admin.id_rol === 3 ? 'Jefe (Admin)' : 'Administrador',
      entorno: 'Vista Previa Local (Listo para MySQL rutas_express_bdd)',
    };
  },

  async createAutobus(data) {
    const source = await resolveDataSource();
    if (source === 'api') {
      return requestApi('autobus', { method: 'POST', body: JSON.stringify(data) });
    }

    const newId = Math.max(...db.autobuses.map((b) => b.id_autobus), 0) + 1;
    const bus = {
      id_autobus: newId,
      placa: String(data.placa || '').toUpperCase().trim(),
      id_modelo_autobus: Number(data.id_modelo_autobus),
      id_propietario_bus: Number(data.id_propietario_bus),
    };
    db.autobuses.push(bus);
    return bus;
  },

  async updateAutobus(data) {
    const source = await resolveDataSource();
    if (source === 'api') {
      return requestApi('autobus', { method: 'PUT', body: JSON.stringify(data) });
    }

    const target = byId(db.autobuses, 'id_autobus', data.id_autobus);
    if (!target) throw new Error('Autobús no encontrado');
    Object.assign(target, {
      placa: String(data.placa || '').toUpperCase().trim(),
      id_modelo_autobus: Number(data.id_modelo_autobus),
      id_propietario_bus: Number(data.id_propietario_bus),
    });
    return target;
  },

  async deleteUsuario(id_usuario) {
    const source = await resolveDataSource();
    if (source === 'api') {
      return requestApi(`usuarios&id=${encodeURIComponent(id_usuario)}`, { method: 'DELETE' });
    }
    const idx = db.usuarios.findIndex((u) => u.id_usuario === Number(id_usuario));
    if (idx !== -1) db.usuarios.splice(idx, 1);
    return { ok: true };
  },

  async deleteAutobus(id_autobus) {
    const source = await resolveDataSource();
    if (source === 'api') {
      return requestApi(`autobus&id=${encodeURIComponent(id_autobus)}`, { method: 'DELETE' });
    }

    const idx = db.autobuses.findIndex((b) => b.id_autobus === Number(id_autobus));
    if (idx !== -1) db.autobuses.splice(idx, 1);
  },

  async updateUsuario(data) {
    const source = await resolveDataSource();
    if (source === 'api') {
      return requestApi('usuarios', { method: 'PUT', body: JSON.stringify(data) });
    }

    const target = byId(db.usuarios, 'id_usuario', data.id_usuario);
    if (!target) throw new Error('Usuario no encontrado');
    Object.assign(target, {
      username: data.username,
      email: data.email,
      id_rol: Number(data.id_rol),
    });
    return target;
  },

  async deleteUsuario(id_usuario) {
    const source = await resolveDataSource();
    if (source === 'api') {
      return requestApi(`usuarios&id=${encodeURIComponent(id_usuario)}`, { method: 'DELETE' });
    }
    const idx = db.usuarios.findIndex((u) => u.id_usuario === Number(id_usuario));
    if (idx !== -1) db.usuarios.splice(idx, 1);
    return { ok: true };
  },

  async getNotificaciones() {
    const source = await resolveDataSource();
    if (source === 'api') {
      const res = await requestApi('notificaciones');
      return res.notificaciones || [];
    }

    const pendientes = db.pagos.filter((p) => p.estado === 'en_revision').length;
    const salidasHoy = db.viajes.filter((v) => isWithinRange(v.fecha_hora_salida, 1)).length;
    return [
      {
        id: 'n1',
        icon: 'directions_bus',
        title: `${salidasHoy} salidas activas para hoy`,
        desc: 'Verifica abordaje en Caracas → Valencia y Puerto La Cruz.',
        time: 'Operación actual',
        route: 'rutas',
      },
      {
        id: 'n2',
        icon: 'payments',
        title: `${pendientes} pago(s) en revisión`,
        desc: 'Transferencia REF-884199 requiere validación administrativa.',
        time: 'Hace 18 min',
        route: 'pagos',
      },
      {
        id: 'n3',
        icon: 'luggage',
        title: 'Equipaje adicional registrado',
        desc: 'Reserva RES-1003 reporta 28.0 kg para ruta Caracas → Mérida.',
        time: 'Hace 42 min',
        route: 'reservas',
      },
    ];
  },
};
