<?php
// ============================================================================
// ARCHIVO: crud/crud_productos.php
// MÓDULO: CRUD de Productos (Inventario, precios y días de garantía)
// OPERACIONES: insertar | obtener | actualizar | eliminar
// ============================================================================

if (!in_array($accion, ['insertar', 'obtener', 'actualizar', 'eliminar'], true)) {
    jsonResponder(false, 'Acción no válida para productos.');
}

if ($rol !== 'Administrador' && !($rol === 'Empleado' && $accion !== 'eliminar')) {
    jsonResponder(false, 'No tienes permiso para realizar esta acción en productos.');
}

try {
    $id = null;

    // Validar que el producto exista para obtener, actualizar o eliminar
    if ($accion !== 'insertar') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id < 1) jsonResponder(false, 'ID de producto no válido.');
        $q = $conexion->prepare('SELECT id FROM productos WHERE id = ?');
        $q->execute([$id]);
        if (!$q->fetch()) jsonResponder(false, 'No se encontró el producto.');
    }

    // 1. OBTENER UN PRODUCTO PARA EDITAR
    if ($accion === 'obtener') {
        $q = $conexion->prepare('SELECT id, cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia FROM productos WHERE id = ?');
        $q->execute([$id]);
        jsonResponder(true, 'Producto encontrado.', ['datos' => $q->fetch()]);
    }

    // 2. ELIMINAR UN PRODUCTO (Solo Administrador)
    if ($accion === 'eliminar') {
        $q = $conexion->prepare('DELETE FROM productos WHERE id = ?');
        $q->execute([$id]);
        jsonResponder(true, 'Producto eliminado.');
    }

    // 3. VALIDAR CAMPOS DEL PRODUCTO
    $cod              = trim((string)($_POST['cod_barras'] ?? ''));
    $nombre           = trim((string)($_POST['nombre'] ?? ''));
    $cantidad         = filter_var($_POST['cantidad'] ?? null, FILTER_VALIDATE_INT);
    $proveedores      = trim((string)($_POST['proveedores'] ?? ''));
    $especificaciones = trim((string)($_POST['especificaciones'] ?? ''));
    $fecha            = trim((string)($_POST['fecha_caducidad'] ?? ''));
    $compra           = filter_var($_POST['costo_compra'] ?? null, FILTER_VALIDATE_FLOAT);
    $venta            = filter_var($_POST['costo_venta'] ?? null, FILTER_VALIDATE_FLOAT);
    $diasGarantia     = filter_var($_POST['dias_garantia'] ?? 30, FILTER_VALIDATE_INT);
    $dt               = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);

    if (
        $cod === '' || $nombre === '' || $cantidad === false || $cantidad < 0 ||
        $proveedores === '' || $especificaciones === '' || !$dt || $dt->format('Y-m-d') !== $fecha ||
        $compra === false || $compra < 0 || $venta === false || $venta < 0 ||
        $diasGarantia === false || $diasGarantia < 0
    ) {
        jsonResponder(false, 'Completa correctamente todos los datos del producto.');
    }

    $valores = [$cod, $nombre, $cantidad, $proveedores, $especificaciones, $fecha, $compra, $venta, $diasGarantia];

    // 4. INSERTAR NUEVO PRODUCTO
    if ($accion === 'insertar') {
        $q = $conexion->prepare('INSERT INTO productos (cod_barras, nombre, cantidad, proveedores, especificaciones, fecha_caducidad, costo_compra, costo_venta, dias_garantia) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $q->execute($valores);
        jsonResponder(true, 'Producto guardado.');
    }

    // 5. ACTUALIZAR PRODUCTO EXISTENTE
    $valores[] = $id;
    $q = $conexion->prepare('UPDATE productos SET cod_barras = ?, nombre = ?, cantidad = ?, proveedores = ?, especificaciones = ?, fecha_caducidad = ?, costo_compra = ?, costo_venta = ?, dias_garantia = ? WHERE id = ?');
    $q->execute($valores);
    jsonResponder(true, 'Producto actualizado.');
} catch (PDOException $e) {
    jsonResponder(false, 'No se pudo completar la operación de productos en la base de datos.');
}
