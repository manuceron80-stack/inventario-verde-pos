<?php
// ============================================================================
// ARCHIVO: crud/crud_garantias.php
// MÓDULO: Garantías (buscar_venta_garantia, registrar_garantia, actualizar_estado_garantia, obtener_comprobante_garantia)
// ============================================================================

asegurarTablasVentas($conexion);

// Buscar una venta y calcular la vigencia de garantía de cada artículo vendido
if ($accion === 'buscar_venta_garantia') {
    $criterio = trim((string)($_POST['criterio'] ?? ''));
    $idVenta = filter_input(INPUT_POST, 'venta_id', FILTER_VALIDATE_INT);

    if ($idVenta && $idVenta > 0) {
        $qV = $conexion->prepare('SELECT * FROM ventas WHERE id = ? LIMIT 1');
        $qV->execute([$idVenta]);
    } elseif ($criterio !== '') {
        $qV = $conexion->prepare('SELECT * FROM ventas WHERE codigo_transaccion = ? OR id = ? LIMIT 1');
        $qV->execute([$criterio, ctype_digit($criterio) ? (int)$criterio : 0]);
    } else {
        jsonResponder(false, 'Ingresa un código de transacción o selecciona una venta.');
    }

    $venta = $qV->fetch();
    if (!$venta) {
        jsonResponder(false, 'No se encontró ninguna venta con ese código.');
    }

    $qDet = $conexion->prepare('
        SELECT dv.*, COALESCE(p.dias_garantia, 30) AS dias_garantia
        FROM detalle_ventas dv
        LEFT JOIN productos p ON p.id = dv.producto_id
        WHERE dv.venta_id = ?
        ORDER BY dv.id ASC
    ');
    $qDet->execute([(int)$venta['id']]);
    $detalles = $qDet->fetchAll();

    $fechaCompraStr = substr((string)$venta['fecha_venta'], 0, 10);
    $fechaCompra = new DateTimeImmutable($fechaCompraStr);
    $hoy = new DateTimeImmutable(date('Y-m-d'));

    foreach ($detalles as &$d) {
        $diasGar = (int)$d['dias_garantia'];
        $vence = $fechaCompra->modify("+{$diasGar} days");
        $diff = (int)$hoy->diff($vence)->format('%r%a');
        $d['fecha_compra'] = $fechaCompraStr;
        $d['fecha_vencimiento'] = $vence->format('Y-m-d');
        $d['dias_restantes'] = $diff;
        $d['vigente'] = $diff >= 0;
    }
    unset($d);

    jsonResponder(true, 'Venta localizada para garantía.', [
        'venta' => $venta,
        'detalles' => $detalles
    ]);
}

// Obtener comprobante de una garantía registrada
if ($accion === 'obtener_comprobante_garantia') {
    $idGar = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    if (!$idGar || $idGar < 1) jsonResponder(false, 'ID de garantía no válido.');
    $qG = $conexion->prepare('SELECT * FROM garantias WHERE id = ? LIMIT 1');
    $qG->execute([$idGar]);
    $garantia = $qG->fetch();
    if (!$garantia) jsonResponder(false, 'No se encontró la garantía.');
    jsonResponder(true, 'Comprobante de garantía cargado.', ['garantia' => $garantia]);
}

// Actualizar estado y diagnóstico de una garantía (Solo Administrador o Empleado)
if ($accion === 'actualizar_estado_garantia') {
    if ($rol === 'Usuario') {
        jsonResponder(false, 'Solo un empleado o administrador puede actualizar el estado de una garantía.');
    }
    $idGar = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $estado = trim((string)($_POST['estado'] ?? ''));
    $diagnostico = trim((string)($_POST['diagnostico'] ?? ''));
    $estadosValidos = ['Pendiente', 'En revisión', 'Aprobada', 'Rechazada', 'Finalizada'];
    if (!$idGar || $idGar < 1 || !in_array($estado, $estadosValidos, true)) {
        jsonResponder(false, 'Datos de actualización de garantía no válidos.');
    }
    $qUpd = $conexion->prepare('UPDATE garantias SET estado = ?, diagnostico = ? WHERE id = ?');
    $qUpd->execute([$estado, $diagnostico !== '' ? $diagnostico : null, $idGar]);
    jsonResponder(true, 'Estado de la garantía actualizado correctamente.');
}

// Registrar una nueva solicitud de garantía
if ($accion !== 'registrar_garantia') {
    jsonResponder(false, 'Acción de garantía no válida.');
}

$ventaId = filter_input(INPUT_POST, 'venta_id', FILTER_VALIDATE_INT);
$detalleId = filter_input(INPUT_POST, 'detalle_venta_id', FILTER_VALIDATE_INT);
$cantidad = filter_input(INPUT_POST, 'cantidad', FILTER_VALIDATE_INT);
$codigoGarantia = trim((string)($_POST['codigo_garantia'] ?? ''));
$tipoSolicitud = trim((string)($_POST['tipo_solicitud'] ?? ''));
$falla = trim((string)($_POST['falla_reportada'] ?? ''));
$diagnostico = trim((string)($_POST['diagnostico'] ?? ''));
$tiposValidos = ['Cambio físico', 'Reparación', 'Revisión técnica', 'Reembolso por garantía'];

if (!$ventaId || !$detalleId || !$cantidad || $cantidad < 1 || $codigoGarantia === '' || !in_array($tipoSolicitud, $tiposValidos, true) || $falla === '') {
    jsonResponder(false, 'Completa todos los campos requeridos para registrar la garantía.');
}

try {
    $qCod = $conexion->prepare('SELECT id FROM garantias WHERE codigo_garantia = ? LIMIT 1');
    $qCod->execute([$codigoGarantia]);
    if ($qCod->fetch()) {
        jsonResponder(false, 'Ese código de garantía ya existe. Genera uno nuevo.');
    }

    $qV = $conexion->prepare('SELECT * FROM ventas WHERE id = ? LIMIT 1');
    $qV->execute([$ventaId]);
    $venta = $qV->fetch();
    if (!$venta) jsonResponder(false, 'La venta original no existe.');

    $qD = $conexion->prepare('
        SELECT dv.*, COALESCE(p.dias_garantia, 30) AS dias_garantia
        FROM detalle_ventas dv
        LEFT JOIN productos p ON p.id = dv.producto_id
        WHERE dv.id = ? AND dv.venta_id = ?
        LIMIT 1
    ');
    $qD->execute([$detalleId, $ventaId]);
    $det = $qD->fetch();
    if (!$det) jsonResponder(false, 'El artículo seleccionado no pertenece a esta venta.');

    $disponibles = (int)$det['cantidad'] - (int)$det['cantidad_devuelta'];
    if ($disponibles < 1) {
        jsonResponder(false, 'Este producto ya fue devuelto en su totalidad.');
    }
    if ($cantidad > $disponibles) {
        jsonResponder(false, 'La cantidad en garantía supera las unidades vigentes de la compra (' . $disponibles . ').');
    }

    $fechaCompraStr = substr((string)$venta['fecha_venta'], 0, 10);
    $diasGar = (int)$det['dias_garantia'];
    $fechaVenc = (new DateTimeImmutable($fechaCompraStr))->modify("+{$diasGar} days");
    $hoy = new DateTimeImmutable(date('Y-m-d'));

    if ($hoy > $fechaVenc) {
        jsonResponder(false, 'La garantía de este producto venció el ' . $fechaVenc->format('Y-m-d') . ' (plazo de ' . $diasGar . ' días).');
    }

    $registradoPor = (string)($_SESSION['usuario'] ?? 'Operador') . ' (' . $rol . ')';

    $qIns = $conexion->prepare('INSERT INTO garantias (
        codigo_garantia, venta_id, codigo_transaccion, detalle_venta_id,
        producto_id, cod_barras, nombre_producto, cantidad, cliente,
        dias_garantia, fecha_compra, fecha_vencimiento, tipo_solicitud,
        falla_reportada, diagnostico, estado, registrado_por
    ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');

    $qIns->execute([
        $codigoGarantia,
        $ventaId,
        (string)$venta['codigo_transaccion'],
        $detalleId,
        (int)$det['producto_id'],
        (string)$det['cod_barras'],
        (string)$det['nombre_producto'],
        $cantidad,
        (string)$venta['nombre_persona'],
        $diasGar,
        $fechaCompraStr,
        $fechaVenc->format('Y-m-d'),
        $tipoSolicitud,
        $falla,
        $diagnostico !== '' ? $diagnostico : null,
        'Pendiente',
        $registradoPor
    ]);

    $garId = (int)$conexion->lastInsertId();
    $qFinal = $conexion->prepare('SELECT * FROM garantias WHERE id = ? LIMIT 1');
    $qFinal->execute([$garId]);

    jsonResponder(true, 'Solicitud de garantía registrada correctamente.', [
        'garantia' => $qFinal->fetch()
    ]);
} catch (PDOException $e) {
    jsonResponder(false, 'Error al guardar la garantía en la base de datos.');
}
