-- ============================================================================
-- ARCHIVO: base_de_datos.sql
-- DESCRIPCIÓN: Base de datos completa 'automatas' (Inventario Verde)
-- INCLUYE: Empleados, Usuarios, 30 Productos con días de garantía,
--          36 Ventas distribuidas (Diario, Semanal y Mensual),
--          Devoluciones y Garantías precargadas para pruebas.
-- CONTRASEÑA DE TODAS LAS CUENTAS DE PRUEBA: Clave123!
-- ============================================================================

DROP DATABASE IF EXISTS automatas;
CREATE DATABASE automatas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE automatas;

-- ----------------------------------------------------------------------------
-- 1. TABLA DE EMPLEADOS (Administradores y Vendedores)
-- ----------------------------------------------------------------------------
CREATE TABLE empleados (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario VARCHAR(80) NOT NULL UNIQUE,
  alias VARCHAR(100) NOT NULL,
  clave VARCHAR(255) NOT NULL,
  telefono VARCHAR(30) NOT NULL,
  correo VARCHAR(190) NOT NULL,
  sexo VARCHAR(20) NOT NULL,
  rol ENUM('Administrador','Empleado') NOT NULL
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 2. TABLA DE USUARIOS (Clientes)
-- ----------------------------------------------------------------------------
CREATE TABLE usuarios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario VARCHAR(80) NOT NULL UNIQUE,
  alias VARCHAR(100) NOT NULL,
  clave VARCHAR(255) NOT NULL,
  telefono VARCHAR(30) NOT NULL,
  correo VARCHAR(190) NOT NULL,
  sexo VARCHAR(20) NOT NULL
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 3. TABLA DE PRODUCTOS (Inventario, precios y días de garantía)
-- ----------------------------------------------------------------------------
CREATE TABLE productos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cod_barras VARCHAR(100) NOT NULL UNIQUE,
  nombre VARCHAR(190) NOT NULL,
  cantidad INT UNSIGNED NOT NULL,
  proveedores VARCHAR(190) NOT NULL,
  especificaciones TEXT NOT NULL,
  fecha_caducidad DATE NOT NULL,
  costo_compra DECIMAL(10,2) NOT NULL,
  costo_venta DECIMAL(10,2) NOT NULL,
  dias_garantia INT UNSIGNED NOT NULL DEFAULT 30
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 4. TABLA DE VENTAS (Encabezado de cada transacción en el Punto de Venta)
-- ----------------------------------------------------------------------------
CREATE TABLE ventas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo_transaccion VARCHAR(60) NOT NULL UNIQUE,
  nombre_persona VARCHAR(190) NOT NULL,
  vendedor VARCHAR(190) NOT NULL,
  rol_operador VARCHAR(40) NOT NULL,
  metodo_pago VARCHAR(50) NOT NULL,
  banco VARCHAR(80) DEFAULT NULL,
  codigo_tarjeta VARCHAR(30) DEFAULT NULL,
  subtotal DECIMAL(10,2) NOT NULL,
  porcentaje_extra DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  monto_extra DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  total DECIMAL(10,2) NOT NULL,
  monto_recibido DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  cambio DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  estado VARCHAR(40) NOT NULL DEFAULT 'Completada',
  monto_devuelto DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  fecha_venta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ventas_fecha (fecha_venta)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 5. TABLA DETALLE DE VENTAS (Productos vendidos en cada transacción)
-- ----------------------------------------------------------------------------
CREATE TABLE detalle_ventas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  venta_id INT UNSIGNED NOT NULL,
  producto_id INT UNSIGNED NOT NULL,
  cod_barras VARCHAR(100) NOT NULL,
  nombre_producto VARCHAR(190) NOT NULL,
  cantidad INT UNSIGNED NOT NULL,
  cantidad_devuelta INT UNSIGNED NOT NULL DEFAULT 0,
  precio_unitario DECIMAL(10,2) NOT NULL,
  importe DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (venta_id) REFERENCES ventas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 6. TABLA DE DEVOLUCIONES (Encabezado de devoluciones parciales o totales)
-- ----------------------------------------------------------------------------
CREATE TABLE devoluciones (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo_devolucion VARCHAR(60) NOT NULL UNIQUE,
  venta_id INT UNSIGNED NOT NULL,
  codigo_transaccion VARCHAR(60) NOT NULL,
  tipo_devolucion VARCHAR(30) NOT NULL,
  motivo VARCHAR(255) NOT NULL,
  reintegrar_stock TINYINT(1) NOT NULL DEFAULT 1,
  monto_reembolsado DECIMAL(10,2) NOT NULL,
  registrado_por VARCHAR(190) NOT NULL,
  fecha_devolucion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (venta_id) REFERENCES ventas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 7. TABLA DETALLE DE DEVOLUCIONES (Artículos y cantidades devueltas)
-- ----------------------------------------------------------------------------
CREATE TABLE detalle_devoluciones (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  devolucion_id INT UNSIGNED NOT NULL,
  detalle_venta_id INT UNSIGNED NOT NULL,
  producto_id INT UNSIGNED NOT NULL,
  cod_barras VARCHAR(100) NOT NULL,
  nombre_producto VARCHAR(190) NOT NULL,
  cantidad_devuelta INT UNSIGNED NOT NULL,
  precio_unitario DECIMAL(10,2) NOT NULL,
  importe_devuelto DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (devolucion_id) REFERENCES devoluciones(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 8. TABLA DE GARANTÍAS (Control y seguimiento de garantías de productos)
-- ----------------------------------------------------------------------------
CREATE TABLE garantias (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo_garantia VARCHAR(60) NOT NULL UNIQUE,
  venta_id INT UNSIGNED NOT NULL,
  codigo_transaccion VARCHAR(60) NOT NULL,
  detalle_venta_id INT UNSIGNED NOT NULL,
  producto_id INT UNSIGNED NOT NULL,
  cod_barras VARCHAR(100) NOT NULL,
  nombre_producto VARCHAR(190) NOT NULL,
  cantidad INT UNSIGNED NOT NULL DEFAULT 1,
  cliente VARCHAR(190) NOT NULL,
  dias_garantia INT UNSIGNED NOT NULL DEFAULT 30,
  fecha_compra DATE NOT NULL,
  fecha_vencimiento DATE NOT NULL,
  tipo_solicitud VARCHAR(60) NOT NULL,
  falla_reportada TEXT NOT NULL,
  diagnostico TEXT DEFAULT NULL,
  estado VARCHAR(40) NOT NULL DEFAULT 'Pendiente',
  registrado_por VARCHAR(190) NOT NULL,
  fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (venta_id) REFERENCES ventas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- DATOS INICIALES: EMPLEADOS Y USUARIOS (Contraseña: Clave123!)
-- ============================================================================
INSERT INTO empleados (id, usuario, alias, clave, telefono, correo, sexo, rol) VALUES (1, 'manuel peña', 'Manuel Peña', '$2y$10$.rjpe17I81sGHJFvg8qlTOTGJznNCuEkCF4s21Hx4PbcxmbWlxQue', '2311234567', 'manuel@example.com', 'Masculino', 'Administrador');
INSERT INTO empleados (id, usuario, alias, clave, telefono, correo, sexo, rol) VALUES (2, 'empleado1', 'Carlos', '$2y$10$.rjpe17I81sGHJFvg8qlTOTGJznNCuEkCF4s21Hx4PbcxmbWlxQue', '2312345678', 'carlos@example.com', 'Masculino', 'Empleado');
INSERT INTO empleados (id, usuario, alias, clave, telefono, correo, sexo, rol) VALUES (3, 'Gabino', 'Gabino', '$2y$10$.rjpe17I81sGHJFvg8qlTOTGJznNCuEkCF4s21Hx4PbcxmbWlxQue', '4831056822', 'gabino@gmail.com', 'Masculino', 'Administrador');
INSERT INTO empleados (id, usuario, alias, clave, telefono, correo, sexo, rol) VALUES (4, 'Miguel', 'Miguel', '$2y$10$.rjpe17I81sGHJFvg8qlTOTGJznNCuEkCF4s21Hx4PbcxmbWlxQue', '4831056822', 'miguel@gmail.com', 'Masculino', 'Empleado');

INSERT INTO usuarios (id, usuario, alias, clave, telefono, correo, sexo) VALUES (1, 'usuario1', 'Ana Martínez', '$2y$10$.rjpe17I81sGHJFvg8qlTOTGJznNCuEkCF4s21Hx4PbcxmbWlxQue', '2313456789', 'ana@example.com', 'Femenino');
INSERT INTO usuarios (id, usuario, alias, clave, telefono, correo, sexo) VALUES (2, 'usuario2', 'Luis Hernández', '$2y$10$.rjpe17I81sGHJFvg8qlTOTGJznNCuEkCF4s21Hx4PbcxmbWlxQue', '2314567890', 'luis@example.com', 'Masculino');
INSERT INTO usuarios (id, usuario, alias, clave, telefono, correo, sexo) VALUES (3, 'Manuel', 'Manuel Cliente', '$2y$10$.rjpe17I81sGHJFvg8qlTOTGJznNCuEkCF4s21Hx4PbcxmbWlxQue', '4831056822', 'manuelc@example.com', 'Masculino');
INSERT INTO usuarios (id, usuario, alias, clave, telefono, correo, sexo) VALUES (4, 'German', 'Germán López', '$2y$10$.rjpe17I81sGHJFvg8qlTOTGJznNCuEkCF4s21Hx4PbcxmbWlxQue', '4831056822', 'german@gmail.com', 'Masculino');
INSERT INTO usuarios (id, usuario, alias, clave, telefono, correo, sexo) VALUES (5, 'Sofia', 'Sofía Ramírez', '$2y$10$.rjpe17I81sGHJFvg8qlTOTGJznNCuEkCF4s21Hx4PbcxmbWlxQue', '2315558899', 'sofia@example.com', 'Femenino');

-- ============================================================================
-- DATOS INICIALES: 30 PRODUCTOS (Inventario Verde)
-- ============================================================================
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (1, '75010001', 'Fertilizante Orgánico Humus 2kg', 45, 'AgroVerde MX', 'Humus de lombriz 100% natural para huertos y macetas.', '2028-06-30', 65.00, 120.00, 30);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (2, '75010002', 'Maceta Biodegradable Fibra de Coco 25cm', 60, 'EcoMacetas SA', 'Maceta ecológica transpirable de fibra de coco prensada.', '2029-12-31', 38.00, 75.00, 30);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (3, '75010003', 'Semillas de Tomate Orgánico 50g', 80, 'Semillas del Sur', 'Alto porcentaje de germinación (95%), variedad Saladette.', '2027-08-15', 20.00, 45.00, 15);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (4, '75010004', 'Sustrato Premium Tierra Negra 10kg', 50, 'TierraFértil', 'Mezcla enriquecida con perlita, vermiculita y composta madura.', '2028-11-30', 55.00, 110.00, 30);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (5, '75010005', 'Tijera de Poda Acero Inoxidable 8"', 35, 'Truper Jardín', 'Hojas templadas con seguro de bloqueo y mango ergonómico.', '2030-12-31', 110.00, 215.00, 180);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (6, '75010006', 'Aspersor de Riego Oscilatorio 18 Boq.', 28, 'HidroJardín', 'Cobertura de hasta 180 m² con ajuste de ángulo y presión.', '2030-12-31', 165.00, 320.00, 180);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (7, '75010007', 'Manguera Reforzada 3 Capas 25m', 22, 'HidroJardín', 'Manguera anti-torceduras 1/2 pulgada con conectores de latón.', '2030-12-31', 240.00, 449.00, 365);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (8, '75010008', 'Kit de Riego por Goteo 40 Plantas', 20, 'EcoRiego Pro', 'Incluye 30m de microtubería, goteros regulables y conectores.', '2030-12-31', 290.00, 520.00, 180);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (9, '75010009', 'Temporizador Digital de Riego Autom.', 18, 'EcoRiego Pro', 'Programador a prueba de agua IP65 con pantalla LCD y 4 horarios.', '2030-12-31', 380.00, 690.00, 365);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (10, '75010010', 'Fumigadora de Mochila Manual 16L', 15, 'AgroEquip MX', 'Tanque de polietileno resistente UV con lanza de latón y 3 boquillas.', '2030-12-31', 420.00, 780.00, 365);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (11, '75010011', 'Desbrozadora Eléctrica 600W', 12, 'GreenPower Tools', 'Motor 600W, cabezal automático de hilo nylon y mango telescópico.', '2030-12-31', 790.00, 1390.00, 365);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (12, '75010012', 'Sopladora de Hojas Inalámbrica 20V', 10, 'GreenPower Tools', 'Incluye batería de litio 2.0Ah, cargador rápido y 2 velocidades.', '2030-12-31', 980.00, 1690.00, 365);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (13, '75010013', 'Cortasetos Eléctrico Cuchilla 50cm', 9, 'GreenPower Tools', 'Doble acción de corte láser 550W con guarda protectora frontal.', '2030-12-31', 920.00, 1590.00, 365);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (14, '75010014', 'Insecticida Orgánico Aceite de Neem 1L', 40, 'BioProtector', 'Control ecológico de plagas (pulgón, mosca blanca y ácaros).', '2027-10-31', 95.00, 185.00, 30);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (15, '75010015', 'Fungicida Natural Cobre Ecológico 500ml', 36, 'BioProtector', 'Prevención de hongos en hortalizas, frutales y ornamentales.', '2027-09-30', 85.00, 165.00, 30);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (16, '75010016', 'Guantes de Jardinería Anticorte M/L', 55, 'Truper Jardín', 'Recubrimiento de nitrilo impermeable y palma antiderrapante.', '2030-12-31', 48.00, 95.00, 60);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (17, '75010017', 'Pala Cuadrada de Acero Mango Fresno', 24, 'Truper Jardín', 'Cabeza de acero al carbono calibre 16 con puño tipo Y.', '2030-12-31', 155.00, 289.00, 180);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (18, '75010018', 'Rastrillo Metálico 16 Dientes Reforzado', 26, 'Truper Jardín', 'Ideal para nivelar tierra y limpiar hojarasca; mango 1.5m.', '2030-12-31', 130.00, 245.00, 180);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (19, '75010019', 'Lámpara Solar LED para Jardín (Pack 4)', 30, 'SolarLuz MX', 'Encendido automático nocturno, acero inoxidable e IP65.', '2029-12-31', 190.00, 360.00, 180);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (20, '75010020', 'Medidor Digital 3 en 1 pH/Humedad/Luz', 25, 'AgroTech Lab', 'Sonda metálica de precisión para monitorear salud del suelo.', '2030-12-31', 140.00, 275.00, 90);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (21, '75010021', 'Semillas de Albahaca Dulce Italiana', 70, 'Semillas del Sur', 'Ideal para huerto urbano en cocina o balcón, sobre 25g.', '2027-12-01', 16.00, 38.00, 15);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (22, '75010022', 'Semillas de Chile Habanero Naranja', 65, 'Semillas del Sur', 'Variedad criolla de alto picor y rendimiento, sobre 20g.', '2027-11-15', 18.00, 42.00, 15);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (23, '75010023', 'Maceta Cerámica Esmaltada Blanca 30cm', 20, 'EcoMacetas SA', 'Acabado artesanal con plato recolector de agua integrado.', '2030-12-31', 145.00, 280.00, 60);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (24, '75010024', 'Charola de Germinación 72 Cavidades', 48, 'AgroVerde MX', 'Poliestireno reutilizable con domo transparente de humedad.', '2030-12-31', 42.00, 89.00, 30);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (25, '75010025', 'Compostador Doméstico Giratorio 160L', 11, 'EcoHogar Verde', 'Doble cámara ventilada con estructura de acero galvanizado.', '2030-12-31', 860.00, 1490.00, 365);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (26, '75010026', 'Bomba Sumergible para Fuente 45W', 16, 'HidroJardín', 'Caudal 2500 L/h silenciosa con protección térmica automática.', '2030-12-31', 310.00, 560.00, 365);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (27, '75010027', 'Malla Sombra Raschel 70% Rollo 4x5m', 19, 'AgroEquip MX', 'Protección UV para invernadero, vivero o terraza con ojillos.', '2030-12-31', 235.00, 430.00, 180);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (28, '75010028', 'Enraizador Líquido Natural 250ml', 42, 'BioProtector', 'Estimula el crecimiento rápido de raíces en esquejes y trasplantes.', '2027-07-31', 60.00, 125.00, 30);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (29, '75010029', 'Kit 3 Herramientas de Mano Jardinería', 34, 'Truper Jardín', 'Trasplantador, cultivador y bieldo con empuñadura suave.', '2030-12-31', 92.00, 179.00, 90);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (30, '75010030', 'Regadera Metálica Galvanizada 5 Litros', 27, 'EcoHogar Verde', 'Diseño clásico resistente a la corrosión con alcachofa removible.', '2030-12-31', 125.00, 240.00, 90);

-- ============================================================================
-- DATOS INICIALES: 36 VENTAS (Julio a Diciembre 2026 - Diario/Semanal/Mensual)
-- ============================================================================
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (1, 'VTA-20260708-101500-101', 'Ana Martínez (usuario1)', 'Manuel Peña (manuel peña)', 'Administrador', 'Efectivo', NULL, NULL, 580.00, 0.00, 0.00, 580.00, 600.00, 20.00, 'Completada', 0.00, '2026-07-08 10:15:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (2, 'VTA-20260719-164000-102', 'Luis Hernández (usuario2)', 'Carlos (empleado1)', 'Empleado', 'Tarjeta', 'Banorte', '1000-****-****-3134', 1580.00, 8.00, 126.40, 1706.40, 1706.40, 0.00, 'Completada', 0.00, '2026-07-19 16:40:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (3, 'VTA-20260728-121000-103', 'Sofía Ramírez (Sofia)', 'Gabino (Gabino)', 'Administrador', 'Transferencia', NULL, 'REF: REF-70128', 769.00, 0.00, 0.00, 769.00, 769.00, 0.00, 'Completada', 0.00, '2026-07-28 12:10:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (4, 'VTA-20260805-093000-104', 'Germán López (German)', 'Miguel (Miguel)', 'Empleado', 'Efectivo', NULL, NULL, 609.00, 0.00, 0.00, 609.00, 700.00, 91.00, 'Completada', 0.00, '2026-08-05 09:30:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (5, 'VTA-20260814-142200-105', 'Manuel Cliente (Manuel)', 'Manuel Peña (manuel peña)', 'Administrador', 'Tarjeta', 'BBVA', '1100-****-****-3185', 2050.00, 8.00, 164.00, 2214.00, 2214.00, 0.00, 'Completada', 0.00, '2026-08-14 14:22:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (6, 'VTA-20260822-110500-106', 'Ana Martínez (usuario1)', 'Carlos (empleado1)', 'Empleado', 'Efectivo', NULL, NULL, 511.00, 0.00, 0.00, 511.00, 600.00, 89.00, 'Completada', 0.00, '2026-08-22 11:05:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (7, 'VTA-20260829-175000-107', 'Público en General', 'Gabino (Gabino)', 'Administrador', 'Tarjeta', 'Santander', '1112-****-****-3219', 1150.00, 10.00, 115.00, 1265.00, 1265.00, 0.00, 'Completada', 0.00, '2026-08-29 17:50:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (8, 'VTA-20260904-104500-108', 'Sofía Ramírez (Sofia)', 'Miguel (Miguel)', 'Empleado', 'Transferencia', NULL, 'REF: REF-90904', 1730.00, 0.00, 0.00, 1730.00, 1730.00, 0.00, 'Completada', 0.00, '2026-09-04 10:45:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (9, 'VTA-20260912-131500-109', 'Luis Hernández (usuario2)', 'Manuel Peña (manuel peña)', 'Administrador', 'Tarjeta', 'Banamex', '1110-****-****-3253', 1210.00, 8.00, 96.80, 1306.80, 1306.80, 0.00, 'Completada', 0.00, '2026-09-12 13:15:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (10, 'VTA-20260921-153000-110', 'Germán López (German)', 'Carlos (empleado1)', 'Empleado', 'Efectivo', NULL, NULL, 724.00, 0.00, 0.00, 724.00, 800.00, 76.00, 'Completada', 0.00, '2026-09-21 15:30:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (11, 'VTA-20260928-181000-111', 'Ana Martínez (usuario1)', 'Autocobro / Tienda en línea', 'Usuario', 'Tarjeta', 'Banco Azteca', '1111-****-****-3287', 810.00, 10.00, 81.00, 891.00, 891.00, 0.00, 'Completada', 0.00, '2026-09-28 18:10:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (12, 'VTA-20261003-112000-112', 'Manuel Cliente (Manuel)', 'Gabino (Gabino)', 'Administrador', 'Efectivo', NULL, NULL, 967.00, 0.00, 0.00, 967.00, 1000.00, 33.00, 'Completada', 0.00, '2026-10-03 11:20:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (13, 'VTA-20261011-160500-113', 'Sofía Ramírez (Sofia)', 'Carlos (empleado1)', 'Empleado', 'Tarjeta', 'American Express', '1122-****-****-3321', 1685.00, 10.00, 168.50, 1853.50, 1853.50, 0.00, 'Completada', 0.00, '2026-10-11 16:05:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (14, 'VTA-20261018-100000-114', 'Público en General', 'Miguel (Miguel)', 'Empleado', 'Efectivo', NULL, NULL, 1100.00, 0.00, 0.00, 1100.00, 1150.00, 50.00, 'Completada', 0.00, '2026-10-18 10:00:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (15, 'VTA-20261025-144500-115', 'Luis Hernández (usuario2)', 'Manuel Peña (manuel peña)', 'Administrador', 'Transferencia', NULL, 'REF: REF-10254', 1110.00, 0.00, 0.00, 1110.00, 1110.00, 0.00, 'Completada', 0.00, '2026-10-25 14:45:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (16, 'VTA-20261030-123500-116', 'Germán López (German)', 'Carlos (empleado1)', 'Empleado', 'Tarjeta', 'Otro', '1123-****-****-3372', 1218.00, 15.00, 182.70, 1400.70, 1400.70, 0.00, 'Completada', 0.00, '2026-10-30 12:35:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (17, 'VTA-20261104-095000-117', 'Ana Martínez (usuario1)', 'Manuel Peña (manuel peña)', 'Administrador', 'Efectivo', NULL, NULL, 831.00, 0.00, 0.00, 831.00, 900.00, 69.00, 'Completada', 0.00, '2026-11-04 09:50:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (18, 'VTA-20261109-134000-118', 'Sofía Ramírez (Sofia)', 'Gabino (Gabino)', 'Administrador', 'Tarjeta', 'Banorte', '1000-****-****-3406', 1210.00, 8.00, 96.80, 1306.80, 1306.80, 0.00, 'Completada', 0.00, '2026-11-09 13:40:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (19, 'VTA-20261115-171500-119', 'Manuel Cliente (Manuel)', 'Miguel (Miguel)', 'Empleado', 'Transferencia', NULL, 'REF: REF-11158', 1110.00, 0.00, 0.00, 1110.00, 1110.00, 0.00, 'Completada', 0.00, '2026-11-15 17:15:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (20, 'VTA-20261123-102000-120', 'Luis Hernández (usuario2)', 'Carlos (empleado1)', 'Empleado', 'Efectivo', NULL, NULL, 788.00, 0.00, 0.00, 788.00, 800.00, 12.00, 'Devuelta parcialmente', 215.00, '2026-11-23 10:20:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (21, 'VTA-20261124-151000-121', 'Germán López (German)', 'Manuel Peña (manuel peña)', 'Administrador', 'Tarjeta', 'BBVA', '1100-****-****-3457', 1665.00, 8.00, 133.20, 1798.20, 1798.20, 0.00, 'Completada', 0.00, '2026-11-24 15:10:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (22, 'VTA-20261125-114500-122', 'Ana Martínez (usuario1)', 'Autocobro / Tienda en línea', 'Usuario', 'Transferencia', NULL, 'REF: REF-11251', 1000.00, 0.00, 0.00, 1000.00, 1000.00, 0.00, 'Completada', 0.00, '2026-11-25 11:45:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (23, 'VTA-20261126-163000-123', 'Público en General', 'Gabino (Gabino)', 'Administrador', 'Efectivo', NULL, NULL, 790.00, 0.00, 0.00, 790.00, 800.00, 10.00, 'Completada', 0.00, '2026-11-26 16:30:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (24, 'VTA-20261127-120500-124', 'Sofía Ramírez (Sofia)', 'Miguel (Miguel)', 'Empleado', 'Tarjeta', 'Santander', '1112-****-****-3508', 1009.00, 10.00, 100.90, 1109.90, 1109.90, 0.00, 'Completada', 0.00, '2026-11-27 12:05:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (25, 'VTA-20261128-180000-125', 'Manuel Cliente (Manuel)', 'Carlos (empleado1)', 'Empleado', 'Cuerpo', NULL, NULL, 472.00, 0.00, 0.00, 472.00, 472.00, 0.00, 'Completada', 0.00, '2026-11-28 18:00:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (26, 'VTA-20261129-141500-126', 'Luis Hernández (usuario2)', 'Manuel Peña (manuel peña)', 'Administrador', 'Tarjeta', 'Banamex', '1110-****-****-3542', 1880.00, 8.00, 150.40, 2030.40, 2030.40, 0.00, 'Completada', 0.00, '2026-11-29 14:15:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (27, 'VTA-20261130-094000-127', 'Ana Martínez (usuario1)', 'Manuel Peña (manuel peña)', 'Administrador', 'Efectivo', NULL, NULL, 880.00, 0.00, 0.00, 880.00, 900.00, 20.00, 'Devuelta parcialmente', 320.00, '2026-11-30 09:40:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (28, 'VTA-20261130-152500-128', 'Germán López (German)', 'Carlos (empleado1)', 'Empleado', 'Tarjeta', 'Banco Azteca', '1111-****-****-3576', 1710.00, 10.00, 171.00, 1881.00, 1881.00, 0.00, 'Completada', 0.00, '2026-11-30 15:25:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (29, 'VTA-20261201-103000-129', 'Sofía Ramírez (Sofia)', 'Gabino (Gabino)', 'Administrador', 'Transferencia', NULL, 'REF: REF-12011', 1655.00, 0.00, 0.00, 1655.00, 1655.00, 0.00, 'Completada', 0.00, '2026-12-01 10:30:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (30, 'VTA-20261201-165000-130', 'Público en General', 'Miguel (Miguel)', 'Empleado', 'Efectivo', NULL, NULL, 1013.00, 0.00, 0.00, 1013.00, 1100.00, 87.00, 'Devuelta totalmente', 1013.00, '2026-12-01 16:50:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (31, 'VTA-20261202-081500-131', 'Ana Martínez (usuario1)', 'Manuel Peña (manuel peña)', 'Administrador', 'Efectivo', NULL, NULL, 515.00, 0.00, 0.00, 515.00, 600.00, 85.00, 'Completada', 0.00, '2026-12-02 08:15:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (32, 'VTA-20261202-084200-132', 'Luis Hernández (usuario2)', 'Carlos (empleado1)', 'Empleado', 'Tarjeta', 'Banorte', '1000-****-****-3644', 1605.00, 8.00, 128.40, 1733.40, 1733.40, 0.00, 'Devuelta parcialmente', 232.20, '2026-12-02 08:42:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (33, 'VTA-20261202-090500-133', 'Sofía Ramírez (Sofia)', 'Autocobro / Tienda en línea', 'Usuario', 'Transferencia', NULL, 'REF: REF-12029', 1080.00, 0.00, 0.00, 1080.00, 1080.00, 0.00, 'Completada', 0.00, '2026-12-02 09:05:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (34, 'VTA-20261202-091400-134', 'Germán López (German)', 'Gabino (Gabino)', 'Administrador', 'Tarjeta', 'Santander', '1112-****-****-3678', 1780.00, 10.00, 178.00, 1958.00, 1958.00, 0.00, 'Completada', 0.00, '2026-12-02 09:14:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (35, 'VTA-20261202-092200-135', 'Manuel Cliente (Manuel)', 'Miguel (Miguel)', 'Empleado', 'Efectivo', NULL, NULL, 879.00, 0.00, 0.00, 879.00, 900.00, 21.00, 'Completada', 0.00, '2026-12-02 09:22:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (36, 'VTA-20261202-092800-136', 'Público en General', 'Manuel Peña (manuel peña)', 'Administrador', 'Tarjeta', 'Otro', '1123-****-****-3712', 1150.00, 15.00, 172.50, 1322.50, 1322.50, 0.00, 'Completada', 0.00, '2026-12-02 09:28:00');

-- Detalle de productos vendidos por cada transacción
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (1, 1, 1, '75010001', 'Fertilizante Orgánico Humus 2kg', 3, 0, 120.00, 360.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (2, 1, 4, '75010004', 'Sustrato Premium Tierra Negra 10kg', 2, 0, 110.00, 220.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (3, 2, 11, '75010011', 'Desbrozadora Eléctrica 600W', 1, 0, 1390.00, 1390.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (4, 2, 16, '75010016', 'Guantes de Jardinería Anticorte M/L', 2, 0, 95.00, 190.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (5, 3, 7, '75010007', 'Manguera Reforzada 3 Capas 25m', 1, 0, 449.00, 449.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (6, 3, 6, '75010006', 'Aspersor de Riego Oscilatorio 18 Boq.', 1, 0, 320.00, 320.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (7, 4, 5, '75010005', 'Tijera de Poda Acero Inoxidable 8"', 2, 0, 215.00, 430.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (8, 4, 29, '75010029', 'Kit 3 Herramientas de Mano Jardinería', 1, 0, 179.00, 179.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (9, 5, 12, '75010012', 'Sopladora de Hojas Inalámbrica 20V', 1, 0, 1690.00, 1690.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (10, 5, 19, '75010019', 'Lámpara Solar LED para Jardín (Pack 4)', 1, 0, 360.00, 360.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (11, 6, 2, '75010002', 'Maceta Biodegradable Fibra de Coco 25cm', 4, 0, 75.00, 300.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (12, 6, 3, '75010003', 'Semillas de Tomate Orgánico 50g', 3, 0, 45.00, 135.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (13, 6, 21, '75010021', 'Semillas de Albahaca Dulce Italiana', 2, 0, 38.00, 76.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (14, 7, 10, '75010010', 'Fumigadora de Mochila Manual 16L', 1, 0, 780.00, 780.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (15, 7, 14, '75010014', 'Insecticida Orgánico Aceite de Neem 1L', 2, 0, 185.00, 370.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (16, 8, 25, '75010025', 'Compostador Doméstico Giratorio 160L', 1, 0, 1490.00, 1490.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (17, 8, 1, '75010001', 'Fertilizante Orgánico Humus 2kg', 2, 0, 120.00, 240.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (18, 9, 8, '75010008', 'Kit de Riego por Goteo 40 Plantas', 1, 0, 520.00, 520.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (19, 9, 9, '75010009', 'Temporizador Digital de Riego Autom.', 1, 0, 690.00, 690.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (20, 10, 17, '75010017', 'Pala Cuadrada de Acero Mango Fresno', 1, 0, 289.00, 289.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (21, 10, 18, '75010018', 'Rastrillo Metálico 16 Dientes Reforzado', 1, 0, 245.00, 245.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (22, 10, 16, '75010016', 'Guantes de Jardinería Anticorte M/L', 2, 0, 95.00, 190.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (23, 11, 23, '75010023', 'Maceta Cerámica Esmaltada Blanca 30cm', 2, 0, 280.00, 560.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (24, 11, 28, '75010028', 'Enraizador Líquido Natural 250ml', 2, 0, 125.00, 250.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (25, 12, 15, '75010015', 'Fungicida Natural Cobre Ecológico 500ml', 2, 0, 165.00, 330.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (26, 12, 14, '75010014', 'Insecticida Orgánico Aceite de Neem 1L', 2, 0, 185.00, 370.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (27, 12, 24, '75010024', 'Charola de Germinación 72 Cavidades', 3, 0, 89.00, 267.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (28, 13, 13, '75010013', 'Cortasetos Eléctrico Cuchilla 50cm', 1, 0, 1590.00, 1590.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (29, 13, 16, '75010016', 'Guantes de Jardinería Anticorte M/L', 1, 0, 95.00, 95.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (30, 14, 27, '75010027', 'Malla Sombra Raschel 70% Rollo 4x5m', 2, 0, 430.00, 860.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (31, 14, 30, '75010030', 'Regadera Metálica Galvanizada 5 Litros', 1, 0, 240.00, 240.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (32, 15, 26, '75010026', 'Bomba Sumergible para Fuente 45W', 1, 0, 560.00, 560.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (33, 15, 20, '75010020', 'Medidor Digital 3 en 1 pH/Humedad/Luz', 2, 0, 275.00, 550.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (34, 16, 7, '75010007', 'Manguera Reforzada 3 Capas 25m', 2, 0, 449.00, 898.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (35, 16, 6, '75010006', 'Aspersor de Riego Oscilatorio 18 Boq.', 1, 0, 320.00, 320.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (36, 17, 1, '75010001', 'Fertilizante Orgánico Humus 2kg', 4, 0, 120.00, 480.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (37, 17, 2, '75010002', 'Maceta Biodegradable Fibra de Coco 25cm', 3, 0, 75.00, 225.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (38, 17, 22, '75010022', 'Semillas de Chile Habanero Naranja', 3, 0, 42.00, 126.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (39, 18, 9, '75010009', 'Temporizador Digital de Riego Autom.', 1, 0, 690.00, 690.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (40, 18, 8, '75010008', 'Kit de Riego por Goteo 40 Plantas', 1, 0, 520.00, 520.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (41, 19, 10, '75010010', 'Fumigadora de Mochila Manual 16L', 1, 0, 780.00, 780.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (42, 19, 15, '75010015', 'Fungicida Natural Cobre Ecológico 500ml', 2, 0, 165.00, 330.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (43, 20, 5, '75010005', 'Tijera de Poda Acero Inoxidable 8"', 2, 1, 215.00, 430.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (44, 20, 29, '75010029', 'Kit 3 Herramientas de Mano Jardinería', 2, 0, 179.00, 358.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (45, 21, 11, '75010011', 'Desbrozadora Eléctrica 600W', 1, 0, 1390.00, 1390.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (46, 21, 20, '75010020', 'Medidor Digital 3 en 1 pH/Humedad/Luz', 1, 0, 275.00, 275.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (47, 22, 19, '75010019', 'Lámpara Solar LED para Jardín (Pack 4)', 2, 0, 360.00, 720.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (48, 22, 23, '75010023', 'Maceta Cerámica Esmaltada Blanca 30cm', 1, 0, 280.00, 280.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (49, 23, 4, '75010004', 'Sustrato Premium Tierra Negra 10kg', 5, 0, 110.00, 550.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (50, 23, 1, '75010001', 'Fertilizante Orgánico Humus 2kg', 2, 0, 120.00, 240.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (51, 24, 26, '75010026', 'Bomba Sumergible para Fuente 45W', 1, 0, 560.00, 560.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (52, 24, 7, '75010007', 'Manguera Reforzada 3 Capas 25m', 1, 0, 449.00, 449.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (53, 25, 3, '75010003', 'Semillas de Tomate Orgánico 50g', 4, 0, 45.00, 180.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (54, 25, 21, '75010021', 'Semillas de Albahaca Dulce Italiana', 3, 0, 38.00, 114.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (55, 25, 24, '75010024', 'Charola de Germinación 72 Cavidades', 2, 0, 89.00, 178.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (56, 26, 12, '75010012', 'Sopladora de Hojas Inalámbrica 20V', 1, 0, 1690.00, 1690.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (57, 26, 16, '75010016', 'Guantes de Jardinería Anticorte M/L', 2, 0, 95.00, 190.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (58, 27, 6, '75010006', 'Aspersor de Riego Oscilatorio 18 Boq.', 2, 1, 320.00, 640.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (59, 27, 30, '75010030', 'Regadera Metálica Galvanizada 5 Litros', 1, 0, 240.00, 240.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (60, 28, 25, '75010025', 'Compostador Doméstico Giratorio 160L', 1, 0, 1490.00, 1490.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (61, 28, 4, '75010004', 'Sustrato Premium Tierra Negra 10kg', 2, 0, 110.00, 220.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (62, 29, 9, '75010009', 'Temporizador Digital de Riego Autom.', 2, 0, 690.00, 1380.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (63, 29, 20, '75010020', 'Medidor Digital 3 en 1 pH/Humedad/Luz', 1, 0, 275.00, 275.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (64, 30, 17, '75010017', 'Pala Cuadrada de Acero Mango Fresno', 2, 2, 289.00, 578.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (65, 30, 18, '75010018', 'Rastrillo Metálico 16 Dientes Reforzado', 1, 1, 245.00, 245.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (66, 30, 16, '75010016', 'Guantes de Jardinería Anticorte M/L', 2, 2, 95.00, 190.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (67, 31, 1, '75010001', 'Fertilizante Orgánico Humus 2kg', 2, 0, 120.00, 240.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (68, 31, 2, '75010002', 'Maceta Biodegradable Fibra de Coco 25cm', 2, 0, 75.00, 150.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (69, 31, 28, '75010028', 'Enraizador Líquido Natural 250ml', 1, 0, 125.00, 125.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (70, 32, 11, '75010011', 'Desbrozadora Eléctrica 600W', 1, 0, 1390.00, 1390.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (71, 32, 5, '75010005', 'Tijera de Poda Acero Inoxidable 8"', 1, 1, 215.00, 215.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (72, 33, 8, '75010008', 'Kit de Riego por Goteo 40 Plantas', 1, 0, 520.00, 520.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (73, 33, 23, '75010023', 'Maceta Cerámica Esmaltada Blanca 30cm', 2, 0, 280.00, 560.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (74, 34, 13, '75010013', 'Cortasetos Eléctrico Cuchilla 50cm', 1, 0, 1590.00, 1590.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (75, 34, 16, '75010016', 'Guantes de Jardinería Anticorte M/L', 2, 0, 95.00, 190.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (76, 35, 14, '75010014', 'Insecticida Orgánico Aceite de Neem 1L', 2, 0, 185.00, 370.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (77, 35, 15, '75010015', 'Fungicida Natural Cobre Ecológico 500ml', 2, 0, 165.00, 330.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (78, 35, 29, '75010029', 'Kit 3 Herramientas de Mano Jardinería', 1, 0, 179.00, 179.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (79, 36, 19, '75010019', 'Lámpara Solar LED para Jardín (Pack 4)', 2, 0, 360.00, 720.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (80, 36, 27, '75010027', 'Malla Sombra Raschel 70% Rollo 4x5m', 1, 0, 430.00, 430.00);

-- ============================================================================
-- DATOS INICIALES: DEVOLUCIONES Y DETALLE DE DEVOLUCIONES
-- ============================================================================
INSERT INTO devoluciones (id, codigo_devolucion, venta_id, codigo_transaccion, tipo_devolucion, motivo, reintegrar_stock, monto_reembolsado, registrado_por, fecha_devolucion) VALUES (1, 'DEV-20261124-112000-501', 20, 'VTA-20261123-102000-120', 'Parcial', 'Producto defectuoso o en mal estado - Empaque abierto', 0, 215.00, 'Carlos (Empleado)', '2026-11-24 11:20:00');
INSERT INTO devoluciones (id, codigo_devolucion, venta_id, codigo_transaccion, tipo_devolucion, motivo, reintegrar_stock, monto_reembolsado, registrado_por, fecha_devolucion) VALUES (2, 'DEV-20261201-091500-502', 27, 'VTA-20261130-094000-127', 'Parcial', 'Cancelación / Insatisfacción del cliente', 1, 320.00, 'manuel peña (Administrador)', '2026-12-01 09:15:00');
INSERT INTO devoluciones (id, codigo_devolucion, venta_id, codigo_transaccion, tipo_devolucion, motivo, reintegrar_stock, monto_reembolsado, registrado_por, fecha_devolucion) VALUES (3, 'DEV-20261201-181000-503', 30, 'VTA-20261201-165000-130', 'Total', 'Error de cobro en la transacción', 1, 1013.00, 'Miguel (Empleado)', '2026-12-01 18:10:00');
INSERT INTO devoluciones (id, codigo_devolucion, venta_id, codigo_transaccion, tipo_devolucion, motivo, reintegrar_stock, monto_reembolsado, registrado_por, fecha_devolucion) VALUES (4, 'DEV-20261202-091000-504', 32, 'VTA-20261202-084200-132', 'Parcial', 'Producto equivocado en la entrega', 1, 232.20, 'manuel peña (Administrador)', '2026-12-02 09:10:00');
INSERT INTO detalle_devoluciones (devolucion_id, detalle_venta_id, producto_id, cod_barras, nombre_producto, cantidad_devuelta, precio_unitario, importe_devuelto) VALUES (1, 43, 5, '75010005', 'Tijera de Poda Acero Inoxidable 8"', 1, 215.00, 215.00);
INSERT INTO detalle_devoluciones (devolucion_id, detalle_venta_id, producto_id, cod_barras, nombre_producto, cantidad_devuelta, precio_unitario, importe_devuelto) VALUES (2, 58, 6, '75010006', 'Aspersor de Riego Oscilatorio 18 Boq.', 1, 320.00, 320.00);
INSERT INTO detalle_devoluciones (devolucion_id, detalle_venta_id, producto_id, cod_barras, nombre_producto, cantidad_devuelta, precio_unitario, importe_devuelto) VALUES (3, 64, 17, '75010017', 'Pala Cuadrada de Acero Mango Fresno', 2, 289.00, 578.00);
INSERT INTO detalle_devoluciones (devolucion_id, detalle_venta_id, producto_id, cod_barras, nombre_producto, cantidad_devuelta, precio_unitario, importe_devuelto) VALUES (3, 65, 18, '75010018', 'Rastrillo Metálico 16 Dientes Reforzado', 1, 245.00, 245.00);
INSERT INTO detalle_devoluciones (devolucion_id, detalle_venta_id, producto_id, cod_barras, nombre_producto, cantidad_devuelta, precio_unitario, importe_devuelto) VALUES (3, 66, 16, '75010016', 'Guantes de Jardinería Anticorte M/L', 2, 95.00, 190.00);
INSERT INTO detalle_devoluciones (devolucion_id, detalle_venta_id, producto_id, cod_barras, nombre_producto, cantidad_devuelta, precio_unitario, importe_devuelto) VALUES (4, 71, 5, '75010005', 'Tijera de Poda Acero Inoxidable 8"', 1, 215.00, 215.00);

-- ============================================================================
-- DATOS INICIALES: 6 GARANTÍAS DE PRODUCTOS
-- ============================================================================
INSERT INTO garantias (id, codigo_garantia, venta_id, codigo_transaccion, detalle_venta_id, producto_id, cod_barras, nombre_producto, cantidad, cliente, dias_garantia, fecha_compra, fecha_vencimiento, tipo_solicitud, falla_reportada, diagnostico, estado, registrado_por, fecha_registro) VALUES (1, 'GAR-20260820-110000-701', 2, 'VTA-20260719-164000-102', 3, 11, '75010011', 'Desbrozadora Eléctrica 600W', 1, 'Luis Hernández (usuario2)', 365, '2026-07-19', '2027-07-19', 'Reparación', 'El cabezal de la desbrozadora se traba al encender.', 'Se reemplazó resorte del cabezal y se probó correctamente.', 'Finalizada', 'manuel peña (Administrador)', '2026-08-20 11:00:00');
INSERT INTO garantias (id, codigo_garantia, venta_id, codigo_transaccion, detalle_venta_id, producto_id, cod_barras, nombre_producto, cantidad, cliente, dias_garantia, fecha_compra, fecha_vencimiento, tipo_solicitud, falla_reportada, diagnostico, estado, registrado_por, fecha_registro) VALUES (2, 'GAR-20261012-143000-702', 5, 'VTA-20260814-142200-105', 9, 12, '75010012', 'Sopladora de Hojas Inalámbrica 20V', 1, 'Manuel Cliente (Manuel)', 365, '2026-08-14', '2027-08-14', 'Cambio físico', 'La batería de la sopladora 20V no retiene la carga.', 'Falla de fábrica confirmada en celdas; cambio autorizado.', 'Aprobada', 'Gabino (Administrador)', '2026-10-12 14:30:00');
INSERT INTO garantias (id, codigo_garantia, venta_id, codigo_transaccion, detalle_venta_id, producto_id, cod_barras, nombre_producto, cantidad, cliente, dias_garantia, fecha_compra, fecha_vencimiento, tipo_solicitud, falla_reportada, diagnostico, estado, registrado_por, fecha_registro) VALUES (3, 'GAR-20261118-101500-703', 9, 'VTA-20260912-131500-109', 19, 9, '75010009', 'Temporizador Digital de Riego Autom.', 1, 'Luis Hernández (usuario2)', 365, '2026-09-12', '2027-09-12', 'Revisión técnica', 'La pantalla LCD del temporizador parpadea con lluvia.', 'En taller de diagnóstico revisando sello impermeable IP65.', 'En revisión', 'Carlos (Empleado)', '2026-11-18 10:15:00');
INSERT INTO garantias (id, codigo_garantia, venta_id, codigo_transaccion, detalle_venta_id, producto_id, cod_barras, nombre_producto, cantidad, cliente, dias_garantia, fecha_compra, fecha_vencimiento, tipo_solicitud, falla_reportada, diagnostico, estado, registrado_por, fecha_registro) VALUES (4, 'GAR-20261128-164000-704', 13, 'VTA-20261011-160500-113', 28, 13, '75010013', 'Cortasetos Eléctrico Cuchilla 50cm', 1, 'Sofía Ramírez (Sofia)', 365, '2026-10-11', '2027-10-11', 'Cambio físico', 'Cuchilla del cortasetos presenta vibración excesiva.', 'Pendiente de inspección física en mostrador.', 'Pendiente', 'Miguel (Empleado)', '2026-11-28 16:40:00');
INSERT INTO garantias (id, codigo_garantia, venta_id, codigo_transaccion, detalle_venta_id, producto_id, cod_barras, nombre_producto, cantidad, cliente, dias_garantia, fecha_compra, fecha_vencimiento, tipo_solicitud, falla_reportada, diagnostico, estado, registrado_por, fecha_registro) VALUES (5, 'GAR-20261202-090000-705', 21, 'VTA-20261124-151000-121', 45, 11, '75010011', 'Desbrozadora Eléctrica 600W', 1, 'Germán López (German)', 365, '2026-11-24', '2027-11-24', 'Revisión técnica', 'Desbrozadora 600W se apaga después de 5 minutos de uso.', 'Recibida hoy para verificación de motor térmico.', 'Pendiente', 'manuel peña (Administrador)', '2026-12-02 09:00:00');
INSERT INTO garantias (id, codigo_garantia, venta_id, codigo_transaccion, detalle_venta_id, producto_id, cod_barras, nombre_producto, cantidad, cliente, dias_garantia, fecha_compra, fecha_vencimiento, tipo_solicitud, falla_reportada, diagnostico, estado, registrado_por, fecha_registro) VALUES (6, 'GAR-20261125-132000-706', 15, 'VTA-20261025-144500-115', 32, 26, '75010026', 'Bomba Sumergible para Fuente 45W', 1, 'Luis Hernández (usuario2)', 365, '2026-10-25', '2027-10-25', 'Reparación', 'Bomba sumergible con cable cortado por golpe accidental.', 'Daño físico por mal uso no cubierto por póliza de garantía.', 'Rechazada', 'Gabino (Administrador)', '2026-11-25 13:20:00');
