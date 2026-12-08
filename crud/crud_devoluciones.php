<?php
// ============================================================================
// ARCHIVO: crud/crud_devoluciones.php
// MÓDULO: Devoluciones y Reembolsos (buscar_venta, registrar_devolucion, obtener_comprobante)
// ============================================================================

asegurarTablasVentas($conexion);

// 2.1 Buscar una venta por código de transacción o ID para cargar sus productos en Devoluciones
if ($accion === 'buscar_venta') {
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
        jsonResponder(false, 'No se encontró ninguna venta con ese código de transacción.');
    }

    $qDet = $conexion->prepare('SELECT * FROM detalle_ventas WHERE venta_id = ? ORDER BY id ASC');
    $qDet->execute([(int)$venta['id']]);
    $detalles = $qDet->fetchAll();

    $qDev = $conexion->prepare('SELECT * FROM devoluciones WHERE venta_id = ? ORDER BY id DESC');
    $qDev->execute([(int)$venta['id']]);

    jsonResponder(true, 'Venta cargada.', [
        'venta' => $venta,
        'detalles' => $detalles,
        'devoluciones' => $qDev->fetchAll()
    ]);
}

if ($accion === 'obtener_comprobante') {
    $idDev = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    if (!$idDev || $idDev < 1) jsonResponder(false, 'ID de devolución no válido.');

    $qDev = $conexion->prepare('SELECT d.*, v.nombre_persona, v.vendedor, v.metodo_pago, v.banco, v.porcentaje_extra FROM devoluciones d JOIN ventas v ON v.id = d.venta_id WHERE d.id = ? LIMIT 1');
    $qDev->execute([$idDev]);
    $devolucion = $qDev->fetch();
    if (!$devolucion) jsonResponder(false, 'No se encontró la devolución.');

    $qDet = $conexion->prepare('SELECT * FROM detalle_devoluciones WHERE devolucion_id = ? ORDER BY id ASC');
    $qDet->execute([$idDev]);

    jsonResponder(true, 'Comprobante cargado.', [
        'devolucion' => $devolucion,
        'detalles' => $qDet->fetchAll()
    ]);
}

if ($accion !== 'registrar_devolucion') {
    jsonResponder(false, 'Acción de devolución no válida.');
}

$ventaId = filter_input(INPUT_POST, 'venta_id', FILTER_VALIDATE_INT);
$codigoDevolucion = trim((string)($_POST['codigo_devolucion'] ?? ''));
$motivo = trim((string)($_POST['motivo'] ?? ''));
$reintegrarStock = ((string)($_POST['reintegrar_stock'] ?? '1')) === '1' ? 1 : 0;
$items = json_decode((string)($_POST['items'] ?? '[]'), true);

if (!$ventaId || $ventaId < 1 || $codigoDevolucion === '' || $motivo === '') {
    jsonResponder(false, 'Completa el código de devolución, la venta seleccionada y el motivo.');
}
if (!is_array($items) || count($items) === 0) {
    jsonResponder(false, 'Selecciona al menos un producto y cantidad a devolver.');
}

