-- ============================================================
-- Rutas Express - Esquema completo de base de datos
-- Base: Diagrama ER (texto proporcionado por el usuario)
--       + reglas de negocio / skill rutas-express
-- Motor: MySQL 8.0+ / MariaDB 10.4+ (InnoDB, utf8mb4)
-- ============================================================

DROP DATABASE IF EXISTS rutas_express_bdd;
CREATE DATABASE rutas_express_bdd
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE rutas_express_bdd;

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 1) ROLES
-- ER: id_rol (PK), rol
-- Skill: 3 roles estrictos
-- ------------------------------------------------------------
CREATE TABLE roles (
  id_rol TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  rol VARCHAR(30) NOT NULL,
  PRIMARY KEY (id_rol),
  UNIQUE KEY uq_roles_rol (rol)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 2) USUARIOS
-- ER: id_usuario, username, email, password_hash, 2FA_secret, 2FA_activo, FK id_rol
-- Skill agrega: telefono, direccion (necesarios para perfil/factura)
-- ------------------------------------------------------------
CREATE TABLE usuarios (
  id_usuario INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_rol TINYINT UNSIGNED NOT NULL,
  rol ENUM('cliente','admin') NOT NULL DEFAULT 'cliente',
  nombre_completo VARCHAR(200) DEFAULT NULL,
  username VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  `2FA_secret` VARCHAR(255) DEFAULT NULL,
  `2FA_activo` TINYINT(1) NOT NULL DEFAULT 0,
  telefono VARCHAR(30) DEFAULT NULL,
  ciudad VARCHAR(120) DEFAULT NULL,
  direccion VARCHAR(255) DEFAULT NULL,
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_usuario),
  UNIQUE KEY uq_usuarios_email (email),
  KEY idx_usuarios_rol (id_rol),
  CONSTRAINT fk_usuarios_rol FOREIGN KEY (id_rol) REFERENCES roles (id_rol)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS documentos_identidad (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id INT UNSIGNED DEFAULT NULL,
  codigo_orden VARCHAR(28) DEFAULT NULL,
  tipo_documento VARCHAR(40) NOT NULL,
  numero_documento VARCHAR(40) NOT NULL,
  archivo_ruta VARCHAR(255) NOT NULL,
  mime_type VARCHAR(80) NOT NULL,
  tamano_bytes INT UNSIGNED NOT NULL DEFAULT 0,
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_doc_usuario (usuario_id),
  KEY idx_doc_orden (codigo_orden)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS historial_rutas_usuario (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id INT UNSIGNED DEFAULT NULL,
  ruta_id INT UNSIGNED DEFAULT NULL,
  tipo_evento ENUM('vista','busqueda','reserva') NOT NULL DEFAULT 'vista',
  termino_busqueda VARCHAR(120) DEFAULT NULL,
  origen_ref VARCHAR(120) DEFAULT NULL,
  destino_ref VARCHAR(120) DEFAULT NULL,
  es_internacional TINYINT(1) DEFAULT NULL,
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_hist_user (usuario_id, creado_en),
  KEY idx_hist_ruta (ruta_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 3) TIPOS_DE_DOCUMENTOS (ER: TIPOS DE DOCUMENTOS)
-- ------------------------------------------------------------
CREATE TABLE tipos_documentos (
  id_tipo_documento TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tipo_documento VARCHAR(30) NOT NULL,
  PRIMARY KEY (id_tipo_documento),
  UNIQUE KEY uq_tipos_documentos_tipo (tipo_documento)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 4) PASAJERO
-- ER: id_pasajero, nombre, apellido, numero_documento, foto_documento,
--     FK id_tipo_documento, FK id_usuario (nullable, unique)
-- ------------------------------------------------------------
CREATE TABLE pasajero (
  id_pasajero INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_tipo_documento TINYINT UNSIGNED NOT NULL,
  id_usuario INT UNSIGNED DEFAULT NULL,
  nombre VARCHAR(100) NOT NULL,
  apellido VARCHAR(100) NOT NULL,
  numero_documento VARCHAR(60) NOT NULL,
  foto_documento VARCHAR(255) DEFAULT NULL,
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pasajero),
  UNIQUE KEY uq_pasajero_usuario (id_usuario),
  KEY idx_pasajero_tipo_documento (id_tipo_documento),
  KEY idx_pasajero_numero_documento (numero_documento),
  CONSTRAINT fk_pasajero_tipo_documento FOREIGN KEY (id_tipo_documento) REFERENCES tipos_documentos (id_tipo_documento)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pasajero_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 5) SERVICIO
-- ------------------------------------------------------------
CREATE TABLE servicio (
  id_servicio INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(120) NOT NULL,
  descripcion TEXT,
  precio_base DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  estado VARCHAR(30) NOT NULL DEFAULT 'activo',
  PRIMARY KEY (id_servicio),
  KEY idx_servicio_estado (estado)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 6) TIPOS_METODOS_PAGO
-- ------------------------------------------------------------
CREATE TABLE tipos_metodos_pago (
  id_tipo_metodo_pago TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(60) NOT NULL,
  estado VARCHAR(30) NOT NULL DEFAULT 'activo',
  PRIMARY KEY (id_tipo_metodo_pago),
  UNIQUE KEY uq_tipos_metodos_pago_nombre (nombre)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 7) METODOS_PAGO
-- ER: id_metodo_pago (diagrama decía id_tipo_metodo), datos_enmascarados, token_pago,
--     FK id_usuario, FK id_tipo_metodo_pago
-- Skill agrega: es_preferido
-- ------------------------------------------------------------
CREATE TABLE metodos_pago (
  id_metodo_pago INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario INT UNSIGNED NOT NULL,
  id_tipo_metodo_pago TINYINT UNSIGNED NOT NULL,
  datos_enmascarados VARCHAR(120) NOT NULL,
  token_pago VARCHAR(255) DEFAULT NULL,
  es_preferido TINYINT(1) NOT NULL DEFAULT 0,
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_metodo_pago),
  KEY idx_metodos_pago_usuario (id_usuario),
  KEY idx_metodos_pago_tipo (id_tipo_metodo_pago),
  CONSTRAINT fk_metodos_pago_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_metodos_pago_tipo FOREIGN KEY (id_tipo_metodo_pago) REFERENCES tipos_metodos_pago (id_tipo_metodo_pago)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 8) PAGOS
