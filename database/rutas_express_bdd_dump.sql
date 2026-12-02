-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Servidor: db
-- Tiempo de generación: 02-12-2026 a las 00:05:15
-- Versión del servidor: 8.0.46
-- Versión de PHP: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `rutas_express_bdd`
--

DELIMITER $$
--
-- Procedimientos
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_expirar_reservas_pendientes` ()   BEGIN
  UPDATE reservas r
  JOIN viajes v ON v.id_viaje = r.id_viaje
  SET r.estado = 'expirada'
  WHERE r.estado = 'pendiente_pago'
    AND TIMESTAMPDIFF(HOUR, NOW(), v.fecha_hora_salida) <= 24;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `asientos`
--

CREATE TABLE `asientos` (
  `id_asiento` int UNSIGNED NOT NULL,
  `id_modelo_autobus` int UNSIGNED NOT NULL,
  `id_clase_asiento` tinyint UNSIGNED NOT NULL,
  `numero` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `asientos`
--

INSERT INTO `asientos` (`id_asiento`, `id_modelo_autobus`, `id_clase_asiento`, `numero`) VALUES
(1, 1, 2, '01A'),
(2, 1, 2, '02A'),
(3, 1, 2, '03A'),
(4, 1, 2, '04A'),
(5, 1, 2, '05A'),
(6, 1, 2, '06A'),
(8, 1, 2, '01B'),
(9, 1, 2, '02B'),
(10, 1, 2, '03B'),
(11, 1, 2, '04B'),
(12, 1, 2, '05B'),
(13, 1, 2, '06B'),
(15, 1, 1, '07A'),
(16, 1, 1, '08A'),
(17, 1, 1, '09A'),
(18, 1, 1, '10A'),
(19, 1, 1, '11A'),
(20, 1, 1, '12A'),
(21, 1, 1, '13A'),
(22, 1, 1, '14A'),
(23, 1, 1, '15A'),
(30, 1, 1, '07B'),
(31, 1, 1, '08B'),
(32, 1, 1, '09B'),
(33, 1, 1, '10B'),
(34, 1, 1, '11B'),
(35, 1, 1, '12B'),
(36, 1, 1, '13B'),
(37, 1, 1, '14B'),
(38, 1, 1, '15B'),
(45, 1, 1, '07C'),
(46, 1, 1, '08C'),
(47, 1, 1, '09C'),
(48, 1, 1, '10C'),
(49, 1, 1, '11C'),
(50, 1, 1, '12C'),
(51, 1, 1, '13C'),
(52, 1, 1, '14C'),
(53, 1, 1, '15C'),
(60, 1, 1, '07D'),
(61, 1, 1, '08D'),
(62, 1, 1, '09D'),
(63, 1, 1, '10D'),
(64, 1, 1, '11D'),
(65, 1, 1, '12D'),
(66, 1, 1, '13D'),
(67, 1, 1, '14D'),
(68, 1, 1, '15D');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `autobuses`
--

CREATE TABLE `autobuses` (
  `id_autobus` int UNSIGNED NOT NULL,
  `id_propietario_bus` int UNSIGNED NOT NULL,
  `id_modelo_autobus` int UNSIGNED NOT NULL,
  `placa` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `autobuses`
--

INSERT INTO `autobuses` (`id_autobus`, `id_propietario_bus`, `id_modelo_autobus`, `placa`) VALUES
(1, 1, 1, 'RE-101'),
(2, 1, 1, 'RE-102'),
(3, 1, 1, 'RE-103');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cancelaciones`
--

CREATE TABLE `cancelaciones` (
  `id_cancelacion` int UNSIGNED NOT NULL,
  `id_reserva` int UNSIGNED NOT NULL,
  `fecha_cancelacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fee_cobrado` decimal(10,2) NOT NULL DEFAULT '0.00',
  `monto_reembolsado` decimal(10,2) NOT NULL DEFAULT '0.00'
) ;

--
-- Disparadores `cancelaciones`
--
DELIMITER $$
CREATE TRIGGER `trg_cancelaciones_after_insert` AFTER INSERT ON `cancelaciones` FOR EACH ROW BEGIN
  UPDATE reservas SET estado = 'cancelada' WHERE id_reserva = NEW.id_reserva;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_cancelaciones_before_insert` BEFORE INSERT ON `cancelaciones` FOR EACH ROW BEGIN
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
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `clases_asientos`
--

CREATE TABLE `clases_asientos` (
  `id_clase_asiento` tinyint UNSIGNED NOT NULL,
  `clase_asiento` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `recargo_o_tarifa` decimal(10,2) NOT NULL DEFAULT '0.00',
  `beneficios` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `clases_asientos`
--

INSERT INTO `clases_asientos` (`id_clase_asiento`, `clase_asiento`, `recargo_o_tarifa`, `beneficios`) VALUES
(1, 'General', 0.00, 'Asiento estándar climatizado.'),
(2, 'VIP', 15.00, 'Mayor reclinación, espacio extra para piernas, cabina delantera silenciosa, puertos de carga individuales y Wi-Fi prioritario.');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `configuracion`
--

CREATE TABLE `configuracion` (
  `clave` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `valor` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `actualizado_en` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `configuracion`
--

INSERT INTO `configuracion` (`clave`, `valor`, `descripcion`, `actualizado_en`) VALUES
('cancelacion_fee_porcentaje', '10', 'Fee de cancelación en porcentaje', '2026-11-29 03:06:14'),
('cancelacion_horas', '4', 'Horas mínimas antes de salida para cancelar', '2026-11-29 03:06:14'),
('equipaje_precio_kg', '1.50', 'Precio por kg de equipaje', '2026-11-29 03:06:14'),
('reserva_pago_horas', '24', 'Horas antes de salida para pagar o expirar', '2026-11-29 03:06:14'),
('reserva_ventana_dias', '20', 'Máximo de días antes para reservar', '2026-11-29 03:06:14');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `documentos_identidad`
--

CREATE TABLE `documentos_identidad` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario_id` int UNSIGNED DEFAULT NULL,
  `codigo_orden` varchar(28) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tipo_documento` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `numero_documento` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `archivo_ruta` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tamano_bytes` int UNSIGNED NOT NULL DEFAULT '0',
  `creado_en` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `documentos_identidad`
