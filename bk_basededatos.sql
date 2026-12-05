-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Versión del servidor:         8.4.3 - MySQL Community Server - GPL
-- SO del servidor:              Win64
-- HeidiSQL Versión:             12.8.0.6908
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Volcando estructura de base de datos para sys_veterinaria
CREATE DATABASE IF NOT EXISTS `sys_veterinaria` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `sys_veterinaria`;

-- Volcando estructura para tabla sys_veterinaria.auditoria
CREATE TABLE IF NOT EXISTS `auditoria` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int DEFAULT NULL,
  `usuario` varchar(80) DEFAULT NULL,
  `accion` varchar(30) NOT NULL,
  `modulo` varchar(60) NOT NULL,
  `detalle` varchar(250) DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `created_at` (`created_at`),
  KEY `modulo` (`modulo`),
  KEY `usuario_id` (`usuario_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.auditoria: ~0 rows (aproximadamente)
DELETE FROM `auditoria`;
INSERT INTO `auditoria` (`id`, `usuario_id`, `usuario`, `accion`, `modulo`, `detalle`, `ip`, `created_at`) VALUES
	(1, 1, 'admin', 'Ingresó', 'Sesión', 'Inicio de sesión', '127.0.0.1', '2026-10-22 16:49:12');

-- Volcando estructura para tabla sys_veterinaria.categorias
CREATE TABLE IF NOT EXISTS `categorias` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) NOT NULL,
  `descripcion` varchar(200) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.categorias: ~5 rows (aproximadamente)
DELETE FROM `categorias`;
INSERT INTO `categorias` (`id`, `nombre`, `descripcion`, `activo`) VALUES
	(1, 'Servicios clínicos', 'Consultas, vacunas y cirugías', 1),
	(2, 'Alimentos', 'Alimento balanceado', 1),
	(3, 'Farmacia', 'Medicamentos veterinarios', 1),
	(4, 'Accesorios', 'Collares, juguetes y más', 1),
	(5, 'Higiene y estética', 'Baños, shampoo y arena', 1);

-- Volcando estructura para tabla sys_veterinaria.citas
CREATE TABLE IF NOT EXISTS `citas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `mascota_id` int NOT NULL,
  `veterinario_id` int DEFAULT NULL,
  `fecha` date NOT NULL,
  `hora` time NOT NULL,
  `tipo` enum('Consulta','Vacunación','Desparasitación','Peluquería','Cirugía','Control','Emergencia') NOT NULL DEFAULT 'Consulta',
  `motivo` varchar(200) DEFAULT NULL,
  `estado` enum('Programada','Confirmada','Atendida','Cancelada','No asistió') NOT NULL DEFAULT 'Programada',
  `notas` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `mascota_id` (`mascota_id`),
  KEY `veterinario_id` (`veterinario_id`),
  KEY `fecha` (`fecha`),
  CONSTRAINT `citas_ibfk_1` FOREIGN KEY (`mascota_id`) REFERENCES `mascotas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `citas_ibfk_2` FOREIGN KEY (`veterinario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=59 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.citas: ~58 rows (aproximadamente)
DELETE FROM `citas`;
INSERT INTO `citas` (`id`, `mascota_id`, `veterinario_id`, `fecha`, `hora`, `tipo`, `motivo`, `estado`, `notas`, `created_at`) VALUES
	(1, 6, 2, '2026-10-22', '08:30:00', 'Desparasitación', 'Chequeo general', 'Confirmada', NULL, '2026-10-22 10:34:15'),
	(2, 2, 2, '2026-10-22', '09:00:00', 'Control', 'Pérdida de apetito', 'Programada', NULL, '2026-10-22 10:34:15'),
	(3, 1, 2, '2026-10-22', '09:30:00', 'Consulta', 'Vacuna anual', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(4, 7, 3, '2026-10-22', '10:00:00', 'Consulta', 'Vómitos y diarrea', 'Programada', NULL, '2026-10-22 10:34:15'),
	(5, 2, 3, '2026-10-22', '10:30:00', 'Consulta', 'Pérdida de apetito', 'Confirmada', NULL, '2026-10-22 10:34:15'),
	(6, 2, 2, '2026-10-22', '11:00:00', 'Cirugía', 'Pérdida de apetito', 'Programada', NULL, '2026-10-22 10:34:15'),
	(7, 1, 3, '2026-10-22', '11:30:00', 'Consulta', 'Vómitos y diarrea', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(8, 1, 2, '2026-10-22', '12:00:00', 'Control', 'Cojera pata trasera', 'Programada', NULL, '2026-10-22 10:34:15'),
	(9, 3, 2, '2026-11-01', '10:30:00', 'Peluquería', 'Control post-operatorio', 'Programada', NULL, '2026-10-22 10:34:15'),
	(10, 10, 2, '2026-10-28', '09:00:00', 'Peluquería', 'Vacuna anual', 'Programada', NULL, '2026-10-22 10:34:15'),
	(11, 10, 2, '2026-10-30', '16:00:00', 'Peluquería', 'Cojera pata trasera', 'Confirmada', NULL, '2026-10-22 10:34:15'),
	(12, 8, 3, '2026-10-28', '10:30:00', 'Vacunación', 'Control post-operatorio', 'Programada', NULL, '2026-10-22 10:34:15'),
	(13, 2, 3, '2026-10-31', '12:00:00', 'Control', 'Desparasitación mensual', 'Confirmada', NULL, '2026-10-22 10:34:15'),
	(14, 10, 2, '2026-10-24', '15:00:00', 'Desparasitación', 'Control post-operatorio', 'Confirmada', NULL, '2026-10-22 10:34:15'),
	(15, 3, 3, '2026-10-29', '08:30:00', 'Cirugía', 'Vacuna anual', 'Confirmada', NULL, '2026-10-22 10:34:15'),
	(16, 6, 3, '2026-11-01', '12:00:00', 'Peluquería', 'Desparasitación mensual', 'Programada', NULL, '2026-10-22 10:34:15'),
	(17, 2, 3, '2026-10-30', '16:30:00', 'Cirugía', 'Vacuna anual', 'Programada', NULL, '2026-10-22 10:34:15'),
	(18, 12, 3, '2026-11-02', '15:30:00', 'Cirugía', 'Desparasitación mensual', 'Confirmada', NULL, '2026-10-22 10:34:15'),
	(19, 12, 3, '2026-07-25', '08:30:00', 'Desparasitación', 'Baño y corte', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(20, 2, 3, '2026-10-06', '10:00:00', 'Control', 'Control post-operatorio', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(21, 7, 3, '2026-06-16', '09:00:00', 'Vacunación', 'Desparasitación mensual', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(22, 5, 2, '2026-07-03', '15:00:00', 'Control', 'Cojera pata trasera', 'No asistió', NULL, '2026-10-22 10:34:15'),
	(23, 11, 3, '2026-08-23', '09:30:00', 'Consulta', 'Control post-operatorio', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(24, 11, 2, '2026-10-18', '12:00:00', 'Peluquería', 'Control post-operatorio', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(25, 1, 2, '2026-07-06', '15:00:00', 'Control', 'Pérdida de apetito', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(26, 3, 2, '2026-06-27', '17:00:00', 'Cirugía', 'Esterilización', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(27, 7, 3, '2026-09-25', '12:00:00', 'Cirugía', 'Cojera pata trasera', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(28, 2, 2, '2026-07-01', '09:30:00', 'Consulta', 'Baño y corte', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(29, 2, 2, '2026-05-29', '09:30:00', 'Peluquería', 'Vacuna anual', 'No asistió', NULL, '2026-10-22 10:34:15'),
	(30, 10, 2, '2026-10-03', '10:00:00', 'Peluquería', 'Cojera pata trasera', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(31, 5, 3, '2026-07-20', '12:00:00', 'Consulta', 'Vacuna anual', 'Cancelada', NULL, '2026-10-22 10:34:15'),
	(32, 8, 3, '2026-06-20', '10:30:00', 'Consulta', 'Control post-operatorio', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(33, 6, 3, '2026-06-21', '16:30:00', 'Vacunación', 'Esterilización', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(34, 9, 3, '2026-09-14', '16:30:00', 'Peluquería', 'Chequeo general', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(35, 5, 2, '2026-08-16', '15:00:00', 'Control', 'Control post-operatorio', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(36, 4, 3, '2026-08-25', '15:30:00', 'Vacunación', 'Vómitos y diarrea', 'Cancelada', NULL, '2026-10-22 10:34:15'),
	(37, 12, 2, '2026-08-31', '15:00:00', 'Desparasitación', 'Baño y corte', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(38, 1, 3, '2026-06-23', '10:30:00', 'Vacunación', 'Pérdida de apetito', 'No asistió', NULL, '2026-10-22 10:34:15'),
	(39, 8, 3, '2026-07-20', '09:00:00', 'Vacunación', 'Vacuna anual', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(40, 4, 3, '2026-08-30', '12:00:00', 'Peluquería', 'Pérdida de apetito', 'Cancelada', NULL, '2026-10-22 10:34:15'),
	(41, 8, 3, '2026-09-30', '16:00:00', 'Consulta', 'Cojera pata trasera', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(42, 4, 3, '2026-09-06', '11:30:00', 'Cirugía', 'Baño y corte', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(43, 12, 3, '2026-06-25', '11:30:00', 'Cirugía', 'Vacuna anual', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(44, 3, 2, '2026-10-14', '09:30:00', 'Peluquería', 'Desparasitación mensual', 'Cancelada', NULL, '2026-10-22 10:34:15'),
	(45, 3, 3, '2026-07-24', '09:30:00', 'Peluquería', 'Esterilización', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(46, 1, 2, '2026-06-09', '16:30:00', 'Vacunación', 'Cojera pata trasera', 'No asistió', NULL, '2026-10-22 10:34:15'),
	(47, 4, 2, '2026-10-14', '10:30:00', 'Vacunación', 'Revisión de piel', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(48, 10, 3, '2026-08-16', '15:00:00', 'Desparasitación', 'Control post-operatorio', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(49, 12, 3, '2026-06-26', '16:00:00', 'Peluquería', 'Esterilización', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(50, 9, 2, '2026-06-07', '09:30:00', 'Peluquería', 'Esterilización', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(51, 8, 2, '2026-10-20', '17:00:00', 'Vacunación', 'Control post-operatorio', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(52, 10, 2, '2026-06-01', '08:30:00', 'Control', 'Esterilización', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(53, 8, 2, '2026-05-31', '08:30:00', 'Vacunación', 'Vómitos y diarrea', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(54, 2, 3, '2026-05-31', '08:30:00', 'Consulta', 'Desparasitación mensual', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(55, 9, 2, '2026-08-12', '12:00:00', 'Peluquería', 'Esterilización', 'Cancelada', NULL, '2026-10-22 10:34:15'),
	(56, 9, 2, '2026-06-10', '10:30:00', 'Peluquería', 'Vómitos y diarrea', 'Cancelada', NULL, '2026-10-22 10:34:15'),
	(57, 3, 3, '2026-09-20', '11:30:00', 'Desparasitación', 'Baño y corte', 'Atendida', NULL, '2026-10-22 10:34:15'),
	(58, 4, 3, '2026-10-03', '10:00:00', 'Cirugía', 'Revisión de piel', 'Atendida', NULL, '2026-10-22 10:34:15');

-- Volcando estructura para tabla sys_veterinaria.clientes
CREATE TABLE IF NOT EXISTS `clientes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tipo_doc` enum('DNI','RUC','CE','PASAPORTE','OTRO') NOT NULL DEFAULT 'DNI',
  `num_doc` varchar(20) DEFAULT NULL,
  `nombres` varchar(150) NOT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `direccion` varchar(200) DEFAULT NULL,
  `notas` text,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `num_doc` (`num_doc`),
  KEY `nombres` (`nombres`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.clientes: ~8 rows (aproximadamente)
DELETE FROM `clientes`;
INSERT INTO `clientes` (`id`, `tipo_doc`, `num_doc`, `nombres`, `telefono`, `email`, `direccion`, `notas`, `activo`, `created_at`) VALUES
	(1, 'DNI', '45128796', 'María Fernanda Quispe', '987123456', 'mfquispe@gmail.com', 'Av. Los Álamos 345', NULL, 1, '2026-10-22 10:34:15'),
	(2, 'DNI', '40236584', 'Jorge Luis Ramírez', '956874123', 'jramirez@hotmail.com', 'Calle Las Flores 210', NULL, 1, '2026-10-22 10:34:15'),
	(3, 'DNI', '70458963', 'Ana Lucía Torres', '912587463', 'analucia@gmail.com', 'Jr. Cusco 128', NULL, 1, '2026-10-22 10:34:15'),
	(4, 'RUC', '20601234567', 'Hotel Canino San Roque SAC', '014567890', 'contacto@sanroque.pe', 'Av. Primavera 890', NULL, 1, '2026-10-22 10:34:15'),
	(5, 'DNI', '43215689', 'Carlos Mendoza Paz', '987456321', 'cmendoza@gmail.com', 'Urb. Santa Rosa Mz C Lt 4', NULL, 1, '2026-10-22 10:34:15'),
	(6, 'DNI', '72145896', 'Valeria Huamán', '965412378', 'vhuaman@gmail.com', 'Av. Brasil 1540', NULL, 1, '2026-10-22 10:34:15'),
	(7, 'DNI', '41256987', 'Roberto Castillo', '934125687', 'rcastillo@yahoo.com', 'Calle Los Pinos 77', NULL, 1, '2026-10-22 10:34:15'),
	(8, 'DNI', '46587123', 'Sofía Delgado', '921456387', 'sdelgado@gmail.com', 'Av. La Marina 2200', NULL, 1, '2026-10-22 10:34:15');

-- Volcando estructura para tabla sys_veterinaria.compras
CREATE TABLE IF NOT EXISTS `compras` (
  `id` int NOT NULL AUTO_INCREMENT,
  `proveedor_id` int DEFAULT NULL,
  `producto_id` int NOT NULL,
  `fecha` date NOT NULL,
  `documento` varchar(40) DEFAULT NULL,
  `cantidad` decimal(10,2) NOT NULL,
  `costo_unitario` decimal(10,2) NOT NULL,
  `total` decimal(12,2) NOT NULL,
  `observaciones` varchar(250) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `lote` varchar(60) DEFAULT NULL,
  `vence` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `proveedor_id` (`proveedor_id`),
  KEY `producto_id` (`producto_id`),
  KEY `ix_compras_fecha` (`fecha`),
  CONSTRAINT `compras_ibfk_1` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedores` (`id`) ON DELETE SET NULL,
  CONSTRAINT `compras_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.compras: ~3 rows (aproximadamente)
DELETE FROM `compras`;
INSERT INTO `compras` (`id`, `proveedor_id`, `producto_id`, `fecha`, `documento`, `cantidad`, `costo_unitario`, `total`, `observaciones`, `created_at`, `lote`, `vence`) VALUES
	(1, 2, 8, '2026-10-02', 'F001-0231', 10.00, 140.00, 1400.00, NULL, '2026-10-22 10:34:15', NULL, NULL),
	(2, 1, 15, '2026-10-07', 'F002-0098', 20.00, 16.00, 320.00, NULL, '2026-10-22 10:34:15', NULL, NULL),
	(3, 3, 14, '2026-10-13', 'F001-0015', 30.00, 8.00, 240.00, NULL, '2026-10-22 10:34:15', NULL, NULL);

-- Volcando estructura para tabla sys_veterinaria.configuracion
CREATE TABLE IF NOT EXISTS `configuracion` (
  `clave` varchar(60) NOT NULL,
  `valor` text,
  PRIMARY KEY (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.configuracion: ~23 rows (aproximadamente)
DELETE FROM `configuracion`;
INSERT INTO `configuracion` (`clave`, `valor`) VALUES
	('dias_alerta_vacunas', '15'),
	('empresa_direccion', ''),
	('empresa_email', ''),
	('empresa_logo', ''),
	('empresa_nombre', 'DALMAPETS'),
	('empresa_razon_social', ''),
	('empresa_ruc', ''),
	('empresa_telefono', ''),
	('empresa_web', ''),
	('filas_por_pagina', '12'),
	('formato_fecha', 'd/m/Y'),
	('impuesto_nombre', 'IGV'),
	('impuesto_porcentaje', '18'),
	('mensaje_ticket', '¡Gracias por confiar en nosotros! Cuidamos a quienes más quieres.'),
	('moneda_codigo', 'PEN'),
	('moneda_posicion', 'antes'),
	('moneda_simbolo', 'S/'),
	('num_decimales', '2'),
	('precios_incluyen_impuesto', '1'),
	('prefijo_venta', 'V001-'),
	('sep_decimal', '.'),
	('sep_miles', ','),
	('zona_horaria', 'America/Lima');

-- Volcando estructura para tabla sys_veterinaria.consultas
CREATE TABLE IF NOT EXISTS `consultas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `mascota_id` int NOT NULL,
  `veterinario_id` int DEFAULT NULL,
  `fecha` date NOT NULL,
  `motivo` varchar(200) NOT NULL,
  `anamnesis` text,
  `peso` decimal(6,2) DEFAULT NULL,
  `temperatura` decimal(4,1) DEFAULT NULL,
  `frecuencia_cardiaca` int DEFAULT NULL,
  `frecuencia_respiratoria` int DEFAULT NULL,
  `diagnostico` text,
  `tratamiento` text,
  `indicaciones` text,
  `proximo_control` date DEFAULT NULL,
  `costo` decimal(10,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `mascota_id` (`mascota_id`),
  KEY `veterinario_id` (`veterinario_id`),
  KEY `fecha` (`fecha`),
  CONSTRAINT `consultas_ibfk_1` FOREIGN KEY (`mascota_id`) REFERENCES `mascotas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `consultas_ibfk_2` FOREIGN KEY (`veterinario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.consultas: ~26 rows (aproximadamente)
DELETE FROM `consultas`;
INSERT INTO `consultas` (`id`, `mascota_id`, `veterinario_id`, `fecha`, `motivo`, `anamnesis`, `peso`, `temperatura`, `frecuencia_cardiaca`, `frecuencia_respiratoria`, `diagnostico`, `tratamiento`, `indicaciones`, `proximo_control`, `costo`, `created_at`) VALUES
	(1, 12, 3, '2026-09-16', 'Control post-operatorio', 'Propietario refiere síntomas desde hace 2 días.', 21.30, 39.3, 94, NULL, 'Dermatitis alérgica', 'Shampoo medicado y antihistamínico por 10 días.', 'Control en 7 días si persisten síntomas.', NULL, 50.00, '2026-10-22 10:34:15'),
	(2, 8, 2, '2026-08-26', 'Vacuna anual', 'Propietario refiere síntomas desde hace 4 días.', 5.00, 39.3, 105, NULL, 'Control sano', 'Sin hallazgos. Continuar plan de vacunación.', 'Control en 7 días si persisten síntomas.', NULL, 80.00, '2026-10-22 10:34:15'),
	(3, 4, 3, '2026-08-02', 'Chequeo general', 'Propietario refiere síntomas desde hace 3 días.', 3.90, 38.0, 115, NULL, 'Control sano', 'Sin hallazgos. Continuar plan de vacunación.', 'Control en 7 días si persisten síntomas.', NULL, 120.00, '2026-10-22 10:34:15'),
	(4, 12, 2, '2026-07-16', 'Control post-operatorio', 'Propietario refiere síntomas desde hace 5 días.', 21.30, 38.8, 112, NULL, 'Control sano', 'Sin hallazgos. Continuar plan de vacunación.', 'Control en 7 días si persisten síntomas.', NULL, 50.00, '2026-10-22 10:34:15'),
	(5, 4, 2, '2026-10-01', 'Control post-operatorio', 'Propietario refiere síntomas desde hace 3 días.', 3.90, 38.1, 129, NULL, 'Gastroenteritis aguda', 'Dieta blanda 3 días, probióticos y suero oral.', 'Control en 7 días si persisten síntomas.', NULL, 60.00, '2026-10-22 10:34:15'),
	(6, 3, 3, '2026-08-17', 'Vómitos y diarrea', 'Propietario refiere síntomas desde hace 2 días.', 12.80, 38.7, 112, NULL, 'Otitis externa', 'Limpieza ótica y gotas antibióticas cada 12 h.', 'Control en 7 días si persisten síntomas.', NULL, 120.00, '2026-10-22 10:34:15'),
	(7, 6, 2, '2026-08-12', 'Chequeo general', 'Propietario refiere síntomas desde hace 2 días.', 34.00, 38.6, 84, NULL, 'Parasitosis intestinal', 'Antiparasitario y repetir en 15 días.', 'Control en 7 días si persisten síntomas.', NULL, 80.00, '2026-10-22 10:34:15'),
	(8, 11, 2, '2026-08-17', 'Chequeo general', 'Propietario refiere síntomas desde hace 5 días.', 1.80, 39.1, 84, NULL, 'Gastroenteritis aguda', 'Dieta blanda 3 días, probióticos y suero oral.', 'Control en 7 días si persisten síntomas.', NULL, 80.00, '2026-10-22 10:34:15'),
	(9, 8, 2, '2026-07-28', 'Cojera pata trasera', 'Propietario refiere síntomas desde hace 4 días.', 5.00, 39.2, 97, NULL, 'Gastroenteritis aguda', 'Dieta blanda 3 días, probióticos y suero oral.', 'Control en 7 días si persisten síntomas.', NULL, 60.00, '2026-10-22 10:34:15'),
	(10, 9, 2, '2026-09-24', 'Vacuna anual', 'Propietario refiere síntomas desde hace 3 días.', 0.45, 38.1, 92, NULL, 'Gastroenteritis aguda', 'Dieta blanda 3 días, probióticos y suero oral.', 'Control en 7 días si persisten síntomas.', NULL, 80.00, '2026-10-22 10:34:15'),
	(11, 5, 2, '2026-08-09', 'Vómitos y diarrea', 'Propietario refiere síntomas desde hace 5 días.', 14.20, 38.9, 97, NULL, 'Parasitosis intestinal', 'Antiparasitario y repetir en 15 días.', 'Control en 7 días si persisten síntomas.', NULL, 80.00, '2026-10-22 10:34:15'),
	(12, 5, 2, '2026-10-19', 'Chequeo general', 'Propietario refiere síntomas desde hace 5 días.', 14.20, 38.7, 92, NULL, 'Gastroenteritis aguda', 'Dieta blanda 3 días, probióticos y suero oral.', 'Control en 7 días si persisten síntomas.', NULL, 120.00, '2026-10-22 10:34:15'),
	(13, 8, 2, '2026-07-04', 'Pérdida de apetito', 'Propietario refiere síntomas desde hace 4 días.', 5.00, 38.7, 136, NULL, 'Dermatitis alérgica', 'Shampoo medicado y antihistamínico por 10 días.', 'Control en 7 días si persisten síntomas.', NULL, 120.00, '2026-10-22 10:34:15'),
	(14, 5, 2, '2026-08-25', 'Control post-operatorio', 'Propietario refiere síntomas desde hace 2 días.', 14.20, 39.1, 125, NULL, 'Cojera por esguince leve', 'Reposo 7 días y antiinflamatorio.', 'Control en 7 días si persisten síntomas.', NULL, 60.00, '2026-10-22 10:34:15'),
	(15, 6, 2, '2026-09-19', 'Chequeo general', 'Propietario refiere síntomas desde hace 1 días.', 34.00, 38.8, 136, NULL, 'Control sano', 'Sin hallazgos. Continuar plan de vacunación.', 'Control en 7 días si persisten síntomas.', NULL, 80.00, '2026-10-22 10:34:15'),
	(16, 3, 2, '2026-10-01', 'Pérdida de apetito', 'Propietario refiere síntomas desde hace 4 días.', 12.80, 39.1, 122, NULL, 'Control sano', 'Sin hallazgos. Continuar plan de vacunación.', 'Control en 7 días si persisten síntomas.', NULL, 80.00, '2026-10-22 10:34:15'),
	(17, 4, 3, '2026-10-11', 'Vómitos y diarrea', 'Propietario refiere síntomas desde hace 2 días.', 3.90, 38.2, 108, NULL, 'Cojera por esguince leve', 'Reposo 7 días y antiinflamatorio.', 'Control en 7 días si persisten síntomas.', NULL, 50.00, '2026-10-22 10:34:15'),
	(18, 6, 3, '2026-06-04', 'Control post-operatorio', 'Propietario refiere síntomas desde hace 2 días.', 34.00, 38.0, 136, NULL, 'Otitis externa', 'Limpieza ótica y gotas antibióticas cada 12 h.', 'Control en 7 días si persisten síntomas.', NULL, 80.00, '2026-10-22 10:34:15'),
	(19, 6, 2, '2026-10-22', 'Control post-operatorio', 'Propietario refiere síntomas desde hace 4 días.', 34.00, 38.1, 97, NULL, 'Dermatitis alérgica', 'Shampoo medicado y antihistamínico por 10 días.', 'Control en 7 días si persisten síntomas.', NULL, 60.00, '2026-10-22 10:34:15'),
	(20, 9, 2, '2026-09-29', 'Control post-operatorio', 'Propietario refiere síntomas desde hace 1 días.', 0.45, 38.2, 117, NULL, 'Dermatitis alérgica', 'Shampoo medicado y antihistamínico por 10 días.', 'Control en 7 días si persisten síntomas.', NULL, 50.00, '2026-10-22 10:34:15'),
	(21, 1, 3, '2026-08-06', 'Pérdida de apetito', 'Propietario refiere síntomas desde hace 2 días.', 28.50, 38.1, 113, NULL, 'Control sano', 'Sin hallazgos. Continuar plan de vacunación.', 'Control en 7 días si persisten síntomas.', NULL, 60.00, '2026-10-22 10:34:15'),
	(22, 12, 3, '2026-07-31', 'Pérdida de apetito', 'Propietario refiere síntomas desde hace 4 días.', 21.30, 38.2, 126, NULL, 'Parasitosis intestinal', 'Antiparasitario y repetir en 15 días.', 'Control en 7 días si persisten síntomas.', NULL, 60.00, '2026-10-22 10:34:15'),
	(23, 12, 3, '2026-06-15', 'Vacuna anual', 'Propietario refiere síntomas desde hace 5 días.', 21.30, 39.0, 116, NULL, 'Gastroenteritis aguda', 'Dieta blanda 3 días, probióticos y suero oral.', 'Control en 7 días si persisten síntomas.', NULL, 50.00, '2026-10-22 10:34:15'),
	(24, 10, 2, '2026-10-01', 'Chequeo general', 'Propietario refiere síntomas desde hace 1 días.', 9.60, 38.2, 103, NULL, 'Parasitosis intestinal', 'Antiparasitario y repetir en 15 días.', 'Control en 7 días si persisten síntomas.', NULL, 50.00, '2026-10-22 10:34:15'),
	(25, 8, 2, '2026-10-18', 'Pérdida de apetito', 'Propietario refiere síntomas desde hace 5 días.', 5.00, 38.9, 111, NULL, 'Control sano', 'Sin hallazgos. Continuar plan de vacunación.', 'Control en 7 días si persisten síntomas.', NULL, 80.00, '2026-10-22 10:34:15'),
	(26, 8, 2, '2026-06-16', 'Cojera pata trasera', 'Propietario refiere síntomas desde hace 1 días.', 5.00, 38.9, 84, NULL, 'Gastroenteritis aguda', 'Dieta blanda 3 días, probióticos y suero oral.', 'Control en 7 días si persisten síntomas.', NULL, 120.00, '2026-10-22 10:34:15');

-- Volcando estructura para tabla sys_veterinaria.crm_interacciones
CREATE TABLE IF NOT EXISTS `crm_interacciones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `cliente_id` int NOT NULL,
  `oportunidad_id` int DEFAULT NULL,
  `tipo` enum('Llamada','WhatsApp','Email','Visita','Nota') NOT NULL DEFAULT 'Llamada',
  `asunto` varchar(150) NOT NULL,
  `detalle` text,
  `fecha` datetime NOT NULL,
  `usuario_id` int DEFAULT NULL,
  `proxima_fecha` date DEFAULT NULL,
  `proxima_nota` varchar(200) DEFAULT NULL,
  `completada` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `cliente_id` (`cliente_id`),
  KEY `proxima_fecha` (`proxima_fecha`),
  CONSTRAINT `crm_interacciones_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.crm_interacciones: ~0 rows (aproximadamente)
DELETE FROM `crm_interacciones`;

-- Volcando estructura para tabla sys_veterinaria.crm_oportunidades
CREATE TABLE IF NOT EXISTS `crm_oportunidades` (
  `id` int NOT NULL AUTO_INCREMENT,
  `cliente_id` int NOT NULL,
  `titulo` varchar(150) NOT NULL,
  `valor` decimal(12,2) NOT NULL DEFAULT '0.00',
  `etapa` enum('Nuevo','Contactado','Propuesta','Negociación','Ganado','Perdido') NOT NULL DEFAULT 'Nuevo',
  `probabilidad` tinyint NOT NULL DEFAULT '10',
  `fecha_cierre` date DEFAULT NULL,
  `origen` varchar(40) DEFAULT NULL,
  `responsable_id` int DEFAULT NULL,
  `notas` text,
  `motivo_perdida` varchar(150) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `etapa` (`etapa`),
  KEY `cliente_id` (`cliente_id`),
  CONSTRAINT `crm_oportunidades_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.crm_oportunidades: ~0 rows (aproximadamente)
DELETE FROM `crm_oportunidades`;

-- Volcando estructura para tabla sys_veterinaria.desparasitaciones
CREATE TABLE IF NOT EXISTS `desparasitaciones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `mascota_id` int NOT NULL,
  `veterinario_id` int DEFAULT NULL,
  `tipo` enum('Interna','Externa','Ambas') NOT NULL DEFAULT 'Interna',
  `producto` varchar(120) NOT NULL,
  `fecha` date NOT NULL,
  `proxima_dosis` date DEFAULT NULL,
  `peso` decimal(6,2) DEFAULT NULL,
  `observaciones` varchar(250) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `mascota_id` (`mascota_id`),
  KEY `veterinario_id` (`veterinario_id`),
  KEY `proxima_dosis` (`proxima_dosis`),
  CONSTRAINT `desparasitaciones_ibfk_1` FOREIGN KEY (`mascota_id`) REFERENCES `mascotas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `desparasitaciones_ibfk_2` FOREIGN KEY (`veterinario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.desparasitaciones: ~4 rows (aproximadamente)
DELETE FROM `desparasitaciones`;
INSERT INTO `desparasitaciones` (`id`, `mascota_id`, `veterinario_id`, `tipo`, `producto`, `fecha`, `proxima_dosis`, `peso`, `observaciones`, `created_at`) VALUES
	(1, 1, 2, 'Interna', 'Drontal Plus', '2026-08-13', '2026-11-11', 28.50, NULL, '2026-10-22 10:34:15'),
	(2, 3, 3, 'Ambas', 'Simparica Trio', '2026-09-24', '2026-10-24', 12.80, NULL, '2026-10-22 10:34:15'),
	(3, 7, 2, 'Externa', 'Pipeta Frontline', '2026-10-02', '2026-11-01', 22.10, NULL, '2026-10-22 10:34:15'),
	(4, 2, 3, 'Interna', 'Milbemax', '2026-07-19', '2026-10-17', 4.20, NULL, '2026-10-22 10:34:15');

-- Volcando estructura para tabla sys_veterinaria.encuestas
CREATE TABLE IF NOT EXISTS `encuestas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `cliente_id` int NOT NULL,
  `fecha` date NOT NULL,
  `servicio` enum('Consulta','Vacunación','Cirugía','Hospitalización','Peluquería','Tienda','Atención general') NOT NULL DEFAULT 'Atención general',
  `puntaje` tinyint NOT NULL,
  `comentario` varchar(400) DEFAULT NULL,
  `usuario_id` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fecha` (`fecha`),
  KEY `cliente_id` (`cliente_id`),
  CONSTRAINT `encuestas_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.encuestas: ~0 rows (aproximadamente)
DELETE FROM `encuestas`;

-- Volcando estructura para tabla sys_veterinaria.gastos
CREATE TABLE IF NOT EXISTS `gastos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `fecha` date NOT NULL,
  `concepto` varchar(150) NOT NULL,
  `categoria` enum('Servicios','Planilla','Alquiler','Insumos','Mantenimiento','Impuestos','Otros') NOT NULL DEFAULT 'Otros',
  `monto` decimal(12,2) NOT NULL DEFAULT '0.00',
  `metodo_pago` enum('Efectivo','Tarjeta','Yape/Plin','Transferencia','Otro') NOT NULL DEFAULT 'Efectivo',
  `observaciones` varchar(250) DEFAULT NULL,
  `usuario_id` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fecha` (`fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.gastos: ~0 rows (aproximadamente)
DELETE FROM `gastos`;

-- Volcando estructura para tabla sys_veterinaria.hospitalizaciones
CREATE TABLE IF NOT EXISTS `hospitalizaciones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `mascota_id` int NOT NULL,
  `veterinario_id` int DEFAULT NULL,
  `fecha_ingreso` date NOT NULL,
  `fecha_alta` date DEFAULT NULL,
  `motivo` varchar(200) NOT NULL,
  `jaula` varchar(30) DEFAULT NULL,
  `estado` enum('Internado','Alta','Fallecido') NOT NULL DEFAULT 'Internado',
  `tratamiento` text,
  `costo_dia` decimal(10,2) NOT NULL DEFAULT '0.00',
  `observaciones` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `mascota_id` (`mascota_id`),
  KEY `veterinario_id` (`veterinario_id`),
  KEY `ix_hospitalizaciones_estado` (`estado`),
  CONSTRAINT `hospitalizaciones_ibfk_1` FOREIGN KEY (`mascota_id`) REFERENCES `mascotas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hospitalizaciones_ibfk_2` FOREIGN KEY (`veterinario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.hospitalizaciones: ~3 rows (aproximadamente)
DELETE FROM `hospitalizaciones`;
INSERT INTO `hospitalizaciones` (`id`, `mascota_id`, `veterinario_id`, `fecha_ingreso`, `fecha_alta`, `motivo`, `jaula`, `estado`, `tratamiento`, `costo_dia`, `observaciones`, `created_at`) VALUES
	(1, 6, 2, '2026-10-20', NULL, 'Gastroenteritis hemorrágica', 'J-03', 'Internado', 'Fluidoterapia IV, antiemético, protector gástrico', 90.00, NULL, '2026-10-22 10:34:15'),
	(2, 10, 3, '2026-10-21', NULL, 'Post-operatorio de cálculo vesical', 'J-01', 'Internado', 'Analgesia y antibiótico IV', 110.00, NULL, '2026-10-22 10:34:15'),
	(3, 5, 2, '2026-10-02', '2026-10-06', 'Intoxicación leve', 'J-02', 'Alta', 'Carbón activado y fluidos', 90.00, NULL, '2026-10-22 10:34:15');

-- Volcando estructura para tabla sys_veterinaria.ia_consultas
CREATE TABLE IF NOT EXISTS `ia_consultas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `pregunta` varchar(500) NOT NULL,
  `titulo` varchar(160) DEFAULT NULL,
  `sql_texto` text NOT NULL,
  `grafico` varchar(255) DEFAULT NULL,
  `favorito` tinyint(1) NOT NULL DEFAULT '0',
  `veces` int NOT NULL DEFAULT '1',
  `creado_en` datetime DEFAULT CURRENT_TIMESTAMP,
  `ultimo_uso` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`,`favorito`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.ia_consultas: ~0 rows (aproximadamente)
DELETE FROM `ia_consultas`;

-- Volcando estructura para tabla sys_veterinaria.login_intentos
CREATE TABLE IF NOT EXISTS `login_intentos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ip` varchar(45) NOT NULL,
  `creado` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `ip` (`ip`,`creado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.login_intentos: ~0 rows (aproximadamente)
DELETE FROM `login_intentos`;

-- Volcando estructura para tabla sys_veterinaria.lotes
CREATE TABLE IF NOT EXISTS `lotes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `producto_id` int NOT NULL,
  `lote` varchar(60) NOT NULL,
  `vencimiento` date DEFAULT NULL,
  `cantidad` decimal(12,2) NOT NULL DEFAULT '0.00',
  `cantidad_inicial` decimal(12,2) NOT NULL DEFAULT '0.00',
  `proveedor_id` int DEFAULT NULL,
  `notas` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `compra_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `producto_id` (`producto_id`),
  KEY `vencimiento` (`vencimiento`),
  CONSTRAINT `lotes_ibfk_1` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.lotes: ~0 rows (aproximadamente)
DELETE FROM `lotes`;

-- Volcando estructura para tabla sys_veterinaria.mascotas
CREATE TABLE IF NOT EXISTS `mascotas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `cliente_id` int NOT NULL,
  `nombre` varchar(80) NOT NULL,
  `especie` varchar(40) NOT NULL DEFAULT 'Perro',
  `raza` varchar(80) DEFAULT NULL,
  `sexo` enum('Macho','Hembra') NOT NULL DEFAULT 'Macho',
  `fecha_nacimiento` date DEFAULT NULL,
  `color` varchar(60) DEFAULT NULL,
  `peso` decimal(6,2) DEFAULT NULL,
  `microchip` varchar(40) DEFAULT NULL,
  `esterilizado` tinyint(1) NOT NULL DEFAULT '0',
  `alergias` text,
  `notas` text,
  `foto` varchar(120) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `cliente_id` (`cliente_id`),
  KEY `nombre` (`nombre`),
  CONSTRAINT `mascotas_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.mascotas: ~12 rows (aproximadamente)
DELETE FROM `mascotas`;
INSERT INTO `mascotas` (`id`, `cliente_id`, `nombre`, `especie`, `raza`, `sexo`, `fecha_nacimiento`, `color`, `peso`, `microchip`, `esterilizado`, `alergias`, `notas`, `foto`, `activo`, `created_at`) VALUES
	(1, 1, 'Max', 'Perro', 'Labrador', 'Macho', '2020-03-12', 'Dorado', 28.50, NULL, 1, '', NULL, NULL, 1, '2026-10-22 10:34:15'),
	(2, 1, 'Luna', 'Gato', 'Siamés', 'Hembra', '2021-07-01', 'Crema', 4.20, NULL, 1, '', NULL, NULL, 1, '2026-10-22 10:34:15'),
	(3, 2, 'Rocky', 'Perro', 'Bulldog Francés', 'Macho', '2019-11-20', 'Atigrado', 12.80, NULL, 0, 'Alergia a pollo', NULL, NULL, 1, '2026-10-22 10:34:15'),
	(4, 3, 'Mía', 'Gato', 'Persa', 'Hembra', '2022-02-14', 'Blanco', 3.90, NULL, 1, '', NULL, NULL, 1, '2026-10-22 10:34:15'),
	(5, 3, 'Toby', 'Perro', 'Beagle', 'Macho', '2018-05-30', 'Tricolor', 14.20, NULL, 0, '', NULL, NULL, 1, '2026-10-22 10:34:15'),
	(6, 4, 'Thor', 'Perro', 'Pastor Alemán', 'Macho', '2021-01-10', 'Negro/Fuego', 34.00, NULL, 0, '', NULL, NULL, 1, '2026-10-22 10:34:15'),
	(7, 5, 'Nala', 'Perro', 'Golden Retriever', 'Hembra', '2023-04-22', 'Dorado claro', 22.10, NULL, 0, '', NULL, NULL, 1, '2026-10-22 10:34:15'),
	(8, 5, 'Simba', 'Gato', 'Mestizo', 'Macho', '2020-09-09', 'Naranja', 5.00, NULL, 1, '', NULL, NULL, 1, '2026-10-22 10:34:15'),
	(9, 6, 'Coco', 'Ave', 'Cacatúa', 'Macho', '2019-06-15', 'Blanco', 0.45, NULL, 0, '', NULL, NULL, 1, '2026-10-22 10:34:15'),
	(10, 7, 'Bruno', 'Perro', 'Schnauzer', 'Macho', '2017-12-01', 'Sal y pimienta', 9.60, NULL, 0, '', NULL, NULL, 1, '2026-10-22 10:34:15'),
	(11, 8, 'Pelusa', 'Conejo', 'Cabeza de León', 'Hembra', '2023-08-18', 'Gris', 1.80, NULL, 0, '', NULL, NULL, 1, '2026-10-22 10:34:15'),
	(12, 8, 'Kira', 'Perro', 'Husky Siberiano', 'Hembra', '2022-10-05', 'Gris/Blanco', 21.30, NULL, 1, '', NULL, NULL, 1, '2026-10-22 10:34:15');

-- Volcando estructura para tabla sys_veterinaria.movimientos_stock
CREATE TABLE IF NOT EXISTS `movimientos_stock` (
  `id` int NOT NULL AUTO_INCREMENT,
  `producto_id` int NOT NULL,
  `fecha` datetime NOT NULL,
  `tipo` enum('Compra','Venta','Anulación','Ajuste','Eliminación compra') NOT NULL,
  `cantidad` decimal(10,2) NOT NULL,
  `stock_final` decimal(10,2) NOT NULL,
  `referencia` varchar(120) DEFAULT NULL,
  `usuario_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `producto_id` (`producto_id`),
  KEY `fecha` (`fecha`),
  CONSTRAINT `movimientos_stock_ibfk_1` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.movimientos_stock: ~0 rows (aproximadamente)
DELETE FROM `movimientos_stock`;

-- Volcando estructura para tabla sys_veterinaria.pagos_cliente
CREATE TABLE IF NOT EXISTS `pagos_cliente` (
  `id` int NOT NULL AUTO_INCREMENT,
  `venta_id` int NOT NULL,
  `fecha` datetime NOT NULL,
  `monto` decimal(12,2) NOT NULL,
  `metodo_pago` enum('Efectivo','Tarjeta','Yape/Plin','Transferencia','Otro') NOT NULL DEFAULT 'Efectivo',
  `observaciones` varchar(250) DEFAULT NULL,
  `usuario_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fecha` (`fecha`),
  KEY `venta_id` (`venta_id`),
  CONSTRAINT `pagos_cliente_ibfk_1` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.pagos_cliente: ~0 rows (aproximadamente)
DELETE FROM `pagos_cliente`;

-- Volcando estructura para tabla sys_veterinaria.peluqueria
CREATE TABLE IF NOT EXISTS `peluqueria` (
  `id` int NOT NULL AUTO_INCREMENT,
  `mascota_id` int NOT NULL,
  `servicio` varchar(120) NOT NULL,
  `fecha` date NOT NULL,
  `hora` time DEFAULT NULL,
  `groomer` varchar(80) DEFAULT NULL,
  `precio` decimal(10,2) NOT NULL DEFAULT '0.00',
  `estado` enum('Pendiente','En proceso','Terminado','Entregado','Cancelado') NOT NULL DEFAULT 'Pendiente',
  `observaciones` varchar(250) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `mascota_id` (`mascota_id`),
  KEY `fecha` (`fecha`),
  CONSTRAINT `peluqueria_ibfk_1` FOREIGN KEY (`mascota_id`) REFERENCES `mascotas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.peluqueria: ~5 rows (aproximadamente)
DELETE FROM `peluqueria`;
INSERT INTO `peluqueria` (`id`, `mascota_id`, `servicio`, `fecha`, `hora`, `groomer`, `precio`, `estado`, `observaciones`, `created_at`) VALUES
	(1, 1, 'Baño y corte', '2026-10-22', '10:00:00', 'Ana Ríos', 55.00, 'En proceso', NULL, '2026-10-22 10:34:15'),
	(2, 10, 'Corte schnauzer', '2026-10-22', '11:30:00', 'Ana Ríos', 60.00, 'Pendiente', NULL, '2026-10-22 10:34:15'),
	(3, 12, 'Baño medicado', '2026-10-22', '15:00:00', 'Luis Peña', 70.00, 'Pendiente', NULL, '2026-10-22 10:34:15'),
	(4, 7, 'Baño y cepillado', '2026-10-19', '09:30:00', 'Ana Ríos', 50.00, 'Entregado', NULL, '2026-10-22 10:34:15'),
	(5, 3, 'Baño y corte de uñas', '2026-10-16', '12:00:00', 'Luis Peña', 40.00, 'Entregado', NULL, '2026-10-22 10:34:15');

-- Volcando estructura para tabla sys_veterinaria.planes_salud
CREATE TABLE IF NOT EXISTS `planes_salud` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `precio` decimal(12,2) NOT NULL DEFAULT '0.00',
  `duracion_meses` int NOT NULL DEFAULT '12',
  `descuento` decimal(5,2) NOT NULL DEFAULT '0.00',
  `beneficios` text,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.planes_salud: ~0 rows (aproximadamente)
DELETE FROM `planes_salud`;

-- Volcando estructura para tabla sys_veterinaria.productos
CREATE TABLE IF NOT EXISTS `productos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `codigo` varchar(40) DEFAULT NULL,
  `nombre` varchar(150) NOT NULL,
  `categoria_id` int DEFAULT NULL,
  `tipo` enum('Producto','Servicio') NOT NULL DEFAULT 'Producto',
  `unidad` varchar(20) NOT NULL DEFAULT 'UND',
  `precio_compra` decimal(10,2) NOT NULL DEFAULT '0.00',
  `precio_venta` decimal(10,2) NOT NULL DEFAULT '0.00',
  `stock` decimal(10,2) NOT NULL DEFAULT '0.00',
  `stock_minimo` decimal(10,2) NOT NULL DEFAULT '0.00',
  `vencimiento` date DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `categoria_id` (`categoria_id`),
  KEY `codigo` (`codigo`),
  KEY `nombre` (`nombre`),
  CONSTRAINT `productos_ibfk_1` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.productos: ~15 rows (aproximadamente)
DELETE FROM `productos`;
INSERT INTO `productos` (`id`, `codigo`, `nombre`, `categoria_id`, `tipo`, `unidad`, `precio_compra`, `precio_venta`, `stock`, `stock_minimo`, `vencimiento`, `activo`, `created_at`) VALUES
	(1, 'SRV-001', 'Consulta general', 1, 'Servicio', 'SRV', 0.00, 50.00, 0.00, 0.00, NULL, 1, '2026-10-22 10:34:15'),
	(2, 'SRV-002', 'Vacuna Quíntuple canina', 1, 'Servicio', 'SRV', 0.00, 60.00, 0.00, 0.00, NULL, 1, '2026-10-22 10:34:15'),
	(3, 'SRV-003', 'Vacuna Triple felina', 1, 'Servicio', 'SRV', 0.00, 55.00, 0.00, 0.00, NULL, 1, '2026-10-22 10:34:15'),
	(4, 'SRV-004', 'Vacuna Antirrábica', 1, 'Servicio', 'SRV', 0.00, 35.00, 0.00, 0.00, NULL, 1, '2026-10-22 10:34:15'),
	(5, 'SRV-005', 'Desparasitación interna', 1, 'Servicio', 'SRV', 0.00, 25.00, 0.00, 0.00, NULL, 1, '2026-10-22 10:34:15'),
	(6, 'SRV-006', 'Baño y corte', 5, 'Servicio', 'SRV', 0.00, 45.00, 0.00, 0.00, NULL, 1, '2026-10-22 10:34:15'),
	(7, 'SRV-007', 'Cirugía de esterilización', 1, 'Servicio', 'SRV', 0.00, 250.00, 0.00, 0.00, NULL, 1, '2026-10-22 10:34:15'),
	(8, 'ALI-001', 'Alimento Premium Perro 15kg', 2, 'Producto', 'UND', 140.00, 189.00, 12.00, 5.00, NULL, 1, '2026-10-22 10:34:15'),
	(9, 'ALI-002', 'Alimento Gato Adulto 7kg', 2, 'Producto', 'UND', 95.00, 129.00, 3.00, 5.00, NULL, 1, '2026-10-22 10:34:15'),
	(10, 'FAR-001', 'Antipulgas Pipeta', 3, 'Producto', 'UND', 28.00, 45.00, 20.00, 6.00, NULL, 1, '2026-10-22 10:34:15'),
	(11, 'HIG-001', 'Shampoo medicado 250ml', 5, 'Producto', 'UND', 22.00, 38.00, 4.00, 6.00, NULL, 1, '2026-10-22 10:34:15'),
	(12, 'ACC-001', 'Collar isabelino', 4, 'Producto', 'UND', 14.00, 25.00, 10.00, 3.00, NULL, 1, '2026-10-22 10:34:15'),
	(13, 'HIG-002', 'Arena sanitaria 10kg', 5, 'Producto', 'UND', 28.00, 42.00, 15.00, 5.00, NULL, 1, '2026-10-22 10:34:15'),
	(14, 'ACC-002', 'Juguete mordedor', 4, 'Producto', 'UND', 8.00, 18.00, 25.00, 8.00, NULL, 1, '2026-10-22 10:34:15'),
	(15, 'FAR-002', 'Amoxicilina 250mg (caja)', 3, 'Producto', 'UND', 16.00, 28.00, 30.00, 8.00, NULL, 1, '2026-10-22 10:34:15');

-- Volcando estructura para tabla sys_veterinaria.proveedores
CREATE TABLE IF NOT EXISTS `proveedores` (
  `id` int NOT NULL AUTO_INCREMENT,
  `razon_social` varchar(150) NOT NULL,
  `ruc` varchar(20) DEFAULT NULL,
  `contacto` varchar(100) DEFAULT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `direccion` varchar(200) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.proveedores: ~3 rows (aproximadamente)
DELETE FROM `proveedores`;
INSERT INTO `proveedores` (`id`, `razon_social`, `ruc`, `contacto`, `telefono`, `email`, `direccion`, `activo`, `created_at`) VALUES
	(1, 'Distribuidora VetPharma S.A.C.', '20512345678', 'Carlos Mena', '987654321', 'ventas@vetpharma.pe', 'Av. Industrial 450, Lima', 1, '2026-10-22 10:34:15'),
	(2, 'PetFood Perú E.I.R.L.', '20498765432', 'Rosa Villanueva', '945123789', 'pedidos@petfood.pe', 'Jr. Los Olivos 120, Lima', 1, '2026-10-22 10:34:15'),
	(3, 'Accesorios Mascotas Plus', '20456789123', 'Jorge Díaz', '912345678', 'info@mascotasplus.pe', 'Av. Arequipa 2310, Lima', 1, '2026-10-22 10:34:15');

-- Volcando estructura para tabla sys_veterinaria.suscripciones
CREATE TABLE IF NOT EXISTS `suscripciones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `plan_id` int NOT NULL,
  `mascota_id` int NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL,
  `monto` decimal(12,2) NOT NULL DEFAULT '0.00',
  `estado` enum('Activa','Cancelada') NOT NULL DEFAULT 'Activa',
  `observaciones` varchar(255) DEFAULT NULL,
  `usuario_id` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `mascota_id` (`mascota_id`),
  KEY `fecha_fin` (`fecha_fin`),
  KEY `plan_id` (`plan_id`),
  KEY `ix_suscripciones_estado` (`estado`),
  CONSTRAINT `suscripciones_ibfk_1` FOREIGN KEY (`plan_id`) REFERENCES `planes_salud` (`id`),
  CONSTRAINT `suscripciones_ibfk_2` FOREIGN KEY (`mascota_id`) REFERENCES `mascotas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.suscripciones: ~0 rows (aproximadamente)
DELETE FROM `suscripciones`;

-- Volcando estructura para tabla sys_veterinaria.usuarios
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(120) NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(120) DEFAULT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `rol` enum('admin','veterinario','recepcion','cajero') NOT NULL DEFAULT 'recepcion',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `ultimo_acceso` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario` (`usuario`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.usuarios: ~4 rows (aproximadamente)
DELETE FROM `usuarios`;
INSERT INTO `usuarios` (`id`, `nombre`, `usuario`, `password`, `email`, `telefono`, `rol`, `activo`, `ultimo_acceso`, `created_at`) VALUES
	(1, 'Administrador', 'admin', '$2y$10$6LRoYHxdElBjQppIRJMchuMtmnOZ0yq9CpZst13My3W0531q3fnIa', 'admin@vetcare.com', NULL, 'admin', 1, '2026-10-22 16:49:12', '2026-10-22 10:34:15'),
	(2, 'Dra. Camila Rojas', 'camila', '$2y$10$7NxbFq9AxEMaJ9L55/xFp./XFnlT99YmVIJl3oGlyrKJ77T9sRuyK', 'camila@vetcare.com', NULL, 'veterinario', 1, NULL, '2026-10-22 10:34:15'),
	(3, 'Dr. Martín Salazar', 'martin', '$2y$10$7NxbFq9AxEMaJ9L55/xFp./XFnlT99YmVIJl3oGlyrKJ77T9sRuyK', 'martin@vetcare.com', NULL, 'veterinario', 1, NULL, '2026-10-22 10:34:15'),
	(4, 'Lucía Paredes', 'recepcion', '$2y$10$7NxbFq9AxEMaJ9L55/xFp./XFnlT99YmVIJl3oGlyrKJ77T9sRuyK', 'lucia@vetcare.com', NULL, 'recepcion', 1, NULL, '2026-10-22 10:34:15');

-- Volcando estructura para tabla sys_veterinaria.vacunas
CREATE TABLE IF NOT EXISTS `vacunas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `mascota_id` int NOT NULL,
  `veterinario_id` int DEFAULT NULL,
  `vacuna` varchar(120) NOT NULL,
  `fecha_aplicacion` date NOT NULL,
  `proxima_dosis` date DEFAULT NULL,
  `lote` varchar(40) DEFAULT NULL,
  `observaciones` varchar(250) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `mascota_id` (`mascota_id`),
  KEY `veterinario_id` (`veterinario_id`),
  KEY `proxima_dosis` (`proxima_dosis`),
  CONSTRAINT `vacunas_ibfk_1` FOREIGN KEY (`mascota_id`) REFERENCES `mascotas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `vacunas_ibfk_2` FOREIGN KEY (`veterinario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.vacunas: ~10 rows (aproximadamente)
DELETE FROM `vacunas`;
INSERT INTO `vacunas` (`id`, `mascota_id`, `veterinario_id`, `vacuna`, `fecha_aplicacion`, `proxima_dosis`, `lote`, `observaciones`, `created_at`) VALUES
	(1, 1, 3, 'Antirrábica', '2026-08-25', '2026-10-27', 'L3847', NULL, '2026-10-22 10:34:15'),
	(2, 2, 2, 'Triple felina', '2026-06-19', '2026-11-02', 'L7543', NULL, '2026-10-22 10:34:15'),
	(3, 3, 2, 'Antirrábica', '2026-03-21', '2027-03-21', 'L7849', NULL, '2026-10-22 10:34:15'),
	(4, 4, 2, 'Triple felina', '2026-05-08', '2026-10-27', 'L3249', NULL, '2026-10-22 10:34:15'),
	(5, 5, 2, 'Quíntuple canina', '2025-11-29', '2026-11-29', 'L5436', NULL, '2026-10-22 10:34:15'),
	(6, 6, 2, 'Antirrábica', '2026-04-30', '2026-10-19', 'L0205', NULL, '2026-10-22 10:34:15'),
	(7, 7, 3, 'Antirrábica', '2026-09-01', '2027-09-01', 'L4404', NULL, '2026-10-22 10:34:15'),
	(8, 8, 2, 'Triple felina', '2026-08-13', '2027-08-13', 'L8022', NULL, '2026-10-22 10:34:15'),
	(9, 10, 3, 'Antirrábica', '2026-01-11', '2027-01-11', 'L7614', NULL, '2026-10-22 10:34:15'),
	(10, 12, 2, 'Antirrábica', '2026-02-06', '2027-02-06', 'L8997', NULL, '2026-10-22 10:34:15');

-- Volcando estructura para tabla sys_veterinaria.ventas
CREATE TABLE IF NOT EXISTS `ventas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `numero` varchar(20) NOT NULL,
  `cliente_id` int DEFAULT NULL,
  `mascota_id` int DEFAULT NULL,
  `usuario_id` int DEFAULT NULL,
  `fecha` datetime NOT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `descuento` decimal(12,2) NOT NULL DEFAULT '0.00',
  `impuesto` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `saldo` decimal(12,2) NOT NULL DEFAULT '0.00',
  `metodo_pago` enum('Efectivo','Tarjeta','Yape/Plin','Transferencia','Otro','Crédito') NOT NULL DEFAULT 'Efectivo',
  `estado` enum('Pagada','Anulada') NOT NULL DEFAULT 'Pagada',
  `observaciones` varchar(250) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cliente_id` (`cliente_id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `fecha` (`fecha`),
  KEY `ix_ventas_estado` (`estado`),
  CONSTRAINT `ventas_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ventas_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=71 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.ventas: ~70 rows (aproximadamente)
DELETE FROM `ventas`;
INSERT INTO `ventas` (`id`, `numero`, `cliente_id`, `mascota_id`, `usuario_id`, `fecha`, `subtotal`, `descuento`, `impuesto`, `total`, `saldo`, `metodo_pago`, `estado`, `observaciones`) VALUES
	(1, 'V001-000001', 2, NULL, 4, '2026-10-08 05:26:15', 81.36, 0.00, 14.64, 96.00, 0.00, 'Tarjeta', 'Pagada', NULL),
	(2, 'V001-000002', 4, NULL, 1, '2026-04-21 21:45:15', 38.14, 0.00, 6.86, 45.00, 0.00, 'Efectivo', 'Pagada', NULL),
	(3, 'V001-000003', 8, NULL, 4, '2026-10-13 21:27:15', 38.14, 0.00, 6.86, 45.00, 0.00, 'Tarjeta', 'Pagada', NULL),
	(4, 'V001-000004', 3, NULL, 1, '2026-05-23 01:20:15', 88.98, 0.00, 16.02, 105.00, 0.00, 'Yape/Plin', 'Pagada', NULL),
	(5, 'V001-000005', 7, NULL, 4, '2026-10-22 02:07:15', 211.86, 0.00, 38.14, 250.00, 0.00, 'Tarjeta', 'Pagada', NULL),
	(6, 'V001-000006', 2, NULL, 1, '2026-09-18 22:24:15', 38.14, 0.00, 6.86, 45.00, 0.00, 'Tarjeta', 'Pagada', NULL),
	(7, 'V001-000007', 4, NULL, 1, '2026-06-27 21:33:15', 23.73, 0.00, 4.27, 28.00, 0.00, 'Efectivo', 'Pagada', NULL),
	(8, 'V001-000008', 2, NULL, 4, '2026-10-02 02:15:15', 38.14, 0.00, 6.86, 45.00, 0.00, 'Yape/Plin', 'Pagada', NULL),
	(9, 'V001-000009', 8, NULL, 1, '2026-05-12 03:11:15', 15.25, 0.00, 2.75, 18.00, 0.00, 'Efectivo', 'Anulada', NULL),
	(10, 'V001-000010', 4, NULL, 1, '2026-07-24 21:17:15', 147.46, 0.00, 26.54, 174.00, 0.00, 'Tarjeta', 'Pagada', NULL),
	(11, 'V001-000011', 5, NULL, 1, '2026-06-21 22:39:15', 133.05, 0.00, 23.95, 157.00, 0.00, 'Transferencia', 'Pagada', NULL),
	(12, 'V001-000012', 5, NULL, 4, '2026-10-21 00:20:15', 202.54, 0.00, 36.46, 239.00, 0.00, 'Efectivo', 'Pagada', NULL),
	(13, 'V001-000013', 5, NULL, 4, '2026-10-12 03:10:15', 68.64, 0.00, 12.36, 81.00, 0.00, 'Tarjeta', 'Pagada', NULL),
	(14, 'V001-000014', 1, NULL, 4, '2026-07-20 00:49:15', 97.46, 0.00, 17.54, 115.00, 0.00, 'Transferencia', 'Pagada', NULL),
	(15, 'V001-000015', 2, NULL, 1, '2026-07-23 01:18:15', 388.14, 0.00, 69.86, 458.00, 0.00, 'Yape/Plin', 'Pagada', NULL),
	(16, 'V001-000016', 6, NULL, 1, '2026-09-05 04:48:15', 160.17, 0.00, 28.83, 189.00, 0.00, 'Efectivo', 'Pagada', NULL),
	(17, 'V001-000017', 8, NULL, 1, '2026-10-03 22:00:15', 235.59, 0.00, 42.41, 278.00, 0.00, 'Efectivo', 'Pagada', NULL),
	(18, 'V001-000018', 2, NULL, 1, '2026-09-14 01:19:15', 116.95, 0.00, 21.05, 138.00, 0.00, 'Tarjeta', 'Pagada', NULL),
	(19, 'V001-000019', 7, NULL, 4, '2026-10-18 02:10:15', 233.05, 0.00, 41.95, 275.00, 0.00, 'Transferencia', 'Pagada', NULL),
	(20, 'V001-000020', NULL, NULL, 1, '2026-06-02 05:18:15', 198.31, 0.00, 35.69, 234.00, 0.00, 'Yape/Plin', 'Pagada', NULL),
	(21, 'V001-000021', 8, NULL, 4, '2026-09-10 21:17:15', 35.59, 0.00, 6.41, 42.00, 0.00, 'Yape/Plin', 'Pagada', NULL),
	(22, 'V001-000022', 4, NULL, 1, '2026-10-05 21:32:15', 160.17, 0.00, 28.83, 189.00, 0.00, 'Transferencia', 'Pagada', NULL),
	(23, 'V001-000023', 4, NULL, 1, '2026-10-22 00:43:15', 78.81, 0.00, 14.19, 93.00, 0.00, 'Efectivo', 'Pagada', NULL),
	(24, 'V001-000024', 5, NULL, 1, '2026-08-17 04:44:15', 185.59, 0.00, 33.41, 219.00, 0.00, 'Efectivo', 'Pagada', NULL),
	(25, 'V001-000025', NULL, NULL, 1, '2026-10-01 00:59:15', 59.32, 0.00, 10.68, 70.00, 0.00, 'Tarjeta', 'Pagada', NULL),
	(26, 'V001-000026', 7, NULL, 4, '2026-07-23 01:05:15', 283.90, 0.00, 51.10, 335.00, 0.00, 'Efectivo', 'Pagada', NULL),
	(27, 'V001-000027', 1, NULL, 1, '2026-07-09 05:23:15', 79.66, 0.00, 14.34, 94.00, 0.00, 'Efectivo', 'Pagada', NULL),
	(28, 'V001-000028', 5, NULL, 4, '2026-10-01 03:38:15', 21.19, 0.00, 3.81, 25.00, 0.00, 'Yape/Plin', 'Pagada', NULL),
	(29, 'V001-000029', 3, NULL, 4, '2026-07-06 03:53:15', 36.44, 0.00, 6.56, 43.00, 0.00, 'Efectivo', 'Pagada', NULL),
	(30, 'V001-000030', 6, NULL, 4, '2026-08-22 23:02:15', 160.17, 0.00, 28.83, 189.00, 0.00, 'Efectivo', 'Pagada', NULL),
	(31, 'V001-000031', 1, NULL, 1, '2026-09-29 21:27:15', 84.75, 0.00, 15.25, 100.00, 0.00, 'Yape/Plin', 'Pagada', NULL),
	(32, 'V001-000032', 1, NULL, 1, '2026-08-24 21:42:15', 29.66, 0.00, 5.34, 35.00, 0.00, 'Yape/Plin', 'Pagada', NULL),
	(33, 'V001-000033', 4, NULL, 4, '2026-10-22 05:08:15', 46.61, 0.00, 8.39, 55.00, 0.00, 'Transferencia', 'Anulada', NULL),
	(34, 'V001-000034', 2, NULL, 1, '2026-09-11 04:54:15', 76.27, 0.00, 13.73, 90.00, 0.00, 'Efectivo', 'Pagada', NULL),
	(35, 'V001-000035', 8, NULL, 4, '2026-07-21 05:18:15', 53.39, 0.00, 9.61, 63.00, 0.00, 'Tarjeta', 'Pagada', NULL),
	(36, 'V001-000036', 3, NULL, 1, '2026-09-02 04:54:15', 38.14, 0.00, 6.86, 45.00, 0.00, 'Tarjeta', 'Pagada', NULL),
	(37, 'V001-000037', 3, NULL, 1, '2026-09-06 02:20:15', 66.10, 0.00, 11.90, 78.00, 0.00, 'Tarjeta', 'Pagada', NULL),
	(38, 'V001-000038', 7, NULL, 1, '2026-10-21 02:24:15', 67.80, 0.00, 12.20, 80.00, 0.00, 'Yape/Plin', 'Pagada', NULL),
	(39, 'V001-000039', 7, NULL, 1, '2026-09-16 00:11:15', 71.19, 0.00, 12.81, 84.00, 0.00, 'Yape/Plin', 'Pagada', NULL),
	(40, 'V001-000040', 1, NULL, 4, '2026-10-21 05:02:15', 50.85, 0.00, 9.15, 60.00, 0.00, 'Efectivo', 'Pagada', NULL),
	(41, 'V001-000041', 2, NULL, 4, '2026-05-20 03:15:15', 84.75, 0.00, 15.25, 100.00, 0.00, 'Tarjeta', 'Pagada', NULL),
	(42, 'V001-000042', 1, NULL, 1, '2026-05-11 23:25:15', 42.37, 0.00, 7.63, 50.00, 0.00, 'Yape/Plin', 'Pagada', NULL),
	(43, 'V001-000043', 3, NULL, 4, '2026-06-07 23:28:15', 92.37, 0.00, 16.63, 109.00, 0.00, 'Yape/Plin', 'Pagada', NULL),
	(44, 'V001-000044', 4, NULL, 4, '2026-06-11 04:01:15', 36.44, 0.00, 6.56, 43.00, 0.00, 'Efectivo', 'Pagada', NULL),
	(45, 'V001-000045', 2, NULL, 4, '2026-09-21 02:29:15', 109.32, 0.00, 19.68, 129.00, 0.00, 'Yape/Plin', 'Pagada', NULL),
	(46, 'V001-000046', 5, NULL, 1, '2026-09-11 02:06:15', 160.17, 0.00, 28.83, 189.00, 0.00, 'Efectivo', 'Pagada', NULL),
	(47, 'V001-000047', 5, NULL, 1, '2026-10-13 04:58:15', 127.97, 0.00, 23.03, 151.00, 0.00, 'Tarjeta', 'Pagada', NULL),
	(48, 'V001-000048', 6, NULL, 1, '2026-08-23 03:35:15', 198.31, 0.00, 35.69, 234.00, 0.00, 'Efectivo', 'Pagada', NULL),
	(49, 'V001-000049', 1, NULL, 4, '2026-06-20 03:11:15', 59.32, 0.00, 10.68, 70.00, 0.00, 'Yape/Plin', 'Pagada', NULL),
	(50, 'V001-000050', 6, NULL, 4, '2026-07-01 03:28:15', 29.66, 0.00, 5.34, 35.00, 0.00, 'Efectivo', 'Pagada', NULL),
	(51, 'V001-000051', 6, NULL, 4, '2026-10-13 05:01:15', 138.98, 0.00, 25.02, 164.00, 0.00, 'Yape/Plin', 'Pagada', NULL),
	(52, 'V001-000052', 3, NULL, 4, '2026-07-22 05:16:15', 160.17, 0.00, 28.83, 189.00, 0.00, 'Efectivo', 'Pagada', NULL),
	(53, 'V001-000053', 3, NULL, 1, '2026-06-03 22:06:15', 50.85, 0.00, 9.15, 60.00, 0.00, 'Tarjeta', 'Pagada', NULL),
	(54, 'V001-000054', 6, NULL, 1, '2026-10-21 02:24:15', 160.17, 0.00, 28.83, 189.00, 0.00, 'Yape/Plin', 'Pagada', NULL),
	(55, 'V001-000055', NULL, NULL, 1, '2026-06-21 00:08:15', 110.17, 0.00, 19.83, 130.00, 0.00, 'Yape/Plin', 'Pagada', NULL),
	(56, 'V001-000056', 4, NULL, 1, '2026-09-15 03:50:15', 38.14, 0.00, 6.86, 45.00, 0.00, 'Tarjeta', 'Pagada', NULL),
	(57, 'V001-000057', 2, NULL, 4, '2026-06-10 23:47:15', 38.14, 0.00, 6.86, 45.00, 0.00, 'Tarjeta', 'Pagada', NULL),
	(58, 'V001-000058', 1, NULL, 4, '2026-10-19 00:54:15', 211.86, 0.00, 38.14, 250.00, 0.00, 'Yape/Plin', 'Pagada', NULL),
	(59, 'V001-000059', 4, NULL, 1, '2026-10-18 00:07:15', 32.20, 0.00, 5.80, 38.00, 0.00, 'Yape/Plin', 'Pagada', NULL),
	(60, 'V001-000060', 8, NULL, 4, '2026-09-10 03:09:15', 254.24, 0.00, 45.76, 300.00, 0.00, 'Transferencia', 'Pagada', NULL),
	(61, 'V001-000061', 3, NULL, 4, '2026-09-24 02:01:15', 94.07, 0.00, 16.93, 111.00, 0.00, 'Efectivo', 'Pagada', NULL),
	(62, 'V001-000062', 6, NULL, 1, '2026-07-03 01:52:15', 66.10, 0.00, 11.90, 78.00, 0.00, 'Efectivo', 'Pagada', NULL),
	(63, 'V001-000063', 3, NULL, 4, '2026-09-08 22:59:15', 42.37, 0.00, 7.63, 50.00, 0.00, 'Efectivo', 'Pagada', NULL),
	(64, 'V001-000064', 4, NULL, 4, '2026-10-21 04:49:15', 83.05, 0.00, 14.95, 98.00, 0.00, 'Yape/Plin', 'Pagada', NULL),
	(65, 'V001-000065', 5, NULL, 1, '2026-09-17 21:41:15', 211.86, 0.00, 38.14, 250.00, 0.00, 'Efectivo', 'Pagada', NULL),
	(66, 'V001-000066', 6, NULL, 4, '2026-08-24 04:30:15', 80.51, 0.00, 14.49, 95.00, 0.00, 'Efectivo', 'Pagada', NULL),
	(67, 'V001-000067', 4, NULL, 1, '2026-07-30 21:52:15', 98.31, 0.00, 17.69, 116.00, 0.00, 'Transferencia', 'Pagada', NULL),
	(68, 'V001-000068', 6, NULL, 4, '2026-07-30 04:01:15', 42.37, 0.00, 7.63, 50.00, 0.00, 'Yape/Plin', 'Pagada', NULL),
	(69, 'V001-000069', 8, NULL, 1, '2026-09-10 02:18:15', 46.61, 0.00, 8.39, 55.00, 0.00, 'Tarjeta', 'Pagada', NULL),
	(70, 'V001-000070', 6, NULL, 1, '2026-10-02 22:02:15', 32.20, 0.00, 5.80, 38.00, 0.00, 'Yape/Plin', 'Pagada', NULL);

-- Volcando estructura para tabla sys_veterinaria.venta_detalle
CREATE TABLE IF NOT EXISTS `venta_detalle` (
  `id` int NOT NULL AUTO_INCREMENT,
  `venta_id` int NOT NULL,
  `producto_id` int DEFAULT NULL,
  `descripcion` varchar(200) NOT NULL,
  `cantidad` decimal(10,2) NOT NULL,
  `precio` decimal(10,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `venta_id` (`venta_id`),
  KEY `producto_id` (`producto_id`),
  CONSTRAINT `venta_detalle_ibfk_1` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `venta_detalle_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=119 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sys_veterinaria.venta_detalle: ~118 rows (aproximadamente)
DELETE FROM `venta_detalle`;
INSERT INTO `venta_detalle` (`id`, `venta_id`, `producto_id`, `descripcion`, `cantidad`, `precio`, `subtotal`) VALUES
	(1, 1, 2, 'Vacuna Quíntuple canina', 1.00, 60.00, 60.00),
	(2, 1, 14, 'Juguete mordedor', 2.00, 18.00, 36.00),
	(3, 2, 10, 'Antipulgas Pipeta', 1.00, 45.00, 45.00),
	(4, 3, 10, 'Antipulgas Pipeta', 1.00, 45.00, 45.00),
	(5, 4, 1, 'Consulta general', 1.00, 50.00, 50.00),
	(6, 4, 3, 'Vacuna Triple felina', 1.00, 55.00, 55.00),
	(7, 5, 7, 'Cirugía de esterilización', 1.00, 250.00, 250.00),
	(8, 6, 6, 'Baño y corte', 1.00, 45.00, 45.00),
	(9, 7, 15, 'Amoxicilina 250mg (caja)', 1.00, 28.00, 28.00),
	(10, 8, 6, 'Baño y corte', 1.00, 45.00, 45.00),
	(11, 9, 14, 'Juguete mordedor', 1.00, 18.00, 18.00),
	(12, 10, 9, 'Alimento Gato Adulto 7kg', 1.00, 129.00, 129.00),
	(13, 10, 6, 'Baño y corte', 1.00, 45.00, 45.00),
	(14, 11, 15, 'Amoxicilina 250mg (caja)', 1.00, 28.00, 28.00),
	(15, 11, 9, 'Alimento Gato Adulto 7kg', 1.00, 129.00, 129.00),
	(16, 12, 8, 'Alimento Premium Perro 15kg', 1.00, 189.00, 189.00),
	(17, 12, 1, 'Consulta general', 1.00, 50.00, 50.00),
	(18, 13, 12, 'Collar isabelino', 1.00, 25.00, 25.00),
	(19, 13, 15, 'Amoxicilina 250mg (caja)', 2.00, 28.00, 56.00),
	(20, 14, 2, 'Vacuna Quíntuple canina', 1.00, 60.00, 60.00),
	(21, 14, 3, 'Vacuna Triple felina', 1.00, 55.00, 55.00),
	(22, 15, 4, 'Vacuna Antirrábica', 1.00, 35.00, 35.00),
	(23, 15, 8, 'Alimento Premium Perro 15kg', 2.00, 189.00, 378.00),
	(24, 15, 6, 'Baño y corte', 1.00, 45.00, 45.00),
	(25, 16, 9, 'Alimento Gato Adulto 7kg', 1.00, 129.00, 129.00),
	(26, 16, 2, 'Vacuna Quíntuple canina', 1.00, 60.00, 60.00),
	(27, 17, 7, 'Cirugía de esterilización', 1.00, 250.00, 250.00),
	(28, 17, 15, 'Amoxicilina 250mg (caja)', 1.00, 28.00, 28.00),
	(29, 18, 6, 'Baño y corte', 1.00, 45.00, 45.00),
	(30, 18, 3, 'Vacuna Triple felina', 1.00, 55.00, 55.00),
	(31, 18, 11, 'Shampoo medicado 250ml', 1.00, 38.00, 38.00),
	(32, 19, 7, 'Cirugía de esterilización', 1.00, 250.00, 250.00),
	(33, 19, 5, 'Desparasitación interna', 1.00, 25.00, 25.00),
	(34, 20, 10, 'Antipulgas Pipeta', 1.00, 45.00, 45.00),
	(35, 20, 8, 'Alimento Premium Perro 15kg', 1.00, 189.00, 189.00),
	(36, 21, 13, 'Arena sanitaria 10kg', 1.00, 42.00, 42.00),
	(37, 22, 2, 'Vacuna Quíntuple canina', 1.00, 60.00, 60.00),
	(38, 22, 9, 'Alimento Gato Adulto 7kg', 1.00, 129.00, 129.00),
	(39, 23, 3, 'Vacuna Triple felina', 1.00, 55.00, 55.00),
	(40, 23, 11, 'Shampoo medicado 250ml', 1.00, 38.00, 38.00),
	(41, 24, 9, 'Alimento Gato Adulto 7kg', 1.00, 129.00, 129.00),
	(42, 24, 10, 'Antipulgas Pipeta', 2.00, 45.00, 90.00),
	(43, 25, 5, 'Desparasitación interna', 1.00, 25.00, 25.00),
	(44, 25, 6, 'Baño y corte', 1.00, 45.00, 45.00),
	(45, 26, 4, 'Vacuna Antirrábica', 1.00, 35.00, 35.00),
	(46, 26, 1, 'Consulta general', 1.00, 50.00, 50.00),
	(47, 26, 7, 'Cirugía de esterilización', 1.00, 250.00, 250.00),
	(48, 27, 15, 'Amoxicilina 250mg (caja)', 2.00, 28.00, 56.00),
	(49, 27, 11, 'Shampoo medicado 250ml', 1.00, 38.00, 38.00),
	(50, 28, 12, 'Collar isabelino', 1.00, 25.00, 25.00),
	(51, 29, 12, 'Collar isabelino', 1.00, 25.00, 25.00),
	(52, 29, 14, 'Juguete mordedor', 1.00, 18.00, 18.00),
	(53, 30, 8, 'Alimento Premium Perro 15kg', 1.00, 189.00, 189.00),
	(54, 31, 10, 'Antipulgas Pipeta', 1.00, 45.00, 45.00),
	(55, 31, 3, 'Vacuna Triple felina', 1.00, 55.00, 55.00),
	(56, 32, 4, 'Vacuna Antirrábica', 1.00, 35.00, 35.00),
	(57, 33, 3, 'Vacuna Triple felina', 1.00, 55.00, 55.00),
	(58, 34, 4, 'Vacuna Antirrábica', 1.00, 35.00, 35.00),
	(59, 34, 3, 'Vacuna Triple felina', 1.00, 55.00, 55.00),
	(60, 35, 14, 'Juguete mordedor', 1.00, 18.00, 18.00),
	(61, 35, 6, 'Baño y corte', 1.00, 45.00, 45.00),
	(62, 36, 6, 'Baño y corte', 1.00, 45.00, 45.00),
	(63, 37, 14, 'Juguete mordedor', 2.00, 18.00, 36.00),
	(64, 37, 13, 'Arena sanitaria 10kg', 1.00, 42.00, 42.00),
	(65, 38, 4, 'Vacuna Antirrábica', 1.00, 35.00, 35.00),
	(66, 38, 6, 'Baño y corte', 1.00, 45.00, 45.00),
	(67, 39, 13, 'Arena sanitaria 10kg', 2.00, 42.00, 84.00),
	(68, 40, 4, 'Vacuna Antirrábica', 1.00, 35.00, 35.00),
	(69, 40, 12, 'Collar isabelino', 1.00, 25.00, 25.00),
	(70, 41, 1, 'Consulta general', 1.00, 50.00, 50.00),
	(71, 41, 5, 'Desparasitación interna', 1.00, 25.00, 25.00),
	(72, 41, 12, 'Collar isabelino', 1.00, 25.00, 25.00),
	(73, 42, 1, 'Consulta general', 1.00, 50.00, 50.00),
	(74, 43, 13, 'Arena sanitaria 10kg', 2.00, 42.00, 84.00),
	(75, 43, 5, 'Desparasitación interna', 1.00, 25.00, 25.00),
	(76, 44, 14, 'Juguete mordedor', 1.00, 18.00, 18.00),
	(77, 44, 12, 'Collar isabelino', 1.00, 25.00, 25.00),
	(78, 45, 9, 'Alimento Gato Adulto 7kg', 1.00, 129.00, 129.00),
	(79, 46, 8, 'Alimento Premium Perro 15kg', 1.00, 189.00, 189.00),
	(80, 47, 2, 'Vacuna Quíntuple canina', 1.00, 60.00, 60.00),
	(81, 47, 4, 'Vacuna Antirrábica', 1.00, 35.00, 35.00),
	(82, 47, 15, 'Amoxicilina 250mg (caja)', 2.00, 28.00, 56.00),
	(83, 48, 8, 'Alimento Premium Perro 15kg', 1.00, 189.00, 189.00),
	(84, 48, 10, 'Antipulgas Pipeta', 1.00, 45.00, 45.00),
	(85, 49, 6, 'Baño y corte', 1.00, 45.00, 45.00),
	(86, 49, 5, 'Desparasitación interna', 1.00, 25.00, 25.00),
	(87, 50, 4, 'Vacuna Antirrábica', 1.00, 35.00, 35.00),
	(88, 51, 4, 'Vacuna Antirrábica', 1.00, 35.00, 35.00),
	(89, 51, 9, 'Alimento Gato Adulto 7kg', 1.00, 129.00, 129.00),
	(90, 52, 8, 'Alimento Premium Perro 15kg', 1.00, 189.00, 189.00),
	(91, 53, 2, 'Vacuna Quíntuple canina', 1.00, 60.00, 60.00),
	(92, 54, 8, 'Alimento Premium Perro 15kg', 1.00, 189.00, 189.00),
	(93, 55, 6, 'Baño y corte', 1.00, 45.00, 45.00),
	(94, 55, 4, 'Vacuna Antirrábica', 1.00, 35.00, 35.00),
	(95, 55, 1, 'Consulta general', 1.00, 50.00, 50.00),
	(96, 56, 10, 'Antipulgas Pipeta', 1.00, 45.00, 45.00),
	(97, 57, 10, 'Antipulgas Pipeta', 1.00, 45.00, 45.00),
	(98, 58, 7, 'Cirugía de esterilización', 1.00, 250.00, 250.00),
	(99, 59, 11, 'Shampoo medicado 250ml', 1.00, 38.00, 38.00),
	(100, 60, 7, 'Cirugía de esterilización', 1.00, 250.00, 250.00),
	(101, 60, 1, 'Consulta general', 1.00, 50.00, 50.00),
	(102, 61, 11, 'Shampoo medicado 250ml', 2.00, 38.00, 76.00),
	(103, 61, 4, 'Vacuna Antirrábica', 1.00, 35.00, 35.00),
	(104, 62, 2, 'Vacuna Quíntuple canina', 1.00, 60.00, 60.00),
	(105, 62, 14, 'Juguete mordedor', 1.00, 18.00, 18.00),
	(106, 63, 1, 'Consulta general', 1.00, 50.00, 50.00),
	(107, 64, 15, 'Amoxicilina 250mg (caja)', 1.00, 28.00, 28.00),
	(108, 64, 6, 'Baño y corte', 1.00, 45.00, 45.00),
	(109, 64, 12, 'Collar isabelino', 1.00, 25.00, 25.00),
	(110, 65, 7, 'Cirugía de esterilización', 1.00, 250.00, 250.00),
	(111, 66, 6, 'Baño y corte', 1.00, 45.00, 45.00),
	(112, 66, 1, 'Consulta general', 1.00, 50.00, 50.00),
	(113, 67, 12, 'Collar isabelino', 1.00, 25.00, 25.00),
	(114, 67, 14, 'Juguete mordedor', 2.00, 18.00, 36.00),
	(115, 67, 3, 'Vacuna Triple felina', 1.00, 55.00, 55.00),
	(116, 68, 1, 'Consulta general', 1.00, 50.00, 50.00),
	(117, 69, 3, 'Vacuna Triple felina', 1.00, 55.00, 55.00),
	(118, 70, 11, 'Shampoo medicado 250ml', 1.00, 38.00, 38.00);

-- Volcando estructura para vista sys_veterinaria.v_ia_citas
-- Creando tabla temporal para superar errores de dependencia de VIEW
CREATE TABLE `v_ia_citas` (
	`cita_id` INT NOT NULL,
	`fecha` DATE NOT NULL,
	`hora` TIME NOT NULL,
	`tipo` ENUM('Consulta','Vacunación','Desparasitación','Peluquería','Cirugía','Control','Emergencia') NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`motivo` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
	`estado` ENUM('Programada','Confirmada','Atendida','Cancelada','No asistió') NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`mascota` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`especie` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`cliente` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`veterinario` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci'
) ENGINE=MyISAM;

-- Volcando estructura para vista sys_veterinaria.v_ia_clientes
-- Creando tabla temporal para superar errores de dependencia de VIEW
CREATE TABLE `v_ia_clientes` (
	`cliente_id` INT NULL,
	`cliente` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
	`tipo_doc` ENUM('DNI','RUC','CE','PASAPORTE','OTRO') NULL COLLATE 'utf8mb4_0900_ai_ci',
	`num_doc` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
	`telefono` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
	`email` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
	`direccion` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
	`activo` TINYINT(1) NULL,
	`fecha_registro` DATE NULL,
	`num_mascotas` BIGINT NULL,
	`num_compras` BIGINT NULL,
	`total_comprado` DECIMAL(34,2) NULL,
	`ultima_compra` DATETIME NULL,
	`saldo_por_cobrar` DECIMAL(34,2) NULL
) ENGINE=MyISAM;

-- Volcando estructura para vista sys_veterinaria.v_ia_compras
-- Creando tabla temporal para superar errores de dependencia de VIEW
CREATE TABLE `v_ia_compras` (
	`compra_id` INT NOT NULL,
	`fecha` DATE NOT NULL,
	`documento` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
	`proveedor` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
	`producto` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`cantidad` DECIMAL(10,2) NOT NULL,
	`costo_unitario` DECIMAL(10,2) NOT NULL,
	`total` DECIMAL(12,2) NOT NULL
) ENGINE=MyISAM;

-- Volcando estructura para vista sys_veterinaria.v_ia_consultas
-- Creando tabla temporal para superar errores de dependencia de VIEW
CREATE TABLE `v_ia_consultas` (
	`consulta_id` INT NOT NULL,
	`fecha` DATE NOT NULL,
	`motivo` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`diagnostico` TEXT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`tratamiento` TEXT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`peso` DECIMAL(6,2) NULL,
	`temperatura` DECIMAL(4,1) NULL,
	`costo` DECIMAL(10,2) NOT NULL,
	`proximo_control` DATE NULL,
	`mascota` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`especie` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`cliente` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`veterinario` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci'
) ENGINE=MyISAM;

-- Volcando estructura para vista sys_veterinaria.v_ia_desparasitaciones
-- Creando tabla temporal para superar errores de dependencia de VIEW
CREATE TABLE `v_ia_desparasitaciones` (
	`desparasitacion_id` INT NOT NULL,
	`tipo` ENUM('Interna','Externa','Ambas') NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`producto` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`fecha` DATE NOT NULL,
	`proxima_dosis` DATE NULL,
	`mascota` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`especie` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`cliente` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci'
) ENGINE=MyISAM;

-- Volcando estructura para vista sys_veterinaria.v_ia_detalle_ventas
-- Creando tabla temporal para superar errores de dependencia de VIEW
CREATE TABLE `v_ia_detalle_ventas` (
	`venta_id` INT NOT NULL,
	`fecha` DATETIME NOT NULL,
	`dia` DATE NULL,
	`item` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`tipo` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`categoria` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`cantidad` DECIMAL(10,2) NOT NULL,
	`precio_unitario` DECIMAL(10,2) NOT NULL,
	`importe` DECIMAL(12,2) NOT NULL,
	`utilidad` DECIMAL(21,4) NOT NULL,
	`estado_venta` ENUM('Pagada','Anulada') NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`metodo_pago` ENUM('Efectivo','Tarjeta','Yape/Plin','Transferencia','Otro','Crédito') NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`cliente` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`vendedor` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci'
) ENGINE=MyISAM;

-- Volcando estructura para vista sys_veterinaria.v_ia_gastos
-- Creando tabla temporal para superar errores de dependencia de VIEW
CREATE TABLE `v_ia_gastos` (
	`gasto_id` INT NOT NULL,
	`fecha` DATE NOT NULL,
	`concepto` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`categoria` ENUM('Servicios','Planilla','Alquiler','Insumos','Mantenimiento','Impuestos','Otros') NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`monto` DECIMAL(12,2) NOT NULL,
	`metodo_pago` ENUM('Efectivo','Tarjeta','Yape/Plin','Transferencia','Otro') NOT NULL COLLATE 'utf8mb4_0900_ai_ci'
) ENGINE=MyISAM;

-- Volcando estructura para vista sys_veterinaria.v_ia_hospitalizaciones
-- Creando tabla temporal para superar errores de dependencia de VIEW
CREATE TABLE `v_ia_hospitalizaciones` (
	`hospitalizacion_id` INT NOT NULL,
	`fecha_ingreso` DATE NOT NULL,
	`fecha_alta` DATE NULL,
	`motivo` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`jaula` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
	`estado` ENUM('Internado','Alta','Fallecido') NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`costo_dia` DECIMAL(10,2) NOT NULL,
	`dias` BIGINT NULL,
	`costo_estimado` DECIMAL(19,2) NULL,
	`mascota` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`especie` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`cliente` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci'
) ENGINE=MyISAM;

-- Volcando estructura para vista sys_veterinaria.v_ia_mascotas
-- Creando tabla temporal para superar errores de dependencia de VIEW
CREATE TABLE `v_ia_mascotas` (
	`mascota_id` INT NOT NULL,
	`mascota` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`especie` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`raza` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
	`sexo` ENUM('Macho','Hembra') NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`fecha_nacimiento` DATE NULL,
	`edad_anios` BIGINT NULL,
	`color` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
	`peso` DECIMAL(6,2) NULL,
	`esterilizado` TINYINT(1) NOT NULL,
	`microchip` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
	`alergias` TEXT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`cliente` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`telefono_cliente` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
	`activo` TINYINT(1) NOT NULL,
	`fecha_registro` DATE NULL
) ENGINE=MyISAM;

-- Volcando estructura para vista sys_veterinaria.v_ia_movimientos_stock
-- Creando tabla temporal para superar errores de dependencia de VIEW
CREATE TABLE `v_ia_movimientos_stock` (
	`fecha` DATETIME NOT NULL,
	`producto` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`tipo` ENUM('Compra','Venta','Anulación','Ajuste','Eliminación compra') NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`cantidad` DECIMAL(10,2) NOT NULL,
	`stock_final` DECIMAL(10,2) NOT NULL,
	`referencia` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci'
) ENGINE=MyISAM;

-- Volcando estructura para vista sys_veterinaria.v_ia_oportunidades
-- Creando tabla temporal para superar errores de dependencia de VIEW
CREATE TABLE `v_ia_oportunidades` (
	`oportunidad_id` INT NOT NULL,
	`titulo` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`cliente` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`valor` DECIMAL(12,2) NOT NULL,
	`etapa` ENUM('Nuevo','Contactado','Propuesta','Negociación','Ganado','Perdido') NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`probabilidad` TINYINT NOT NULL,
	`fecha_cierre` DATE NULL,
	`origen` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
	`fecha_creacion` DATE NULL
) ENGINE=MyISAM;

-- Volcando estructura para vista sys_veterinaria.v_ia_peluqueria
-- Creando tabla temporal para superar errores de dependencia de VIEW
CREATE TABLE `v_ia_peluqueria` (
	`servicio_id` INT NOT NULL,
	`servicio` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`fecha` DATE NOT NULL,
	`hora` TIME NULL,
	`groomer` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
	`precio` DECIMAL(10,2) NOT NULL,
	`estado` ENUM('Pendiente','En proceso','Terminado','Entregado','Cancelado') NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`mascota` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`especie` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`cliente` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci'
) ENGINE=MyISAM;

-- Volcando estructura para vista sys_veterinaria.v_ia_productos
-- Creando tabla temporal para superar errores de dependencia de VIEW
CREATE TABLE `v_ia_productos` (
	`producto_id` INT NOT NULL,
	`codigo` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
	`producto` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`tipo` ENUM('Producto','Servicio') NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`categoria` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`unidad` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`precio_compra` DECIMAL(10,2) NOT NULL,
	`precio_venta` DECIMAL(10,2) NOT NULL,
	`margen_unitario` DECIMAL(11,2) NOT NULL,
	`stock` DECIMAL(10,2) NOT NULL,
	`stock_minimo` DECIMAL(10,2) NOT NULL,
	`stock_bajo` INT NOT NULL,
	`vencimiento` DATE NULL,
	`valor_costo` DECIMAL(20,4) NOT NULL,
	`valor_venta` DECIMAL(20,4) NOT NULL,
	`activo` TINYINT(1) NOT NULL
) ENGINE=MyISAM;

-- Volcando estructura para vista sys_veterinaria.v_ia_vacunas
-- Creando tabla temporal para superar errores de dependencia de VIEW
CREATE TABLE `v_ia_vacunas` (
	`vacuna_id` INT NOT NULL,
	`vacuna` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`fecha_aplicacion` DATE NOT NULL,
	`proxima_dosis` DATE NULL,
	`lote` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
	`mascota` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`especie` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`cliente` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`telefono_cliente` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
	`veterinario` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci'
) ENGINE=MyISAM;

-- Volcando estructura para vista sys_veterinaria.v_ia_ventas
-- Creando tabla temporal para superar errores de dependencia de VIEW
CREATE TABLE `v_ia_ventas` (
	`venta_id` INT NOT NULL,
	`numero` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`fecha` DATETIME NOT NULL,
	`dia` DATE NULL,
	`cliente` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`mascota` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
	`vendedor` VARCHAR(1) NULL COLLATE 'utf8mb4_0900_ai_ci',
	`subtotal` DECIMAL(12,2) NOT NULL,
	`descuento` DECIMAL(12,2) NOT NULL,
	`impuesto` DECIMAL(12,2) NOT NULL,
	`total` DECIMAL(12,2) NOT NULL,
	`saldo` DECIMAL(12,2) NOT NULL,
	`metodo_pago` ENUM('Efectivo','Tarjeta','Yape/Plin','Transferencia','Otro','Crédito') NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`estado` ENUM('Pagada','Anulada') NOT NULL COLLATE 'utf8mb4_0900_ai_ci'
) ENGINE=MyISAM;

-- Eliminando tabla temporal y crear estructura final de VIEW
DROP TABLE IF EXISTS `v_ia_citas`;
CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_ia_citas` AS select `ci`.`id` AS `cita_id`,`ci`.`fecha` AS `fecha`,`ci`.`hora` AS `hora`,`ci`.`tipo` AS `tipo`,`ci`.`motivo` AS `motivo`,`ci`.`estado` AS `estado`,`m`.`nombre` AS `mascota`,`m`.`especie` AS `especie`,`c`.`nombres` AS `cliente`,`u`.`nombre` AS `veterinario` from (((`citas` `ci` join `mascotas` `m` on((`m`.`id` = `ci`.`mascota_id`))) join `clientes` `c` on((`c`.`id` = `m`.`cliente_id`))) left join `usuarios` `u` on((`u`.`id` = `ci`.`veterinario_id`)));

-- Eliminando tabla temporal y crear estructura final de VIEW
DROP TABLE IF EXISTS `v_ia_clientes`;
CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_ia_clientes` AS select `c`.`id` AS `cliente_id`,`c`.`nombres` AS `cliente`,`c`.`tipo_doc` AS `tipo_doc`,`c`.`num_doc` AS `num_doc`,`c`.`telefono` AS `telefono`,`c`.`email` AS `email`,`c`.`direccion` AS `direccion`,`c`.`activo` AS `activo`,cast(`c`.`created_at` as date) AS `fecha_registro`,(select count(0) from `mascotas` `m` where (`m`.`cliente_id` = `c`.`id`)) AS `num_mascotas`,(select count(0) from `ventas` `v` where ((`v`.`cliente_id` = `c`.`id`) and (`v`.`estado` = 'Pagada'))) AS `num_compras`,(select coalesce(sum(`v`.`total`),0) from `ventas` `v` where ((`v`.`cliente_id` = `c`.`id`) and (`v`.`estado` = 'Pagada'))) AS `total_comprado`,(select max(`v`.`fecha`) from `ventas` `v` where ((`v`.`cliente_id` = `c`.`id`) and (`v`.`estado` = 'Pagada'))) AS `ultima_compra`,(select coalesce(sum(`v`.`saldo`),0) from `ventas` `v` where ((`v`.`cliente_id` = `c`.`id`) and (`v`.`estado` = 'Pagada'))) AS `saldo_por_cobrar` from `clientes` `c`;

-- Eliminando tabla temporal y crear estructura final de VIEW
DROP TABLE IF EXISTS `v_ia_compras`;
CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_ia_compras` AS select `co`.`id` AS `compra_id`,`co`.`fecha` AS `fecha`,`co`.`documento` AS `documento`,`pr`.`razon_social` AS `proveedor`,`p`.`nombre` AS `producto`,`co`.`cantidad` AS `cantidad`,`co`.`costo_unitario` AS `costo_unitario`,`co`.`total` AS `total` from ((`compras` `co` join `productos` `p` on((`p`.`id` = `co`.`producto_id`))) left join `proveedores` `pr` on((`pr`.`id` = `co`.`proveedor_id`)));

-- Eliminando tabla temporal y crear estructura final de VIEW
DROP TABLE IF EXISTS `v_ia_consultas`;
CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_ia_consultas` AS select `co`.`id` AS `consulta_id`,`co`.`fecha` AS `fecha`,`co`.`motivo` AS `motivo`,`co`.`diagnostico` AS `diagnostico`,`co`.`tratamiento` AS `tratamiento`,`co`.`peso` AS `peso`,`co`.`temperatura` AS `temperatura`,`co`.`costo` AS `costo`,`co`.`proximo_control` AS `proximo_control`,`m`.`nombre` AS `mascota`,`m`.`especie` AS `especie`,`c`.`nombres` AS `cliente`,`u`.`nombre` AS `veterinario` from (((`consultas` `co` join `mascotas` `m` on((`m`.`id` = `co`.`mascota_id`))) join `clientes` `c` on((`c`.`id` = `m`.`cliente_id`))) left join `usuarios` `u` on((`u`.`id` = `co`.`veterinario_id`)));

-- Eliminando tabla temporal y crear estructura final de VIEW
DROP TABLE IF EXISTS `v_ia_desparasitaciones`;
CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_ia_desparasitaciones` AS select `d`.`id` AS `desparasitacion_id`,`d`.`tipo` AS `tipo`,`d`.`producto` AS `producto`,`d`.`fecha` AS `fecha`,`d`.`proxima_dosis` AS `proxima_dosis`,`m`.`nombre` AS `mascota`,`m`.`especie` AS `especie`,`c`.`nombres` AS `cliente` from ((`desparasitaciones` `d` join `mascotas` `m` on((`m`.`id` = `d`.`mascota_id`))) join `clientes` `c` on((`c`.`id` = `m`.`cliente_id`)));

-- Eliminando tabla temporal y crear estructura final de VIEW
DROP TABLE IF EXISTS `v_ia_detalle_ventas`;
CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_ia_detalle_ventas` AS select `d`.`venta_id` AS `venta_id`,`v`.`fecha` AS `fecha`,cast(`v`.`fecha` as date) AS `dia`,`d`.`descripcion` AS `item`,coalesce(`p`.`tipo`,'Servicio') AS `tipo`,coalesce(`cat`.`nombre`,'Sin categoría') AS `categoria`,`d`.`cantidad` AS `cantidad`,`d`.`precio` AS `precio_unitario`,`d`.`subtotal` AS `importe`,(`d`.`subtotal` - (`d`.`cantidad` * coalesce(`p`.`precio_compra`,0))) AS `utilidad`,`v`.`estado` AS `estado_venta`,`v`.`metodo_pago` AS `metodo_pago`,coalesce(`c`.`nombres`,'Público general') AS `cliente`,`u`.`nombre` AS `vendedor` from (((((`venta_detalle` `d` join `ventas` `v` on((`v`.`id` = `d`.`venta_id`))) left join `productos` `p` on((`p`.`id` = `d`.`producto_id`))) left join `categorias` `cat` on((`cat`.`id` = `p`.`categoria_id`))) left join `clientes` `c` on((`c`.`id` = `v`.`cliente_id`))) left join `usuarios` `u` on((`u`.`id` = `v`.`usuario_id`)));

-- Eliminando tabla temporal y crear estructura final de VIEW
DROP TABLE IF EXISTS `v_ia_gastos`;
CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_ia_gastos` AS select `g`.`id` AS `gasto_id`,`g`.`fecha` AS `fecha`,`g`.`concepto` AS `concepto`,`g`.`categoria` AS `categoria`,`g`.`monto` AS `monto`,`g`.`metodo_pago` AS `metodo_pago` from `gastos` `g`;

-- Eliminando tabla temporal y crear estructura final de VIEW
DROP TABLE IF EXISTS `v_ia_hospitalizaciones`;
CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_ia_hospitalizaciones` AS select `h`.`id` AS `hospitalizacion_id`,`h`.`fecha_ingreso` AS `fecha_ingreso`,`h`.`fecha_alta` AS `fecha_alta`,`h`.`motivo` AS `motivo`,`h`.`jaula` AS `jaula`,`h`.`estado` AS `estado`,`h`.`costo_dia` AS `costo_dia`,((to_days(coalesce(`h`.`fecha_alta`,curdate())) - to_days(`h`.`fecha_ingreso`)) + 1) AS `dias`,(((to_days(coalesce(`h`.`fecha_alta`,curdate())) - to_days(`h`.`fecha_ingreso`)) + 1) * `h`.`costo_dia`) AS `costo_estimado`,`m`.`nombre` AS `mascota`,`m`.`especie` AS `especie`,`c`.`nombres` AS `cliente` from ((`hospitalizaciones` `h` join `mascotas` `m` on((`m`.`id` = `h`.`mascota_id`))) join `clientes` `c` on((`c`.`id` = `m`.`cliente_id`)));

-- Eliminando tabla temporal y crear estructura final de VIEW
DROP TABLE IF EXISTS `v_ia_mascotas`;
CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_ia_mascotas` AS select `m`.`id` AS `mascota_id`,`m`.`nombre` AS `mascota`,`m`.`especie` AS `especie`,`m`.`raza` AS `raza`,`m`.`sexo` AS `sexo`,`m`.`fecha_nacimiento` AS `fecha_nacimiento`,timestampdiff(YEAR,`m`.`fecha_nacimiento`,curdate()) AS `edad_anios`,`m`.`color` AS `color`,`m`.`peso` AS `peso`,`m`.`esterilizado` AS `esterilizado`,`m`.`microchip` AS `microchip`,`m`.`alergias` AS `alergias`,`c`.`nombres` AS `cliente`,`c`.`telefono` AS `telefono_cliente`,`m`.`activo` AS `activo`,cast(`m`.`created_at` as date) AS `fecha_registro` from (`mascotas` `m` join `clientes` `c` on((`c`.`id` = `m`.`cliente_id`)));

-- Eliminando tabla temporal y crear estructura final de VIEW
DROP TABLE IF EXISTS `v_ia_movimientos_stock`;
CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_ia_movimientos_stock` AS select `ms`.`fecha` AS `fecha`,`p`.`nombre` AS `producto`,`ms`.`tipo` AS `tipo`,`ms`.`cantidad` AS `cantidad`,`ms`.`stock_final` AS `stock_final`,`ms`.`referencia` AS `referencia` from (`movimientos_stock` `ms` join `productos` `p` on((`p`.`id` = `ms`.`producto_id`)));

-- Eliminando tabla temporal y crear estructura final de VIEW
DROP TABLE IF EXISTS `v_ia_oportunidades`;
CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_ia_oportunidades` AS select `o`.`id` AS `oportunidad_id`,`o`.`titulo` AS `titulo`,`c`.`nombres` AS `cliente`,`o`.`valor` AS `valor`,`o`.`etapa` AS `etapa`,`o`.`probabilidad` AS `probabilidad`,`o`.`fecha_cierre` AS `fecha_cierre`,`o`.`origen` AS `origen`,cast(`o`.`created_at` as date) AS `fecha_creacion` from (`crm_oportunidades` `o` join `clientes` `c` on((`c`.`id` = `o`.`cliente_id`)));

-- Eliminando tabla temporal y crear estructura final de VIEW
DROP TABLE IF EXISTS `v_ia_peluqueria`;
CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_ia_peluqueria` AS select `p`.`id` AS `servicio_id`,`p`.`servicio` AS `servicio`,`p`.`fecha` AS `fecha`,`p`.`hora` AS `hora`,`p`.`groomer` AS `groomer`,`p`.`precio` AS `precio`,`p`.`estado` AS `estado`,`m`.`nombre` AS `mascota`,`m`.`especie` AS `especie`,`c`.`nombres` AS `cliente` from ((`peluqueria` `p` join `mascotas` `m` on((`m`.`id` = `p`.`mascota_id`))) join `clientes` `c` on((`c`.`id` = `m`.`cliente_id`)));

-- Eliminando tabla temporal y crear estructura final de VIEW
DROP TABLE IF EXISTS `v_ia_productos`;
CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_ia_productos` AS select `p`.`id` AS `producto_id`,`p`.`codigo` AS `codigo`,`p`.`nombre` AS `producto`,`p`.`tipo` AS `tipo`,coalesce(`cat`.`nombre`,'Sin categoría') AS `categoria`,`p`.`unidad` AS `unidad`,`p`.`precio_compra` AS `precio_compra`,`p`.`precio_venta` AS `precio_venta`,(`p`.`precio_venta` - `p`.`precio_compra`) AS `margen_unitario`,`p`.`stock` AS `stock`,`p`.`stock_minimo` AS `stock_minimo`,(`p`.`stock` <= `p`.`stock_minimo`) AS `stock_bajo`,`p`.`vencimiento` AS `vencimiento`,(`p`.`stock` * `p`.`precio_compra`) AS `valor_costo`,(`p`.`stock` * `p`.`precio_venta`) AS `valor_venta`,`p`.`activo` AS `activo` from (`productos` `p` left join `categorias` `cat` on((`cat`.`id` = `p`.`categoria_id`)));

-- Eliminando tabla temporal y crear estructura final de VIEW
DROP TABLE IF EXISTS `v_ia_vacunas`;
CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_ia_vacunas` AS select `va`.`id` AS `vacuna_id`,`va`.`vacuna` AS `vacuna`,`va`.`fecha_aplicacion` AS `fecha_aplicacion`,`va`.`proxima_dosis` AS `proxima_dosis`,`va`.`lote` AS `lote`,`m`.`nombre` AS `mascota`,`m`.`especie` AS `especie`,`c`.`nombres` AS `cliente`,`c`.`telefono` AS `telefono_cliente`,`u`.`nombre` AS `veterinario` from (((`vacunas` `va` join `mascotas` `m` on((`m`.`id` = `va`.`mascota_id`))) join `clientes` `c` on((`c`.`id` = `m`.`cliente_id`))) left join `usuarios` `u` on((`u`.`id` = `va`.`veterinario_id`)));

-- Eliminando tabla temporal y crear estructura final de VIEW
DROP TABLE IF EXISTS `v_ia_ventas`;
CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_ia_ventas` AS select `v`.`id` AS `venta_id`,`v`.`numero` AS `numero`,`v`.`fecha` AS `fecha`,cast(`v`.`fecha` as date) AS `dia`,coalesce(`c`.`nombres`,'Público general') AS `cliente`,`m`.`nombre` AS `mascota`,`u`.`nombre` AS `vendedor`,`v`.`subtotal` AS `subtotal`,`v`.`descuento` AS `descuento`,`v`.`impuesto` AS `impuesto`,`v`.`total` AS `total`,`v`.`saldo` AS `saldo`,`v`.`metodo_pago` AS `metodo_pago`,`v`.`estado` AS `estado` from (((`ventas` `v` left join `clientes` `c` on((`c`.`id` = `v`.`cliente_id`))) left join `mascotas` `m` on((`m`.`id` = `v`.`mascota_id`))) left join `usuarios` `u` on((`u`.`id` = `v`.`usuario_id`)));

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
