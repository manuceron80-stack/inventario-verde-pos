<?php
// ============================================================================
// ARCHIVO: crud/crud_ventas.php
// MÓDULO: Punto de Venta (registrar_venta y obtener_ticket)
// ============================================================================

asegurarTablasVentas($conexion);

// 1.1 Consultar los datos de una venta y sus productos para mostrar/imprimir el ticket de 8 cm
if ($accion === 'obtener_ticket') {
    $idVenta = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    if (!$idVenta || $idVenta < 1) jsonResponder(false, 'ID de venta no válido.');
    $qVenta = $conexion->prepare('SELECT * FROM ventas WHERE id = ?');
    $qVenta->execute([$idVenta]);
    $venta = $qVenta->fetch();
    if (!$venta) jsonResponder(false, 'No se encontró la venta.');
    $qDet = $conexion->prepare('SELECT * FROM detalle_ventas WHERE venta_id = ? ORDER BY id ASC');
    $qDet->execute([$idVenta]);
    jsonResponder(true, 'Ticket cargado.', ['venta' => $venta, 'detalles' => $qDet->fetchAll()]);
}

if ($accion !== 'registrar_venta') {
    jsonResponder(false, 'Acción de venta no válida.');
}

$codigoTransaccion = trim((string)($_POST['codigo_transaccion'] ?? ''));
$nombrePersona = trim((string)($_POST['nombre_persona'] ?? ''));
$contraparte = trim((string)($_POST['contraparte'] ?? ''));
$metodoPago = trim((string)($_POST['metodo_pago'] ?? ''));
$itemsJson = (string)($_POST['items'] ?? '[]');
$items = json_decode($itemsJson, true);

if ($codigoTransaccion === '' || $nombrePersona === '') {
    jsonResponder(false, 'Registra el código de transacción y el nombre del cliente o vendedor.');
}
if (!in_array($metodoPago, ['Efectivo', 'Tarjeta', 'Transferencia', 'Cuerpo'], true)) {
    jsonResponder(false, 'Selecciona un método de pago válido (Efectivo, Tarjeta, Transferencia o Cuerpo).');
}
if (!is_array($items) || count($items) === 0) {
    jsonResponder(false, 'Agrega al menos un producto a la compra.');
}

// Determinar nombres de cliente y vendedor según rol
if ($rol === 'Usuario') {
    $clienteNombre = $nombrePersona;
    $vendedorNombre = $contraparte !== '' ? $contraparte : 'Autocobro / Tienda en línea';
} else {
    $vendedorNombre = $nombrePersona;
    $clienteNombre = $contraparte !== '' ? $contraparte : 'Público en General';
}

