<?php
// ============================================================================
// ARCHIVO: comun.php
// DESCRIPCIÓN: Funciones auxiliares compartidas por todo el sistema:
//   1. Inicio de sesión en PHP
//   2. Escapado seguro de texto HTML (escapar)
//   3. Respuestas en formato JSON para peticiones AJAX (jsonResponder)
//   4. Validación de requisitos de contraseña (claveValida)
//   5. Verificación de sesión activa (sesionRequerida)
//   6. Catálogo de bancos por primeros 4 dígitos de tarjeta y su comisión (bancosTarjeta)
//   7. Creación/actualización automática de tablas de ventas y devoluciones (asegurarTablasVentas)
// ============================================================================

declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

// Escapa caracteres especiales para evitar inyección XSS al imprimir en HTML.
function escapar($valor): string {
    return htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Envía una respuesta JSON al navegador y detiene la ejecución del script.
function jsonResponder(bool $ok, string $mensaje, array $extra = []): never {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge(['correcto'=>$ok, 'mensaje'=>$mensaje], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

// Verifica que la contraseña tenga mínimo 8 caracteres, mayúscula, minúscula, número y símbolo.
function claveValida(string $clave): bool {
    return strlen($clave) >= 8 && preg_match('/[A-Z]/', $clave)
        && preg_match('/[a-z]/', $clave) && preg_match('/[0-9]/', $clave)
        && preg_match('/[^A-Za-z0-9]/', $clave);
}

// Bloquea el acceso si el usuario no ha iniciado sesión.
function sesionRequerida(): void {
    if (empty($_SESSION['id']) || empty($_SESSION['rol'])) jsonResponder(false, 'Inicia sesión nuevamente.');
}

// Clasifica un producto de tecnología en su categoría según su nombre y especificaciones.
function clasificarCategoriaProducto(string $nombre, string $especificaciones = ''): string {
    $texto = mb_strtolower($nombre . ' ' . $especificaciones, 'UTF-8');
    if (preg_match('/cargador|power bank|batería externa|regulador|no-break|cable usb|hub usb|adaptador/u', $texto)) {
        return 'Cargadores y Energía';
    }
    if (preg_match('/teclado|mouse|ratón|mousepad|combo/u', $texto)) {
        return 'Teclados y Mouse';
    }
    if (preg_match('/audífono|audifono|diadema|bocina|micrófono|microfono|webcam|cámara|monitor/u', $texto)) {
        return 'Audio y Video';
    }
    if (preg_match('/ssd|disco duro|memoria usb|microsd|memoria ram|nvme|almacenamiento/u', $texto)) {
        return 'Almacenamiento y Memorias';
    }
    if (preg_match('/router|wi-fi|wifi|repetidor|ethernet|switch|red/u', $texto)) {
        return 'Redes y Conectividad';
    }
    if (preg_match('/base enfriadora|soporte|mochila|pasta térmica|limpiador|funda|laptop/u', $texto)) {
        return 'Accesorios y Cómputo';
    }
    return 'Tecnología General';
}

// Tabla de prefijos de tarjeta (primeros 4 dígitos), nombre del banco y porcentaje extra.
function bancosTarjeta(): array {
    return [
        '1000' => ['banco' => 'Banorte',          'porcentaje' => 8.0,  'etiqueta' => '+0.08% Extra (8%)'],
        '1100' => ['banco' => 'BBVA',             'porcentaje' => 8.0,  'etiqueta' => '+0.08% Extra (8%)'],
        '1110' => ['banco' => 'Banamex',          'porcentaje' => 8.0,  'etiqueta' => '+0.08% Extra (8%)'],
        '1111' => ['banco' => 'Banco Azteca',     'porcentaje' => 10.0, 'etiqueta' => '+0.10% Extra (10%)'],
        '1112' => ['banco' => 'Santander',        'porcentaje' => 10.0, 'etiqueta' => '+0.10% Extra (10%)'],
        '1122' => ['banco' => 'American Express', 'porcentaje' => 10.0, 'etiqueta' => '+0.10% Extra (10%)'],
        '1123' => ['banco' => 'Otro',             'porcentaje' => 15.0, 'etiqueta' => '+0.15% Extra (15%)'],
    ];
}

// Crea o actualiza automáticamente las tablas de ventas y devoluciones si aún no existen.
function asegurarTablasVentas(PDO $conexion): void {
    $conexion->exec("CREATE TABLE IF NOT EXISTS ventas (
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
        fecha_venta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    $conexion->exec("ALTER TABLE ventas MODIFY metodo_pago VARCHAR(50) NOT NULL");

    $colsVentas = $conexion->query("SHOW COLUMNS FROM ventas")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('estado', $colsVentas, true)) {
        $conexion->exec("ALTER TABLE ventas ADD COLUMN estado VARCHAR(40) NOT NULL DEFAULT 'Completada' AFTER cambio");
    }
    if (!in_array('monto_devuelto', $colsVentas, true)) {
        $conexion->exec("ALTER TABLE ventas ADD COLUMN monto_devuelto DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER estado");
    }

    $conexion->exec("CREATE TABLE IF NOT EXISTS detalle_ventas (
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
    ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    $colsDetalle = $conexion->query("SHOW COLUMNS FROM detalle_ventas")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('cantidad_devuelta', $colsDetalle, true)) {
        $conexion->exec("ALTER TABLE detalle_ventas ADD COLUMN cantidad_devuelta INT UNSIGNED NOT NULL DEFAULT 0 AFTER cantidad");
    }

    $conexion->exec("CREATE TABLE IF NOT EXISTS devoluciones (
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
    ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    $conexion->exec("CREATE TABLE IF NOT EXISTS detalle_devoluciones (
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
    ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    $colsProd = $conexion->query("SHOW COLUMNS FROM productos")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('dias_garantia', $colsProd, true)) {
        $conexion->exec("ALTER TABLE productos ADD COLUMN dias_garantia INT UNSIGNED NOT NULL DEFAULT 30 AFTER costo_venta");
    }

    $conexion->exec("CREATE TABLE IF NOT EXISTS garantias (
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
    ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
}
