-- ============================================================================
-- ARCHIVO: base_de_datos.sql
-- DESCRIPCIÓN: Base de datos completa 'automatas' (Catálogo de Tecnología)
-- INCLUYE: Empleados, Usuarios, 30 Productos de Tecnología con garantía,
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
-- 3. TABLA DE PRODUCTOS (Inventario de tecnología, precios y días de garantía)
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
  dias_garantia INT UNSIGNED NOT NULL DEFAULT 90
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
  dias_garantia INT UNSIGNED NOT NULL DEFAULT 90,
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
INSERT INTO empleados (id, usuario, alias, clave, telefono, correo, sexo, rol) VALUES (1, 'manuel peña', 'Manuel Peña', '$2y$10$YKG3qGViYxWiYmP..OFvL.RKonjfLrrj7iC3MpzCJWbIDGC2Kru3G', '2311234567', 'manuel@example.com', 'Masculino', 'Administrador');
INSERT INTO empleados (id, usuario, alias, clave, telefono, correo, sexo, rol) VALUES (2, 'empleado1', 'Carlos', '$2y$10$YKG3qGViYxWiYmP..OFvL.RKonjfLrrj7iC3MpzCJWbIDGC2Kru3G', '2312345678', 'carlos@example.com', 'Masculino', 'Empleado');
INSERT INTO empleados (id, usuario, alias, clave, telefono, correo, sexo, rol) VALUES (3, 'Gabino', 'Gabino', '$2y$10$YKG3qGViYxWiYmP..OFvL.RKonjfLrrj7iC3MpzCJWbIDGC2Kru3G', '4831056822', 'gabino@gmail.com', 'Masculino', 'Administrador');
INSERT INTO empleados (id, usuario, alias, clave, telefono, correo, sexo, rol) VALUES (4, 'Miguel', 'Miguel', '$2y$10$YKG3qGViYxWiYmP..OFvL.RKonjfLrrj7iC3MpzCJWbIDGC2Kru3G', '4831056822', 'miguel@gmail.com', 'Masculino', 'Empleado');

INSERT INTO usuarios (id, usuario, alias, clave, telefono, correo, sexo) VALUES (1, 'usuario1', 'Ana Martínez', '$2y$10$YKG3qGViYxWiYmP..OFvL.RKonjfLrrj7iC3MpzCJWbIDGC2Kru3G', '2313456789', 'ana@example.com', 'Femenino');
INSERT INTO usuarios (id, usuario, alias, clave, telefono, correo, sexo) VALUES (2, 'usuario2', 'Luis Hernández', '$2y$10$YKG3qGViYxWiYmP..OFvL.RKonjfLrrj7iC3MpzCJWbIDGC2Kru3G', '2314567890', 'luis@example.com', 'Masculino');
INSERT INTO usuarios (id, usuario, alias, clave, telefono, correo, sexo) VALUES (3, 'Manuel', 'Manuel Cliente', '$2y$10$YKG3qGViYxWiYmP..OFvL.RKonjfLrrj7iC3MpzCJWbIDGC2Kru3G', '4831056822', 'manuelc@example.com', 'Masculino');
INSERT INTO usuarios (id, usuario, alias, clave, telefono, correo, sexo) VALUES (4, 'German', 'Germán López', '$2y$10$YKG3qGViYxWiYmP..OFvL.RKonjfLrrj7iC3MpzCJWbIDGC2Kru3G', '4831056822', 'german@gmail.com', 'Masculino');
INSERT INTO usuarios (id, usuario, alias, clave, telefono, correo, sexo) VALUES (5, 'Sofia', 'Sofía Ramírez', '$2y$10$YKG3qGViYxWiYmP..OFvL.RKonjfLrrj7iC3MpzCJWbIDGC2Kru3G', '2315558899', 'sofia@example.com', 'Femenino');

