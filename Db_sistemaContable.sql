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


-- Volcando estructura de base de datos para sistemacontable
CREATE DATABASE IF NOT EXISTS `sistemacontable` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `sistemacontable`;

-- Volcando estructura para tabla sistemacontable.categorias
CREATE TABLE IF NOT EXISTS `categorias` (
  `categoria_id` int NOT NULL AUTO_INCREMENT,
  `empresa_id` int NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `tipo` varchar(20) NOT NULL,
  `descripcion` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`categoria_id`),
  KEY `empresa_id` (`empresa_id`),
  CONSTRAINT `categorias_ibfk_1` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`empresa_id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sistemacontable.categorias: ~10 rows (aproximadamente)
INSERT INTO `categorias` (`categoria_id`, `empresa_id`, `nombre`, `tipo`, `descripcion`) VALUES
	(1, 1, 'Categoria 1', 'ingreso', 'Clasificacion de movimientos 1'),
	(2, 2, 'Categoria 2', 'ingreso', 'Clasificacion de movimientos 2'),
	(3, 3, 'Categoria 3', 'ingreso', 'Clasificacion de movimientos 3'),
	(4, 4, 'Categoria 4', 'ingreso', 'Clasificacion de movimientos 4'),
	(5, 5, 'Categoria 5', 'ingreso', 'Clasificacion de movimientos 5'),
	(6, 6, 'Categoria 6', 'egreso', 'Clasificacion de movimientos 6'),
	(7, 7, 'Categoria 7', 'egreso', 'Clasificacion de movimientos 7'),
	(8, 8, 'Categoria 8', 'egreso', 'Clasificacion de movimientos 8'),
	(9, 9, 'Categoria 9', 'egreso', 'Clasificacion de movimientos 9'),
	(10, 10, 'Categoria 10', 'egreso', 'Clasificacion de movimientos 10');

-- Volcando estructura para tabla sistemacontable.clientes
CREATE TABLE IF NOT EXISTS `clientes` (
  `cliente_id` int NOT NULL AUTO_INCREMENT,
  `empresa_id` int NOT NULL,
  `tipo_documento` varchar(20) DEFAULT NULL,
  `numero_documento` varchar(20) DEFAULT NULL,
  `nombres` varchar(150) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `correo` varchar(100) DEFAULT NULL,
  `direccion` varchar(200) DEFAULT NULL,
  `fecha_registro` date DEFAULT NULL,
  PRIMARY KEY (`cliente_id`),
  KEY `empresa_id` (`empresa_id`),
  CONSTRAINT `clientes_ibfk_1` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`empresa_id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sistemacontable.clientes: ~10 rows (aproximadamente)
INSERT INTO `clientes` (`cliente_id`, `empresa_id`, `tipo_documento`, `numero_documento`, `nombres`, `telefono`, `correo`, `direccion`, `fecha_registro`) VALUES
	(1, 1, 'DNI', '70000000', 'Cliente 1 S.A.C.', '9876543000', 'cliente1@correo.pe', 'Direccion cliente 1, Lima', '2026-02-01'),
	(2, 2, 'RUC', '20600000002', 'Cliente 2 S.A.C.', '9876543001', 'cliente2@correo.pe', 'Direccion cliente 2, Lima', '2026-02-01'),
	(3, 3, 'DNI', '70000002', 'Cliente 3 S.A.C.', '9876543002', 'cliente3@correo.pe', 'Direccion cliente 3, Lima', '2026-02-01'),
	(4, 4, 'RUC', '20600000004', 'Cliente 4 S.A.C.', '9876543003', 'cliente4@correo.pe', 'Direccion cliente 4, Lima', '2026-02-01'),
	(5, 5, 'DNI', '70000004', 'Cliente 5 S.A.C.', '9876543004', 'cliente5@correo.pe', 'Direccion cliente 5, Lima', '2026-02-01'),
	(6, 6, 'RUC', '20600000006', 'Cliente 6 S.A.C.', '9876543005', 'cliente6@correo.pe', 'Direccion cliente 6, Lima', '2026-02-01'),
	(7, 7, 'DNI', '70000006', 'Cliente 7 S.A.C.', '9876543006', 'cliente7@correo.pe', 'Direccion cliente 7, Lima', '2026-02-01'),
	(8, 8, 'RUC', '20600000008', 'Cliente 8 S.A.C.', '9876543007', 'cliente8@correo.pe', 'Direccion cliente 8, Lima', '2026-02-01'),
	(9, 9, 'DNI', '70000008', 'Cliente 9 S.A.C.', '9876543008', 'cliente9@correo.pe', 'Direccion cliente 9, Lima', '2026-02-01'),
	(10, 10, 'RUC', '20600000010', 'Cliente 10 S.A.C.', '9876543009', 'cliente10@correo.pe', 'Direccion cliente 10, Lima', '2026-02-01');