-- ER: id_pago, monto_total, fecha_pago, estado, referencia, FK id_metodo_pago
-- ------------------------------------------------------------
CREATE TABLE pagos (
  id_pago INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_metodo_pago INT UNSIGNED NOT NULL,
  monto_total DECIMAL(10,2) NOT NULL,
  fecha_pago DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  estado VARCHAR(30) NOT NULL DEFAULT 'pendiente',
  referencia VARCHAR(120) DEFAULT NULL,
  PRIMARY KEY (id_pago),
  KEY idx_pagos_metodo (id_metodo_pago),
  KEY idx_pagos_estado (estado),
  CONSTRAINT fk_pagos_metodo FOREIGN KEY (id_metodo_pago) REFERENCES metodos_pago (id_metodo_pago)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_pagos_monto_total CHECK (monto_total >= 0)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 9) RESERVA_SERVICIOS
-- ER: id_reserva_servicio, fecha_reserva, estado, FK id_servicio, id_usuario, id_pago(nullable)
-- ------------------------------------------------------------
CREATE TABLE reserva_servicios (
  id_reserva_servicio INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_servicio INT UNSIGNED NOT NULL,
  id_usuario INT UNSIGNED NOT NULL,
  id_pago INT UNSIGNED DEFAULT NULL,
  fecha_reserva DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  estado VARCHAR(30) NOT NULL DEFAULT 'pendiente',
  PRIMARY KEY (id_reserva_servicio),
  KEY idx_reserva_servicios_servicio (id_servicio),
  KEY idx_reserva_servicios_usuario (id_usuario),
  KEY idx_reserva_servicios_pago (id_pago),
  CONSTRAINT fk_reserva_servicios_servicio FOREIGN KEY (id_servicio) REFERENCES servicio (id_servicio)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_reserva_servicios_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_reserva_servicios_pago FOREIGN KEY (id_pago) REFERENCES pagos (id_pago)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 10) PROPIETARIOS_BUSES (ER: PROPETIARIOS_BUSES)
-- ------------------------------------------------------------
CREATE TABLE propietarios_buses (
  id_propietario_bus INT UNSIGNED NOT NULL AUTO_INCREMENT,
  propietario_bus VARCHAR(120) NOT NULL,
  PRIMARY KEY (id_propietario_bus)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 11) MODELOS_AUTOBUSES