try {
    $conexion->beginTransaction();

    $qCodDev = $conexion->prepare('SELECT id FROM devoluciones WHERE codigo_devolucion = ? LIMIT 1');
    $qCodDev->execute([$codigoDevolucion]);
    if ($qCodDev->fetch()) {
        $conexion->rollBack();
        jsonResponder(false, 'El código de devolución ya existe. Genera uno nuevo.');
    }

    $qVenta = $conexion->prepare('SELECT * FROM ventas WHERE id = ? FOR UPDATE');
    $qVenta->execute([$ventaId]);
    $venta = $qVenta->fetch();
    if (!$venta) {
        $conexion->rollBack();
        jsonResponder(false, 'La venta original no existe.');
    }

    $qDetVenta = $conexion->prepare('SELECT * FROM detalle_ventas WHERE venta_id = ? FOR UPDATE');
    $qDetVenta->execute([$ventaId]);
    $detallesRows = $qDetVenta->fetchAll();
    $mapaDetalles = [];
    foreach ($detallesRows as $dr) {
        $mapaDetalles[(int)$dr['id']] = $dr;
    }

    $subtotalDevuelto = 0.0;
    $lineasDevolucion = [];
    $qUpdDet = $conexion->prepare('UPDATE detalle_ventas SET cantidad_devuelta = cantidad_devuelta + ? WHERE id = ?');
    $qUpdProd = $conexion->prepare('UPDATE productos SET cantidad = cantidad + ? WHERE id = ?');

    foreach ($items as $it) {
        $detId = (int)($it['detalle_id'] ?? 0);
        $cantDevolver = (int)($it['cantidad'] ?? 0);
        if ($cantDevolver < 1 || !isset($mapaDetalles[$detId])) {
            continue;
        }
        $filaOrig = $mapaDetalles[$detId];
        $disponibleDevolver = (int)$filaOrig['cantidad'] - (int)$filaOrig['cantidad_devuelta'];
        if ($cantDevolver > $disponibleDevolver) {
            $conexion->rollBack();
            jsonResponder(false, 'La cantidad a devolver de "' . $filaOrig['nombre_producto'] . '" supera las unidades disponibles (' . $disponibleDevolver . ').');
        }

        $precioUnit = (float)$filaOrig['precio_unitario'];
        $importeLinea = round($precioUnit * $cantDevolver, 2);
        $subtotalDevuelto = round($subtotalDevuelto + $importeLinea, 2);

        $qUpdDet->execute([$cantDevolver, $detId]);
        $mapaDetalles[$detId]['cantidad_devuelta'] = (int)$filaOrig['cantidad_devuelta'] + $cantDevolver;

        if ($reintegrarStock === 1) {
            $qUpdProd->execute([$cantDevolver, (int)$filaOrig['producto_id']]);
        }

        $lineasDevolucion[] = [
            'detalle_venta_id' => $detId,
            'producto_id' => (int)$filaOrig['producto_id'],
            'cod_barras' => (string)$filaOrig['cod_barras'],
            'nombre_producto' => (string)$filaOrig['nombre_producto'],
            'cantidad_devuelta' => $cantDevolver,
            'precio_unitario' => number_format($precioUnit, 2, '.', ''),
            'importe_devuelto' => number_format($importeLinea, 2, '.', '')
        ];
    }

    if (count($lineasDevolucion) === 0) {
        $conexion->rollBack();
        jsonResponder(false, 'Indica una cantidad mayor a 0 en al menos un producto para devolver.');
    }

    // Calcular si incluye comisión proporcional de tarjeta
    $porcExtra = (float)$venta['porcentaje_extra'];
    $extraDevuelto = $porcExtra > 0 ? round($subtotalDevuelto * ($porcExtra / 100), 2) : 0.0;
    $montoReembolsado = round($subtotalDevuelto + $extraDevuelto, 2);

    // Revisar si toda la venta ya fue devuelta
    $todoDevuelto = true;
    foreach ($mapaDetalles as $md) {
        if ((int)$md['cantidad_devuelta'] < (int)$md['cantidad']) {
            $todoDevuelto = false;
            break;
        }
    }

    $tipoDevolucion = $todoDevuelto ? 'Total' : 'Parcial';
    $nuevoEstadoVenta = $todoDevuelto ? 'Devuelta totalmente' : 'Devuelta parcialmente';

    $qUpdVenta = $conexion->prepare('UPDATE ventas SET estado = ?, monto_devuelto = ROUND(monto_devuelto + ?, 2) WHERE id = ?');
    $qUpdVenta->execute([$nuevoEstadoVenta, $montoReembolsado, $ventaId]);

    $registradoPor = (string)($_SESSION['usuario'] ?? 'Operador') . ' (' . $rol . ')';

    $qInsDev = $conexion->prepare('INSERT INTO devoluciones (
        codigo_devolucion, venta_id, codigo_transaccion, tipo_devolucion,
        motivo, reintegrar_stock, monto_reembolsado, registrado_por
    ) VALUES (?,?,?,?,?,?,?,?)');
    $qInsDev->execute([
        $codigoDevolucion,
        $ventaId,
        (string)$venta['codigo_transaccion'],
        $tipoDevolucion,
        $motivo,
        $reintegrarStock,
        $montoReembolsado,
        $registradoPor
    ]);

    $devId = (int)$conexion->lastInsertId();

    $qInsDetDev = $conexion->prepare('INSERT INTO detalle_devoluciones (
        devolucion_id, detalle_venta_id, producto_id, cod_barras,
        nombre_producto, cantidad_devuelta, precio_unitario, importe_devuelto
    ) VALUES (?,?,?,?,?,?,?,?)');

    foreach ($lineasDevolucion as $ld) {
        $qInsDetDev->execute([
            $devId,
            $ld['detalle_venta_id'],
            $ld['producto_id'],
            $ld['cod_barras'],
            $ld['nombre_producto'],
            $ld['cantidad_devuelta'],
            $ld['precio_unitario'],
            $ld['importe_devuelto']
        ]);
    }

    $conexion->commit();

    $qDevFinal = $conexion->prepare('SELECT d.*, v.nombre_persona, v.vendedor, v.metodo_pago, v.banco, v.porcentaje_extra FROM devoluciones d JOIN ventas v ON v.id = d.venta_id WHERE d.id = ? LIMIT 1');
    $qDevFinal->execute([$devId]);

    jsonResponder(true, 'Devolución registrada correctamente.', [
        'devolucion' => $qDevFinal->fetch(),
        'detalles' => $lineasDevolucion
    ]);
} catch (PDOException $e) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    jsonResponder(false, 'No se pudo procesar la devolución en la base de datos.');
}
