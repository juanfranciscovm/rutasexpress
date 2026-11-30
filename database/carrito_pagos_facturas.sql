-- ============================================================================
-- Rutas Express - Migración para Carrito, Pagos (Tarjeta/PayPal) y Facturas
-- Compatible con MySQL 8.0+
-- ============================================================================

CREATE TABLE IF NOT EXISTS pagos_ordenes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo_orden VARCHAR(28) NOT NULL,
  usuario_id INT UNSIGNED DEFAULT NULL,
  metodo ENUM('tarjeta', 'paypal') NOT NULL,
  referencia VARCHAR(120) NOT NULL,
  ultimos_4 CHAR(4) DEFAULT NULL,
  marca_tarjeta VARCHAR(24) DEFAULT NULL,
  monto_total DECIMAL(10,2) NOT NULL,
  moneda VARCHAR(6) NOT NULL DEFAULT 'USD',
  estado ENUM('completado', 'fallido', 'pendiente') NOT NULL DEFAULT 'completado',
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_pago_orden (codigo_orden),
  KEY idx_pago_usuario (usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS facturas_fiscales (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  numero_factura VARCHAR(24) NOT NULL,
  numero_control VARCHAR(24) NOT NULL,
  codigo_orden VARCHAR(28) NOT NULL,
  pago_id INT UNSIGNED NOT NULL,
  usuario_id INT UNSIGNED DEFAULT NULL,
  nombre_cliente VARCHAR(150) NOT NULL,
  cedula_rif VARCHAR(40) NOT NULL,
  correo_cliente VARCHAR(190) NOT NULL,
  telefono_cliente VARCHAR(40) DEFAULT NULL,
  subtotal DECIMAL(10,2) NOT NULL,
  exento DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  iva DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  total DECIMAL(10,2) NOT NULL,
  fecha_emision TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_numero_factura (numero_factura),
  UNIQUE KEY uq_numero_control (numero_control),
  UNIQUE KEY uq_factura_orden (codigo_orden),
  KEY idx_factura_usuario (usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