-- ------------------------------------------------------------
CREATE TABLE modelos_autobuses (
  id_modelo_autobus INT UNSIGNED NOT NULL AUTO_INCREMENT,
  marca VARCHAR(80) NOT NULL,
  modelo VARCHAR(120) NOT NULL,
  capacidad SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (id_modelo_autobus),
  CONSTRAINT chk_modelos_capacidad CHECK (capacidad > 0)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 12) AUTOBUSES
-- ------------------------------------------------------------
CREATE TABLE autobuses (
  id_autobus INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_propietario_bus INT UNSIGNED NOT NULL,
  id_modelo_autobus INT UNSIGNED NOT NULL,
  placa VARCHAR(30) NOT NULL,
  PRIMARY KEY (id_autobus),
  UNIQUE KEY uq_autobuses_placa (placa),
  KEY idx_autobuses_propietario (id_propietario_bus),
  KEY idx_autobuses_modelo (id_modelo_autobus),
  CONSTRAINT fk_autobuses_propietario FOREIGN KEY (id_propietario_bus) REFERENCES propietarios_buses (id_propietario_bus)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_autobuses_modelo FOREIGN KEY (id_modelo_autobus) REFERENCES modelos_autobuses (id_modelo_autobus)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 13) RUTAS
-- ER: id_ruta, origen, destino, duracion_estimada, descripcion_ruta
-- Skill agrega: precio_base, es_internacional (necesarios para reglas de negocio)
-- ------------------------------------------------------------
CREATE TABLE rutas (
  id_ruta INT UNSIGNED NOT NULL AUTO_INCREMENT,
  origen VARCHAR(120) NOT NULL,
  destino VARCHAR(120) NOT NULL,
  duracion_estimada VARCHAR(60) DEFAULT NULL,
  descripcion_ruta TEXT,
  precio_base DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  es_internacional TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id_ruta),
  KEY idx_rutas_origen_destino (origen, destino),
  KEY idx_rutas_internacional (es_internacional)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 14) VIAJES
-- ER: id_viaje, fecha_hora_salida, FK id_ruta, FK id_autobus
-- Skill agrega: estado
-- ------------------------------------------------------------
CREATE TABLE viajes (
  id_viaje INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_ruta INT UNSIGNED NOT NULL,
  id_autobus INT UNSIGNED NOT NULL,
  fecha_hora_salida DATETIME NOT NULL,
  estado VARCHAR(30) NOT NULL DEFAULT 'programado',
  PRIMARY KEY (id_viaje),
  KEY idx_viajes_ruta (id_ruta),
  KEY idx_viajes_autobus (id_autobus),
  KEY idx_viajes_salida (fecha_hora_salida),
  CONSTRAINT fk_viajes_ruta FOREIGN KEY (id_ruta) REFERENCES rutas (id_ruta)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_viajes_autobus FOREIGN KEY (id_autobus) REFERENCES autobuses (id_autobus)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 15) CLASES_ASIENTOS
-- ER: id_clase_asiento (diagrama erróneo: id_propietario_bus), clase_asiento
-- Skill agrega: recargo_o_tarifa, beneficios
-- ------------------------------------------------------------
CREATE TABLE clases_asientos (
  id_clase_asiento TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  clase_asiento VARCHAR(40) NOT NULL,
  recargo_o_tarifa DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  beneficios TEXT,
  PRIMARY KEY (id_clase_asiento),
  UNIQUE KEY uq_clases_asientos_clase (clase_asiento)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 16) ASIENTOS
-- ER: id_asiento, numero, FK id_modelo_autobus, FK id_clase_asiento
-- ------------------------------------------------------------
CREATE TABLE asientos (
  id_asiento INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_modelo_autobus INT UNSIGNED NOT NULL,
  id_clase_asiento TINYINT UNSIGNED NOT NULL,
  numero VARCHAR(10) NOT NULL,
  PRIMARY KEY (id_asiento),
  UNIQUE KEY uq_asientos_modelo_numero (id_modelo_autobus, numero),
  KEY idx_asientos_clase (id_clase_asiento),
  CONSTRAINT fk_asientos_modelo FOREIGN KEY (id_modelo_autobus) REFERENCES modelos_autobuses (id_modelo_autobus)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_asientos_clase FOREIGN KEY (id_clase_asiento) REFERENCES clases_asientos (id_clase_asiento)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 17) RESERVAS