-- Volcando estructura para tabla sistemacontable.compras
CREATE TABLE IF NOT EXISTS `compras` (
  `compra_id` int NOT NULL AUTO_INCREMENT,
  `empresa_id` int NOT NULL,
  `proveedor_id` int NOT NULL,
  `usuario_id` int NOT NULL,
  `numero_comprobante` varchar(50) DEFAULT NULL,
  `fecha_compra` date NOT NULL,
  `subtotal` decimal(12,2) DEFAULT NULL,
  `impuesto` decimal(12,2) DEFAULT NULL,
  `total` decimal(12,2) NOT NULL,
  `estado` varchar(30) DEFAULT 'registrada',
  PRIMARY KEY (`compra_id`),
  KEY `empresa_id` (`empresa_id`),
  KEY `proveedor_id` (`proveedor_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `compras_ibfk_1` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`empresa_id`),
  CONSTRAINT `compras_ibfk_2` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedores` (`proveedor_id`),
  CONSTRAINT `compras_ibfk_3` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`usuario_id`),
  CONSTRAINT `compras_ibfk_4` FOREIGN KEY (`compra_id`) REFERENCES `cuentas_por_pagar` (`compra_id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sistemacontable.compras: ~10 rows (aproximadamente)
INSERT INTO `compras` (`compra_id`, `empresa_id`, `proveedor_id`, `usuario_id`, `numero_comprobante`, `fecha_compra`, `subtotal`, `impuesto`, `total`, `estado`) VALUES
	(1, 1, 1, 1, 'FC-0001', '2026-10-01', 1800.00, 324.00, 2124.00, 'registrada'),
	(2, 2, 2, 2, 'FC-0002', '2026-10-02', 70.00, 12.60, 82.60, 'registrada'),
	(3, 3, 3, 3, 'FC-0003', '2026-10-03', 165.00, 29.70, 194.70, 'registrada'),
	(4, 4, 4, 4, 'FC-0004', '2026-10-04', 650.00, 117.00, 767.00, 'registrada'),
	(5, 5, 5, 5, 'FC-0005', '2026-10-05', 1700.00, 306.00, 2006.00, 'registrada'),
	(6, 6, 6, 6, 'FC-0006', '2026-10-06', 1260.00, 226.80, 1486.80, 'registrada'),
	(7, 7, 7, 7, 'FC-0007', '2026-10-07', 320.00, 57.60, 377.60, 'registrada'),
	(8, 8, 8, 8, 'FC-0008', '2026-10-08', 420.00, 75.60, 495.60, 'registrada'),
	(9, 9, 9, 9, 'FC-0009', '2026-10-09', 570.00, 102.60, 672.60, 'registrada'),
	(10, 10, 10, 10, 'FC-0010', '2026-10-10', 160.00, 28.80, 188.80, 'registrada');

-- Volcando estructura para tabla sistemacontable.cuentas_por_cobrar
CREATE TABLE IF NOT EXISTS `cuentas_por_cobrar` (
  `cuenta_cobrar_id` int NOT NULL AUTO_INCREMENT,
  `venta_id` int NOT NULL,
  `fecha_emision` date DEFAULT NULL,
  `fecha_vencimiento` date DEFAULT NULL,
  `estado` varchar(30) DEFAULT 'pendiente',
  PRIMARY KEY (`cuenta_cobrar_id`),
  UNIQUE KEY `venta_id` (`venta_id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sistemacontable.cuentas_por_cobrar: ~10 rows (aproximadamente)
INSERT INTO `cuentas_por_cobrar` (`cuenta_cobrar_id`, `venta_id`, `fecha_emision`, `fecha_vencimiento`, `estado`) VALUES
	(1, 1, '2026-11-01', '2026-12-01', 'parcial'),
	(2, 2, '2026-11-02', '2026-12-02', 'pendiente'),
	(3, 3, '2026-11-03', '2026-12-03', 'pendiente'),
	(4, 4, '2026-11-04', '2026-12-04', 'parcial'),
	(5, 5, '2026-11-05', '2026-12-05', 'pendiente'),
	(6, 6, '2026-11-06', '2026-12-06', 'pendiente'),
	(7, 7, '2026-11-07', '2026-12-07', 'parcial'),
	(8, 8, '2026-11-08', '2026-12-08', 'pendiente'),
	(9, 9, '2026-11-09', '2026-12-09', 'pendiente'),
	(10, 10, '2026-11-10', '2026-12-10', 'parcial');

-- Volcando estructura para tabla sistemacontable.cuentas_por_pagar
CREATE TABLE IF NOT EXISTS `cuentas_por_pagar` (
  `cuenta_pagar_id` int NOT NULL AUTO_INCREMENT,
  `compra_id` int NOT NULL,
  `fecha_emision` date DEFAULT NULL,
  `fecha_vencimiento` date DEFAULT NULL,
  `estado` varchar(30) DEFAULT 'pendiente',
  PRIMARY KEY (`cuenta_pagar_id`),
  UNIQUE KEY `compra_id` (`compra_id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sistemacontable.cuentas_por_pagar: ~10 rows (aproximadamente)
INSERT INTO `cuentas_por_pagar` (`cuenta_pagar_id`, `compra_id`, `fecha_emision`, `fecha_vencimiento`, `estado`) VALUES
	(1, 1, '2026-10-01', '2026-11-01', 'parcial'),
	(2, 2, '2026-10-02', '2026-11-02', 'pendiente'),
	(3, 3, '2026-10-03', '2026-11-03', 'pendiente'),
	(4, 4, '2026-10-04', '2026-11-04', 'parcial'),
	(5, 5, '2026-10-05', '2026-11-05', 'pendiente'),
	(6, 6, '2026-10-06', '2026-11-06', 'pendiente'),
	(7, 7, '2026-10-07', '2026-11-07', 'parcial'),
	(8, 8, '2026-10-08', '2026-11-08', 'pendiente'),
	(9, 9, '2026-10-09', '2026-11-09', 'pendiente'),
	(10, 10, '2026-10-10', '2026-11-10', 'parcial');

-- Volcando estructura para tabla sistemacontable.detalle_compras
CREATE TABLE IF NOT EXISTS `detalle_compras` (
  `detalle_compra_id` int NOT NULL AUTO_INCREMENT,
  `compra_id` int NOT NULL,
  `producto_id` int NOT NULL,
  `cantidad` int NOT NULL,
  `precio_unitario` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  PRIMARY KEY (`detalle_compra_id`),
  KEY `compra_id` (`compra_id`),
  KEY `producto_id` (`producto_id`),
  CONSTRAINT `detalle_compras_ibfk_1` FOREIGN KEY (`compra_id`) REFERENCES `compras` (`compra_id`),
  CONSTRAINT `detalle_compras_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`producto_id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sistemacontable.detalle_compras: ~10 rows (aproximadamente)
INSERT INTO `detalle_compras` (`detalle_compra_id`, `compra_id`, `producto_id`, `cantidad`, `precio_unitario`, `subtotal`) VALUES
	(1, 1, 1, 1, 1800.00, 1800.00),
	(2, 2, 2, 2, 35.00, 70.00),
	(3, 3, 3, 3, 55.00, 165.00),
	(4, 4, 4, 1, 650.00, 650.00),
	(5, 5, 5, 2, 850.00, 1700.00),
	(6, 6, 6, 3, 420.00, 1260.00),
	(7, 7, 7, 1, 320.00, 320.00),
	(8, 8, 8, 2, 210.00, 420.00),
	(9, 9, 9, 3, 190.00, 570.00),
	(10, 10, 10, 1, 160.00, 160.00);

-- Volcando estructura para tabla sistemacontable.detalle_ventas
CREATE TABLE IF NOT EXISTS `detalle_ventas` (
  `detalle_venta_id` int NOT NULL AUTO_INCREMENT,
  `venta_id` int NOT NULL,
  `producto_id` int NOT NULL,
  `cantidad` int NOT NULL,
  `precio_unitario` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  PRIMARY KEY (`detalle_venta_id`),
  KEY `venta_id` (`venta_id`),
  KEY `producto_id` (`producto_id`),
  CONSTRAINT `detalle_ventas_ibfk_1` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`venta_id`),
  CONSTRAINT `detalle_ventas_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`producto_id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sistemacontable.detalle_ventas: ~10 rows (aproximadamente)
INSERT INTO `detalle_ventas` (`detalle_venta_id`, `venta_id`, `producto_id`, `cantidad`, `precio_unitario`, `subtotal`) VALUES
	(1, 1, 1, 1, 2200.00, 2200.00),
	(2, 2, 2, 2, 55.00, 110.00),
	(3, 3, 3, 3, 80.00, 240.00),
	(4, 4, 4, 1, 790.00, 790.00),
	(5, 5, 5, 2, 1050.00, 2100.00),
	(6, 6, 6, 3, 550.00, 1650.00),
	(7, 7, 7, 1, 420.00, 420.00),
	(8, 8, 8, 2, 290.00, 580.00),
	(9, 9, 9, 3, 260.00, 780.00),
	(10, 10, 10, 1, 220.00, 220.00);

-- Volcando estructura para tabla sistemacontable.empresas
CREATE TABLE IF NOT EXISTS `empresas` (
  `empresa_id` int NOT NULL AUTO_INCREMENT,
  `razon_social` varchar(150) NOT NULL,
  `ruc` varchar(11) NOT NULL,
  `direccion` varchar(200) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `correo` varchar(100) DEFAULT NULL,
  `fecha_registro` date DEFAULT NULL,
  `estado` varchar(20) DEFAULT 'activo',
  PRIMARY KEY (`empresa_id`),
  UNIQUE KEY `ruc` (`ruc`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sistemacontable.empresas: ~10 rows (aproximadamente)
INSERT INTO `empresas` (`empresa_id`, `razon_social`, `ruc`, `direccion`, `telefono`, `correo`, `fecha_registro`, `estado`) VALUES
	(1, 'Comercial Andina S.A.C.', '20100010001', 'Av. Arequipa 100, Lima', '(01) 410-1001', 'contacto@andina.pe', '2026-01-01', 'activo'),
	(2, 'Servicios del Pacifico S.A.C.', '20100010002', 'Av. Brasil 250, Lima', '(01) 410-1002', 'contacto@pacifico.pe', '2026-01-01', 'activo'),
	(3, 'Distribuidora Sol S.R.L.', '20100010003', 'Jr. Union 300, Arequipa', '054-410003', 'contacto@sol.pe', '2026-01-01', 'activo'),
	(4, 'Tecnologia Integral E.I.R.L.', '20100010004', 'Av. Ejercito 450, Cusco', '084-410004', 'contacto@tecintegral.pe', '2026-01-01', 'activo'),
	(5, 'Inversiones del Norte S.A.C.', '20100010005', 'Av. Grau 500, Piura', '073-410005', 'contacto@norte.pe', '2026-01-01', 'activo'),
	(6, 'Grupo Empresarial Lima S.A.C.', '20100010006', 'Calle Los Olivos 600, Lima', '(01) 410-1006', 'contacto@grupo.pe', '2026-01-01', 'activo'),
	(7, 'Comercial del Sur S.R.L.', '20100010007', 'Av. La Cultura 700, Cusco', '084-410007', 'contacto@sur.pe', '2026-01-01', 'activo'),
	(8, 'Soluciones Empresariales S.A.C.', '20100010008', 'Jr. Puno 800, Huancayo', '064-410008', 'contacto@soluciones.pe', '2026-01-01', 'activo'),
	(9, 'Importaciones Modernas S.A.C.', '20100010009', 'Av. Colonial 900, Callao', '(01) 410-1009', 'contacto@modernas.pe', '2026-01-01', 'activo'),
	(10, 'Abastecimientos del Centro S.A.C.', '20100010010', 'Av. Real 1000, Huancayo', '064-410010', 'contacto@centro.pe', '2026-01-01', 'activo');

-- Volcando estructura para tabla sistemacontable.movimientos
CREATE TABLE IF NOT EXISTS `movimientos` (
  `movimiento_id` int NOT NULL AUTO_INCREMENT,
  `empresa_id` int NOT NULL,
  `usuario_id` int NOT NULL,
  `categoria_id` int NOT NULL,
  `tipo` varchar(20) NOT NULL,
  `descripcion` varchar(200) DEFAULT NULL,
  `monto` decimal(12,2) NOT NULL,
  `fecha` date NOT NULL,
  `metodo_pago` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`movimiento_id`),
  KEY `empresa_id` (`empresa_id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `categoria_id` (`categoria_id`),
  CONSTRAINT `movimientos_ibfk_1` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`empresa_id`),
  CONSTRAINT `movimientos_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`usuario_id`),
  CONSTRAINT `movimientos_ibfk_3` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`categoria_id`),
  CONSTRAINT `movimientos_ibfk_4` FOREIGN KEY (`movimiento_id`) REFERENCES `pagos_cobrar` (`movimiento_id`),
  CONSTRAINT `movimientos_ibfk_5` FOREIGN KEY (`movimiento_id`) REFERENCES `pagos_pagar` (`movimiento_id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sistemacontable.movimientos: ~10 rows (aproximadamente)
INSERT INTO `movimientos` (`movimiento_id`, `empresa_id`, `usuario_id`, `categoria_id`, `tipo`, `descripcion`, `monto`, `fecha`, `metodo_pago`) VALUES
	(1, 1, 1, 1, 'ingreso', 'Movimiento de prueba 1', 500.00, '2026-11-01', 'Transferencia'),
	(2, 2, 2, 2, 'ingreso', 'Movimiento de prueba 2', 750.00, '2026-11-02', 'Efectivo'),
	(3, 3, 3, 3, 'ingreso', 'Movimiento de prueba 3', 1200.00, '2026-11-03', 'Transferencia'),
	(4, 4, 4, 4, 'ingreso', 'Movimiento de prueba 4', 900.00, '2026-11-04', 'Efectivo'),
	(5, 5, 5, 5, 'ingreso', 'Movimiento de prueba 5', 1500.00, '2026-11-05', 'Transferencia'),
	(6, 6, 6, 6, 'egreso', 'Movimiento de prueba 6', 300.00, '2026-11-06', 'Efectivo'),
	(7, 7, 7, 7, 'egreso', 'Movimiento de prueba 7', 450.00, '2026-11-07', 'Transferencia'),
	(8, 8, 8, 8, 'egreso', 'Movimiento de prueba 8', 600.00, '2026-11-08', 'Efectivo'),
	(9, 9, 9, 9, 'egreso', 'Movimiento de prueba 9', 250.00, '2026-11-09', 'Transferencia'),
	(10, 10, 10, 10, 'egreso', 'Movimiento de prueba 10', 800.00, '2026-11-10', 'Efectivo');

-- Volcando estructura para tabla sistemacontable.pagos_cobrar
CREATE TABLE IF NOT EXISTS `pagos_cobrar` (
  `pago_cobrar_id` int NOT NULL AUTO_INCREMENT,
  `cuenta_cobrar_id` int NOT NULL,
  `movimiento_id` int DEFAULT NULL,
  `fecha_pago` date NOT NULL,
  `monto` decimal(12,2) NOT NULL,
  `metodo_pago` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`pago_cobrar_id`),
  UNIQUE KEY `movimiento_id` (`movimiento_id`),
  KEY `cuenta_cobrar_id` (`cuenta_cobrar_id`),
  CONSTRAINT `pagos_cobrar_ibfk_1` FOREIGN KEY (`cuenta_cobrar_id`) REFERENCES `cuentas_por_cobrar` (`cuenta_cobrar_id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sistemacontable.pagos_cobrar: ~10 rows (aproximadamente)
INSERT INTO `pagos_cobrar` (`pago_cobrar_id`, `cuenta_cobrar_id`, `movimiento_id`, `fecha_pago`, `monto`, `metodo_pago`) VALUES
	(1, 1, NULL, '2026-11-10', 100.00, 'Transferencia'),
	(2, 2, NULL, '2026-11-11', 125.00, 'Transferencia'),
	(3, 3, NULL, '2026-11-12', 150.00, 'Transferencia'),
	(4, 4, NULL, '2026-11-13', 175.00, 'Transferencia'),
	(5, 5, NULL, '2026-11-14', 200.00, 'Transferencia'),
	(6, 6, NULL, '2026-11-15', 225.00, 'Transferencia'),
	(7, 7, NULL, '2026-11-16', 250.00, 'Transferencia'),
	(8, 8, NULL, '2026-11-17', 275.00, 'Transferencia'),
	(9, 9, NULL, '2026-11-18', 300.00, 'Transferencia'),
	(10, 10, NULL, '2026-11-19', 325.00, 'Transferencia');

-- Volcando estructura para tabla sistemacontable.pagos_pagar
CREATE TABLE IF NOT EXISTS `pagos_pagar` (
  `pago_pagar_id` int NOT NULL AUTO_INCREMENT,
  `cuenta_pagar_id` int NOT NULL,
  `movimiento_id` int DEFAULT NULL,
  `fecha_pago` date NOT NULL,
  `monto` decimal(12,2) NOT NULL,
  `metodo_pago` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`pago_pagar_id`),
  UNIQUE KEY `movimiento_id` (`movimiento_id`),
  KEY `cuenta_pagar_id` (`cuenta_pagar_id`),
  CONSTRAINT `pagos_pagar_ibfk_1` FOREIGN KEY (`cuenta_pagar_id`) REFERENCES `cuentas_por_pagar` (`cuenta_pagar_id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sistemacontable.pagos_pagar: ~10 rows (aproximadamente)
INSERT INTO `pagos_pagar` (`pago_pagar_id`, `cuenta_pagar_id`, `movimiento_id`, `fecha_pago`, `monto`, `metodo_pago`) VALUES
	(1, 1, NULL, '2026-11-10', 90.00, 'Transferencia'),
	(2, 2, NULL, '2026-11-11', 110.00, 'Transferencia'),
	(3, 3, NULL, '2026-11-12', 130.00, 'Transferencia'),
	(4, 4, NULL, '2026-11-13', 150.00, 'Transferencia'),
	(5, 5, NULL, '2026-11-14', 170.00, 'Transferencia'),
	(6, 6, NULL, '2026-11-15', 190.00, 'Transferencia'),
	(7, 7, NULL, '2026-11-16', 210.00, 'Transferencia'),
	(8, 8, NULL, '2026-11-17', 230.00, 'Transferencia'),
	(9, 9, NULL, '2026-11-18', 250.00, 'Transferencia'),
	(10, 10, NULL, '2026-11-19', 270.00, 'Transferencia');

-- Volcando estructura para tabla sistemacontable.productos
CREATE TABLE IF NOT EXISTS `productos` (
  `producto_id` int NOT NULL AUTO_INCREMENT,
  `empresa_id` int NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `descripcion` text,
  `precio_compra` decimal(12,2) DEFAULT NULL,
  `precio_venta` decimal(12,2) DEFAULT NULL,
  `stock` int DEFAULT '0',
  `estado` varchar(20) DEFAULT 'activo',
  PRIMARY KEY (`producto_id`),
  KEY `empresa_id` (`empresa_id`),
  CONSTRAINT `productos_ibfk_1` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`empresa_id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sistemacontable.productos: ~10 rows (aproximadamente)
INSERT INTO `productos` (`producto_id`, `empresa_id`, `nombre`, `descripcion`, `precio_compra`, `precio_venta`, `stock`, `estado`) VALUES
	(1, 1, 'Laptop empresarial', 'Equipo portatil para oficina', 1800.00, 2200.00, 20, 'activo'),
	(2, 2, 'Mouse optico', 'Mouse USB', 35.00, 55.00, 40, 'activo'),
	(3, 3, 'Teclado USB', 'Teclado para computadora', 55.00, 80.00, 30, 'activo'),
	(4, 4, 'Monitor LED 24', 'Monitor de 24 pulgadas', 650.00, 790.00, 15, 'activo'),
	(5, 5, 'Impresora laser', 'Impresora monocromatica', 850.00, 1050.00, 12, 'activo'),
	(6, 6, 'Silla ergonomica', 'Silla para oficina', 420.00, 550.00, 18, 'activo'),
	(7, 7, 'Disco SSD 1TB', 'Unidad de almacenamiento', 320.00, 420.00, 25, 'activo'),
	(8, 8, 'Memoria RAM 16GB', 'Memoria para computadora', 210.00, 290.00, 35, 'activo'),
	(9, 9, 'Router WiFi', 'Router inalambrico', 190.00, 260.00, 22, 'activo'),
	(10, 10, 'Webcam HD', 'Camara web', 160.00, 220.00, 28, 'activo');

-- Volcando estructura para tabla sistemacontable.proveedores
CREATE TABLE IF NOT EXISTS `proveedores` (
  `proveedor_id` int NOT NULL AUTO_INCREMENT,
  `empresa_id` int NOT NULL,
  `ruc` varchar(11) DEFAULT NULL,
  `razon_social` varchar(150) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `correo` varchar(100) DEFAULT NULL,
  `direccion` varchar(200) DEFAULT NULL,
  `fecha_registro` date DEFAULT NULL,
  PRIMARY KEY (`proveedor_id`),
  KEY `empresa_id` (`empresa_id`),
  CONSTRAINT `proveedores_ibfk_1` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`empresa_id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sistemacontable.proveedores: ~10 rows (aproximadamente)
INSERT INTO `proveedores` (`proveedor_id`, `empresa_id`, `ruc`, `razon_social`, `telefono`, `correo`, `direccion`, `fecha_registro`) VALUES
	(1, 1, '20610000001', 'Proveedor 1 S.A.C.', '9865432000', 'proveedor1@correo.pe', 'Direccion proveedor 1, Peru', '2026-02-05'),
	(2, 2, '20610000002', 'Proveedor 2 S.A.C.', '9865432001', 'proveedor2@correo.pe', 'Direccion proveedor 2, Peru', '2026-02-05'),
	(3, 3, '20610000003', 'Proveedor 3 S.A.C.', '9865432002', 'proveedor3@correo.pe', 'Direccion proveedor 3, Peru', '2026-02-05'),
	(4, 4, '20610000004', 'Proveedor 4 S.A.C.', '9865432003', 'proveedor4@correo.pe', 'Direccion proveedor 4, Peru', '2026-02-05'),
	(5, 5, '20610000005', 'Proveedor 5 S.A.C.', '9865432004', 'proveedor5@correo.pe', 'Direccion proveedor 5, Peru', '2026-02-05'),
	(6, 6, '20610000006', 'Proveedor 6 S.A.C.', '9865432005', 'proveedor6@correo.pe', 'Direccion proveedor 6, Peru', '2026-02-05'),
	(7, 7, '20610000007', 'Proveedor 7 S.A.C.', '9865432006', 'proveedor7@correo.pe', 'Direccion proveedor 7, Peru', '2026-02-05'),
	(8, 8, '20610000008', 'Proveedor 8 S.A.C.', '9865432007', 'proveedor8@correo.pe', 'Direccion proveedor 8, Peru', '2026-02-05'),
	(9, 9, '20610000009', 'Proveedor 9 S.A.C.', '9865432008', 'proveedor9@correo.pe', 'Direccion proveedor 9, Peru', '2026-02-05'),
	(10, 10, '20610000010', 'Proveedor 10 S.A.C.', '9865432009', 'proveedor10@correo.pe', 'Direccion proveedor 10, Peru', '2026-02-05');

-- Volcando estructura para tabla sistemacontable.roles
CREATE TABLE IF NOT EXISTS `roles` (
  `rol_id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  `descripcion` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`rol_id`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sistemacontable.roles: ~10 rows (aproximadamente)
INSERT INTO `roles` (`rol_id`, `nombre`, `descripcion`) VALUES
	(1, 'Administrador', 'Acceso completo al sistema'),
	(2, 'Contador', 'Gestion financiera y contable'),
	(3, 'Vendedor', 'Registro y consulta de ventas'),
	(4, 'Comprador', 'Registro y consulta de compras'),
	(5, 'Asistente', 'Operaciones administrativas'),
	(6, 'Supervisor', 'Supervision de operaciones'),
	(7, 'Auditor', 'Consulta y revision de registros'),
	(8, 'Almacen', 'Control de productos y stock'),
	(9, 'Gerente', 'Consulta de indicadores'),
	(10, 'Soporte', 'Soporte del sistema');

-- Volcando estructura para tabla sistemacontable.usuarios
CREATE TABLE IF NOT EXISTS `usuarios` (
  `usuario_id` int NOT NULL AUTO_INCREMENT,
  `empresa_id` int NOT NULL,
  `rol_id` int NOT NULL,
  `nombres` varchar(100) NOT NULL,
  `apellidos` varchar(100) DEFAULT NULL,
  `correo` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `estado` varchar(20) DEFAULT 'activo',
  `fecha_registro` datetime DEFAULT NULL,
  PRIMARY KEY (`usuario_id`),
  KEY `empresa_id` (`empresa_id`),
  KEY `rol_id` (`rol_id`),
  CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`empresa_id`),
  CONSTRAINT `usuarios_ibfk_2` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`rol_id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sistemacontable.usuarios: ~10 rows (aproximadamente)
INSERT INTO `usuarios` (`usuario_id`, `empresa_id`, `rol_id`, `nombres`, `apellidos`, `correo`, `password`, `estado`, `fecha_registro`) VALUES
	(1, 1, 1, 'Ana', 'Garcia', 'ana.garcia@empresa1.pe', '$2b$12$DEMO_HASH_NO_VALIDO_PARA_LOGIN_000000000000000000000', 'activo', '2026-01-15 09:00:00'),
	(2, 2, 2, 'Luis', 'Perez', 'luis.perez@empresa2.pe', '$2b$12$DEMO_HASH_NO_VALIDO_PARA_LOGIN_000000000000000000000', 'activo', '2026-01-15 09:00:00'),
	(3, 3, 3, 'Maria', 'Torres', 'maria.torres@empresa3.pe', '$2b$12$DEMO_HASH_NO_VALIDO_PARA_LOGIN_000000000000000000000', 'activo', '2026-01-15 09:00:00'),
	(4, 4, 4, 'Carlos', 'Ramirez', 'carlos.ramirez@empresa4.pe', '$2b$12$DEMO_HASH_NO_VALIDO_PARA_LOGIN_000000000000000000000', 'activo', '2026-01-15 09:00:00'),
	(5, 5, 5, 'Rosa', 'Flores', 'rosa.flores@empresa5.pe', '$2b$12$DEMO_HASH_NO_VALIDO_PARA_LOGIN_000000000000000000000', 'activo', '2026-01-15 09:00:00'),
	(6, 6, 6, 'Jorge', 'Vargas', 'jorge.vargas@empresa6.pe', '$2b$12$DEMO_HASH_NO_VALIDO_PARA_LOGIN_000000000000000000000', 'activo', '2026-01-15 09:00:00'),
	(7, 7, 7, 'Elena', 'Castro', 'elena.castro@empresa7.pe', '$2b$12$DEMO_HASH_NO_VALIDO_PARA_LOGIN_000000000000000000000', 'activo', '2026-01-15 09:00:00'),
	(8, 8, 8, 'Pedro', 'Rojas', 'pedro.rojas@empresa8.pe', '$2b$12$DEMO_HASH_NO_VALIDO_PARA_LOGIN_000000000000000000000', 'activo', '2026-01-15 09:00:00'),
	(9, 9, 9, 'Lucia', 'Diaz', 'lucia.diaz@empresa9.pe', '$2b$12$DEMO_HASH_NO_VALIDO_PARA_LOGIN_000000000000000000000', 'activo', '2026-01-15 09:00:00'),
	(10, 10, 10, 'Miguel', 'Lopez', 'miguel.lopez@empresa10.pe', '$2b$12$DEMO_HASH_NO_VALIDO_PARA_LOGIN_000000000000000000000', 'activo', '2026-01-15 09:00:00');

-- Volcando estructura para tabla sistemacontable.ventas
CREATE TABLE IF NOT EXISTS `ventas` (
  `venta_id` int NOT NULL AUTO_INCREMENT,
  `empresa_id` int NOT NULL,
  `cliente_id` int NOT NULL,
  `usuario_id` int NOT NULL,
  `numero_comprobante` varchar(50) DEFAULT NULL,
  `fecha_venta` date NOT NULL,
  `subtotal` decimal(12,2) DEFAULT NULL,
  `impuesto` decimal(12,2) DEFAULT NULL,
  `total` decimal(12,2) NOT NULL,
  `estado` varchar(30) DEFAULT 'registrada',
  PRIMARY KEY (`venta_id`),
  KEY `empresa_id` (`empresa_id`),
  KEY `cliente_id` (`cliente_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `ventas_ibfk_1` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`empresa_id`),
  CONSTRAINT `ventas_ibfk_2` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`cliente_id`),
  CONSTRAINT `ventas_ibfk_3` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`usuario_id`),
  CONSTRAINT `ventas_ibfk_4` FOREIGN KEY (`venta_id`) REFERENCES `cuentas_por_cobrar` (`venta_id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcando datos para la tabla sistemacontable.ventas: ~10 rows (aproximadamente)
INSERT INTO `ventas` (`venta_id`, `empresa_id`, `cliente_id`, `usuario_id`, `numero_comprobante`, `fecha_venta`, `subtotal`, `impuesto`, `total`, `estado`) VALUES
	(1, 1, 1, 1, 'BV-0001', '2026-11-01', 2200.00, 396.00, 2596.00, 'registrada'),
	(2, 2, 2, 2, 'BV-0002', '2026-11-02', 110.00, 19.80, 129.80, 'registrada'),
	(3, 3, 3, 3, 'BV-0003', '2026-11-03', 240.00, 43.20, 283.20, 'registrada'),
	(4, 4, 4, 4, 'BV-0004', '2026-11-04', 790.00, 142.20, 932.20, 'registrada'),
	(5, 5, 5, 5, 'BV-0005', '2026-11-05', 2100.00, 378.00, 2478.00, 'registrada'),
	(6, 6, 6, 6, 'BV-0006', '2026-11-06', 1650.00, 297.00, 1947.00, 'registrada'),
	(7, 7, 7, 7, 'BV-0007', '2026-11-07', 420.00, 75.60, 495.60, 'registrada'),
	(8, 8, 8, 8, 'BV-0008', '2026-11-08', 580.00, 104.40, 684.40, 'registrada'),
	(9, 9, 9, 9, 'BV-0009', '2026-11-09', 780.00, 140.40, 920.40, 'registrada'),
	(10, 10, 10, 10, 'BV-0010', '2026-11-10', 220.00, 39.60, 259.60, 'registrada');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
