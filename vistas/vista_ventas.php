<?php
// ============================================================================
// ARCHIVO: vistas/vista_ventas.php
// MÓDULO: Vista del Punto de Venta (POS - Carrito, Efectivo, Tarjeta, Transferencia, Cuerpo)
// ============================================================================
    asegurarTablasVentas($conexion);
    $productos = $conexion->query('SELECT * FROM productos ORDER BY nombre ASC')->fetchAll();
    $tablaSesion = $rol === 'Usuario' ? 'usuarios' : 'empleados';
    $qAlias = $conexion->prepare("SELECT alias, usuario FROM $tablaSesion WHERE id = ? LIMIT 1");
    $qAlias->execute([(int)$_SESSION['id']]);
    $datosOperador = $qAlias->fetch();
    $nombreOperador = $datosOperador ? ($datosOperador['alias'] . ' (' . $datosOperador['usuario'] . ')') : (string)$_SESSION['usuario'];
    $codigoInicial = 'VTA-' . date('Ymd-His') . '-' . random_int(100, 999);
    $bancos = bancosTarjeta();
    $ventasRecientes = $conexion->query('SELECT * FROM ventas ORDER BY id DESC LIMIT 10')->fetchAll();
?>
<header class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <span class="badge text-bg-success mb-2">Panel / Punto de venta</span>
        <h1 class="h3 fw-bold mb-0">Punto de Venta</h1>
    </div>
    <span class="badge rounded-pill text-bg-light border px-3 py-2">Operador: <?= escapar($nombreOperador) ?> (<?= escapar($rol) ?>)</span>
</header>

