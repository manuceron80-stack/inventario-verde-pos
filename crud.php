<?php
// ============================================================================
// ARCHIVO: crud.php
// DESCRIPCIÓN: Controlador backend que procesa por AJAX:
//   - Bloque 1: Punto de Venta (registrar_venta y obtener_ticket)
//   - Bloque 2: Devoluciones (buscar_venta, registrar_devolucion y obtener_comprobante)
//   - Bloque 3: CRUD de Empleados, Usuarios y Productos (insertar, obtener, actualizar, eliminar)
// ============================================================================

require_once 'comun.php';
require_once 'conexion.php';
sesionRequerida();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals((string)($_SESSION['csrf'] ?? ''), (string)($_POST['csrf'] ?? ''))) jsonResponder(false, 'Solicitud no válida. Recarga la página.');
$accion = (string)($_POST['accion'] ?? '');
$tabla = strtolower(trim((string)($_POST['tabla'] ?? '')));
$rol = $_SESSION['rol'];

// ============================================================================
// BLOQUE 1: OPERACIONES DEL PUNTO DE VENTA (Tabla: ventas)
// ============================================================================
if ($tabla === 'ventas') {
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
}

// ============================================================================
// BLOQUE 2: OPERACIONES DE DEVOLUCIONES Y REEMBOLSOS (Tabla: devoluciones)
// ============================================================================
if ($tabla === 'devoluciones') {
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
}

// ============================================================================
// BLOQUE 2B: OPERACIONES DE GARANTÍAS DE PRODUCTOS (Tabla: garantias)
// ============================================================================
if ($tabla === 'garantias') {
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
}

// ============================================================================
// BLOQUE 3: CRUD DE EMPLEADOS, USUARIOS Y PRODUCTOS
// ============================================================================
if (!in_array($tabla, ['empleados','usuarios','productos'], true) || !in_array($accion, ['insertar','obtener','actualizar','eliminar'], true)) jsonResponder(false, 'Acción o sección no válida.');
if ($tabla !== 'productos' && $rol !== 'Administrador') jsonResponder(false, 'No tienes permiso.');
if ($tabla === 'productos' && $rol !== 'Administrador' && !($rol === 'Empleado' && $accion !== 'eliminar')) jsonResponder(false, 'No tienes permiso.');