try {
    $conexion->beginTransaction();

    // Verificar que el código de transacción no esté duplicado
    $qCod = $conexion->prepare('SELECT id FROM ventas WHERE codigo_transaccion = ? LIMIT 1');
    $qCod->execute([$codigoTransaccion]);
    if ($qCod->fetch()) {
        $conexion->rollBack();
        jsonResponder(false, 'El código de transacción ya fue utilizado. Genera uno nuevo.');
    }

    $subtotal = 0.0;
    $detallesParaInsertar = [];
    $qProd = $conexion->prepare('SELECT id, cod_barras, nombre, cantidad, costo_venta FROM productos WHERE id = ? FOR UPDATE');
    $qUpdStock = $conexion->prepare('UPDATE productos SET cantidad = cantidad - ? WHERE id = ?');

    foreach ($items as $item) {
        $prodId = (int)($item['id'] ?? 0);
        $cant = (int)($item['cantidad'] ?? 0);
        if ($prodId < 1 || $cant < 1) {
            $conexion->rollBack();
            jsonResponder(false, 'Cantidad o producto inválido en la compra.');
        }
        $qProd->execute([$prodId]);
        $prod = $qProd->fetch();
        if (!$prod) {
            $conexion->rollBack();
            jsonResponder(false, 'Uno de los productos seleccionados ya no existe.');
        }
        if ((int)$prod['cantidad'] < $cant) {
            $conexion->rollBack();
            jsonResponder(false, 'Stock insuficiente para "' . $prod['nombre'] . '" (Disponible: ' . $prod['cantidad'] . ').');
        }

        $precioUnit = (float)$prod['costo_venta'];
        $importe = round($precioUnit * $cant, 2);
        $subtotal = round($subtotal + $importe, 2);

        $qUpdStock->execute([$cant, $prodId]);

        $detallesParaInsertar[] = [
            'producto_id' => (int)$prod['id'],
            'cod_barras' => (string)$prod['cod_barras'],
            'nombre_producto' => (string)$prod['nombre'],
            'cantidad' => $cant,
            'precio_unitario' => number_format($precioUnit, 2, '.', ''),
            'importe' => number_format($importe, 2, '.', '')
        ];
    }

    $bancoNombre = null;
    $codigoTarjetaGuardar = null;
    $porcentajeExtra = 0.0;
    $montoExtra = 0.0;

    if ($metodoPago === 'Tarjeta') {
        $rawTarjeta = preg_replace('/\D/', '', (string)($_POST['codigo_tarjeta'] ?? ''));
        if (strlen($rawTarjeta) !== 16) {
            $conexion->rollBack();
            jsonResponder(false, 'El código de la tarjeta debe contener exactamente 16 dígitos (0000-0000-0000-0000).');
        }
        $prefijo = substr($rawTarjeta, 0, 4);
        $bancos = bancosTarjeta();
        if (!isset($bancos[$prefijo])) {
            $conexion->rollBack();
            jsonResponder(false, 'Los primeros 4 dígitos (' . $prefijo . ') no corresponden a un banco válido (1000, 1100, 1110, 1111, 1112, 1122, 1123).');
        }
        $bancoNombre = $bancos[$prefijo]['banco'];
        $porcentajeExtra = (float)$bancos[$prefijo]['porcentaje'];
        $montoExtra = round($subtotal * ($porcentajeExtra / 100), 2);
        $codigoTarjetaGuardar = $prefijo . '-****-****-' . substr($rawTarjeta, 12, 4);
    } elseif ($metodoPago === 'Transferencia') {
        $ref = trim((string)($_POST['referencia_transferencia'] ?? ''));
        if ($ref !== '') {
            $codigoTarjetaGuardar = 'REF: ' . substr($ref, 0, 22);
        }
    }

    $total = round($subtotal + $montoExtra, 2);
    $montoRecibido = $total;
    $cambio = 0.0;

    if ($metodoPago === 'Efectivo') {
        $recibidoInput = filter_var($_POST['monto_efectivo'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($recibidoInput === false || $recibidoInput < $total) {
            $conexion->rollBack();
            jsonResponder(false, 'El efectivo recibido es menor al total a pagar ($' . number_format($total, 2) . '). No se puede realizar la venta.');
        }
        $montoRecibido = round((float)$recibidoInput, 2);
        $cambio = round($montoRecibido - $total, 2);
    }

    $qInsVenta = $conexion->prepare('INSERT INTO ventas (
        codigo_transaccion, nombre_persona, vendedor, rol_operador,
        metodo_pago, banco, codigo_tarjeta, subtotal,
        porcentaje_extra, monto_extra, total, monto_recibido, cambio
    ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');

    $qInsVenta->execute([
        $codigoTransaccion,
        $clienteNombre,
        $vendedorNombre,
        $rol,
        $metodoPago,
        $bancoNombre,
        $codigoTarjetaGuardar,
        $subtotal,
        $porcentajeExtra,
        $montoExtra,
        $total,
        $montoRecibido,
        $cambio
    ]);

    $ventaId = (int)$conexion->lastInsertId();

    $qInsDet = $conexion->prepare('INSERT INTO detalle_ventas (
        venta_id, producto_id, cod_barras, nombre_producto, cantidad, precio_unitario, importe
    ) VALUES (?,?,?,?,?,?,?)');

    foreach ($detallesParaInsertar as $d) {
        $qInsDet->execute([
            $ventaId,
            $d['producto_id'],
            $d['cod_barras'],
            $d['nombre_producto'],
            $d['cantidad'],
            $d['precio_unitario'],
            $d['importe']
        ]);
    }

    $conexion->commit();

    $qVentaFinal = $conexion->prepare('SELECT * FROM ventas WHERE id = ?');
    $qVentaFinal->execute([$ventaId]);

    jsonResponder(true, 'Venta realizada con éxito.', [
        'venta' => $qVentaFinal->fetch(),
        'detalles' => $detallesParaInsertar
    ]);
} catch (PDOException $e) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    jsonResponder(false, 'Error al guardar la venta en la base de datos.');
}