--

INSERT INTO `documentos_identidad` (`id`, `usuario_id`, `codigo_orden`, `tipo_documento`, `numero_documento`, `archivo_ruta`, `mime_type`, `tamano_bytes`, `creado_en`) VALUES
(4, 3, NULL, 'Cédula / DNI', 'V1232564', 'uploads/documentos/doc_3_20261201_002545_ef8c9a38.jpg', 'image/jpeg', 117693, '2026-12-01 00:25:45');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `equipajes`
--

CREATE TABLE `equipajes` (
  `id_equipaje` int UNSIGNED NOT NULL,
  `id_reserva` int UNSIGNED NOT NULL,
  `peso_kg` decimal(6,2) NOT NULL DEFAULT '0.00',
  `precio_cobrado` decimal(10,2) NOT NULL DEFAULT '0.00'
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `facturas_fiscales`
--

CREATE TABLE `facturas_fiscales` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `numero_factura` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `numero_control` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `codigo_orden` varchar(28) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pago_id` int UNSIGNED NOT NULL,
  `usuario_id` int UNSIGNED DEFAULT NULL,
  `nombre_cliente` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cedula_rif` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `correo_cliente` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefono_cliente` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `exento` decimal(10,2) NOT NULL DEFAULT '0.00',
  `iva` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total` decimal(10,2) NOT NULL,
  `fecha_emision` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `facturas_fiscales`
--

INSERT INTO `facturas_fiscales` (`id`, `numero_factura`, `numero_control`, `codigo_orden`, `pago_id`, `usuario_id`, `nombre_cliente`, `cedula_rif`, `correo_cliente`, `telefono_cliente`, `subtotal`, `exento`, `iva`, `total`, `fecha_emision`) VALUES
(2, 'FAC-000001', '00-000001', 'ORD-932E0E', 2, 3, 'snoopy', 'V123456', 'snoopy@gmail.com', '+584123456789', 25.00, 25.00, 0.00, 25.00, '2026-11-30 21:34:18');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `historial_rutas_usuario`
--

CREATE TABLE `historial_rutas_usuario` (
  `id` int UNSIGNED NOT NULL,
  `usuario_id` int UNSIGNED DEFAULT NULL,
  `ruta_id` int UNSIGNED DEFAULT NULL,
  `tipo_evento` enum('vista','busqueda','reserva') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'vista',
  `termino_busqueda` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `origen_ref` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `destino_ref` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `es_internacional` tinyint(1) DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `metodos_pago`
--

CREATE TABLE `metodos_pago` (
  `id_metodo_pago` int UNSIGNED NOT NULL,
  `id_usuario` int UNSIGNED NOT NULL,
  `id_tipo_metodo_pago` tinyint UNSIGNED NOT NULL,
  `datos_enmascarados` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token_pago` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `es_preferido` tinyint(1) NOT NULL DEFAULT '0',
  `creado_en` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `modelos_autobuses`
--

CREATE TABLE `modelos_autobuses` (
  `id_modelo_autobus` int UNSIGNED NOT NULL,
  `marca` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `modelo` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `capacidad` smallint UNSIGNED NOT NULL
) ;

--
-- Volcado de datos para la tabla `modelos_autobuses`
--

INSERT INTO `modelos_autobuses` (`id_modelo_autobus`, `marca`, `modelo`, `capacidad`) VALUES
(1, 'Marcopolo', 'G8 Paradiso 1800 DD', 48);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ordenes_reserva`
--

CREATE TABLE `ordenes_reserva` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo_orden` varchar(28) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ruta_id` int UNSIGNED NOT NULL,
  `usuario_id` int UNSIGNED DEFAULT NULL,
  `cantidad_asientos` tinyint UNSIGNED NOT NULL,
  `equipaje_maleta` tinyint UNSIGNED NOT NULL DEFAULT '1',
  `equipaje_mano` tinyint UNSIGNED NOT NULL DEFAULT '1',
  `peso_kg` decimal(5,2) NOT NULL DEFAULT '20.00',
  `precio_total` decimal(10,2) NOT NULL,
  `estado` enum('confirmada','cancelada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'confirmada',
  `estado_pago` enum('por_pagar','pagada','cancelada','expirada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'por_pagar',
  `fecha_limite_pago` datetime DEFAULT NULL,
  `fecha_viaje` date DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ordenes_reserva`
--

INSERT INTO `ordenes_reserva` (`id`, `codigo_orden`, `ruta_id`, `usuario_id`, `cantidad_asientos`, `equipaje_maleta`, `equipaje_mano`, `peso_kg`, `precio_total`, `estado`, `estado_pago`, `fecha_limite_pago`, `fecha_viaje`, `creado_en`) VALUES
(1, 'ORD-9CB55C', 1, 3, 5, 1, 1, 20.00, 200.00, 'cancelada', 'cancelada', NULL, NULL, '2026-11-30 03:28:53'),
(2, 'ORD-AD0CD3', 1, NULL, 2, 1, 1, 20.00, 65.00, 'confirmada', 'por_pagar', NULL, NULL, '2026-11-30 20:26:06'),
(3, 'ORD-7F5BFE', 2, NULL, 1, 1, 1, 20.00, 45.00, 'confirmada', 'por_pagar', NULL, NULL, '2026-11-30 20:32:44'),
(4, 'ORD-40E19A', 1, NULL, 1, 1, 1, 20.00, 25.00, 'confirmada', 'por_pagar', NULL, NULL, '2026-11-30 20:52:18'),
(5, 'ORD-88386D', 1, 3, 2, 1, 1, 20.00, 65.00, 'cancelada', 'cancelada', NULL, NULL, '2026-11-30 20:54:28'),
(6, 'ORD-883377', 1, 3, 1, 1, 1, 20.00, 25.00, 'cancelada', 'cancelada', NULL, NULL, '2026-11-30 20:55:04'),
(7, 'ORD-25F6C3', 2, 3, 2, 1, 1, 20.00, 105.00, 'cancelada', 'cancelada', NULL, NULL, '2026-11-30 20:55:35'),
(8, 'ORD-10C914', 2, 3, 1, 1, 1, 20.00, 45.00, 'cancelada', 'cancelada', NULL, NULL, '2026-11-30 20:59:10'),
(11, 'ORD-932E0E', 1, 3, 1, 1, 1, 20.00, 25.00, 'confirmada', 'pagada', '2026-12-01 21:33:28', '2026-12-03', '2026-11-30 21:33:28'),
(12, 'ORD-75F643', 1, 3, 1, 1, 1, 20.00, 25.00, 'cancelada', 'cancelada', '2026-12-01 21:35:20', '2026-12-03', '2026-11-30 21:35:20');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pagos`
--

CREATE TABLE `pagos` (
  `id_pago` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_metodo_pago` int UNSIGNED NOT NULL,
  `monto_total` decimal(10,2) NOT NULL,
  `fecha_pago` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `estado` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendiente',
  `referencia` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pagos_ordenes`
--

CREATE TABLE `pagos_ordenes` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo_orden` varchar(28) COLLATE utf8mb4_unicode_ci NOT NULL,
  `usuario_id` int UNSIGNED DEFAULT NULL,
  `metodo` enum('tarjeta','paypal') COLLATE utf8mb4_unicode_ci NOT NULL,
  `referencia` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ultimos_4` char(4) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `marca_tarjeta` varchar(24) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `monto_total` decimal(10,2) NOT NULL,
  `moneda` varchar(6) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'USD',
  `estado` enum('completado','fallido','pendiente') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'completado',
  `creado_en` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `pagos_ordenes`
--

INSERT INTO `pagos_ordenes` (`id`, `codigo_orden`, `usuario_id`, `metodo`, `referencia`, `ultimos_4`, `marca_tarjeta`, `monto_total`, `moneda`, `estado`, `creado_en`) VALUES
(2, 'ORD-932E0E', 3, 'paypal', 'PP-TX-B3ABBF7CBD', NULL, NULL, 25.00, 'USD', 'completado', '2026-11-30 21:34:18');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pasajero`
--

CREATE TABLE `pasajero` (
  `id_pasajero` int UNSIGNED NOT NULL,
  `id_tipo_documento` tinyint UNSIGNED NOT NULL,
  `id_usuario` int UNSIGNED DEFAULT NULL,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `numero_documento` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `foto_documento` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `propietarios_buses`
--

CREATE TABLE `propietarios_buses` (
  `id_propietario_bus` int UNSIGNED NOT NULL,
  `propietario_bus` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `propietarios_buses`
--

INSERT INTO `propietarios_buses` (`id_propietario_bus`, `propietario_bus`) VALUES
(1, 'Rutas Express (Propio)');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reservas`
--

CREATE TABLE `reservas` (
  `id_reserva` int UNSIGNED NOT NULL,
  `id_usuario` int UNSIGNED NOT NULL,
  `id_pasajero` int UNSIGNED NOT NULL,
  `id_viaje` int UNSIGNED NOT NULL,
  `id_asiento` int UNSIGNED NOT NULL,
  `id_pago` int UNSIGNED DEFAULT NULL,
  `fecha_creacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `estado` enum('pendiente_pago','confirmada','cancelada','expirada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendiente_pago',
  `precio_cobrado` decimal(10,2) NOT NULL DEFAULT '0.00',
  `asiento_activo` tinyint UNSIGNED GENERATED ALWAYS AS ((case when (`estado` in (_utf8mb4'pendiente_pago',_utf8mb4'confirmada')) then 1 else NULL end)) STORED
) ;

--
-- Disparadores `reservas`
--
DELIMITER $$
CREATE TRIGGER `trg_reservas_before_insert_ventana` BEFORE INSERT ON `reservas` FOR EACH ROW BEGIN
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
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_reservas_before_update_expira` BEFORE UPDATE ON `reservas` FOR EACH ROW BEGIN
  DECLARE v_salida DATETIME;
  IF OLD.estado = 'pendiente_pago' AND NEW.estado = 'pendiente_pago' THEN
    SELECT fecha_hora_salida INTO v_salida FROM viajes WHERE id_viaje = NEW.id_viaje;
    IF v_salida IS NOT NULL AND TIMESTAMPDIFF(HOUR, NOW(), v_salida) <= 24 THEN
      SET NEW.estado = 'expirada';
    END IF;
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reservas_asientos`
--

CREATE TABLE `reservas_asientos` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo_orden` varchar(28) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'REX-SEED',
  `ruta_id` int UNSIGNED NOT NULL,
  `usuario_id` int UNSIGNED DEFAULT NULL,
  `piso` tinyint UNSIGNED NOT NULL,
  `clase` enum('General','VIP') COLLATE utf8mb4_unicode_ci NOT NULL,
  `numero_asiento` tinyint UNSIGNED NOT NULL,
  `equipaje_maleta` tinyint UNSIGNED NOT NULL DEFAULT '1',
  `equipaje_mano` tinyint UNSIGNED NOT NULL DEFAULT '1',
  `peso_kg` decimal(5,2) NOT NULL DEFAULT '20.00',
  `precio_total` decimal(10,2) NOT NULL,
  `codigo_reserva` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado` enum('confirmada','cancelada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'confirmada',
  `estado_pago` enum('por_pagar','pagada','cancelada','expirada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'por_pagar',
  `creado_en` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `reservas_asientos`
--

INSERT INTO `reservas_asientos` (`id`, `codigo_orden`, `ruta_id`, `usuario_id`, `piso`, `clase`, `numero_asiento`, `equipaje_maleta`, `equipaje_mano`, `peso_kg`, `precio_total`, `codigo_reserva`, `estado`, `estado_pago`, `creado_en`) VALUES
(1, 'REX-SEED', 1, NULL, 1, 'General', 4, 1, 1, 20.00, 25.00, 'REX-1004', 'confirmada', 'por_pagar', '2026-11-30 03:11:23'),
(2, 'REX-SEED', 1, NULL, 1, 'General', 9, 1, 0, 15.00, 25.00, 'REX-1009', 'confirmada', 'por_pagar', '2026-11-30 03:11:23'),
(3, 'REX-SEED', 1, NULL, 2, 'VIP', 23, 1, 1, 20.00, 40.00, 'REX-1023', 'confirmada', 'por_pagar', '2026-11-30 03:11:23'),
(4, 'REX-SEED', 1, NULL, 2, 'VIP', 31, 2, 1, 35.00, 62.50, 'REX-1031', 'confirmada', 'por_pagar', '2026-11-30 03:11:23'),
(5, 'REX-SEED', 2, NULL, 1, 'General', 3, 1, 1, 20.00, 45.00, 'REX-2003', 'confirmada', 'por_pagar', '2026-11-30 03:11:23'),
(6, 'REX-SEED', 2, NULL, 1, 'General', 7, 1, 1, 20.00, 45.00, 'REX-2007', 'confirmada', 'por_pagar', '2026-11-30 03:11:23'),
(7, 'REX-SEED', 2, NULL, 1, 'General', 15, 1, 0, 15.00, 45.00, 'REX-2015', 'confirmada', 'por_pagar', '2026-11-30 03:11:23'),
(8, 'REX-SEED', 2, NULL, 2, 'VIP', 22, 1, 1, 20.00, 60.00, 'REX-2022', 'confirmada', 'por_pagar', '2026-11-30 03:11:23'),
(9, 'REX-SEED', 2, NULL, 2, 'VIP', 28, 1, 1, 20.00, 60.00, 'REX-2028', 'confirmada', 'por_pagar', '2026-11-30 03:11:23'),
(10, 'REX-SEED', 2, NULL, 2, 'VIP', 35, 2, 1, 35.00, 82.50, 'REX-2035', 'confirmada', 'por_pagar', '2026-11-30 03:11:23'),
(11, 'ORD-9CB55C', 1, 3, 2, 'VIP', 40, 1, 1, 20.00, 40.00, 'ORD-9CB55C-40', 'cancelada', 'cancelada', '2026-11-30 03:28:53'),
(12, 'ORD-9CB55C', 1, 3, 2, 'VIP', 39, 1, 1, 20.00, 40.00, 'ORD-9CB55C-39', 'cancelada', 'cancelada', '2026-11-30 03:28:53'),
(13, 'ORD-9CB55C', 1, 3, 2, 'VIP', 35, 1, 1, 20.00, 40.00, 'ORD-9CB55C-35', 'cancelada', 'cancelada', '2026-11-30 03:28:53'),
(14, 'ORD-9CB55C', 1, 3, 2, 'VIP', 36, 1, 1, 20.00, 40.00, 'ORD-9CB55C-36', 'cancelada', 'cancelada', '2026-11-30 03:28:53'),
(15, 'ORD-9CB55C', 1, 3, 2, 'VIP', 32, 1, 1, 20.00, 40.00, 'ORD-9CB55C-32', 'cancelada', 'cancelada', '2026-11-30 03:28:53'),
(16, 'ORD-AD0CD3', 1, NULL, 1, 'General', 20, 1, 1, 20.00, 25.00, 'ORD-AD0CD3-20', 'confirmada', 'por_pagar', '2026-11-30 20:26:06'),
(17, 'ORD-AD0CD3', 1, NULL, 2, 'VIP', 30, 1, 1, 20.00, 40.00, 'ORD-AD0CD3-30', 'confirmada', 'por_pagar', '2026-11-30 20:26:06'),
(18, 'ORD-7F5BFE', 2, NULL, 1, 'General', 10, 1, 1, 20.00, 45.00, 'ORD-7F5BFE-10', 'confirmada', 'por_pagar', '2026-11-30 20:32:44'),
(19, 'ORD-40E19A', 1, NULL, 1, 'General', 16, 1, 1, 20.00, 25.00, 'ORD-40E19A-16', 'confirmada', 'por_pagar', '2026-11-30 20:52:18'),
(20, 'ORD-932E0E', 1, 3, 1, 'General', 12, 1, 1, 20.00, 25.00, 'ORD-932E0E-12', 'confirmada', 'pagada', '2026-11-30 21:33:28'),
(21, 'ORD-88386D', 1, 3, 2, 'VIP', 22, 1, 1, 20.00, 40.00, 'ORD-88386D-22', 'cancelada', 'cancelada', '2026-11-30 20:54:28'),
(22, 'ORD-883377', 1, 3, 1, 'General', 2, 1, 1, 20.00, 25.00, 'ORD-883377-2', 'cancelada', 'cancelada', '2026-11-30 20:55:04'),
(23, 'ORD-25F6C3', 2, 3, 1, 'General', 12, 1, 1, 20.00, 45.00, 'ORD-25F6C3-12', 'cancelada', 'cancelada', '2026-11-30 20:55:35'),
(24, 'ORD-25F6C3', 2, 3, 2, 'VIP', 38, 1, 1, 20.00, 60.00, 'ORD-25F6C3-38', 'cancelada', 'cancelada', '2026-11-30 20:55:35'),
(25, 'ORD-10C914', 2, 3, 1, 'General', 2, 1, 1, 20.00, 45.00, 'ORD-10C914-2', 'cancelada', 'cancelada', '2026-11-30 20:59:10'),
(28, 'ORD-75F643', 1, 3, 1, 'General', 8, 1, 1, 20.00, 25.00, 'ORD-75F643-8', 'cancelada', 'cancelada', '2026-11-30 21:35:20');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reserva_servicios`
--

CREATE TABLE `reserva_servicios` (
  `id_reserva_servicio` int UNSIGNED NOT NULL,
  `id_servicio` int UNSIGNED NOT NULL,
  `id_usuario` int UNSIGNED NOT NULL,
  `id_pago` int UNSIGNED DEFAULT NULL,
  `fecha_reserva` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `estado` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendiente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Disparadores `reserva_servicios`
--
DELIMITER $$
CREATE TRIGGER `trg_reserva_servicios_pago_usuario` BEFORE INSERT ON `reserva_servicios` FOR EACH ROW BEGIN
  DECLARE v_owner INT UNSIGNED;
  IF NEW.id_pago IS NOT NULL THEN
    SELECT mp.id_usuario INTO v_owner
    FROM pagos p JOIN metodos_pago mp ON mp.id_metodo_pago = p.id_metodo_pago
    WHERE p.id_pago = NEW.id_pago;
    IF v_owner IS NULL OR v_owner <> NEW.id_usuario THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El pago no pertenece al usuario de la reserva de servicio.';
    END IF;
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

CREATE TABLE `roles` (
  `id_rol` tinyint UNSIGNED NOT NULL,
  `rol` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`id_rol`, `rol`) VALUES
(1, 'cliente'),
(3, 'jefe'),
(2, 'vendedor');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `rutas`
--

CREATE TABLE `rutas` (
  `id_ruta` int UNSIGNED NOT NULL,
  `origen` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `destino` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `duracion_estimada` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `descripcion_ruta` text COLLATE utf8mb4_unicode_ci,
  `precio_base` decimal(10,2) NOT NULL DEFAULT '0.00',
  `precio_vip` decimal(10,2) DEFAULT NULL,
  `id_autobus` int UNSIGNED DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `es_internacional` tinyint(1) NOT NULL DEFAULT '0',
  `imagen_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `codigo_origen` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `codigo_destino` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `terminal_origen` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `terminal_destino` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hora_salida` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hora_llegada` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `rutas`
--

INSERT INTO `rutas` (`id_ruta`, `origen`, `destino`, `duracion_estimada`, `descripcion_ruta`, `precio_base`, `precio_vip`, `id_autobus`, `activo`, `es_internacional`, `imagen_url`, `codigo_origen`, `codigo_destino`, `terminal_origen`, `terminal_destino`, `hora_salida`, `hora_llegada`) VALUES
(1, 'Puerto La Cruz', 'Caracas', '5 h aprox.', 'Servicio diurno con paradas programadas para descanso y alimentación.', 25.00, 40.00, NULL, 1, 0, 'assets/img/bus-ruta-popular.png', 'PLC', 'CCS', 'Terminal de Puerto La Cruz', 'Terminal La Bandera', '06:30 AM', '11:30 AM'),
(2, 'Caracas', 'Maracaibo', '10 h aprox.', 'Servicio nocturno con cabina climatizada y asientos reclinables.', 45.00, 60.00, NULL, 1, 0, 'assets/img/bus-ruta-popular.png', 'CCS', 'MAR', 'Terminal La Bandera', 'Terminal de Maracaibo', '08:00 PM', '06:00 AM'),
(3, 'Valencia', 'Puerto Ordaz', '9 h aprox.', 'Ruta ejecutiva con comodidad para larga distancia.', 38.00, 53.00, NULL, 1, 0, 'assets/img/bus-ruta-popular.png', 'VLN', 'PZO', 'Terminal Big Low Center', 'Terminal de Puerto Ordaz', '07:00 AM', '04:00 PM'),
(4, 'Caracas', 'Bogotá', '24 h aprox.', 'Ruta internacional con control documental. Se exige pasaporte vigente.', 120.00, 150.00, NULL, 1, 1, 'assets/img/bus-ruta-popular.png', 'CCS', 'BOG', 'Terminal La Bandera', 'Terminal Salitre Bogotá', '05:00 AM', '05:00 AM');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `servicio`
--

CREATE TABLE `servicio` (
  `id_servicio` int UNSIGNED NOT NULL,
  `nombre` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `precio_base` decimal(10,2) NOT NULL DEFAULT '0.00',
  `estado` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `servicio`
--

INSERT INTO `servicio` (`id_servicio`, `nombre`, `descripcion`, `precio_base`, `estado`) VALUES
(1, 'Chiva Rumbera', 'Servicio especial grupal configurable para eventos y recorridos.', 0.00, 'activo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sesiones_dispositivos`
--

CREATE TABLE `sesiones_dispositivos` (
  `id_sesion` bigint UNSIGNED NOT NULL,
  `id_usuario` int UNSIGNED NOT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ultimo_acceso` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `revocada` tinyint(1) NOT NULL DEFAULT '0',
  `creado_en` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipos_documentos`
--

CREATE TABLE `tipos_documentos` (
  `id_tipo_documento` tinyint UNSIGNED NOT NULL,
  `tipo_documento` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tipos_documentos`
--

INSERT INTO `tipos_documentos` (`id_tipo_documento`, `tipo_documento`) VALUES
(1, 'cedula'),
(2, 'dni'),
(3, 'pasaporte');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipos_metodos_pago`
--

CREATE TABLE `tipos_metodos_pago` (
  `id_tipo_metodo_pago` tinyint UNSIGNED NOT NULL,
  `nombre` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tipos_metodos_pago`
--

INSERT INTO `tipos_metodos_pago` (`id_tipo_metodo_pago`, `nombre`, `estado`) VALUES
(1, 'PayPal', 'activo'),
(2, 'Tarjeta de crédito/débito', 'activo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` int UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `id_rol` tinyint UNSIGNED NOT NULL,
  `rol` enum('cliente','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cliente',
  `nombre_completo` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `username` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `2FA_secret` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `2FA_activo` tinyint(1) NOT NULL DEFAULT '0',
  `telefono` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ciudad` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direccion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `actualizado_en` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `id_rol`, `rol`, `nombre_completo`, `username`, `email`, `password_hash`, `2FA_secret`, `2FA_activo`, `telefono`, `ciudad`, `direccion`, `creado_en`, `actualizado_en`) VALUES
(1, 1, 'cliente', NULL, 'Audit User', 'audit1795921887@example.com', '$2y$12$h9uYTIgVELARsxsZrHFGpOZA3zVL9hd2rXcfUB2IbDjR.RfC3xpoW', NULL, 0, NULL, NULL, NULL, '2026-11-29 03:11:31', '2026-11-29 03:11:31'),
(2, 1, 'cliente', NULL, 'Juan Villarroel', 'juanfranciscov.m23@gmail.com', '$2y$10$QREXubvo87.nXVY0FqcIMue20y2SZNWOWNStfB9IRlRAdlMUHbVSG', NULL, 0, NULL, NULL, NULL, '2026-11-29 03:19:07', '2026-11-29 03:19:07'),
(3, 1, 'cliente', NULL, 'snoopy', 'snoopy@gmail.com', '$2y$10$4BiG4geKEq7seF5oPl/Jq.jNmtQ9VPJwrX0RRnY2urbjJWmGQ021W', NULL, 0, NULL, NULL, NULL, '2026-11-30 00:09:43', '2026-12-01 00:19:41'),
(4, 3, 'admin', 'Admin RutasExpress', 'admin', 'admin@rutasexpress.com', '$2y$12$NIJ5ezroP13kxg6PlB4Jf.Kg/LMKKeISGNEd0aUzfMGtrxXubuHB2', NULL, 0, '+58 412-0001234', 'Puerto La Cruz', 'Terminal de Oriente', '2026-11-30 23:31:43', '2026-12-01 00:05:21'),
(5, 1, 'cliente', NULL, 'TestPerfil', 'test_perfil_1796084214@example.com', '$2y$10$lJ8oLTVraG.1eTXlA94mXOiyKeizxMDRWGeCw1aoBxfuPqKqNi/hW', NULL, 0, NULL, NULL, NULL, '2026-12-01 00:16:54', '2026-12-01 00:16:54');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `viajes`
--

CREATE TABLE `viajes` (
  `id_viaje` int UNSIGNED NOT NULL,
  `id_ruta` int UNSIGNED NOT NULL,
  `id_autobus` int UNSIGNED NOT NULL,
  `fecha_hora_salida` datetime NOT NULL,
  `estado` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'programado'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `asientos`
--
ALTER TABLE `asientos`
  ADD PRIMARY KEY (`id_asiento`),
  ADD UNIQUE KEY `uq_asientos_modelo_numero` (`id_modelo_autobus`,`numero`),
  ADD KEY `idx_asientos_clase` (`id_clase_asiento`);

--
-- Indices de la tabla `autobuses`
--
ALTER TABLE `autobuses`
  ADD PRIMARY KEY (`id_autobus`),
  ADD UNIQUE KEY `uq_autobuses_placa` (`placa`),
  ADD KEY `idx_autobuses_propietario` (`id_propietario_bus`),
  ADD KEY `idx_autobuses_modelo` (`id_modelo_autobus`);

--
-- Indices de la tabla `cancelaciones`
--
ALTER TABLE `cancelaciones`
  ADD PRIMARY KEY (`id_cancelacion`),
  ADD KEY `idx_cancelaciones_reserva` (`id_reserva`);

--
-- Indices de la tabla `clases_asientos`
--
ALTER TABLE `clases_asientos`
  ADD PRIMARY KEY (`id_clase_asiento`),
  ADD UNIQUE KEY `uq_clases_asientos_clase` (`clase_asiento`);

--
-- Indices de la tabla `configuracion`
--
ALTER TABLE `configuracion`
  ADD PRIMARY KEY (`clave`);

--
-- Indices de la tabla `documentos_identidad`
--
ALTER TABLE `documentos_identidad`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_doc_usuario` (`usuario_id`),
  ADD KEY `idx_doc_orden` (`codigo_orden`);

--
-- Indices de la tabla `equipajes`
--
ALTER TABLE `equipajes`
  ADD PRIMARY KEY (`id_equipaje`),
  ADD KEY `idx_equipajes_reserva` (`id_reserva`);

--
-- Indices de la tabla `facturas_fiscales`
--
ALTER TABLE `facturas_fiscales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_numero_factura` (`numero_factura`),
  ADD UNIQUE KEY `uq_numero_control` (`numero_control`),
  ADD UNIQUE KEY `uq_factura_orden` (`codigo_orden`),
  ADD KEY `idx_factura_usuario` (`usuario_id`);

--
-- Indices de la tabla `historial_rutas_usuario`
--
ALTER TABLE `historial_rutas_usuario`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_hist_user` (`usuario_id`,`creado_en`),
  ADD KEY `idx_hist_ruta` (`ruta_id`);

--
-- Indices de la tabla `metodos_pago`
--
ALTER TABLE `metodos_pago`
  ADD PRIMARY KEY (`id_metodo_pago`),
  ADD KEY `idx_metodos_pago_usuario` (`id_usuario`),
  ADD KEY `idx_metodos_pago_tipo` (`id_tipo_metodo_pago`);

--
-- Indices de la tabla `modelos_autobuses`
--
ALTER TABLE `modelos_autobuses`
  ADD PRIMARY KEY (`id_modelo_autobus`);

--
-- Indices de la tabla `ordenes_reserva`
--
ALTER TABLE `ordenes_reserva`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_codigo_orden` (`codigo_orden`),
  ADD KEY `idx_orden_usuario` (`usuario_id`,`ruta_id`);

--
-- Indices de la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD PRIMARY KEY (`id_pago`),
  ADD KEY `idx_pagos_metodo` (`id_metodo_pago`),
  ADD KEY `idx_pagos_estado` (`estado`);

--
-- Indices de la tabla `pagos_ordenes`
--
ALTER TABLE `pagos_ordenes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pago_orden` (`codigo_orden`),
  ADD KEY `idx_pago_usuario` (`usuario_id`);

--
-- Indices de la tabla `pasajero`
--
ALTER TABLE `pasajero`
  ADD PRIMARY KEY (`id_pasajero`),
  ADD UNIQUE KEY `uq_pasajero_usuario` (`id_usuario`),
  ADD KEY `idx_pasajero_tipo_documento` (`id_tipo_documento`),
  ADD KEY `idx_pasajero_numero_documento` (`numero_documento`);

--
-- Indices de la tabla `propietarios_buses`
--
ALTER TABLE `propietarios_buses`
  ADD PRIMARY KEY (`id_propietario_bus`);

--
-- Indices de la tabla `reservas`
--
ALTER TABLE `reservas`
  ADD PRIMARY KEY (`id_reserva`),
  ADD UNIQUE KEY `uq_reservas_viaje_asiento_activo` (`id_viaje`,`id_asiento`,`asiento_activo`),
  ADD KEY `idx_reservas_usuario` (`id_usuario`),
  ADD KEY `idx_reservas_pasajero` (`id_pasajero`),
  ADD KEY `idx_reservas_viaje` (`id_viaje`),
  ADD KEY `idx_reservas_asiento` (`id_asiento`),
  ADD KEY `idx_reservas_pago` (`id_pago`),
  ADD KEY `idx_reservas_estado` (`estado`);

--
-- Indices de la tabla `reservas_asientos`
--
ALTER TABLE `reservas_asientos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ruta_asiento` (`ruta_id`,`numero_asiento`),
  ADD KEY `idx_ruta_piso` (`ruta_id`,`piso`,`estado`),
  ADD KEY `idx_usuario` (`usuario_id`),
  ADD KEY `idx_codigo_orden` (`codigo_orden`);

--
-- Indices de la tabla `reserva_servicios`
--
ALTER TABLE `reserva_servicios`
  ADD PRIMARY KEY (`id_reserva_servicio`),
  ADD KEY `idx_reserva_servicios_servicio` (`id_servicio`),
  ADD KEY `idx_reserva_servicios_usuario` (`id_usuario`),
  ADD KEY `idx_reserva_servicios_pago` (`id_pago`);

--
-- Indices de la tabla `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id_rol`),
  ADD UNIQUE KEY `uq_roles_rol` (`rol`);

--
-- Indices de la tabla `rutas`
--
ALTER TABLE `rutas`
  ADD PRIMARY KEY (`id_ruta`),
  ADD KEY `idx_rutas_origen_destino` (`origen`,`destino`),
  ADD KEY `idx_rutas_internacional` (`es_internacional`);

--
-- Indices de la tabla `servicio`
--
ALTER TABLE `servicio`
  ADD PRIMARY KEY (`id_servicio`),
  ADD KEY `idx_servicio_estado` (`estado`);

--
-- Indices de la tabla `sesiones_dispositivos`
--
ALTER TABLE `sesiones_dispositivos`
  ADD PRIMARY KEY (`id_sesion`),
  ADD KEY `idx_sesiones_usuario` (`id_usuario`),
  ADD KEY `idx_sesiones_revocada` (`revocada`);

--
-- Indices de la tabla `tipos_documentos`
--
ALTER TABLE `tipos_documentos`
  ADD PRIMARY KEY (`id_tipo_documento`),
  ADD UNIQUE KEY `uq_tipos_documentos_tipo` (`tipo_documento`);

--
-- Indices de la tabla `tipos_metodos_pago`
--
ALTER TABLE `tipos_metodos_pago`
  ADD PRIMARY KEY (`id_tipo_metodo_pago`),
  ADD UNIQUE KEY `uq_tipos_metodos_pago_nombre` (`nombre`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `uq_usuarios_email` (`email`),
  ADD KEY `idx_usuarios_rol` (`id_rol`);

--
-- Indices de la tabla `viajes`
--
ALTER TABLE `viajes`
  ADD PRIMARY KEY (`id_viaje`),
  ADD KEY `idx_viajes_ruta` (`id_ruta`),
  ADD KEY `idx_viajes_autobus` (`id_autobus`),
  ADD KEY `idx_viajes_salida` (`fecha_hora_salida`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `asientos`
--
ALTER TABLE `asientos`
  MODIFY `id_asiento` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=69;

--
-- AUTO_INCREMENT de la tabla `autobuses`
--
ALTER TABLE `autobuses`
  MODIFY `id_autobus` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `cancelaciones`
--
ALTER TABLE `cancelaciones`
  MODIFY `id_cancelacion` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `clases_asientos`
--
ALTER TABLE `clases_asientos`
  MODIFY `id_clase_asiento` tinyint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `documentos_identidad`
--
ALTER TABLE `documentos_identidad`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `equipajes`
--
ALTER TABLE `equipajes`
  MODIFY `id_equipaje` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `facturas_fiscales`
--
ALTER TABLE `facturas_fiscales`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `historial_rutas_usuario`
--
ALTER TABLE `historial_rutas_usuario`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `metodos_pago`
--
ALTER TABLE `metodos_pago`
  MODIFY `id_metodo_pago` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `modelos_autobuses`
--
ALTER TABLE `modelos_autobuses`
  MODIFY `id_modelo_autobus` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `ordenes_reserva`
--
ALTER TABLE `ordenes_reserva`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT de la tabla `pagos`
--
ALTER TABLE `pagos`
  MODIFY `id_pago` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `pagos_ordenes`
--
ALTER TABLE `pagos_ordenes`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `pasajero`
--
ALTER TABLE `pasajero`
  MODIFY `id_pasajero` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `propietarios_buses`
--
ALTER TABLE `propietarios_buses`
  MODIFY `id_propietario_bus` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `reservas`
--
ALTER TABLE `reservas`
  MODIFY `id_reserva` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `reservas_asientos`
--
ALTER TABLE `reservas_asientos`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT de la tabla `reserva_servicios`
--
ALTER TABLE `reserva_servicios`
  MODIFY `id_reserva_servicio` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `id_rol` tinyint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `rutas`
--
ALTER TABLE `rutas`
  MODIFY `id_ruta` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `servicio`
--
ALTER TABLE `servicio`
  MODIFY `id_servicio` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `sesiones_dispositivos`
--
ALTER TABLE `sesiones_dispositivos`
  MODIFY `id_sesion` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `tipos_documentos`
--
ALTER TABLE `tipos_documentos`
  MODIFY `id_tipo_documento` tinyint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `tipos_metodos_pago`
--
ALTER TABLE `tipos_metodos_pago`
  MODIFY `id_tipo_metodo_pago` tinyint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT de la tabla `viajes`
--
ALTER TABLE `viajes`
  MODIFY `id_viaje` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `asientos`
--
ALTER TABLE `asientos`
  ADD CONSTRAINT `fk_asientos_clase` FOREIGN KEY (`id_clase_asiento`) REFERENCES `clases_asientos` (`id_clase_asiento`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_asientos_modelo` FOREIGN KEY (`id_modelo_autobus`) REFERENCES `modelos_autobuses` (`id_modelo_autobus`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `autobuses`
--
ALTER TABLE `autobuses`
  ADD CONSTRAINT `fk_autobuses_modelo` FOREIGN KEY (`id_modelo_autobus`) REFERENCES `modelos_autobuses` (`id_modelo_autobus`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_autobuses_propietario` FOREIGN KEY (`id_propietario_bus`) REFERENCES `propietarios_buses` (`id_propietario_bus`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `cancelaciones`
--
ALTER TABLE `cancelaciones`
  ADD CONSTRAINT `fk_cancelaciones_reserva` FOREIGN KEY (`id_reserva`) REFERENCES `reservas` (`id_reserva`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `equipajes`
--
ALTER TABLE `equipajes`
  ADD CONSTRAINT `fk_equipajes_reserva` FOREIGN KEY (`id_reserva`) REFERENCES `reservas` (`id_reserva`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `metodos_pago`
--
ALTER TABLE `metodos_pago`
  ADD CONSTRAINT `fk_metodos_pago_tipo` FOREIGN KEY (`id_tipo_metodo_pago`) REFERENCES `tipos_metodos_pago` (`id_tipo_metodo_pago`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_metodos_pago_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD CONSTRAINT `fk_pagos_metodo` FOREIGN KEY (`id_metodo_pago`) REFERENCES `metodos_pago` (`id_metodo_pago`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `pasajero`
--
ALTER TABLE `pasajero`
  ADD CONSTRAINT `fk_pasajero_tipo_documento` FOREIGN KEY (`id_tipo_documento`) REFERENCES `tipos_documentos` (`id_tipo_documento`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pasajero_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `reservas`
--
ALTER TABLE `reservas`
  ADD CONSTRAINT `fk_reservas_asiento` FOREIGN KEY (`id_asiento`) REFERENCES `asientos` (`id_asiento`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reservas_pago` FOREIGN KEY (`id_pago`) REFERENCES `pagos` (`id_pago`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reservas_pasajero` FOREIGN KEY (`id_pasajero`) REFERENCES `pasajero` (`id_pasajero`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reservas_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reservas_viaje` FOREIGN KEY (`id_viaje`) REFERENCES `viajes` (`id_viaje`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `reserva_servicios`
--
ALTER TABLE `reserva_servicios`
  ADD CONSTRAINT `fk_reserva_servicios_pago` FOREIGN KEY (`id_pago`) REFERENCES `pagos` (`id_pago`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reserva_servicios_servicio` FOREIGN KEY (`id_servicio`) REFERENCES `servicio` (`id_servicio`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reserva_servicios_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `sesiones_dispositivos`
--
ALTER TABLE `sesiones_dispositivos`
  ADD CONSTRAINT `fk_sesiones_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `fk_usuarios_rol` FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id_rol`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `viajes`
--
ALTER TABLE `viajes`
  ADD CONSTRAINT `fk_viajes_autobus` FOREIGN KEY (`id_autobus`) REFERENCES `autobuses` (`id_autobus`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_viajes_ruta` FOREIGN KEY (`id_ruta`) REFERENCES `rutas` (`id_ruta`) ON DELETE RESTRICT ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