try {
    $id = null;

    if ($accion !== 'insertar') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id < 1) jsonResponder(false, 'ID no válido.');
        $q = $conexion->prepare("SELECT id FROM $tabla WHERE id = ?");
        $q->execute([$id]);
        if (!$q->fetch()) jsonResponder(false, 'No se encontró el registro.');
    }

    if ($accion === 'obtener') {
        $campos = $tabla === 'empleados' ? 'id,usuario,alias,telefono,correo,sexo,rol' : ($tabla === 'usuarios' ? 'id,usuario,alias,telefono,correo,sexo' : 'id,cod_barras,nombre,cantidad,proveedores,especificaciones,fecha_caducidad,costo_compra,costo_venta,dias_garantia');
        $q = $conexion->prepare("SELECT $campos FROM $tabla WHERE id = ?");
        $q->execute([$id]);
        jsonResponder(true, 'Registro encontrado.', ['datos'=>$q->fetch()]);

    }
    if ($accion === 'eliminar') {
        if ($tabla === 'empleados' && $id === (int)$_SESSION['id']) jsonResponder(false, 'No puedes eliminar tu propia cuenta.');
        $q = $conexion->prepare("DELETE FROM $tabla WHERE id = ?");
        $q->execute([$id]);
        jsonResponder(true, 'Registro eliminado.');
    }

    if ($tabla !== 'productos') {
        $usuario = trim((string)($_POST['usuario'] ?? ''));
        $alias = trim((string)($_POST['alias'] ?? ''));
        $clave = (string)($_POST['clave'] ?? '');
        $telefono = trim((string)($_POST['telefono'] ?? ''));
        $correo = trim((string)($_POST['correo'] ?? ''));
        $sexo = trim((string)($_POST['sexo'] ?? ''));
        if ($usuario === '' || $alias === '' || $telefono === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL) || !in_array($sexo, ['Femenino','Masculino','Otro'], true)) jsonResponder(false, 'Completa correctamente todos los campos.');
        if (($accion === 'insertar' || $clave !== '') && !claveValida($clave)) jsonResponder(false, 'La clave necesita 8 caracteres, mayúscula, minúscula, número y símbolo.');
        $tipo = trim((string)($_POST['rol'] ?? ''));
        
        if ($tabla === 'empleados' && !in_array($tipo, ['Administrador','Empleado'], true)) jsonResponder(false, 'Elige un tipo de cuenta.');
        if ($tabla === 'empleados' && $accion === 'actualizar' && $id === (int)$_SESSION['id'] && $tipo !== 'Administrador') jsonResponder(false, 'No puedes quitarte tu propio rol de administrador.');
        $q = $conexion->prepare("SELECT 'empleados' origen,id FROM empleados WHERE usuario = ? UNION ALL SELECT 'usuarios' origen,id FROM usuarios WHERE usuario = ?");
        $q->execute([$usuario,$usuario]);
        foreach ($q->fetchAll() as $fila) {
            if (!($accion === 'actualizar' && $fila['origen'] === $tabla && (int)$fila['id'] === $id)) jsonResponder(false, 'Ese usuario ya existe.');
        }
        if ($accion === 'insertar') {
            if ($tabla === 'empleados') {
                $q = $conexion->prepare('INSERT INTO empleados (usuario,alias,clave,telefono,correo,sexo,rol) VALUES (?,?,?,?,?,?,?)');
                $q->execute([$usuario,$alias,password_hash($clave,PASSWORD_DEFAULT),$telefono,$correo,$sexo,$tipo]);
            } else {
                $q = $conexion->prepare('INSERT INTO usuarios (usuario,alias,clave,telefono,correo,sexo) VALUES (?,?,?,?,?,?)');
                $q->execute([$usuario,$alias,password_hash($clave,PASSWORD_DEFAULT),$telefono,$correo,$sexo]);
            }
            jsonResponder(true, 'Registro guardado.');
        }
        $campos = ['usuario = ?','alias = ?','telefono = ?','correo = ?','sexo = ?'];
        $valores = [$usuario,$alias,$telefono,$correo,$sexo];
        if ($tabla === 'empleados') { $campos[] = 'rol = ?'; $valores[] = $tipo; }
        if ($clave !== '') { $campos[] = 'clave = ?'; $valores[] = password_hash($clave,PASSWORD_DEFAULT); }
        $valores[] = $id;
        $q = $conexion->prepare("UPDATE $tabla SET " . implode(', ', $campos) . ' WHERE id = ?');
        $q->execute($valores);
        jsonResponder(true, 'Registro actualizado.');
    }
    $cod = trim((string)($_POST['cod_barras'] ?? ''));
    $nombre = trim((string)($_POST['nombre'] ?? ''));
    $cantidad = filter_var($_POST['cantidad'] ?? null, FILTER_VALIDATE_INT);
    $proveedores = trim((string)($_POST['proveedores'] ?? ''));
    $especificaciones = trim((string)($_POST['especificaciones'] ?? ''));
    $fecha = trim((string)($_POST['fecha_caducidad'] ?? ''));
    $compra = filter_var($_POST['costo_compra'] ?? null, FILTER_VALIDATE_FLOAT);
    $venta = filter_var($_POST['costo_venta'] ?? null, FILTER_VALIDATE_FLOAT);
    $diasGarantia = filter_var($_POST['dias_garantia'] ?? 30, FILTER_VALIDATE_INT);
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
    if ($cod === '' || $nombre === '' || $cantidad === false || $cantidad < 0 || $proveedores === '' || $especificaciones === '' || !$dt || $dt->format('Y-m-d') !== $fecha || $compra === false || $compra < 0 || $venta === false || $venta < 0 || $diasGarantia === false || $diasGarantia < 0) jsonResponder(false, 'Completa correctamente el producto.');
    $valores = [$cod,$nombre,$cantidad,$proveedores,$especificaciones,$fecha,$compra,$venta,$diasGarantia];
    if ($accion === 'insertar') {
        $q = $conexion->prepare('INSERT INTO productos (cod_barras,nombre,cantidad,proveedores,especificaciones,fecha_caducidad,costo_compra,costo_venta,dias_garantia) VALUES (?,?,?,?,?,?,?,?,?)');
        $q->execute($valores);
        jsonResponder(true, 'Producto guardado.');
    }
    $valores[] = $id;
    $q = $conexion->prepare('UPDATE productos SET cod_barras=?,nombre=?,cantidad=?,proveedores=?,especificaciones=?,fecha_caducidad=?,costo_compra=?,costo_venta=?,dias_garantia=? WHERE id=?');
    $q->execute($valores);
    jsonResponder(true, 'Producto actualizado.');
} catch (PDOException $e) {
    jsonResponder(false, 'No se pudo completar la operación en la base de datos.');
}
