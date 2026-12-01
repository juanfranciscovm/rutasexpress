-- ============================================================================
-- Rutas Express - Migración Fase Final de Producción (100% MySQL)
-- Roles, Rutas con fotos/horarios/precios VIP, Documentos de Identidad,
-- Perfil de usuario (nombre_completo, ciudad)
-- ============================================================================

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Columnas de perfil en usuarios (idempotente)
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='usuarios' AND COLUMN_NAME='nombre_completo');
SET @sql = IF(@col_exists=0, 'ALTER TABLE usuarios ADD COLUMN nombre_completo VARCHAR(200) DEFAULT NULL AFTER rol', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='usuarios' AND COLUMN_NAME='ciudad');
SET @sql = IF(@col_exists=0, 'ALTER TABLE usuarios ADD COLUMN ciudad VARCHAR(120) DEFAULT NULL AFTER telefono', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Unidades iniciales de flota (idempotente)
INSERT INTO autobuses (placa, id_propietario_bus, id_modelo_autobus)
SELECT 'RE-101', 1, 1 WHERE NOT EXISTS (SELECT 1 FROM autobuses WHERE placa = 'RE-101');
INSERT INTO autobuses (placa, id_propietario_bus, id_modelo_autobus)
SELECT 'RE-102', 1, 1 WHERE NOT EXISTS (SELECT 1 FROM autobuses WHERE placa = 'RE-102');
INSERT INTO autobuses (placa, id_propietario_bus, id_modelo_autobus)
SELECT 'RE-103', 1, 1 WHERE NOT EXISTS (SELECT 1 FROM autobuses WHERE placa = 'RE-103');
