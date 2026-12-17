CREATE DATABASE IF NOT EXISTS `maxikiosco`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;
USE `maxikiosco`;

-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: maxikiosco
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `detalleventas`
--

DROP TABLE IF EXISTS `detalleventas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `detalleventas` (
  `ID_DetalleVenta` int(20) NOT NULL AUTO_INCREMENT COMMENT 'Identificador del detalle',
  `ID_Venta` int(11) NOT NULL COMMENT 'Venta asociada',
  `ID_Producto` int(11) NOT NULL COMMENT 'Producto vendido',
  `Cantidad` int(255) NOT NULL COMMENT 'Cantidad vendida',
  `SubTotal` decimal(65,2) NOT NULL,
  PRIMARY KEY (`ID_DetalleVenta`),
  KEY `ID_Venta` (`ID_Venta`),
  KEY `ID_Producto` (`ID_Producto`),
  KEY `idx_detalleventa_venta_cantidad` (`ID_Venta`,`Cantidad`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Tabla: Detalle_Venta';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detalleventas`
--

LOCK TABLES `detalleventas` WRITE;
/*!40000 ALTER TABLE `detalleventas` DISABLE KEYS */;
/*!40000 ALTER TABLE `detalleventas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permisos_roles`
--

DROP TABLE IF EXISTS `permisos_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permisos_roles` (
  `Rol` varchar(20) NOT NULL,
  `Modulo` varchar(50) NOT NULL,
  `Permitido` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`Rol`,`Modulo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permisos_roles`
--

LOCK TABLES `permisos_roles` WRITE;
/*!40000 ALTER TABLE `permisos_roles` DISABLE KEYS */;
/*!40000 ALTER TABLE `permisos_roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `productos`
--

DROP TABLE IF EXISTS `productos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `productos` (
  `ID_Producto` int(11) NOT NULL AUTO_INCREMENT COMMENT 'Identificador del producto',
  `Nombre` varchar(50) NOT NULL COMMENT 'Nombre del producto',
  `Codigo` varchar(50) DEFAULT NULL COMMENT 'Código del producto',
  `Precio` decimal(10,2) NOT NULL COMMENT 'Precio del producto',
  `Stock` int(255) NOT NULL COMMENT 'Cantidad disponible',
  `Marca` varchar(100) NOT NULL COMMENT 'Categoría del producto',
  PRIMARY KEY (`ID_Producto`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Tabla: Productos';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `productos`
--

LOCK TABLES `productos` WRITE;
/*!40000 ALTER TABLE `productos` DISABLE KEYS */;
/*!40000 ALTER TABLE `productos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `proveedores`
--

DROP TABLE IF EXISTS `proveedores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `proveedores` (
  `ID_Proveedor` int(11) NOT NULL AUTO_INCREMENT COMMENT 'Identificador del proveedor',
  `Nombre` varchar(100) NOT NULL COMMENT 'Nombre del proveedor',
  `Telefono` varchar(30) NOT NULL COMMENT 'Telefono del proveedor',
  `Email` varchar(100) NOT NULL COMMENT 'Email del proveedor',
  PRIMARY KEY (`ID_Proveedor`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Tabla: Proveedores';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `proveedores`
--

LOCK TABLES `proveedores` WRITE;
/*!40000 ALTER TABLE `proveedores` DISABLE KEYS */;
/*!40000 ALTER TABLE `proveedores` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `turnos`
--

DROP TABLE IF EXISTS `turnos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `turnos` (
  `ID_Turno` int(11) NOT NULL AUTO_INCREMENT,
  `ID_Usuario` int(11) NOT NULL,
  `Usuario` varchar(100) NOT NULL,
  `TipoTurno` varchar(10) DEFAULT NULL,
  `CajaInicial` decimal(10,2) NOT NULL DEFAULT 0.00,
  `CajaEntregada` decimal(10,2) DEFAULT NULL,
  `FechaApertura` datetime NOT NULL DEFAULT current_timestamp(),
  `FechaCierre` datetime DEFAULT NULL,
  `Estado` varchar(20) DEFAULT 'abierto' COMMENT 'abierto, cerrado',
  `ID_Venta` int(11) DEFAULT NULL,
  PRIMARY KEY (`ID_Turno`),
  KEY `idx_usuario` (`ID_Usuario`),
  KEY `idx_fecha` (`FechaApertura`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `turnos`
--

LOCK TABLES `turnos` WRITE;
/*!40000 ALTER TABLE `turnos` DISABLE KEYS */;
/*!40000 ALTER TABLE `turnos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `usuarios` (
  `ID_Usuario` int(11) NOT NULL AUTO_INCREMENT COMMENT 'Identificador del usuario',
  `Nombre` varchar(30) NOT NULL COMMENT 'Nombre del usuario',
  `Usuario` varchar(20) NOT NULL COMMENT 'Nombre de acceso',
  `Contraseña` varchar(200) NOT NULL COMMENT 'Hash de la clave de acceso',
  `Rol` varchar(30) NOT NULL COMMENT 'Tipo de usuario',
  PRIMARY KEY (`ID_Usuario`),
  UNIQUE KEY `uq_usuarios_usuario` (`Usuario`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Tabla: Usuarios';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuarios`
--

LOCK TABLES `usuarios` WRITE;
/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
INSERT INTO `usuarios` VALUES (1,'SISTEMA','SISTEMA','$2y$10$dFP5KH44F7YkcGUulczFF.4KVHwiP88mI2d1Vsk8G3U2fzR4moK46','admin');
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ventas`
--

DROP TABLE IF EXISTS `ventas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ventas` (
  `ID_Venta` int(20) NOT NULL AUTO_INCREMENT COMMENT 'Identificador de la venta',
  `Fecha` datetime NOT NULL,
  `Total` decimal(65,2) NOT NULL,
  `Recargo` decimal(65,2) NOT NULL DEFAULT 0.00,
  `ID_Usuario` int(11) NOT NULL COMMENT 'Usuario que realizó la venta',
  `ID_Turno` int(11) DEFAULT NULL,
  `MetodoPago` varchar(200) NOT NULL,
  PRIMARY KEY (`ID_Venta`),
  KEY `ID_Usuario` (`ID_Usuario`),
  KEY `idx_ventas_fecha` (`Fecha`),
  KEY `idx_ventas_turno_fecha` (`ID_Turno`,`Fecha`),
  CONSTRAINT `fk_ventas_turno` FOREIGN KEY (`ID_Turno`) REFERENCES `turnos` (`ID_Turno`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Tabla: Ventas';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ventas`
--

LOCK TABLES `ventas` WRITE;
/*!40000 ALTER TABLE `ventas` DISABLE KEYS */;
/*!40000 ALTER TABLE `ventas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'maxikiosco'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-18 17:47:37
