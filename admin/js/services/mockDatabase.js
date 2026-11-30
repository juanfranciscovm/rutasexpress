/**
 * Datos semilla desacoplados para desarrollo independiente del Panel Administrativo.
 * Cada colección replica exactamente las entidades y claves foráneas del esquema ER
 * de Rutas Express y los registros iniciales de rutas_express_bdd.sql.
 *
 * // TODO: Conectar con endpoint real — reemplazar este módulo por llamadas PDO/REST en backend PHP.
 */

function offsetDateISO(daysOffset, hours = 9, minutes = 0) {
  const date = new Date();
  date.setDate(date.getDate() + daysOffset);
  date.setHours(hours, minutes, 0, 0);
  return date.toISOString();
}

export const INITIAL_DB = {
  roles: [
    { id_rol: 1, rol: 'cliente' },
    { id_rol: 2, rol: 'vendedor' },
    { id_rol: 3, rol: 'jefe' },
  ],

  usuarios: [
    { id_usuario: 1, username: 'Grisangely Maria', email: 'gatitapeligrosagris13@gmail.com', id_rol: 1 },
    { id_usuario: 2, username: 'Julian Carneiro', email: 'juliancarneiro@gmail.com', id_rol: 1 },
    { id_usuario: 3, username: 'encava_admin', email: 'encava_admin@gmail.com', id_rol: 3 },
    { id_usuario: 4, username: 'Valeria Mendoza', email: 'valeria.mendoza@correo.com', id_rol: 2 },
    { id_usuario: 5, username: 'Carlos Quintero', email: 'cquintero@correo.com', id_rol: 1 },
    { id_usuario: 6, username: 'Mariana Rojas', email: 'mariana.rojas@correo.com', id_rol: 1 },
  ],

  tipos_de_documentos: [
    { id_tipo_documento: 1, tipo_documento: 'Cédula de Identidad' },
    { id_tipo_documento: 2, tipo_documento: 'Pasaporte' },
    { id_tipo_documento: 3, tipo_documento: 'RIF / Corporativo' },
  ],

  pasajeros: [
    { id_pasajero: 1, nombre: 'Grisangely', apellido: 'María', numero_documento: 'V-26.418.920', foto_documento: 'doc_26418920.jpg', id_tipo_documento: 1, id_usuario: 1 },
    { id_pasajero: 2, nombre: 'Julián', apellido: 'Carneiro', numero_documento: 'V-24.901.334', foto_documento: 'doc_24901334.jpg', id_tipo_documento: 1, id_usuario: 2 },
    { id_pasajero: 3, nombre: 'Valeria', apellido: 'Mendoza', numero_documento: 'V-28.112.445', foto_documento: 'doc_28112445.jpg', id_tipo_documento: 1, id_usuario: 4 },
    { id_pasajero: 4, nombre: 'Carlos', apellido: 'Quintero', numero_documento: 'E-82.550.119', foto_documento: 'doc_82550119.jpg', id_tipo_documento: 1, id_usuario: 5 },
    { id_pasajero: 5, nombre: 'Mariana', apellido: 'Rojas', numero_documento: 'PA-9034812', foto_documento: 'pas_9034812.jpg', id_tipo_documento: 2, id_usuario: 6 },
    { id_pasajero: 6, nombre: 'Andrés', apellido: 'Bello', numero_documento: 'V-19.832.104', foto_documento: null, id_tipo_documento: 1, id_usuario: null },
    { id_pasajero: 7, nombre: 'Sofía', apellido: 'Escalona', numero_documento: 'V-27.309.771', foto_documento: 'doc_27309771.jpg', id_tipo_documento: 1, id_usuario: null },
  ],

  propietarios_buses: [
    { id_propietario_bus: 1, propietario_bus: 'Operadora Rutas Express C.A.' },
    { id_propietario_bus: 2, propietario_bus: 'Expresos Occidente Unidos' },
    { id_propietario_bus: 3, propietario_bus: 'Transporte Cordillera Express' },
  ],

  modelos_autobuses: [
    { id_modelo_autobus: 1, marca: 'Encava', modelo: 'ENT-6100 Ejecutivo', capacidad: 40 },
    { id_modelo_autobus: 2, marca: 'Yutong', modelo: 'ZK6122H9 Doble Piso', capacidad: 52 },
    { id_modelo_autobus: 3, marca: 'Marcopolo', modelo: 'Paradiso G7 1200', capacidad: 44 },
  ],

  autobuses: [
    { id_autobus: 1, placa: 'RE-401AA', id_propietario_bus: 1, id_modelo_autobus: 1 },
    { id_autobus: 2, placa: 'RE-512BB', id_propietario_bus: 1, id_modelo_autobus: 2 },
    { id_autobus: 3, placa: 'EX-884CC', id_propietario_bus: 2, id_modelo_autobus: 3 },
    { id_autobus: 4, placa: 'TC-219DD', id_propietario_bus: 3, id_modelo_autobus: 1 },
  ],

  clases_asientos: [
    { id_clase_asiento: 1, clase_asiento: 'Ejecutivo' },
    { id_clase_asiento: 2, clase_asiento: 'Semi-cama' },
    { id_clase_asiento: 3, clase_asiento: 'Estándar' },
  ],

  asientos: [
    // Modelo 1: Encava ENT-6100 (24 plazas en cabina de vista rápida)
    { id_asiento: 1, numero: '01', id_modelo_autobus: 1, id_clase_asiento: 1 },
    { id_asiento: 2, numero: '02', id_modelo_autobus: 1, id_clase_asiento: 1 },
    { id_asiento: 3, numero: '03', id_modelo_autobus: 1, id_clase_asiento: 2 },
    { id_asiento: 4, numero: '04', id_modelo_autobus: 1, id_clase_asiento: 3 },
    { id_asiento: 5, numero: '05', id_modelo_autobus: 1, id_clase_asiento: 3 },
    // Modelo 2: Yutong ZK6122H9
    { id_asiento: 6, numero: '01', id_modelo_autobus: 2, id_clase_asiento: 1 },
    { id_asiento: 7, numero: '02', id_modelo_autobus: 2, id_clase_asiento: 2 },
    { id_asiento: 8, numero: '03', id_modelo_autobus: 2, id_clase_asiento: 2 },
    { id_asiento: 9, numero: '04', id_modelo_autobus: 2, id_clase_asiento: 3 },
    // Modelo 3: Marcopolo Paradiso
    { id_asiento: 10, numero: '01', id_modelo_autobus: 3, id_clase_asiento: 1 },
    { id_asiento: 11, numero: '02', id_modelo_autobus: 3, id_clase_asiento: 2 },
    { id_asiento: 12, numero: '03', id_modelo_autobus: 3, id_clase_asiento: 3 },
    // Asientos complementarios para completar cuadrícula 2+2 de cabina
    ...Array.from({ length: 19 }, (_, idx) => ({
      id_asiento: 13 + idx,
      numero: String(6 + idx).padStart(2, '0'),
      id_modelo_autobus: 1,
      id_clase_asiento: idx < 3 ? 1 : idx < 9 ? 2 : 3,
    })),
    ...Array.from({ length: 20 }, (_, idx) => ({
      id_asiento: 32 + idx,
      numero: String(5 + idx).padStart(2, '0'),
      id_modelo_autobus: 2,
      id_clase_asiento: idx < 6 ? 1 : idx < 12 ? 2 : 3,
    })),
    ...Array.from({ length: 17 }, (_, idx) => ({
      id_asiento: 52 + idx,
      numero: String(4 + idx).padStart(2, '0'),
      id_modelo_autobus: 3,
      id_clase_asiento: idx < 5 ? 1 : idx < 11 ? 2 : 3,
    })),
  ],

  rutas: [
    { id_ruta: 1, origen: 'Caracas (La Bandera)', destino: 'Valencia (Big Low)', duracion_estimada: '02h 30m', descripcion_ruta: 'Autopista Regional del Centro sin paradas intermedias' },
    { id_ruta: 2, origen: 'Caracas (Oriente)', destino: 'Puerto La Cruz', duracion_estimada: '04h 45m', descripcion_ruta: 'Ruta troncal oriente vía Caucagua y Píritu' },
    { id_ruta: 3, origen: 'Valencia (Big Low)', destino: 'Barquisimeto', duracion_estimada: '03h 15m', descripcion_ruta: 'Conexión centro-occidente con parada técnica en San Felipe' },
    { id_ruta: 4, origen: 'Caracas (La Bandera)', destino: 'Mérida', duracion_estimada: '10h 30m', descripcion_ruta: 'Servicio nocturno ejecutivo vía Guanare - Barinas' },
    { id_ruta: 5, origen: 'Barquisimeto', destino: 'Maracaibo', duracion_estimada: '04h 50m', descripcion_ruta: 'Corredor occidental vía Carora - Puente sobre el Lago' },
  ],

  viajes: [
    { id_viaje: 101, fecha_hora_salida: offsetDateISO(0, 14, 30), id_ruta: 1, id_autobus: 1 },
    { id_viaje: 102, fecha_hora_salida: offsetDateISO(0, 17, 15), id_ruta: 2, id_autobus: 2 },
    { id_viaje: 103, fecha_hora_salida: offsetDateISO(0, 21, 0), id_ruta: 4, id_autobus: 3 },
    { id_viaje: 104, fecha_hora_salida: offsetDateISO(1, 7, 30), id_ruta: 3, id_autobus: 4 },
    { id_viaje: 105, fecha_hora_salida: offsetDateISO(1, 10, 0), id_ruta: 5, id_autobus: 2 },
    { id_viaje: 106, fecha_hora_salida: offsetDateISO(-2, 8, 0), id_ruta: 1, id_autobus: 1 },
    { id_viaje: 107, fecha_hora_salida: offsetDateISO(-5, 16, 0), id_ruta: 2, id_autobus: 3 },
    { id_viaje: 108, fecha_hora_salida: offsetDateISO(-14, 20, 30), id_ruta: 4, id_autobus: 2 },
  ],

  tipos_metodos_pago: [
    { id_tipo_metodo_pago: 1, nombre: 'Pago Móvil', estado: 'activo' },
    { id_tipo_metodo_pago: 2, nombre: 'Tarjeta Débito / Crédito', estado: 'activo' },
    { id_tipo_metodo_pago: 3, nombre: 'Transferencia Bancaria', estado: 'activo' },
    { id_tipo_metodo_pago: 4, nombre: 'Taquilla / Efectivo', estado: 'activo' },
  ],

  metodos_pago: [
    { id_metodo_pago: 1, datos_enmascarados: 'PM •••• 4821 (Banesco)', token_pago: 'tok_pm_001', id_usuario: 1, id_tipo_metodo_pago: 1 },
    { id_metodo_pago: 2, datos_enmascarados: 'VISA •••• 7742', token_pago: 'tok_cc_002', id_usuario: 2, id_tipo_metodo_pago: 2 },
    { id_metodo_pago: 3, datos_enmascarados: 'CTA •••• 9104 (Mercantil)', token_pago: 'tok_tr_003', id_usuario: 4, id_tipo_metodo_pago: 3 },
    { id_metodo_pago: 4, datos_enmascarados: 'PM •••• 3098 (Provincial)', token_pago: 'tok_pm_004', id_usuario: 5, id_tipo_metodo_pago: 1 },
    { id_metodo_pago: 5, datos_enmascarados: 'MASTERCARD •••• 1150', token_pago: 'tok_cc_005', id_usuario: 6, id_tipo_metodo_pago: 2 },
    { id_metodo_pago: 6, datos_enmascarados: 'Taquilla La Bandera #02', token_pago: 'tok_cash_006', id_usuario: 3, id_tipo_metodo_pago: 4 },
  ],

  pagos: [
    { id_pago: 501, monto_total: 24.00, fecha_pago: offsetDateISO(0, 8, 45), estado: 'aprobado', referencia: 'REF-884120', id_metodo_pago: 1 },
    { id_pago: 502, monto_total: 42.50, fecha_pago: offsetDateISO(0, 10, 12), estado: 'aprobado', referencia: 'REF-884155', id_metodo_pago: 2 },
    { id_pago: 503, monto_total: 58.00, fecha_pago: offsetDateISO(0, 11, 5), estado: 'en_revision', referencia: 'REF-884199', id_metodo_pago: 3 },
    { id_pago: 504, monto_total: 31.00, fecha_pago: offsetDateISO(-1, 16, 40), estado: 'aprobado', referencia: 'REF-883901', id_metodo_pago: 4 },
    { id_pago: 505, monto_total: 49.00, fecha_pago: offsetDateISO(-2, 13, 20), estado: 'reembolsado', referencia: 'REF-883610', id_metodo_pago: 5 },
    { id_pago: 506, monto_total: 26.50, fecha_pago: offsetDateISO(-3, 9, 15), estado: 'aprobado', referencia: 'REF-883204', id_metodo_pago: 6 },
    { id_pago: 507, monto_total: 64.00, fecha_pago: offsetDateISO(-5, 14, 50), estado: 'aprobado', referencia: 'REF-882840', id_metodo_pago: 2 },
    { id_pago: 508, monto_total: 36.00, fecha_pago: offsetDateISO(-10, 11, 30), estado: 'aprobado', referencia: 'REF-881502', id_metodo_pago: 1 },
    { id_pago: 509, monto_total: 54.00, fecha_pago: offsetDateISO(-14, 18, 10), estado: 'aprobado', referencia: 'REF-880912', id_metodo_pago: 3 },
    { id_pago: 510, monto_total: 22.00, fecha_pago: offsetDateISO(-22, 15, 5), estado: 'aprobado', referencia: 'REF-879410', id_metodo_pago: 6 },
  ],

  servicios: [
    { id_servicio: 1, nombre: 'Seguro de Viaje Plus', descripcion: 'Cobertura médica y protección de equipaje durante todo el trayecto', precio_base: 4.50, estado: 'activo' },
    { id_servicio: 2, nombre: 'WiFi Satelital Premium', descripcion: 'Acceso de alta velocidad a bordo para trabajo y streaming', precio_base: 3.00, estado: 'activo' },
    { id_servicio: 3, nombre: 'Embarque Prioritario', descripcion: 'Acceso preferencial a sala VIP y ubicación delantera de equipaje', precio_base: 5.00, estado: 'activo' },
  ],

  reserva_servicios: [
    { id_reserva_servicio: 1, fecha_reserva: offsetDateISO(0, 8, 45), estado: 'activo', id_servicio: 1, id_usuario: 1, id_pago: 501 },
    { id_reserva_servicio: 2, fecha_reserva: offsetDateISO(0, 10, 12), estado: 'activo', id_servicio: 2, id_usuario: 2, id_pago: 502 },
    { id_reserva_servicio: 3, fecha_reserva: offsetDateISO(-1, 16, 40), estado: 'activo', id_servicio: 3, id_usuario: 5, id_pago: 504 },
    { id_reserva_servicio: 4, fecha_reserva: offsetDateISO(-5, 14, 50), estado: 'activo', id_servicio: 1, id_usuario: 2, id_pago: 507 },
  ],

  reservas: [
    { id_reserva: 1001, fecha_creacion: offsetDateISO(0, 8, 42), estado: 'confirmada', precio_cobrado: 18.00, id_usuario: 1, id_pasajero: 1, id_viaje: 101, id_asiento: 1, id_pago: 501 },
    { id_reserva: 1002, fecha_creacion: offsetDateISO(0, 10, 10), estado: 'confirmada', precio_cobrado: 34.50, id_usuario: 2, id_pasajero: 2, id_viaje: 102, id_asiento: 6, id_pago: 502 },
    { id_reserva: 1003, fecha_creacion: offsetDateISO(0, 11, 2), estado: 'pendiente', precio_cobrado: 52.00, id_usuario: 4, id_pasajero: 3, id_viaje: 103, id_asiento: 10, id_pago: 503 },
    { id_reserva: 1004, fecha_creacion: offsetDateISO(-1, 16, 35), estado: 'confirmada', precio_cobrado: 26.00, id_usuario: 5, id_pasajero: 4, id_viaje: 104, id_asiento: 3, id_pago: 504 },
    { id_reserva: 1005, fecha_creacion: offsetDateISO(-2, 13, 10), estado: 'cancelada', precio_cobrado: 44.00, id_usuario: 6, id_pasajero: 5, id_viaje: 106, id_asiento: 4, id_pago: 505 },
    { id_reserva: 1006, fecha_creacion: offsetDateISO(-2, 7, 15), estado: 'abordada', precio_cobrado: 22.00, id_usuario: 3, id_pasajero: 6, id_viaje: 106, id_asiento: 2, id_pago: 506 },
    { id_reserva: 1007, fecha_creacion: offsetDateISO(-5, 14, 45), estado: 'abordada', precio_cobrado: 55.00, id_usuario: 2, id_pasajero: 7, id_viaje: 107, id_asiento: 11, id_pago: 507 },
    { id_reserva: 1008, fecha_creacion: offsetDateISO(-10, 11, 25), estado: 'abordada', precio_cobrado: 32.00, id_usuario: 1, id_pasajero: 1, id_viaje: 107, id_asiento: 12, id_pago: 508 },
    { id_reserva: 1009, fecha_creacion: offsetDateISO(-14, 18, 0), estado: 'abordada', precio_cobrado: 49.00, id_usuario: 4, id_pasajero: 3, id_viaje: 108, id_asiento: 7, id_pago: 509 },
    { id_reserva: 1010, fecha_creacion: offsetDateISO(-22, 15, 0), estado: 'abordada', precio_cobrado: 20.00, id_usuario: 3, id_pasajero: 6, id_viaje: 108, id_asiento: 9, id_pago: 510 },
  ],

  equipajes: [
    { id_equipaje: 201, peso_kg: 18.5, precio_cobrado: 1.50, id_reserva: 1001 },
    { id_equipaje: 202, peso_kg: 24.0, precio_cobrado: 5.00, id_reserva: 1002 },
    { id_equipaje: 203, peso_kg: 28.0, precio_cobrado: 6.00, id_reserva: 1003 },
    { id_equipaje: 204, peso_kg: 15.0, precio_cobrado: 0.00, id_reserva: 1004 },
    { id_equipaje: 205, peso_kg: 21.5, precio_cobrado: 4.50, id_reserva: 1007 },
    { id_equipaje: 206, peso_kg: 23.0, precio_cobrado: 5.00, id_reserva: 1009 },
  ],

  cancelaciones: [
    { id_cancelacion: 301, fecha_cancelacion: offsetDateISO(-2, 15, 40), fee_cobrado: 6.50, monto_reembolsado: 37.50, id_reserva: 1005 },
  ],
};
