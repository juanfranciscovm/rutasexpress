-- ============================================================================
-- Rutas Express - Esquema de Órdenes y Reservas Multi-Asiento (3D)
-- Soporta Piso 1 (General: 1-20) y Piso 2 (VIP: 21-40) en una misma orden
-- ============================================================================

CREATE TABLE IF NOT EXISTS ordenes_reserva (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo_orden VARCHAR(28) NOT NULL,
  ruta_id INT UNSIGNED NOT NULL,
  usuario_id INT UNSIGNED DEFAULT NULL,
  cantidad_asientos TINYINT UNSIGNED NOT NULL,
  equipaje_maleta TINYINT UNSIGNED NOT NULL DEFAULT 1,
  equipaje_mano TINYINT UNSIGNED NOT NULL DEFAULT 1,
  peso_kg DECIMAL(5,2) NOT NULL DEFAULT 20.00,
  precio_total DECIMAL(10,2) NOT NULL,
  estado ENUM('confirmada', 'cancelada') NOT NULL DEFAULT 'confirmada',
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_codigo_orden (codigo_orden),
  KEY idx_orden_usuario (usuario_id, ruta_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reservas_asientos (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo_orden VARCHAR(28) NOT NULL DEFAULT 'REX-SEED',
  ruta_id INT UNSIGNED NOT NULL,
  usuario_id INT UNSIGNED DEFAULT NULL,
  piso TINYINT UNSIGNED NOT NULL,
  clase ENUM('General', 'VIP') NOT NULL,
  numero_asiento TINYINT UNSIGNED NOT NULL,
  equipaje_maleta TINYINT UNSIGNED NOT NULL DEFAULT 1,
  equipaje_mano TINYINT UNSIGNED NOT NULL DEFAULT 1,
  peso_kg DECIMAL(5,2) NOT NULL DEFAULT 20.00,
  precio_total DECIMAL(10,2) NOT NULL,
  codigo_reserva VARCHAR(24) NOT NULL,
  estado ENUM('confirmada', 'cancelada') NOT NULL DEFAULT 'confirmada',
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ruta_asiento (ruta_id, numero_asiento),
  KEY idx_ruta_piso (ruta_id, piso, estado),
  KEY idx_codigo_orden (codigo_orden),
  KEY idx_usuario (usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO reservas_asientos
  (codigo_orden, ruta_id, usuario_id, piso, clase, numero_asiento, equipaje_maleta, equipaje_mano, peso_kg, precio_total, codigo_reserva, estado)
VALUES
  ('ORD-SEED01', 1, NULL, 1, 'General', 4,  1, 1, 20.00, 25.00, 'REX-1004', 'confirmada'),
  ('ORD-SEED01', 1, NULL, 1, 'General', 9,  1, 0, 15.00, 25.00, 'REX-1009', 'confirmada'),
  ('ORD-SEED02', 1, NULL, 2, 'VIP',     23, 1, 1, 20.00, 40.00, 'REX-1023', 'confirmada'),
  ('ORD-SEED02', 1, NULL, 2, 'VIP',     31, 2, 1, 35.00, 62.50, 'REX-1031', 'confirmada'),
  ('ORD-SEED03', 2, NULL, 1, 'General', 3,  1, 1, 20.00, 45.00, 'REX-2003', 'confirmada'),
  ('ORD-SEED03', 2, NULL, 1, 'General', 7,  1, 1, 20.00, 45.00, 'REX-2007', 'confirmada'),
  ('ORD-SEED03', 2, NULL, 1, 'General', 15, 1, 0, 15.00, 45.00, 'REX-2015', 'confirmada'),
  ('ORD-SEED04', 2, NULL, 2, 'VIP',     22, 1, 1, 20.00, 60.00, 'REX-2022', 'confirmada'),
  ('ORD-SEED04', 2, NULL, 2, 'VIP',     28, 1, 1, 20.00, 60.00, 'REX-2028', 'confirmada'),
  ('ORD-SEED04', 2, NULL, 2, 'VIP',     35, 2, 1, 35.00, 82.50, 'REX-2035', 'confirmada');