-- ER: id_reserva, fecha_creacion, estado, precio_cobrado, FKs usuario,pasajero,viaje,asiento,pago(nullable)
-- Skill: estados pendientes/confirmada/cancelada/expirada, reglas 20d/24h
-- ------------------------------------------------------------
CREATE TABLE reservas (
  id_reserva INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario INT UNSIGNED NOT NULL,
  id_pasajero INT UNSIGNED NOT NULL,
  id_viaje INT UNSIGNED NOT NULL,
  id_asiento INT UNSIGNED NOT NULL,
  id_pago INT UNSIGNED DEFAULT NULL,
  fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  estado ENUM('pendiente_pago','confirmada','cancelada','expirada') NOT NULL DEFAULT 'pendiente_pago',
  precio_cobrado DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  asiento_activo TINYINT UNSIGNED GENERATED ALWAYS AS (
    CASE WHEN estado IN ('pendiente_pago','confirmada') THEN 1 ELSE NULL END
  ) STORED,
  PRIMARY KEY (id_reserva),
  KEY idx_reservas_usuario (id_usuario),
  KEY idx_reservas_pasajero (id_pasajero),
  KEY idx_reservas_viaje (id_viaje),
  KEY idx_reservas_asiento (id_asiento),
  KEY idx_reservas_pago (id_pago),
  KEY idx_reservas_estado (estado),
  -- Anti doble venta: solo un asiento activo por viaje
  UNIQUE KEY uq_reservas_viaje_asiento_activo (id_viaje, id_asiento, asiento_activo),
  CONSTRAINT fk_reservas_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_reservas_pasajero FOREIGN KEY (id_pasajero) REFERENCES pasajero (id_pasajero)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_reservas_viaje FOREIGN KEY (id_viaje) REFERENCES viajes (id_viaje)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_reservas_asiento FOREIGN KEY (id_asiento) REFERENCES asientos (id_asiento)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_reservas_pago FOREIGN KEY (id_pago) REFERENCES pagos (id_pago)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT chk_reservas_precio CHECK (precio_cobrado >= 0)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 18) CANCELACIONES (ER: CACELACIÓNES, PK errónea id_equipaje)
-- ER: id_cancelacion, fecha_cancelacion, fee_cobrado, monto_reembolsado, FK id_reserva
-- Skill: fee 10%, reembolso 90%, cancelación hasta 4h antes
-- ------------------------------------------------------------
CREATE TABLE cancelaciones (
  id_cancelacion INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_reserva INT UNSIGNED NOT NULL,
  fecha_cancelacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fee_cobrado DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  monto_reembolsado DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (id_cancelacion),
  KEY idx_cancelaciones_reserva (id_reserva),
  CONSTRAINT fk_cancelaciones_reserva FOREIGN KEY (id_reserva) REFERENCES reservas (id_reserva)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_cancelaciones_fee CHECK (fee_cobrado >= 0),
  CONSTRAINT chk_cancelaciones_reembolso CHECK (monto_reembolsado >= 0)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 19) EQUIPAJES