<div class="row g-4 align-items-start">
    <!-- Columna izquierda: Datos de transacción y Catálogo de productos -->
    <div class="col-lg-7">
        <div class="card border-0 rounded-4 shadow-sm mb-4">
            <div class="card-header bg-success-subtle border-0 px-4 py-3">
                <span class="fw-semibold text-success-emphasis">1. Datos de la transacción</span>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label fw-semibold" for="posCodigoTransaccion">Código de transacción</label>
                        <div class="input-group">
                            <input type="text" id="posCodigoTransaccion" class="form-control fw-semibold" value="<?= escapar($codigoInicial) ?>" required>
                            <button type="button" class="btn btn-outline-success" onclick="posGenerarCodigo()" title="Generar nuevo código">↻</button>
                        </div>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label fw-semibold" for="posNombrePersona">
                            <?= $rol === 'Usuario' ? 'Nombre del cliente que compra' : 'Nombre del vendedor / cliente' ?>
                        </label>
                        <input
                            type="text"
                            id="posNombrePersona"
                            class="form-control"
                            value="<?= escapar($nombreOperador) ?>"
                            placeholder="Escribe el nombre del cliente o vendedor"
                            required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small text-secondary mb-1" for="posContraparte">
                            <?= $rol === 'Usuario' ? 'Vendedor / Atendido por' : 'Nombre del cliente (Comprador)' ?>
                        </label>
                        <input
                            type="text"
                            id="posContraparte"
                            class="form-control form-control-sm"
                            value="<?= $rol === 'Usuario' ? 'Autocobro / Tienda en línea' : 'Público en General' ?>"
                            placeholder="<?= $rol === 'Usuario' ? 'Nombre del vendedor' : 'Nombre del cliente que compra' ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 rounded-4 shadow-sm mb-4">
            <div class="card-header bg-success-subtle border-0 px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-semibold text-success-emphasis">2. Seleccionar productos</span>
                <span class="badge text-bg-success rounded-pill"><?= count($productos) ?> productos</span>
            </div>
            <div class="card-body p-4">
                <div class="mb-3">
                    <input
                        type="search"
                        id="posBuscarProducto"
                        class="form-control"
                        placeholder="Buscar por código de barras o nombre del producto..."
                        oninput="posFiltrarProductos(this.value)">
                </div>

                <div class="table-responsive" style="max-height: 430px; overflow-y: auto;">
                    <table class="table table-hover align-middle mb-0" id="posTablaProductos">
                        <thead class="table-success sticky-top">
                            <tr>
                                <th>Código</th>
                                <th>Producto</th>
                                <th class="text-center">Disponible</th>
                                <th class="text-end">Precio</th>
                                <th class="text-end" style="width: 150px;">Agregar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($productos as $p):
                                $stock = (int)$p['cantidad'];
                                $precio = (float)$p['costo_venta'];
                            ?>
                            <tr class="pos-fila-producto"
                                data-id="<?= (int)$p['id'] ?>"
                                data-codigo="<?= escapar(strtolower($p['cod_barras'])) ?>"
                                data-nombre="<?= escapar(strtolower($p['nombre'])) ?>">
                                <td><span class="badge text-bg-light border font-monospace"><?= escapar($p['cod_barras']) ?></span></td>
                                <td>
                                    <div class="fw-semibold"><?= escapar($p['nombre']) ?></div>
                                    <small class="text-secondary d-block text-truncate" style="max-width: 220px;"><?= escapar($p['especificaciones']) ?></small>
                                </td>
                                <td class="text-center">
                                    <?php if ($stock > 0): ?>
                                        <span class="badge bg-success-subtle text-success-emphasis rounded-pill"><?= $stock ?> uds.</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger-emphasis rounded-pill">Agotado</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end fw-bold text-success">$<?= number_format($precio, 2) ?></td>
                                <td class="text-end">
                                    <?php if ($stock > 0): ?>
                                    <div class="input-group input-group-sm justify-content-end">
                                        <input
                                            type="number"
                                            min="1"
                                            max="<?= $stock ?>"
                                            value="1"
                                            id="posCantProd_<?= (int)$p['id'] ?>"
                                            class="form-control text-center"
                                            style="max-width: 60px;">
                                        <button
                                            type="button"
                                            class="btn btn-success"
                                            onclick='posAgregarProducto(<?= json_encode([
                                                "id" => (int)$p["id"],
                                                "cod_barras" => (string)$p["cod_barras"],
                                                "nombre" => (string)$p["nombre"],
                                                "precio" => $precio,
                                                "stock" => $stock
                                            ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                            + Agregar
                                        </button>
                                    </div>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-outline-secondary btn-sm" disabled>Sin stock</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (!$productos): ?>
                            <tr>
                                <td colspan="5" class="text-center text-secondary py-4">No hay productos registrados en el inventario.</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Historial de ventas recientes -->
        <div class="card border-0 rounded-4 shadow-sm">
            <div class="card-header bg-white border-bottom px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="fw-semibold">Últimas transacciones registradas</span>
                    <span class="badge text-bg-light border"><?= count($ventasRecientes) ?> recientes</span>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-success btn-sm rounded-pill px-3" onclick="exportarTablaExcel('#tablaVentasRecientes','Reporte de Ventas Recientes','reporte_ventas_recientes.csv',true)">Excel (CSV)</button>
                    <button type="button" class="btn btn-success btn-sm rounded-pill px-3" onclick="imprimirReportePDF('#tablaVentasRecientes','Reporte de Ventas Recientes',true)">PDF</button>
                </div>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0" id="tablaVentasRecientes">
                        <thead class="table-light">
                            <tr>
                                <th>Código</th>
                                <th>Cliente / Vendedor</th>
                                <th>Método</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Ticket</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ventasRecientes as $v): ?>
                            <tr>
                                <td class="font-monospace small fw-semibold"><?= escapar($v['codigo_transaccion']) ?></td>
                                <td>
                                    <div class="small fw-semibold"><?= escapar($v['nombre_persona']) ?></div>
                                    <div class="text-secondary" style="font-size: 0.75rem;"><?= escapar($v['vendedor']) ?> · <?= escapar($v['fecha_venta']) ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-success-subtle text-success-emphasis"><?= escapar($v['metodo_pago']) ?></span>
                                    <?php if ($v['banco']): ?>
                                        <small class="d-block text-secondary" style="font-size: 0.72rem;"><?= escapar($v['banco']) ?> (+<?= number_format((float)$v['porcentaje_extra'], 0) ?>%)</small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end fw-bold">$<?= number_format((float)$v['total'], 2) ?></td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-outline-success btn-sm" onclick="posVerTicket(<?= (int)$v['id'] ?>)">Ver ticket</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (!$ventasRecientes): ?>
                            <tr>
                                <td colspan="5" class="text-center text-secondary py-3">Aún no se han realizado ventas.</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Pequeña columna derecha: Compra actual, cancelación y pago -->
    <div class="col-lg-5">
        <div class="card border-0 rounded-4 shadow-sm sticky-top" style="top: 1rem; z-index: 10;">
            <div class="card-header bg-success text-white border-0 rounded-top-4 px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <span class="fw-bold d-block">Columna de Compra</span>
                    <small class="opacity-75" id="posResumenArticulos">0 artículos seleccionados</small>
                </div>
                <div class="d-flex gap-1">
                    <button
                        type="button"
                        id="posBtnCancelarUltimo"
                        class="btn btn-sm btn-light text-success fw-semibold rounded-pill px-2"
                        onclick="posCancelarUltimoProducto()"
                        disabled
                        title="Eliminar el último producto agregado">
                        Cancelar último
                    </button>
                    <button
                        type="button"
                        id="posBtnCancelarTodo"
                        class="btn btn-sm btn-outline-light rounded-pill px-2"
                        onclick="posCancelarTodaLaCompra()"
                        disabled>
                        Cancelar todo
                    </button>
                </div>
            </div>

            <div class="card-body p-4">
                <!-- Lista de productos agregados -->
                <div id="posContenedorCarrito" class="mb-3" style="max-height: 260px; overflow-y: auto;">
                    <div class="text-center text-secondary py-4 border rounded-3 bg-body-tertiary">
                        Agrega productos del catálogo para iniciar la venta.
                    </div>
                </div>

                <hr>

                <!-- Selección del método de pago -->
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="posMetodoPago">3. Método de pago</label>
                    <select id="posMetodoPago" class="form-select" onchange="posCambiarMetodoPago()">
                        <option value="">-- Selecciona método de pago --</option>
                        <option value="Efectivo">Efectivo</option>
                        <option value="Tarjeta">Tarjeta (Crédito / Débito)</option>
                        <option value="Transferencia">Transferencia</option>
                        <option value="Cuerpo">Pagar con cuerpo</option>
                    </select>
                </div>

                <!-- Sección Efectivo -->
                <div id="posSeccionEfectivo" class="d-none bg-body-tertiary rounded-3 p-3 mb-3 border">
                    <label class="form-label fw-semibold mb-1" for="posMontoEfectivo">Efectivo recibido ($)</label>
                    <input
                        type="number"
                        id="posMontoEfectivo"
                        class="form-control mb-2"
                        min="0"
                        step="0.01"
                        placeholder="0.00"
                        oninput="posActualizarTotales()">
                    <div id="posEstadoEfectivo" class="small fw-semibold text-secondary">
                        Ingresa la cantidad de efectivo con la que paga el cliente.
                    </div>
                </div>

                <!-- Sección Tarjeta (según pizarrón + simulación de red de terminal) -->
                <div id="posSeccionTarjeta" class="d-none bg-body-tertiary rounded-3 p-3 mb-3 border">
                    <!-- Simulación de conexión con la red para determinar si funciona la terminal -->
                    <div class="bg-white rounded-3 p-2 px-3 mb-3 border d-flex justify-content-between align-items-center">
                        <div>
                            <span class="small fw-bold d-block">Conexión de red (Terminal Bancaria)</span>
                            <small id="posEstadoRedTexto" class="text-success fw-semibold">● Terminal en línea (Conexión activa)</small>
                        </div>
                        <div class="form-check form-switch mb-0">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                role="switch"
                                id="posTerminalConectada"
                                checked
                                onchange="posCambiarConexionTerminal()">
                        </div>
                    </div>

                    <div id="posCamposTarjetaInteractivos">
                        <div class="mb-2">
                            <label class="form-label fw-semibold mb-1" for="posCodigoTarjeta">Cód. Tarjeta (16 dígitos)</label>
                        <input
                            type="text"
                            id="posCodigoTarjeta"
                            class="form-control font-monospace"
                            maxlength="19"
                            placeholder="0000-0000-0000-0000"
                            oninput="posAlEscribirTarjeta(this)">
                        <div class="form-text">Escribe los números; los primeros 4 dígitos detectan el banco y su porcentaje extra.</div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-semibold mb-1" for="posBancoTarjeta">Banco</label>
                        <select id="posBancoTarjeta" class="form-select" onchange="posAlSeleccionarBanco(this.value)">
                            <option value="">-- Se detecta con los primeros 4 números --</option>
                            <?php foreach ($bancos as $prefijo => $info): ?>
                                <option value="<?= escapar($prefijo) ?>">
                                    <?= escapar($info['banco']) ?> (Prefijo <?= escapar($prefijo) ?> · <?= escapar($info['etiqueta']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div id="posEstadoTarjeta" class="alert alert-secondary py-2 px-3 small mb-2">
                        Escribe los primeros 4 dígitos de la tarjeta para identificar el banco.
                    </div>

                    <div class="small bg-white rounded-2 p-2 border">
                        <div class="fw-semibold text-secondary mb-1">Tabla de bancos y comisión extra:</div>
                        <div class="row g-1" style="font-size: 0.75rem;">
                            <div class="col-6"><code>1000</code> Banorte (+0.08% / 8%)</div>
                            <div class="col-6"><code>1100</code> BBVA (+0.08% / 8%)</div>
                            <div class="col-6"><code>1110</code> Banamex (+0.08% / 8%)</div>
                            <div class="col-6"><code>1111</code> Banco Azteca (+0.10% / 10%)</div>
                            <div class="col-6"><code>1112</code> Santander (+0.10% / 10%)</div>
                            <div class="col-6"><code>1122</code> American Express (+0.10% / 10%)</div>
                            <div class="col-12"><code>1123</code> Otro (+0.15% / 15%)</div>
                        </div>
                    </div>
                    </div>
                </div>

                <!-- Sección Transferencia -->
                <div id="posSeccionTransferencia" class="d-none bg-body-tertiary rounded-3 p-3 mb-3 border">
                    <div class="small text-secondary mb-2">
                        CLABE Interbancaria: <strong class="text-dark font-monospace">0121 8000 1234 5678 90</strong> (Inventario Verde)
                    </div>
                    <label class="form-label fw-semibold mb-1" for="posRefTransferencia">Referencia / Folio de transferencia (opcional)</label>
                    <input
                        type="text"
                        id="posRefTransferencia"
                        class="form-control form-control-sm"
                        placeholder="Ej. REF-987654">
                </div>

                <!-- Sección Pagar con cuerpo -->
                <div id="posSeccionCuerpo" class="d-none bg-body-tertiary rounded-3 p-3 mb-3 border">
                    <div class="small fw-semibold text-success mb-1">
                        ✓ Modalidad seleccionada: Pago con cuerpo
                    </div>
                    <div class="small text-secondary">
                        Se cubrirá el total de la venta sin cargos ni comisiones adicionales.
                    </div>
                </div>

                <!-- Resumen de Totales -->
                <div class="bg-success-subtle rounded-3 p-3 mb-3">
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="text-secondary">Subtotal:</span>
                        <span class="fw-semibold" id="posSubtotalTexto">$0.00</span>
                    </div>
                    <div class="d-flex justify-content-between small mb-1 d-none" id="posFilaComision">
                        <span class="text-secondary" id="posEtiquetaComision">Cargo extra tarjeta:</span>
                        <span class="fw-semibold text-danger" id="posMontoComisionTexto">+$0.00</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center border-top border-success-subtle pt-2 mt-1">
                        <span class="fw-bold text-success-emphasis">Total a pagar:</span>
                        <span class="fs-4 fw-bold text-success" id="posTotalTexto">$0.00</span>
                    </div>
                </div>

                <div id="posAvisoVenta" class="d-none" role="alert"></div>

                <button
                    type="button"
                    id="posBtnPagar"
                    class="btn btn-success btn-lg w-100 rounded-pill fw-semibold"
                    onclick="posProcesarVenta()">
                    Realizar venta y generar ticket
                </button>
            </div>
        </div>
    </div>
</div>