-- ============================================================================
-- DATOS INICIALES: 30 PRODUCTOS DE TECNOLOGÍA
-- ============================================================================
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (1, '75010001', 'Cargador Rápido GaN USB-C 65W', 45, 'Anker Tech', '3 puertos (2 USB-C PD + 1 USB-A), carga laptop y celular simultáneamente.', '2030-12-31', 310.00, 549.00, 365);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (2, '75010002', 'Cargador Pared USB-C 25W Carga Rápida', 60, 'Samsung Tech', 'Adaptador compacto con tecnología Super Fast Charging y protección térmica.', '2030-12-31', 150.00, 289.00, 180);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (3, '75010003', 'Cable USB-C a USB-C Trenzado 2m 100W', 80, 'UGREEN México', 'Cable nylon reforzado compatible con Power Delivery 100W y datos 480Mbps.', '2030-12-31', 85.00, 169.00, 90);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (4, '75010004', 'Power Bank 20,000mAh Carga Rápida 22.5W', 32, 'Anker Tech', 'Batería externa portátil con pantalla LED de porcentaje y doble salida USB.', '2029-12-31', 420.00, 749.00, 365);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (5, '75010005', 'Hub USB-C 7 en 1 HDMI 4K + PD 100W', 28, 'UGREEN México', 'Adaptador multipuerto de aluminio con HDMI 4K, 3 USB 3.0 y lector SD/TF.', '2030-12-31', 290.00, 529.00, 180);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (6, '75010006', 'Regulador de Voltaje 8 Contactos 1200VA', 20, 'Koblenz Tech', 'Protección contra picos de voltaje y descargas eléctricas para PC/consola.', '2030-12-31', 390.00, 690.00, 365);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (7, '75010007', 'Teclado Mecánico RGB Switch Rojo 65%', 25, 'HyperX México', 'Teclado compacto mecánico anti-ghosting, retroiluminación RGB y cable USB-C.', '2030-12-31', 640.00, 1150.00, 365);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (8, '75010008', 'Teclado Inalámbrico Bluetooth Delgado', 38, 'Logitech MX', 'Teclado silencioso multidispositivo (hasta 3 equipos) con batería 24 meses.', '2030-12-31', 340.00, 599.00, 365);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (9, '75010009', 'Mouse Gamer Inalámbrico 12000 DPI RGB', 34, 'Logitech MX', 'Sensor óptico de alta precisión, 6 botones programables y peso ultraligero.', '2030-12-31', 410.00, 749.00, 365);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (10, '75010010', 'Mouse Ergonómico Vertical Inalámbrico', 30, 'UGREEN México', 'Diseño ergonómico que reduce fatiga de muñeca, receptor 2.4GHz y 4000 DPI.', '2030-12-31', 195.00, 369.00, 180);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (11, '75010011', 'Combo Teclado y Mouse Inalámbrico Slim', 40, 'Logitech MX', 'Kit práctico plug & play con nano receptor USB unificado y teclas en español.', '2030-12-31', 260.00, 469.00, 180);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (12, '75010012', 'Mousepad Gamer XXL Antideslizante 80x30', 55, 'Corsair MX', 'Superficie de microfibra impermeable con bordes cosidos de alta durabilidad.', '2030-12-31', 110.00, 219.00, 90);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (13, '75010013', 'Audífonos Bluetooth Cancelación Ruido', 26, 'Sony Audio MX', 'Diadema inalámbrica ANC, hasta 35 horas de batería y carga rápida USB-C.', '2029-12-31', 790.00, 1390.00, 365);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (14, '75010014', 'Audífonos Gamer Diadema 7.1 con Mic', 30, 'HyperX México', 'Sonido envolvente virtual 7.1, almohadillas memory foam y micrófono desmont.', '2030-12-31', 520.00, 929.00, 365);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (15, '75010015', 'Webcam Full HD 1080p con Tapa Privac.', 24, 'Logitech MX', 'Cámara web 1080p 30fps con corrección de luz automática y micrófono dual.', '2030-12-31', 410.00, 729.00, 365);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (16, '75010016', 'Micrófono Condensador USB Streaming', 18, 'HyperX México', 'Patrón cardioide con filtro antipop, brazo/tripié de escritorio y botón mute.', '2030-12-31', 580.00, 1049.00, 365);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (17, '75010017', 'Monitor LED IPS 24" Full HD 100Hz', 12, 'ASUS México', 'Pantalla sin bordes 1920x1080, 1ms MPRT, HDMI/VGA y filtro luz azul.', '2030-12-31', 1580.00, 2490.00, 365);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (18, '75010018', 'SSD NVMe M.2 PCIe 4.0 1TB', 22, 'Kingston MX', 'Lectura hasta 3500 MB/s, ideal para acelerar laptops y PCs de escritorio.', '2030-12-31', 760.00, 1290.00, 365);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (19, '75010019', 'SSD SATA 2.5" 480GB Alta Velocidad', 30, 'Kingston MX', 'Unidad de estado sólido 10x más rápida que HDD tradicional, 500 MB/s.', '2030-12-31', 390.00, 679.00, 365);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (20, '75010020', 'Disco Duro Externo Portátil 2TB USB 3.2', 16, 'Western Digital', 'Respaldo portátil plug & play compatible con Windows, Mac y consolas.', '2030-12-31', 890.00, 1490.00, 365);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (21, '75010021', 'Memoria USB 3.2 Metálica 128GB', 65, 'Kingston MX', 'Cuerpo metálico resistente sin tapa con velocidad de transferencia rápida.', '2030-12-31', 105.00, 199.00, 180);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (22, '75010022', 'Memoria RAM DDR4 16GB 3200MHz Desktop', 20, 'Corsair MX', 'Módulo DDR4 con disipador de aluminio de bajo perfil para alto rendimiento.', '2030-12-31', 460.00, 799.00, 365);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (23, '75010023', 'Router Wi-Fi 6 Doble Banda AX1800', 18, 'TP-Link México', '4 antenas de alta ganancia, puertos Gigabit y soporte para 40+ dispositivos.', '2030-12-31', 620.00, 1090.00, 365);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (24, '75010024', 'Repetidor Wi-Fi Doble Banda AC1200', 28, 'TP-Link México', 'Amplificador de señal de pared con puerto Ethernet y configuración por app.', '2030-12-31', 280.00, 499.00, 365);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (25, '75010025', 'Cable Ethernet Cat 6 Gigabit 15m', 48, 'Steren Pro', 'Cable de red UTP con conectores RJ45 blindados para baja latencia en gaming.', '2030-12-31', 95.00, 185.00, 90);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (26, '75010026', 'Adaptador USB Wi-Fi 6 + Bluetooth 5.3', 35, 'TP-Link México', 'Dongle USB doble banda sin drivers complejos para actualizar PCs sin Wi-Fi.', '2030-12-31', 195.00, 359.00, 180);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (27, '75010027', 'Base Enfriadora para Laptop 5 Ventil.', 24, 'Steren Pro', 'Soporte refrigerante con 5 ventiladores silenciosos LED y 5 niveles altura.', '2030-12-31', 240.00, 439.00, 180);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (28, '75010028', 'Soporte Plegable de Aluminio Laptop', 36, 'UGREEN México', 'Base portátil ergonómica de aleación de aluminio para laptops de 10" a 17".', '2030-12-31', 165.00, 319.00, 180);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (29, '75010029', 'Mochila Antirrobo Laptop 15.6" USB', 22, 'Targus MX', 'Tela repelente al agua con puerto externo de carga USB y compartimento acol.', '2030-12-31', 350.00, 629.00, 180);
INSERT INTO productos (id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (30, '75010030', 'Kit Limpiador de Pantallas y Teclados', 50, 'Steren Pro', 'Incluye spray antiestático 200ml, paño microfibra y cepillo extractor.', '2028-12-31', 65.00, 139.00, 90);

-- ============================================================================
-- DATOS INICIALES: 36 VENTAS (Julio a Diciembre 2026 - Diario/Semanal/Mensual)
-- ============================================================================
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (1, 'VTA-20260708-101500-101', 'Ana Martínez (usuario1)', 'Manuel Peña (manuel peña)', 'Administrador', 'Efectivo', NULL, NULL, 1436.00, 0.00, 0.00, 1436.00, 1500.00, 64.00, 'Completada', 0.00, '2026-07-08 10:15:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (2, 'VTA-20260719-164000-102', 'Luis Hernández (usuario2)', 'Carlos (empleado1)', 'Empleado', 'Tarjeta', 'Banorte', '1000-****-****-3134', 1369.00, 8.00, 109.52, 1478.52, 1478.52, 0.00, 'Completada', 0.00, '2026-07-19 16:40:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (3, 'VTA-20260728-121000-103', 'Sofía Ramírez (Sofia)', 'Gabino (Gabino)', 'Administrador', 'Transferencia', NULL, 'REF: REF-70128', 1688.00, 0.00, 0.00, 1688.00, 1688.00, 0.00, 'Completada', 0.00, '2026-07-28 12:10:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (4, 'VTA-20260805-093000-104', 'Germán López (German)', 'Miguel (Miguel)', 'Empleado', 'Efectivo', NULL, NULL, 947.00, 0.00, 0.00, 947.00, 1000.00, 53.00, 'Completada', 0.00, '2026-08-05 09:30:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (5, 'VTA-20260814-142200-105', 'Manuel Cliente (Manuel)', 'Manuel Peña (manuel peña)', 'Administrador', 'Tarjeta', 'BBVA', '1100-****-****-3185', 2139.00, 8.00, 171.12, 2310.12, 2310.12, 0.00, 'Completada', 0.00, '2026-08-14 14:22:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (6, 'VTA-20260822-110500-106', 'Ana Martínez (usuario1)', 'Carlos (empleado1)', 'Empleado', 'Efectivo', NULL, NULL, 1216.00, 0.00, 0.00, 1216.00, 1300.00, 84.00, 'Completada', 0.00, '2026-08-22 11:05:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (7, 'VTA-20260829-175000-107', 'Público en General', 'Gabino (Gabino)', 'Administrador', 'Tarjeta', 'Santander', '1112-****-****-3219', 1460.00, 10.00, 146.00, 1606.00, 1606.00, 0.00, 'Completada', 0.00, '2026-08-29 17:50:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (8, 'VTA-20260904-104500-108', 'Sofía Ramírez (Sofia)', 'Miguel (Miguel)', 'Empleado', 'Transferencia', NULL, 'REF: REF-90904', 2809.00, 0.00, 0.00, 2809.00, 2809.00, 0.00, 'Completada', 0.00, '2026-09-04 10:45:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (9, 'VTA-20260912-131500-109', 'Luis Hernández (usuario2)', 'Manuel Peña (manuel peña)', 'Administrador', 'Tarjeta', 'Banamex', '1110-****-****-3253', 1678.00, 8.00, 134.24, 1812.24, 1812.24, 0.00, 'Completada', 0.00, '2026-09-12 13:15:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (10, 'VTA-20260921-153000-110', 'Germán López (German)', 'Carlos (empleado1)', 'Empleado', 'Efectivo', NULL, NULL, 1557.00, 0.00, 0.00, 1557.00, 1600.00, 43.00, 'Completada', 0.00, '2026-09-21 15:30:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (11, 'VTA-20260928-181000-111', 'Ana Martínez (usuario1)', 'Autocobro / Tienda en línea', 'Usuario', 'Tarjeta', 'Banco Azteca', '1111-****-****-3287', 1778.00, 10.00, 177.80, 1955.80, 1955.80, 0.00, 'Completada', 0.00, '2026-09-28 18:10:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (12, 'VTA-20261003-112000-112', 'Manuel Cliente (Manuel)', 'Gabino (Gabino)', 'Administrador', 'Efectivo', NULL, NULL, 1756.00, 0.00, 0.00, 1756.00, 1800.00, 44.00, 'Completada', 0.00, '2026-10-03 11:20:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (13, 'VTA-20261011-160500-113', 'Sofía Ramírez (Sofia)', 'Carlos (empleado1)', 'Empleado', 'Tarjeta', 'American Express', '1122-****-****-3321', 2119.00, 10.00, 211.90, 2330.90, 2330.90, 0.00, 'Completada', 0.00, '2026-10-11 16:05:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (14, 'VTA-20261018-100000-114', 'Público en General', 'Miguel (Miguel)', 'Empleado', 'Efectivo', NULL, NULL, 1357.00, 0.00, 0.00, 1357.00, 1400.00, 43.00, 'Completada', 0.00, '2026-10-18 10:00:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (15, 'VTA-20261025-144500-115', 'Luis Hernández (usuario2)', 'Manuel Peña (manuel peña)', 'Administrador', 'Transferencia', NULL, 'REF: REF-10254', 2037.00, 0.00, 0.00, 2037.00, 2037.00, 0.00, 'Completada', 0.00, '2026-10-25 14:45:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (16, 'VTA-20261030-123500-116', 'Germán López (German)', 'Carlos (empleado1)', 'Empleado', 'Tarjeta', 'Otro', '1123-****-****-3372', 1567.00, 15.00, 235.05, 1802.05, 1802.05, 0.00, 'Completada', 0.00, '2026-10-30 12:35:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (17, 'VTA-20261106-095000-117', 'Ana Martínez (usuario1)', 'Manuel Peña (manuel peña)', 'Administrador', 'Efectivo', NULL, NULL, 2563.00, 0.00, 0.00, 2563.00, 2600.00, 37.00, 'Completada', 0.00, '2026-11-06 09:50:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (18, 'VTA-20261112-134000-118', 'Sofía Ramírez (Sofia)', 'Gabino (Gabino)', 'Administrador', 'Tarjeta', 'Banorte', '1000-****-****-3406', 1899.00, 8.00, 151.92, 2050.92, 2050.92, 0.00, 'Completada', 0.00, '2026-11-12 13:40:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (19, 'VTA-20261119-171500-119', 'Manuel Cliente (Manuel)', 'Miguel (Miguel)', 'Empleado', 'Transferencia', NULL, 'REF: REF-11198', 2089.00, 0.00, 0.00, 2089.00, 2089.00, 0.00, 'Completada', 0.00, '2026-11-19 17:15:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (20, 'VTA-20261130-102000-120', 'Luis Hernández (usuario2)', 'Carlos (empleado1)', 'Empleado', 'Efectivo', NULL, NULL, 1836.00, 0.00, 0.00, 1836.00, 1900.00, 64.00, 'Devuelta parcialmente', 169.00, '2026-11-30 10:20:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (21, 'VTA-20261201-151000-121', 'Germán López (German)', 'Manuel Peña (manuel peña)', 'Administrador', 'Tarjeta', 'BBVA', '1100-****-****-3457', 2119.00, 8.00, 169.52, 2288.52, 2288.52, 0.00, 'Completada', 0.00, '2026-12-01 15:10:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (22, 'VTA-20261202-114500-122', 'Ana Martínez (usuario1)', 'Autocobro / Tienda en línea', 'Usuario', 'Transferencia', NULL, 'REF: REF-12021', 1589.00, 0.00, 0.00, 1589.00, 1589.00, 0.00, 'Completada', 0.00, '2026-12-02 11:45:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (23, 'VTA-20261203-163000-123', 'Público en General', 'Gabino (Gabino)', 'Administrador', 'Efectivo', NULL, NULL, 1376.00, 0.00, 0.00, 1376.00, 1400.00, 24.00, 'Completada', 0.00, '2026-12-03 16:30:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (24, 'VTA-20261204-120500-124', 'Sofía Ramírez (Sofia)', 'Miguel (Miguel)', 'Empleado', 'Tarjeta', 'Santander', '1112-****-****-3508', 3019.00, 10.00, 301.90, 3320.90, 3320.90, 0.00, 'Completada', 0.00, '2026-12-04 12:05:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (25, 'VTA-20261205-180000-125', 'Manuel Cliente (Manuel)', 'Carlos (empleado1)', 'Empleado', 'Cuerpo', NULL, NULL, 1106.00, 0.00, 0.00, 1106.00, 1106.00, 0.00, 'Completada', 0.00, '2026-12-05 18:00:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (26, 'VTA-20261206-141500-126', 'Luis Hernández (usuario2)', 'Manuel Peña (manuel peña)', 'Administrador', 'Tarjeta', 'Banamex', '1110-****-****-3542', 1978.00, 8.00, 158.24, 2136.24, 2136.24, 0.00, 'Completada', 0.00, '2026-12-06 14:15:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (27, 'VTA-20261207-094000-127', 'Ana Martínez (usuario1)', 'Manuel Peña (manuel peña)', 'Administrador', 'Efectivo', NULL, NULL, 1417.00, 0.00, 0.00, 1417.00, 1500.00, 83.00, 'Devuelta parcialmente', 549.00, '2026-12-07 09:40:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (28, 'VTA-20261207-122500-128', 'Germán López (German)', 'Carlos (empleado1)', 'Empleado', 'Tarjeta', 'Banco Azteca', '1111-****-****-3576', 1929.00, 10.00, 192.90, 2121.90, 2121.90, 0.00, 'Completada', 0.00, '2026-12-07 12:25:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (29, 'VTA-20261207-153000-129', 'Sofía Ramírez (Sofia)', 'Gabino (Gabino)', 'Administrador', 'Transferencia', NULL, 'REF: REF-12071', 1936.00, 0.00, 0.00, 1936.00, 1936.00, 0.00, 'Completada', 0.00, '2026-12-07 15:30:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (30, 'VTA-20261207-181000-130', 'Público en General', 'Miguel (Miguel)', 'Empleado', 'Efectivo', NULL, NULL, 1275.00, 0.00, 0.00, 1275.00, 1300.00, 25.00, 'Devuelta totalmente', 1275.00, '2026-12-07 18:10:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (31, 'VTA-20261208-091500-131', 'Ana Martínez (usuario1)', 'Manuel Peña (manuel peña)', 'Administrador', 'Efectivo', NULL, NULL, 1575.00, 0.00, 0.00, 1575.00, 1600.00, 25.00, 'Completada', 0.00, '2026-12-08 09:15:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (32, 'VTA-20261208-104200-132', 'Luis Hernández (usuario2)', 'Carlos (empleado1)', 'Empleado', 'Tarjeta', 'Banorte', '1000-****-****-3644', 1899.00, 8.00, 151.92, 2050.92, 2050.92, 0.00, 'Devuelta parcialmente', 808.92, '2026-12-08 10:42:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (33, 'VTA-20261208-113500-133', 'Sofía Ramírez (Sofia)', 'Autocobro / Tienda en línea', 'Usuario', 'Transferencia', NULL, 'REF: REF-12089', 1819.00, 0.00, 0.00, 1819.00, 1819.00, 0.00, 'Completada', 0.00, '2026-12-08 11:35:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (34, 'VTA-20261208-122000-134', 'Germán López (German)', 'Gabino (Gabino)', 'Administrador', 'Tarjeta', 'Santander', '1112-****-****-3678', 2709.00, 10.00, 270.90, 2979.90, 2979.90, 0.00, 'Completada', 0.00, '2026-12-08 12:20:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (35, 'VTA-20261208-131000-135', 'Manuel Cliente (Manuel)', 'Miguel (Miguel)', 'Empleado', 'Efectivo', NULL, NULL, 2127.00, 0.00, 0.00, 2127.00, 2200.00, 73.00, 'Completada', 0.00, '2026-12-08 13:10:00');
INSERT INTO ventas (id, codigo_transaccion, nombre_persona, vendedor, rol_operador, metodo_pago, banco, codigo_tarjeta, subtotal, porcentaje_extra, monto_extra, total, monto_recibido, cambio, estado, monto_devuelto, fecha_venta) VALUES (36, 'VTA-20261208-135500-136', 'Público en General', 'Manuel Peña (manuel peña)', 'Administrador', 'Tarjeta', 'Otro', '1123-****-****-3712', 1788.00, 15.00, 268.20, 2056.20, 2056.20, 0.00, 'Completada', 0.00, '2026-12-08 13:55:00');

-- Detalle de productos vendidos por cada transacción
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (1, 1, 1, '75010001', 'Cargador Rápido GaN USB-C 65W', 2, 0, 549.00, 1098.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (2, 1, 3, '75010003', 'Cable USB-C a USB-C Trenzado 2m 100W', 2, 0, 169.00, 338.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (3, 2, 7, '75010007', 'Teclado Mecánico RGB Switch Rojo 65%', 1, 0, 1150.00, 1150.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (4, 2, 12, '75010012', 'Mousepad Gamer XXL Antideslizante 80x30', 1, 0, 219.00, 219.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (5, 3, 18, '75010018', 'SSD NVMe M.2 PCIe 4.0 1TB', 1, 0, 1290.00, 1290.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (6, 3, 21, '75010021', 'Memoria USB 3.2 Metálica 128GB', 2, 0, 199.00, 398.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (7, 4, 2, '75010002', 'Cargador Pared USB-C 25W Carga Rápida', 2, 0, 289.00, 578.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (8, 4, 10, '75010010', 'Mouse Ergonómico Vertical Inalámbrico', 1, 0, 369.00, 369.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (9, 5, 13, '75010013', 'Audífonos Bluetooth Cancelación Ruido', 1, 0, 1390.00, 1390.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (10, 5, 4, '75010004', 'Power Bank 20,000mAh Carga Rápida 22.5W', 1, 0, 749.00, 749.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (11, 6, 11, '75010011', 'Combo Teclado y Mouse Inalámbrico Slim', 2, 0, 469.00, 938.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (12, 6, 30, '75010030', 'Kit Limpiador de Pantallas y Teclados', 2, 0, 139.00, 278.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (13, 7, 23, '75010023', 'Router Wi-Fi 6 Doble Banda AX1800', 1, 0, 1090.00, 1090.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (14, 7, 25, '75010025', 'Cable Ethernet Cat 6 Gigabit 15m', 2, 0, 185.00, 370.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (15, 8, 17, '75010017', 'Monitor LED IPS 24" Full HD 100Hz', 1, 0, 2490.00, 2490.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (16, 8, 28, '75010028', 'Soporte Plegable de Aluminio Laptop', 1, 0, 319.00, 319.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (17, 9, 9, '75010009', 'Mouse Gamer Inalámbrico 12000 DPI RGB', 1, 0, 749.00, 749.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (18, 9, 14, '75010014', 'Audífonos Gamer Diadema 7.1 con Mic', 1, 0, 929.00, 929.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (19, 10, 6, '75010006', 'Regulador de Voltaje 8 Contactos 1200VA', 1, 0, 690.00, 690.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (20, 10, 5, '75010005', 'Hub USB-C 7 en 1 HDMI 4K + PD 100W', 1, 0, 529.00, 529.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (21, 10, 3, '75010003', 'Cable USB-C a USB-C Trenzado 2m 100W', 2, 0, 169.00, 338.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (22, 11, 15, '75010015', 'Webcam Full HD 1080p con Tapa Privac.', 1, 0, 729.00, 729.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (23, 11, 16, '75010016', 'Micrófono Condensador USB Streaming', 1, 0, 1049.00, 1049.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (24, 12, 19, '75010019', 'SSD SATA 2.5" 480GB Alta Velocidad', 2, 0, 679.00, 1358.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (25, 12, 21, '75010021', 'Memoria USB 3.2 Metálica 128GB', 2, 0, 199.00, 398.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (26, 13, 20, '75010020', 'Disco Duro Externo Portátil 2TB USB 3.2', 1, 0, 1490.00, 1490.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (27, 13, 29, '75010029', 'Mochila Antirrobo Laptop 15.6" USB', 1, 0, 629.00, 629.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (28, 14, 24, '75010024', 'Repetidor Wi-Fi Doble Banda AC1200', 2, 0, 499.00, 998.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (29, 14, 26, '75010026', 'Adaptador USB Wi-Fi 6 + Bluetooth 5.3', 1, 0, 359.00, 359.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (30, 15, 22, '75010022', 'Memoria RAM DDR4 16GB 3200MHz Desktop', 2, 0, 799.00, 1598.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (31, 15, 27, '75010027', 'Base Enfriadora para Laptop 5 Ventil.', 1, 0, 439.00, 439.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (32, 16, 8, '75010008', 'Teclado Inalámbrico Bluetooth Delgado', 2, 0, 599.00, 1198.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (33, 16, 10, '75010010', 'Mouse Ergonómico Vertical Inalámbrico', 1, 0, 369.00, 369.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (34, 17, 1, '75010001', 'Cargador Rápido GaN USB-C 65W', 3, 0, 549.00, 1647.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (35, 17, 2, '75010002', 'Cargador Pared USB-C 25W Carga Rápida', 2, 0, 289.00, 578.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (36, 17, 3, '75010003', 'Cable USB-C a USB-C Trenzado 2m 100W', 2, 0, 169.00, 338.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (37, 18, 7, '75010007', 'Teclado Mecánico RGB Switch Rojo 65%', 1, 0, 1150.00, 1150.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (38, 18, 9, '75010009', 'Mouse Gamer Inalámbrico 12000 DPI RGB', 1, 0, 749.00, 749.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (39, 19, 18, '75010018', 'SSD NVMe M.2 PCIe 4.0 1TB', 1, 0, 1290.00, 1290.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (40, 19, 22, '75010022', 'Memoria RAM DDR4 16GB 3200MHz Desktop', 1, 0, 799.00, 799.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (41, 20, 4, '75010004', 'Power Bank 20,000mAh Carga Rápida 22.5W', 2, 0, 749.00, 1498.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (42, 20, 3, '75010003', 'Cable USB-C a USB-C Trenzado 2m 100W', 2, 1, 169.00, 338.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (43, 21, 13, '75010013', 'Audífonos Bluetooth Cancelación Ruido', 1, 0, 1390.00, 1390.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (44, 21, 15, '75010015', 'Webcam Full HD 1080p con Tapa Privac.', 1, 0, 729.00, 729.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (45, 22, 23, '75010023', 'Router Wi-Fi 6 Doble Banda AX1800', 1, 0, 1090.00, 1090.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (46, 22, 24, '75010024', 'Repetidor Wi-Fi Doble Banda AC1200', 1, 0, 499.00, 499.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (47, 23, 11, '75010011', 'Combo Teclado y Mouse Inalámbrico Slim', 2, 0, 469.00, 938.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (48, 23, 12, '75010012', 'Mousepad Gamer XXL Antideslizante 80x30', 2, 0, 219.00, 438.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (49, 24, 17, '75010017', 'Monitor LED IPS 24" Full HD 100Hz', 1, 0, 2490.00, 2490.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (50, 24, 5, '75010005', 'Hub USB-C 7 en 1 HDMI 4K + PD 100W', 1, 0, 529.00, 529.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (51, 25, 21, '75010021', 'Memoria USB 3.2 Metálica 128GB', 3, 0, 199.00, 597.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (52, 25, 25, '75010025', 'Cable Ethernet Cat 6 Gigabit 15m', 2, 0, 185.00, 370.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (53, 25, 30, '75010030', 'Kit Limpiador de Pantallas y Teclados', 1, 0, 139.00, 139.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (54, 26, 14, '75010014', 'Audífonos Gamer Diadema 7.1 con Mic', 1, 0, 929.00, 929.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (55, 26, 16, '75010016', 'Micrófono Condensador USB Streaming', 1, 0, 1049.00, 1049.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (56, 27, 1, '75010001', 'Cargador Rápido GaN USB-C 65W', 2, 1, 549.00, 1098.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (57, 27, 28, '75010028', 'Soporte Plegable de Aluminio Laptop', 1, 0, 319.00, 319.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (58, 28, 20, '75010020', 'Disco Duro Externo Portátil 2TB USB 3.2', 1, 0, 1490.00, 1490.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (59, 28, 27, '75010027', 'Base Enfriadora para Laptop 5 Ventil.', 1, 0, 439.00, 439.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (60, 29, 8, '75010008', 'Teclado Inalámbrico Bluetooth Delgado', 2, 0, 599.00, 1198.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (61, 29, 10, '75010010', 'Mouse Ergonómico Vertical Inalámbrico', 2, 0, 369.00, 738.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (62, 30, 2, '75010002', 'Cargador Pared USB-C 25W Carga Rápida', 2, 2, 289.00, 578.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (63, 30, 3, '75010003', 'Cable USB-C a USB-C Trenzado 2m 100W', 2, 2, 169.00, 338.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (64, 30, 26, '75010026', 'Adaptador USB Wi-Fi 6 + Bluetooth 5.3', 1, 1, 359.00, 359.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (65, 31, 1, '75010001', 'Cargador Rápido GaN USB-C 65W', 2, 0, 549.00, 1098.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (66, 31, 3, '75010003', 'Cable USB-C a USB-C Trenzado 2m 100W', 2, 0, 169.00, 338.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (67, 31, 30, '75010030', 'Kit Limpiador de Pantallas y Teclados', 1, 0, 139.00, 139.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (68, 32, 7, '75010007', 'Teclado Mecánico RGB Switch Rojo 65%', 1, 0, 1150.00, 1150.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (69, 32, 9, '75010009', 'Mouse Gamer Inalámbrico 12000 DPI RGB', 1, 1, 749.00, 749.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (70, 33, 18, '75010018', 'SSD NVMe M.2 PCIe 4.0 1TB', 1, 0, 1290.00, 1290.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (71, 33, 5, '75010005', 'Hub USB-C 7 en 1 HDMI 4K + PD 100W', 1, 0, 529.00, 529.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (72, 34, 17, '75010017', 'Monitor LED IPS 24" Full HD 100Hz', 1, 0, 2490.00, 2490.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (73, 34, 12, '75010012', 'Mousepad Gamer XXL Antideslizante 80x30', 1, 0, 219.00, 219.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (74, 35, 4, '75010004', 'Power Bank 20,000mAh Carga Rápida 22.5W', 2, 0, 749.00, 1498.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (75, 35, 29, '75010029', 'Mochila Antirrobo Laptop 15.6" USB', 1, 0, 629.00, 629.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (76, 36, 13, '75010013', 'Audífonos Bluetooth Cancelación Ruido', 1, 0, 1390.00, 1390.00);
INSERT INTO detalle_ventas (id, venta_id, producto_id, cod_barras, nombre_producto, cantidad, cantidad_devuelta, precio_unitario, importe) VALUES (77, 36, 21, '75010021', 'Memoria USB 3.2 Metálica 128GB', 2, 0, 199.00, 398.00);

-- ============================================================================
-- DATOS INICIALES: DEVOLUCIONES Y DETALLE DE DEVOLUCIONES
-- ============================================================================
INSERT INTO devoluciones (id, codigo_devolucion, venta_id, codigo_transaccion, tipo_devolucion, motivo, reintegrar_stock, monto_reembolsado, registrado_por, fecha_devolucion) VALUES (1, 'DEV-20261201-112000-501', 20, 'VTA-20261130-102000-120', 'Parcial', 'Producto defectuoso o en mal estado - Cable con falso contacto', 0, 169.00, 'Carlos (Empleado)', '2026-12-01 11:20:00');
INSERT INTO devoluciones (id, codigo_devolucion, venta_id, codigo_transaccion, tipo_devolucion, motivo, reintegrar_stock, monto_reembolsado, registrado_por, fecha_devolucion) VALUES (2, 'DEV-20261207-141500-502', 27, 'VTA-20261207-094000-127', 'Parcial', 'Cancelación / Insatisfacción del cliente', 1, 549.00, 'manuel peña (Administrador)', '2026-12-07 14:15:00');
INSERT INTO devoluciones (id, codigo_devolucion, venta_id, codigo_transaccion, tipo_devolucion, motivo, reintegrar_stock, monto_reembolsado, registrado_por, fecha_devolucion) VALUES (3, 'DEV-20261207-191000-503', 30, 'VTA-20261207-181000-130', 'Total', 'Error de cobro en la transacción', 1, 1275.00, 'Miguel (Empleado)', '2026-12-07 19:10:00');
INSERT INTO devoluciones (id, codigo_devolucion, venta_id, codigo_transaccion, tipo_devolucion, motivo, reintegrar_stock, monto_reembolsado, registrado_por, fecha_devolucion) VALUES (4, 'DEV-20261208-111000-504', 32, 'VTA-20261208-104200-132', 'Parcial', 'Producto equivocado en la entrega', 1, 808.92, 'manuel peña (Administrador)', '2026-12-08 11:10:00');
INSERT INTO detalle_devoluciones (devolucion_id, detalle_venta_id, producto_id, cod_barras, nombre_producto, cantidad_devuelta, precio_unitario, importe_devuelto) VALUES (1, 42, 3, '75010003', 'Cable USB-C a USB-C Trenzado 2m 100W', 1, 169.00, 169.00);
INSERT INTO detalle_devoluciones (devolucion_id, detalle_venta_id, producto_id, cod_barras, nombre_producto, cantidad_devuelta, precio_unitario, importe_devuelto) VALUES (2, 56, 1, '75010001', 'Cargador Rápido GaN USB-C 65W', 1, 549.00, 549.00);
INSERT INTO detalle_devoluciones (devolucion_id, detalle_venta_id, producto_id, cod_barras, nombre_producto, cantidad_devuelta, precio_unitario, importe_devuelto) VALUES (3, 62, 2, '75010002', 'Cargador Pared USB-C 25W Carga Rápida', 2, 289.00, 578.00);
INSERT INTO detalle_devoluciones (devolucion_id, detalle_venta_id, producto_id, cod_barras, nombre_producto, cantidad_devuelta, precio_unitario, importe_devuelto) VALUES (3, 63, 3, '75010003', 'Cable USB-C a USB-C Trenzado 2m 100W', 2, 169.00, 338.00);
INSERT INTO detalle_devoluciones (devolucion_id, detalle_venta_id, producto_id, cod_barras, nombre_producto, cantidad_devuelta, precio_unitario, importe_devuelto) VALUES (3, 64, 26, '75010026', 'Adaptador USB Wi-Fi 6 + Bluetooth 5.3', 1, 359.00, 359.00);
INSERT INTO detalle_devoluciones (devolucion_id, detalle_venta_id, producto_id, cod_barras, nombre_producto, cantidad_devuelta, precio_unitario, importe_devuelto) VALUES (4, 69, 9, '75010009', 'Mouse Gamer Inalámbrico 12000 DPI RGB', 1, 749.00, 749.00);

-- ============================================================================
-- DATOS INICIALES: 6 GARANTÍAS DE TECNOLOGÍA
-- ============================================================================
INSERT INTO garantias (id, codigo_garantia, venta_id, codigo_transaccion, detalle_venta_id, producto_id, cod_barras, nombre_producto, cantidad, cliente, dias_garantia, fecha_compra, fecha_vencimiento, tipo_solicitud, falla_reportada, diagnostico, estado, registrado_por, fecha_registro) VALUES (1, 'GAR-20260820-110000-701', 2, 'VTA-20260719-164000-102', 3, 7, '75010007', 'Teclado Mecánico RGB Switch Rojo 65%', 1, 'Luis Hernández (usuario2)', 365, '2026-07-19', '2027-07-19', 'Reparación', 'Tecla Enter del teclado mecánico registra doble pulsación.', 'Se sustituyó el switch rojo defectuoso y pasó pruebas QA.', 'Finalizada', 'manuel peña (Administrador)', '2026-08-20 11:00:00');
INSERT INTO garantias (id, codigo_garantia, venta_id, codigo_transaccion, detalle_venta_id, producto_id, cod_barras, nombre_producto, cantidad, cliente, dias_garantia, fecha_compra, fecha_vencimiento, tipo_solicitud, falla_reportada, diagnostico, estado, registrado_por, fecha_registro) VALUES (2, 'GAR-20261012-143000-702', 5, 'VTA-20260814-142200-105', 9, 13, '75010013', 'Audífonos Bluetooth Cancelación Ruido', 1, 'Manuel Cliente (Manuel)', 365, '2026-08-14', '2027-08-14', 'Cambio físico', 'Audífonos Bluetooth no mantienen la carga más de 2 horas.', 'Falla confirmada en batería interna; cambio físico aprobado.', 'Aprobada', 'Gabino (Administrador)', '2026-10-12 14:30:00');
INSERT INTO garantias (id, codigo_garantia, venta_id, codigo_transaccion, detalle_venta_id, producto_id, cod_barras, nombre_producto, cantidad, cliente, dias_garantia, fecha_compra, fecha_vencimiento, tipo_solicitud, falla_reportada, diagnostico, estado, registrado_por, fecha_registro) VALUES (3, 'GAR-20261118-101500-703', 9, 'VTA-20260912-131500-109', 17, 9, '75010009', 'Mouse Gamer Inalámbrico 12000 DPI RGB', 1, 'Luis Hernández (usuario2)', 365, '2026-09-12', '2027-09-12', 'Revisión técnica', 'El scroll del mouse gamer inalámbrico salta al deslizar.', 'En taller de diagnóstico revisando encoder óptico.', 'En revisión', 'Carlos (Empleado)', '2026-11-18 10:15:00');
INSERT INTO garantias (id, codigo_garantia, venta_id, codigo_transaccion, detalle_venta_id, producto_id, cod_barras, nombre_producto, cantidad, cliente, dias_garantia, fecha_compra, fecha_vencimiento, tipo_solicitud, falla_reportada, diagnostico, estado, registrado_por, fecha_registro) VALUES (4, 'GAR-20261203-164000-704', 13, 'VTA-20261011-160500-113', 26, 20, '75010020', 'Disco Duro Externo Portátil 2TB USB 3.2', 1, 'Sofía Ramírez (Sofia)', 365, '2026-10-11', '2027-10-11', 'Cambio físico', 'Disco duro externo 2TB se desconecta intermitentemente.', 'Pendiente de verificación de sectores y puerto USB 3.2.', 'Pendiente', 'Miguel (Empleado)', '2026-12-03 16:40:00');
INSERT INTO garantias (id, codigo_garantia, venta_id, codigo_transaccion, detalle_venta_id, producto_id, cod_barras, nombre_producto, cantidad, cliente, dias_garantia, fecha_compra, fecha_vencimiento, tipo_solicitud, falla_reportada, diagnostico, estado, registrado_por, fecha_registro) VALUES (5, 'GAR-20261208-110000-705', 21, 'VTA-20261201-151000-121', 43, 13, '75010013', 'Audífonos Bluetooth Cancelación Ruido', 1, 'Germán López (German)', 365, '2026-12-01', '2027-12-01', 'Revisión técnica', 'Audífonos ANC presentan estática en auricular izquierdo.', 'Recibido hoy en mostrador para revisión técnica de firmware.', 'Pendiente', 'manuel peña (Administrador)', '2026-12-08 11:00:00');
INSERT INTO garantias (id, codigo_garantia, venta_id, codigo_transaccion, detalle_venta_id, producto_id, cod_barras, nombre_producto, cantidad, cliente, dias_garantia, fecha_compra, fecha_vencimiento, tipo_solicitud, falla_reportada, diagnostico, estado, registrado_por, fecha_registro) VALUES (6, 'GAR-20261129-132000-706', 15, 'VTA-20261025-144500-115', 30, 22, '75010022', 'Memoria RAM DDR4 16GB 3200MHz Desktop', 1, 'Luis Hernández (usuario2)', 365, '2026-10-25', '2027-10-25', 'Reparación', 'Módulo RAM DDR4 con pines dañados por instalación incorrecta.', 'Daño físico por mala instalación fuera de cobertura garantía.', 'Rechazada', 'Gabino (Administrador)', '2026-11-29 13:20:00');