-- ER: id_equipaje, peso_kg, precio_cobrado, FK id_reserva
-- ------------------------------------------------------------
CREATE TABLE equipajes (
  id_equipaje INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_reserva INT UNSIGNED NOT NULL,
  peso_kg DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  precio_cobrado DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (id_equipaje),
  KEY idx_equipajes_reserva (id_reserva),
  CONSTRAINT fk_equipajes_reserva FOREIGN KEY (id_reserva) REFERENCES reservas (id_reserva)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT chk_equipajes_peso CHECK (peso_kg >= 0),
  CONSTRAINT chk_equipajes_precio CHECK (precio_cobrado >= 0)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Extra recomendada por skill: historial/cierre de dispositivos
-- ------------------------------------------------------------
CREATE TABLE sesiones_dispositivos (
  id_sesion BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario INT UNSIGNED NOT NULL,
  user_agent VARCHAR(255) DEFAULT NULL,
  ip VARCHAR(45) DEFAULT NULL,
  ultimo_acceso DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  revocada TINYINT(1) NOT NULL DEFAULT 0,
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_sesion),
  KEY idx_sesiones_usuario (id_usuario),
  KEY idx_sesiones_revocada (revocada),
  CONSTRAINT fk_sesiones_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- TRIGGERS - Reglas de negocio (skill)
-- ============================================================
DELIMITER $$

-- Ventana de reserva: máximo 20 días antes de la salida
CREATE TRIGGER trg_reservas_before_insert_ventana
BEFORE INSERT ON reservas
FOR EACH ROW
BEGIN
  DECLARE v_salida DATETIME;
  SELECT fecha_hora_salida INTO v_salida FROM viajes WHERE id_viaje = NEW.id_viaje;
  IF v_salida IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El viaje seleccionado no existe.';
  END IF;
  IF v_salida > DATE_ADD(NOW(), INTERVAL 20 DAY) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las reservas solo se habilitan desde 20 días antes de la salida.';
  END IF;
  IF v_salida <= NOW() THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se puede reservar un viaje que ya salió.';
  END IF;
END$$

-- Expiración al consultar/insertar: pendiente_pago con <=24h se marca expirada
CREATE TRIGGER trg_reservas_before_update_expira
BEFORE UPDATE ON reservas
FOR EACH ROW
BEGIN
  DECLARE v_salida DATETIME;
  IF OLD.estado = 'pendiente_pago' AND NEW.estado = 'pendiente_pago' THEN
    SELECT fecha_hora_salida INTO v_salida FROM viajes WHERE id_viaje = NEW.id_viaje;
    IF v_salida IS NOT NULL AND TIMESTAMPDIFF(HOUR, NOW(), v_salida) <= 24 THEN
      SET NEW.estado = 'expirada';
    END IF;
  END IF;
END$$

-- Cancelación: solo >4h antes, fee 10%, reembolso 90%
CREATE TRIGGER trg_cancelaciones_before_insert
BEFORE INSERT ON cancelaciones
FOR EACH ROW
BEGIN
  DECLARE v_salida DATETIME;
  DECLARE v_precio DECIMAL(10,2);
  DECLARE v_estado VARCHAR(30);

  SELECT v.fecha_hora_salida, r.precio_cobrado, r.estado
    INTO v_salida, v_precio, v_estado
  FROM reservas r
  JOIN viajes v ON v.id_viaje = r.id_viaje
  WHERE r.id_reserva = NEW.id_reserva;

  IF v_salida IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Reserva no encontrada para cancelación.';
  END IF;
  IF v_estado IN ('cancelada','expirada') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La reserva no puede cancelarse en su estado actual.';
  END IF;
  IF TIMESTAMPDIFF(HOUR, NOW(), v_salida) < 4 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se permite cancelar con menos de 4 horas antes de la salida.';
  END IF;

  SET NEW.fee_cobrado = ROUND(v_precio * 0.10, 2);
  SET NEW.monto_reembolsado = ROUND(v_precio - NEW.fee_cobrado, 2);
END$$

CREATE TRIGGER trg_cancelaciones_after_insert
AFTER INSERT ON cancelaciones
FOR EACH ROW
BEGIN
  UPDATE reservas SET estado = 'cancelada' WHERE id_reserva = NEW.id_reserva;
END$$

-- Validar que el método de pago pertenezca al usuario que paga reserva_servicios
CREATE TRIGGER trg_reserva_servicios_pago_usuario
BEFORE INSERT ON reserva_servicios
FOR EACH ROW
BEGIN
  DECLARE v_owner INT UNSIGNED;
  IF NEW.id_pago IS NOT NULL THEN
    SELECT mp.id_usuario INTO v_owner
    FROM pagos p JOIN metodos_pago mp ON mp.id_metodo_pago = p.id_metodo_pago
    WHERE p.id_pago = NEW.id_pago;
    IF v_owner IS NULL OR v_owner <> NEW.id_usuario THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El pago no pertenece al usuario de la reserva de servicio.';
    END IF;
  END IF;
END$$

DELIMITER ;

-- ============================================================
-- PROCEDIMIENTO / EVENTO útil: expiración automática 24h
-- (requiere EVENT scheduler habilitado en el servidor)
-- ============================================================
DROP PROCEDURE IF EXISTS sp_expirar_reservas_pendientes;
DELIMITER $$
CREATE PROCEDURE sp_expirar_reservas_pendientes()
BEGIN
  UPDATE reservas r
  JOIN viajes v ON v.id_viaje = r.id_viaje
  SET r.estado = 'expirada'
  WHERE r.estado = 'pendiente_pago'
    AND TIMESTAMPDIFF(HOUR, NOW(), v.fecha_hora_salida) <= 24;
END$$
DELIMITER ;

-- Evento opcional (activar si el servidor lo permite)
-- SET GLOBAL event_scheduler = ON;
-- DROP EVENT IF EXISTS ev_expirar_reservas_24h;
-- CREATE EVENT ev_expirar_reservas_24h
-- ON SCHEDULE EVERY 10 MINUTE
-- DO CALL sp_expirar_reservas_pendientes();

-- ============================================================
-- SEEDS MÍNIMOS (skill)
-- ============================================================
INSERT INTO roles (id_rol, rol) VALUES
  (1, 'cliente'),
  (2, 'vendedor'),
  (3, 'jefe');

INSERT INTO tipos_documentos (id_tipo_documento, tipo_documento) VALUES
  (1, 'cedula'),
  (2, 'dni'),
  (3, 'pasaporte');

INSERT INTO tipos_metodos_pago (id_tipo_metodo_pago, nombre, estado) VALUES
  (1, 'PayPal', 'activo'),
  (2, 'Tarjeta de crédito/débito', 'activo');

INSERT INTO clases_asientos (id_clase_asiento, clase_asiento, recargo_o_tarifa, beneficios) VALUES
  (1, 'General', 0.00, 'Asiento estándar climatizado.'),
  (2, 'VIP', 15.00, 'Mayor reclinación, espacio extra para piernas, cabina delantera silenciosa, puertos de carga individuales y Wi-Fi prioritario.');

INSERT INTO propietarios_buses (id_propietario_bus, propietario_bus) VALUES
  (1, 'Rutas Express (Propio)');

INSERT INTO modelos_autobuses (id_modelo_autobus, marca, modelo, capacidad) VALUES
  (1, 'Marcopolo', 'G8 Paradiso 1800 DD', 48);

-- Asientos ejemplo para G8 (48 asientos: 12 VIP, 36 General) - ajustar por layout final
INSERT INTO asientos (id_modelo_autobus, id_clase_asiento, numero)
SELECT 1, 2, CONCAT(LPAD(n,2,'0'), 'A') FROM (
  SELECT 1 n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6
) vip_a;
INSERT INTO asientos (id_modelo_autobus, id_clase_asiento, numero)
SELECT 1, 2, CONCAT(LPAD(n,2,'0'), 'B') FROM (
  SELECT 1 n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6
) vip_b;
INSERT INTO asientos (id_modelo_autobus, id_clase_asiento, numero)
SELECT 1, 1, CONCAT(LPAD(n,2,'0'), 'A') FROM (
  SELECT 7 n UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12
  UNION ALL SELECT 13 UNION ALL SELECT 14 UNION ALL SELECT 15
) gen_a;
INSERT INTO asientos (id_modelo_autobus, id_clase_asiento, numero)
SELECT 1, 1, CONCAT(LPAD(n,2,'0'), 'B') FROM (
  SELECT 7 n UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12
  UNION ALL SELECT 13 UNION ALL SELECT 14 UNION ALL SELECT 15
) gen_b;
INSERT INTO asientos (id_modelo_autobus, id_clase_asiento, numero)
SELECT 1, 1, CONCAT(LPAD(n,2,'0'), 'C') FROM (
  SELECT 7 n UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12
  UNION ALL SELECT 13 UNION ALL SELECT 14 UNION ALL SELECT 15
) gen_c;
INSERT INTO asientos (id_modelo_autobus, id_clase_asiento, numero)
SELECT 1, 1, CONCAT(LPAD(n,2,'0'), 'D') FROM (
  SELECT 7 n UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12
  UNION ALL SELECT 13 UNION ALL SELECT 14 UNION ALL SELECT 15
) gen_d;

INSERT INTO servicio (id_servicio, nombre, descripcion, precio_base, estado) VALUES
  (1, 'Chiva Rumbera', 'Servicio especial grupal configurable para eventos y recorridos.', 0.00, 'activo');

-- Configuración base (clave-valor simple para reglas configurables)
CREATE TABLE IF NOT EXISTS configuracion (
  clave VARCHAR(80) NOT NULL,
  valor VARCHAR(255) NOT NULL,
  descripcion VARCHAR(255) DEFAULT NULL,
  actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (clave)
) ENGINE=InnoDB;

INSERT INTO configuracion (clave, valor, descripcion) VALUES
  ('equipaje_precio_kg', '1.50', 'Precio por kg de equipaje'),
  ('reserva_ventana_dias', '20', 'Máximo de días antes para reservar'),
  ('reserva_pago_horas', '24', 'Horas antes de salida para pagar o expirar'),
  ('cancelacion_horas', '4', 'Horas mínimas antes de salida para cancelar'),
  ('cancelacion_fee_porcentaje', '10', 'Fee de cancelación en porcentaje');
