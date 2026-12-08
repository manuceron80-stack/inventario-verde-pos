<?php
// ============================================================================
// ARCHIVO: vistas.php
// DESCRIPCIÓN: Genera el contenido HTML de cada sección del panel:
//   - Sección 1 ($opcion === 'Ventas'): Punto de Venta (POS), carrito, métodos de pago y bancos.
//   - Sección 2 ($opcion === 'Devoluciones'): Búsqueda de venta, devolución parcial/total y reembolso.
//   - Sección 3 ($opcion === 'Reportes'): KPIs financieros, ventas por método/banco, top productos y filtros.
//   - Sección 4 ('Empleados', 'Usuarios', 'Productos'): Formularios y listados CRUD.
// ============================================================================

require_once 'comun.php';
require_once 'conexion.php';
if (empty($_SESSION['id'])) { http_response_code(401); exit('Inicia sesión.'); }
$opcion = (string)($_POST['opc'] ?? '');
$rol = $_SESSION['rol'];
if (!in_array($opcion, ['Empleados','Usuarios','Productos','Ventas','Devoluciones','Reportes'], true)) { http_response_code(400); exit('Opción no válida.'); }
if (!in_array($opcion, ['Productos','Ventas','Devoluciones','Reportes'], true) && $rol !== 'Administrador') { http_response_code(403); exit('Acceso denegado.'); }

// ============================================================================
// SECCIÓN 1: PUNTO DE VENTA (Cliente y Vendedor)
// ============================================================================
if ($opcion === 'Ventas'):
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
            <div class="card-header bg-white border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Últimas transacciones registradas</span>
                <span class="badge text-bg-light border"><?= count($ventasRecientes) ?> recientes</span>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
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
<?php
    exit;
endif;

// ============================================================================
// SECCIÓN 2: MÓDULO DE DEVOLUCIONES Y GARANTÍAS
// ============================================================================
if ($opcion === 'Devoluciones'):
    asegurarTablasVentas($conexion);
    $codigoDevInicial = 'DEV-' . date('Ymd-His') . '-' . random_int(100, 999);
    $codigoGarInicial = 'GAR-' . date('Ymd-His') . '-' . random_int(100, 999);
    $ventasDisponibles = $conexion->query("SELECT id, codigo_transaccion, nombre_persona, vendedor, metodo_pago, total, monto_devuelto, estado, fecha_venta FROM ventas ORDER BY id DESC LIMIT 60")->fetchAll();
    $historialDevoluciones = $conexion->query("SELECT * FROM devoluciones ORDER BY id DESC LIMIT 30")->fetchAll();
    $historialGarantias = $conexion->query("SELECT * FROM garantias ORDER BY id DESC LIMIT 40")->fetchAll();
    $puedeGestionarGarantia = $rol !== 'Usuario';
?>
<header class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <span class="badge text-bg-success mb-2">Panel / Devoluciones y Garantías</span>
        <h1 class="h3 fw-bold mb-0">Devoluciones, Reembolsos y Garantías</h1>
    </div>
    <div class="d-flex gap-2">
        <span class="badge rounded-pill text-bg-light border px-3 py-2"><?= count($historialDevoluciones) ?> devoluciones</span>
        <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-2"><?= count($historialGarantias) ?> garantías</span>
    </div>
</header>

<!-- Pestañas para alternar entre Devoluciones y Garantías -->
<ul class="nav nav-pills gap-2 mb-4" id="tabsDevGar" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active rounded-pill px-4" id="tabBtnDevoluciones" data-bs-toggle="pill" data-bs-target="#paneDevoluciones" type="button" role="tab">
            Devoluciones y Reembolsos
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link rounded-pill px-4" id="tabBtnGarantias" data-bs-toggle="pill" data-bs-target="#paneGarantias" type="button" role="tab">
            Garantías de Productos
        </button>
    </li>
</ul>

<div class="tab-content" id="tabsDevGarContenido">
    <!-- ==================== PESTAÑA 1: DEVOLUCIONES ==================== -->
    <div class="tab-pane fade show active" id="paneDevoluciones" role="tabpanel">
<div class="row g-4 align-items-start mb-4">
    <!-- Buscar y seleccionar venta -->
    <div class="col-lg-5">
        <div class="card border-0 rounded-4 shadow-sm mb-4">
            <div class="card-header bg-success-subtle border-0 px-4 py-3">
                <span class="fw-semibold text-success-emphasis">1. Localizar transacción de venta</span>
            </div>
            <div class="card-body p-4">
                <label class="form-label fw-semibold" for="devInputBuscar">Buscar por código de transacción o ID</label>
                <div class="input-group mb-3">
                    <input
                        type="text"
                        id="devInputBuscar"
                        class="form-control font-monospace"
                        placeholder="Ej. VTA-20261105-..."
                        onkeydown="if(event.key==='Enter'){event.preventDefault();devBuscarVenta();}">
                    <button type="button" class="btn btn-success" onclick="devBuscarVenta()">Buscar</button>
                </div>

                <label class="form-label small text-secondary" for="devSelectVenta">O selecciona directamente de las ventas recientes:</label>
                <select id="devSelectVenta" class="form-select form-select-sm mb-3" onchange="if(this.value) devBuscarVentaPorId(this.value)">
                    <option value="">-- Selecciona una venta registrada --</option>
                    <?php foreach ($ventasDisponibles as $vd): ?>
                        <option value="<?= (int)$vd['id'] ?>">
                            <?= escapar($vd['codigo_transaccion']) ?> · <?= escapar($vd['nombre_persona']) ?> · $<?= number_format((float)$vd['total'], 2) ?> (<?= escapar($vd['estado']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>

                <div id="devAvisoBusqueda" class="d-none" role="alert"></div>

                <div id="devResumenVentaOriginal" class="d-none bg-body-tertiary rounded-3 p-3 border small"></div>
            </div>
        </div>
    </div>

    <!-- Formulario de devolución de productos -->
    <div class="col-lg-7">
        <div class="card border-0 rounded-4 shadow-sm">
            <div class="card-header bg-success-subtle border-0 px-4 py-3 d-flex justify-content-between align-items-center">
                <span class="fw-semibold text-success-emphasis">2. Seleccionar artículos a devolver y motivo</span>
                <button
                    type="button"
                    id="devBtnSeleccionarTodo"
                    class="btn btn-outline-success btn-sm rounded-pill d-none"
                    onclick="devMarcarTodaLaVenta()">
                    Devolver toda la venta
                </button>
            </div>
            <div class="card-body p-4">
                <div id="devContenedorDetalle">
                    <div class="text-center text-secondary py-5 border rounded-3 bg-body-tertiary">
                        Busca o selecciona una venta en el panel izquierdo para cargar sus productos y procesar una devolución parcial o total.
                    </div>
                </div>

                <div id="devFormularioOpciones" class="d-none mt-4 pt-3 border-top">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label fw-semibold" for="devCodigoDevolucion">Código de devolución</label>
                            <div class="input-group">
                                <input type="text" id="devCodigoDevolucion" class="form-control font-monospace fw-semibold" value="<?= escapar($codigoDevInicial) ?>">
                                <button type="button" class="btn btn-outline-success" onclick="devGenerarCodigo()" title="Nuevo código">↻</button>
                            </div>
                        </div>

                        <div class="col-md-7">
                            <label class="form-label fw-semibold" for="devMotivoSelect">Motivo de la devolución</label>
                            <select id="devMotivoSelect" class="form-select">
                                <option value="Producto defectuoso o en mal estado">Producto defectuoso o en mal estado</option>
                                <option value="Producto equivocado en la entrega">Producto equivocado en la entrega</option>
                                <option value="Fecha de caducidad próxima o vencida">Fecha de caducidad próxima o vencida</option>
                                <option value="Error de cobro en la transacción">Error de cobro en la transacción</option>
                                <option value="Cancelación / Insatisfacción del cliente">Cancelación / Insatisfacción del cliente</option>
                                <option value="Otro motivo">Otro motivo</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label small text-secondary mb-1" for="devObservaciones">Observaciones adicionales (opcional)</label>
                            <input type="text" id="devObservaciones" class="form-control form-control-sm" placeholder="Detalle adicional sobre el estado del producto o reembolso...">
                        </div>

                        <div class="col-12">
                            <div class="form-check form-switch bg-body-tertiary rounded-3 p-3 border ps-5">
                                <input class="form-check-input" type="checkbox" role="switch" id="devReintegrarStock" checked>
                                <label class="form-check-label fw-semibold" for="devReintegrarStock">
                                    Reintegrar automáticamente las unidades devueltas al inventario (`productos`)
                                </label>
                                <div class="small text-secondary">Desmarca esta casilla solo si el producto es merma o está dañado y no debe volver a ponerse a la venta.</div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="bg-danger-subtle rounded-3 p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <span class="fw-bold text-danger-emphasis d-block">Monto total a reembolsar al cliente:</span>
                                    <small class="text-secondary" id="devDesgloseReembolso">Selecciona las cantidades a devolver</small>
                                </div>
                                <span class="fs-4 fw-bold text-danger" id="devMontoReembolsoTexto">$0.00</span>
                            </div>
                        </div>

                        <div class="col-12">
                            <div id="devAvisoProcesar" class="d-none" role="alert"></div>
                            <button
                                type="button"
                                id="devBtnConfirmar"
                                class="btn btn-danger btn-lg w-100 rounded-pill fw-semibold"
                                onclick="devProcesarDevolucion()">
                                Confirmar devolución y generar comprobante
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Historial de devoluciones -->
<div class="card border-0 rounded-4 shadow-sm">
    <div class="card-header bg-white border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Historial de devoluciones realizadas</span>
        <span class="badge text-bg-light border"><?= count($historialDevoluciones) ?> registros</span>
    </div>
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-success">
                    <tr>
                        <th>Cód. Devolución</th>
                        <th>Venta Origen</th>
                        <th>Tipo</th>
                        <th>Motivo</th>
                        <th>Inventario</th>
                        <th>Registrado por</th>
                        <th>Fecha</th>
                        <th class="text-end">Reembolsado</th>
                        <th class="text-end">Comprobante</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($historialDevoluciones as $hd): ?>
                    <tr>
                        <td class="font-monospace fw-semibold small"><?= escapar($hd['codigo_devolucion']) ?></td>
                        <td class="font-monospace small"><?= escapar($hd['codigo_transaccion']) ?></td>
                        <td>
                            <span class="badge <?= $hd['tipo_devolucion'] === 'Total' ? 'bg-danger-subtle text-danger-emphasis' : 'bg-warning-subtle text-warning-emphasis' ?>">
                                <?= escapar($hd['tipo_devolucion']) ?>
                            </span>
                        </td>
                        <td class="small"><?= escapar($hd['motivo']) ?></td>
                        <td>
                            <?php if ((int)$hd['reintegrar_stock'] === 1): ?>
                                <span class="badge bg-success-subtle text-success-emphasis">Stock reintegrado</span>
                            <?php else: ?>
                                <span class="badge bg-secondary-subtle text-secondary-emphasis">Merma (No stock)</span>
                            <?php endif; ?>
                        </td>
                        <td class="small"><?= escapar($hd['registrado_por']) ?></td>
                        <td class="small text-secondary"><?= escapar($hd['fecha_devolucion']) ?></td>
                        <td class="text-end fw-bold text-danger">-$<?= number_format((float)$hd['monto_reembolsado'], 2) ?></td>
                        <td class="text-end">
                            <button type="button" class="btn btn-outline-success btn-sm" onclick="devVerComprobante(<?= (int)$hd['id'] ?>)">
                                Ver ticket
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$historialDevoluciones): ?>
                    <tr>
                        <td colspan="9" class="text-center text-secondary py-4">Todavía no se han registrado devoluciones.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
    </div><!-- /paneDevoluciones -->

    <!-- ==================== PESTAÑA 2: GARANTÍAS ==================== -->
    <div class="tab-pane fade" id="paneGarantias" role="tabpanel">
        <div class="row g-4 align-items-start mb-4">
            <!-- Localizar venta para validar garantía -->
            <div class="col-lg-5">
                <div class="card border-0 rounded-4 shadow-sm mb-4">
                    <div class="card-header bg-success-subtle border-0 px-4 py-3">
                        <span class="fw-semibold text-success-emphasis">1. Validar venta y vigencia de garantía</span>
                    </div>
                    <div class="card-body p-4">
                        <label class="form-label fw-semibold" for="garInputBuscar">Buscar por código de transacción o ID</label>
                        <div class="input-group mb-3">
                            <input
                                type="text"
                                id="garInputBuscar"
                                class="form-control font-monospace"
                                placeholder="Ej. VTA-20261202-..."
                                onkeydown="if(event.key==='Enter'){event.preventDefault();garBuscarVenta();}">
                            <button type="button" class="btn btn-success" onclick="garBuscarVenta()">Validar</button>
                        </div>

                        <label class="form-label small text-secondary" for="garSelectVenta">O selecciona una venta reciente:</label>
                        <select id="garSelectVenta" class="form-select form-select-sm mb-3" onchange="if(this.value) garBuscarVentaPorId(this.value)">
                            <option value="">-- Selecciona una venta registrada --</option>
                            <?php foreach ($ventasDisponibles as $vd): ?>
                                <option value="<?= (int)$vd['id'] ?>">
                                    <?= escapar($vd['codigo_transaccion']) ?> · <?= escapar($vd['nombre_persona']) ?> · <?= escapar(substr((string)$vd['fecha_venta'], 0, 10)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <div id="garAvisoBusqueda" class="d-none" role="alert"></div>
                        <div id="garResumenVenta" class="d-none bg-body-tertiary rounded-3 p-3 border small"></div>
                    </div>
                </div>
            </div>

            <!-- Registro de solicitud de garantía -->
            <div class="col-lg-7">
                <div class="card border-0 rounded-4 shadow-sm">
                    <div class="card-header bg-success-subtle border-0 px-4 py-3">
                        <span class="fw-semibold text-success-emphasis">2. Seleccionar producto y registrar póliza de garantía</span>
                    </div>
                    <div class="card-body p-4">
                        <div id="garContenedorProductos">
                            <div class="text-center text-secondary py-5 border rounded-3 bg-body-tertiary">
                                Busca o selecciona una venta para verificar qué productos tienen garantía vigente y registrar una solicitud.
                            </div>
                        </div>

                        <div id="garFormulario" class="d-none mt-4 pt-3 border-top">
                            <input type="hidden" id="garDetalleSeleccionado" value="">
                            <div class="alert alert-success py-2 px-3 small mb-3" id="garProductoElegidoTexto">
                                Selecciona un producto vigente de la tabla superior.
                            </div>
                            <div class="row g-3">
                                <div class="col-md-5">
                                    <label class="form-label fw-semibold" for="garCodigo">Código de garantía</label>
                                    <div class="input-group">
                                        <input type="text" id="garCodigo" class="form-control font-monospace fw-semibold" value="<?= escapar($codigoGarInicial) ?>">
                                        <button type="button" class="btn btn-outline-success" onclick="garGenerarCodigo()" title="Generar nuevo código">↻</button>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold" for="garCantidad">Unidades</label>
                                    <input type="number" id="garCantidad" class="form-control" min="1" value="1">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold" for="garTipoSolicitud">Tipo de solicitud</label>
                                    <select id="garTipoSolicitud" class="form-select">
                                        <option value="Cambio físico">Cambio físico</option>
                                        <option value="Reparación">Reparación</option>
                                        <option value="Revisión técnica">Revisión técnica</option>
                                        <option value="Reembolso por garantía">Reembolso por garantía</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-semibold" for="garFalla">Falla o defecto reportado</label>
                                    <textarea id="garFalla" rows="2" class="form-control" placeholder="Describe detalladamente la falla que presenta el producto..."></textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small text-secondary mb-1" for="garDiagnostico">Diagnóstico inicial / Notas técnicas (opcional)</label>
                                    <input type="text" id="garDiagnostico" class="form-control form-control-sm" placeholder="Ej. Producto recibido con caja y accesorios completos.">
                                </div>
                                <div class="col-12">
                                    <div id="garAvisoGuardar" class="d-none" role="alert"></div>
                                    <button type="button" id="garBtnRegistrar" class="btn btn-success btn-lg w-100 rounded-pill fw-semibold" onclick="garProcesarGarantia()">
                                        Registrar garantía y generar comprobante
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Historial y seguimiento de garantías -->
        <div class="card border-0 rounded-4 shadow-sm">
            <div class="card-header bg-white border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Historial y seguimiento de garantías</span>
                <span class="badge text-bg-light border"><?= count($historialGarantias) ?> registradas</span>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-success">
                            <tr>
                                <th>Cód. Garantía</th>
                                <th>Venta / Cliente</th>
                                <th>Producto</th>
                                <th>Vigencia</th>
                                <th>Solicitud / Falla</th>
                                <th>Estado y Diagnóstico</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historialGarantias as $g):
                                $est = (string)$g['estado'];
                                $clsEst = match ($est) {
                                    'Aprobada', 'Finalizada' => 'bg-success-subtle text-success-emphasis',
                                    'Rechazada' => 'bg-danger-subtle text-danger-emphasis',
                                    'En revisión' => 'bg-primary-subtle text-primary-emphasis',
                                    default => 'bg-warning-subtle text-warning-emphasis',
                                };
                            ?>
                            <tr>
                                <td class="font-monospace small fw-semibold"><?= escapar($g['codigo_garantia']) ?></td>
                                <td class="small">
                                    <div class="font-monospace fw-semibold"><?= escapar($g['codigo_transaccion']) ?></div>
                                    <div class="text-secondary"><?= escapar($g['cliente']) ?></div>
                                </td>
                                <td class="small">
                                    <div class="fw-semibold"><?= escapar($g['nombre_producto']) ?> (x<?= (int)$g['cantidad'] ?>)</div>
                                    <small class="text-secondary font-monospace"><?= escapar($g['cod_barras']) ?></small>
                                </td>
                                <td class="small">
                                    <div>Compra: <?= escapar($g['fecha_compra']) ?></div>
                                    <div class="text-secondary">Vence: <strong><?= escapar($g['fecha_vencimiento']) ?></strong> (<?= (int)$g['dias_garantia'] ?>d)</div>
                                </td>
                                <td class="small">
                                    <span class="badge text-bg-light border mb-1"><?= escapar($g['tipo_solicitud']) ?></span>
                                    <div class="text-secondary"><?= escapar($g['falla_reportada']) ?></div>
                                </td>
                                <td class="small" style="min-width: 210px;">
                                    <span class="badge <?= $clsEst ?> mb-1"><?= escapar($est) ?></span>
                                    <?php if ($puedeGestionarGarantia): ?>
                                        <div class="d-flex flex-column gap-1 mt-1">
                                            <select id="garEstadoSel_<?= (int)$g['id'] ?>" class="form-select form-select-sm">
                                                <?php foreach (['Pendiente','En revisión','Aprobada','Rechazada','Finalizada'] as $opEst): ?>
                                                    <option value="<?= $opEst ?>" <?= $opEst === $est ? 'selected' : '' ?>><?= $opEst ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <input type="text" id="garDiagInp_<?= (int)$g['id'] ?>" class="form-control form-control-sm" value="<?= escapar($g['diagnostico'] ?? '') ?>" placeholder="Diagnóstico / resolución">
                                        </div>
                                    <?php else: ?>
                                        <div class="text-secondary"><?= escapar($g['diagnostico'] ?: 'Sin diagnóstico aún.') ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="d-flex flex-column gap-1 align-items-end">
                                        <?php if ($puedeGestionarGarantia): ?>
                                            <button type="button" class="btn btn-success btn-sm" onclick="garActualizarEstado(<?= (int)$g['id'] ?>)">Guardar estado</button>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-outline-success btn-sm" onclick="garVerComprobante(<?= (int)$g['id'] ?>)">Comprobante</button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (!$historialGarantias): ?>
                            <tr>
                                <td colspan="7" class="text-center text-secondary py-4">Todavía no hay solicitudes de garantía registradas.</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div><!-- /paneGarantias -->
</div>
<?php
    exit;
endif;

// ============================================================================
// SECCIÓN 3: MÓDULO DE REPORTES DE VENTAS Y RENDIMIENTO
// ============================================================================
if ($opcion === 'Reportes'):
    asegurarTablasVentas($conexion);
    $todasVentas = $conexion->query("SELECT * FROM ventas ORDER BY id DESC")->fetchAll();
    $totalDevolucionesCount = (int)$conexion->query("SELECT COUNT(*) FROM devoluciones")->fetchColumn();

    // Calcular utilidad y top productos
    $topProductos = $conexion->query("
        SELECT
            dv.producto_id,
            dv.cod_barras,
            dv.nombre_producto,
            SUM(dv.cantidad) AS unidades_vendidas,
            SUM(dv.cantidad_devuelta) AS unidades_devueltas,
            SUM((dv.cantidad - dv.cantidad_devuelta) * dv.precio_unitario) AS ingreso_neto,
            COALESCE(p.costo_compra, 0) AS costo_compra,
            COALESCE(p.cantidad, 0) AS stock_actual
        FROM detalle_ventas dv
        LEFT JOIN productos p ON p.id = dv.producto_id
        GROUP BY dv.producto_id, dv.cod_barras, dv.nombre_producto, p.costo_compra, p.cantidad
        ORDER BY unidades_vendidas DESC
    ")->fetchAll();

    $utilidadEstimadaTotal = 0.0;
    $unidadesNetasVendidas = 0;
    foreach ($topProductos as $tp) {
        $netas = (int)$tp['unidades_vendidas'] - (int)$tp['unidades_devueltas'];
        $unidadesNetasVendidas += $netas;
        $ingreso = (float)$tp['ingreso_neto'];
        $costo = (float)$tp['costo_compra'] * $netas;
        $utilidadEstimadaTotal += ($ingreso - $costo);
    }

    $sumaBruta = 0.0;
    $sumaDevuelta = 0.0;
    $sumaComisiones = 0.0;
    $porMetodo = [
        'Efectivo' => ['cantidad' => 0, 'bruto' => 0.0, 'devuelto' => 0.0, 'neto' => 0.0],
        'Tarjeta' => ['cantidad' => 0, 'bruto' => 0.0, 'devuelto' => 0.0, 'neto' => 0.0],
        'Transferencia' => ['cantidad' => 0, 'bruto' => 0.0, 'devuelto' => 0.0, 'neto' => 0.0],
        'Cuerpo' => ['cantidad' => 0, 'bruto' => 0.0, 'devuelto' => 0.0, 'neto' => 0.0],
    ];
    $porBanco = [];

    foreach ($todasVentas as $v) {
        $bruto = (float)$v['total'];
        $dev = (float)$v['monto_devuelto'];
        $neto = max(0.0, round($bruto - $dev, 2));
        $sumaBruta += $bruto;
        $sumaDevuelta += $dev;
        $sumaComisiones += (float)$v['monto_extra'];

        $mp = $v['metodo_pago'];
        if (!isset($porMetodo[$mp])) {
            $porMetodo[$mp] = ['cantidad' => 0, 'bruto' => 0.0, 'devuelto' => 0.0, 'neto' => 0.0];
        }
        $porMetodo[$mp]['cantidad']++;
        $porMetodo[$mp]['bruto'] += $bruto;
        $porMetodo[$mp]['devuelto'] += $dev;
        $porMetodo[$mp]['neto'] += $neto;

        if ($mp === 'Tarjeta' && !empty($v['banco'])) {
            $b = $v['banco'];
            if (!isset($porBanco[$b])) {
                $porBanco[$b] = ['cantidad' => 0, 'comision' => 0.0, 'total' => 0.0];
            }
            $porBanco[$b]['cantidad']++;
            $porBanco[$b]['comision'] += (float)$v['monto_extra'];
            $porBanco[$b]['total'] += $bruto;
        }
    }
    $sumaNeta = max(0.0, round($sumaBruta - $sumaDevuelta, 2));

    // Cortes agrupados: Diario, Semanal y Mensual
    $corteDiario = $conexion->query("
        SELECT
            DATE(fecha_venta) AS periodo,
            COUNT(*) AS num_ventas,
            SUM(total) AS bruto,
            SUM(monto_devuelto) AS devuelto,
            SUM(monto_extra) AS comisiones,
            SUM(GREATEST(total - monto_devuelto, 0)) AS neto
        FROM ventas
        GROUP BY DATE(fecha_venta)
        ORDER BY periodo DESC
        LIMIT 31
    ")->fetchAll();

    $corteSemanal = $conexion->query("
        SELECT
            YEARWEEK(fecha_venta, 1) AS clave_semana,
            YEAR(MIN(fecha_venta)) AS anio,
            WEEK(MIN(fecha_venta), 1) AS num_semana,
            DATE_SUB(DATE(MIN(fecha_venta)), INTERVAL WEEKDAY(MIN(fecha_venta)) DAY) AS inicio_semana,
            DATE_ADD(DATE_SUB(DATE(MIN(fecha_venta)), INTERVAL WEEKDAY(MIN(fecha_venta)) DAY), INTERVAL 6 DAY) AS fin_semana,
            COUNT(*) AS num_ventas,
            SUM(total) AS bruto,
            SUM(monto_devuelto) AS devuelto,
            SUM(monto_extra) AS comisiones,
            SUM(GREATEST(total - monto_devuelto, 0)) AS neto
        FROM ventas
        GROUP BY YEARWEEK(fecha_venta, 1)
        ORDER BY clave_semana DESC
        LIMIT 16
    ")->fetchAll();

    $corteMensual = $conexion->query("
        SELECT
            DATE_FORMAT(fecha_venta, '%Y-%m') AS periodo_mes,
            CONCAT(DATE_FORMAT(MIN(fecha_venta), '%Y-%m'), '-01') AS inicio_mes,
            LAST_DAY(MIN(fecha_venta)) AS fin_mes,
            COUNT(*) AS num_ventas,
            SUM(total) AS bruto,
            SUM(monto_devuelto) AS devuelto,
            SUM(monto_extra) AS comisiones,
            SUM(GREATEST(total - monto_devuelto, 0)) AS neto
        FROM ventas
        GROUP BY DATE_FORMAT(fecha_venta, '%Y-%m')
        ORDER BY periodo_mes DESC
        LIMIT 12
    ")->fetchAll();

    $mesesEs = [
        '01'=>'Enero','02'=>'Febrero','03'=>'Marzo','04'=>'Abril','05'=>'Mayo','06'=>'Junio',
        '07'=>'Julio','08'=>'Agosto','09'=>'Septiembre','10'=>'Octubre','11'=>'Noviembre','12'=>'Diciembre'
    ];
    $hoyStr = date('Y-m-d');
    $inicioSemanaStr = date('Y-m-d', strtotime('monday this week'));
    $inicioMesStr = date('Y-m-01');
    $totalGarantiasCount = (int)$conexion->query("SELECT COUNT(*) FROM garantias")->fetchColumn();
?>
<header class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <span class="badge text-bg-success mb-2">Panel / Reportes de ventas</span>
        <h1 class="h3 fw-bold mb-0">Reportes de Ventas: Diario, Semanal y Mensual</h1>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-success btn-sm rounded-pill px-3" onclick="repExportarCSV()">
            Exportar tabla a CSV (Excel)
        </button>
    </div>
</header>

<!-- Accesos rápidos por periodo: Diario / Semanal / Mensual / Todo -->
<div class="card border-0 rounded-4 shadow-sm mb-4">
    <div class="card-body py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="small fw-semibold text-secondary me-1">Filtro rápido por período:</span>
            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 rep-btn-periodo" data-periodo="diario" onclick="repAplicarPeriodoRapido('diario','<?= $hoyStr ?>','<?= $hoyStr ?>',this)">
                Diario (Hoy <?= $hoyStr ?>)
            </button>
            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 rep-btn-periodo" data-periodo="semanal" onclick="repAplicarPeriodoRapido('semanal','<?= $inicioSemanaStr ?>','<?= $hoyStr ?>',this)">
                Semanal (Desde <?= $inicioSemanaStr ?>)
            </button>
            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 rep-btn-periodo" data-periodo="mensual" onclick="repAplicarPeriodoRapido('mensual','<?= $inicioMesStr ?>','<?= $hoyStr ?>',this)">
                Mensual (Mes actual)
            </button>
            <button type="button" class="btn btn-sm btn-success rounded-pill px-3 rep-btn-periodo" data-periodo="todos" onclick="repAplicarPeriodoRapido('todos','','',this)">
                Histórico completo
            </button>
        </div>
        <span class="badge bg-success-subtle text-success-emphasis px-3 py-2" id="repEtiquetaPeriodoActivo">Mostrando: Histórico completo</span>
    </div>
</div>

<!-- Tarjetas KPI de resumen -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 rounded-4 shadow-sm h-100">
            <div class="card-body p-4">
                <span class="badge bg-success-subtle text-success-emphasis mb-2">Ventas Brutas</span>
                <h2 class="h3 fw-bold mb-1" id="repKpiBruto">$<?= number_format($sumaBruta, 2) ?></h2>
                <small class="text-secondary" id="repKpiTransacciones"><?= count($todasVentas) ?> transacciones realizadas</small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 rounded-4 shadow-sm h-100">
            <div class="card-body p-4">
                <span class="badge bg-danger-subtle text-danger-emphasis mb-2">Devoluciones / Reembolsos</span>
                <h2 class="h3 fw-bold text-danger mb-1" id="repKpiDevuelto">-$<?= number_format($sumaDevuelta, 2) ?></h2>
                <small class="text-secondary"><?= $totalDevolucionesCount ?> devoluciones procesadas</small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 rounded-4 shadow-sm h-100">
            <div class="card-body p-4">
                <span class="badge bg-primary-subtle text-primary-emphasis mb-2">Ventas Netas Reales</span>
                <h2 class="h3 fw-bold text-success mb-1" id="repKpiNeto">$<?= number_format($sumaNeta, 2) ?></h2>
                <small class="text-secondary">Utilidad est. productos: <strong>$<?= number_format($utilidadEstimadaTotal, 2) ?></strong></small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 rounded-4 shadow-sm h-100">
            <div class="card-body p-4">
                <span class="badge bg-warning-subtle text-warning-emphasis mb-2">Comisiones Tarjeta y Garantías</span>
                <h2 class="h3 fw-bold mb-1" id="repKpiComision">$<?= number_format($sumaComisiones, 2) ?></h2>
                <small class="text-secondary"><?= $unidadesNetasVendidas ?> uds. vendidas · <?= $totalGarantiasCount ?> garantías</small>
            </div>
        </div>
    </div>
</div>

<!-- Cortes Agrupados: Diario, Semanal y Mensual -->
<div class="card border-0 rounded-4 shadow-sm mb-4">
    <div class="card-header bg-success-subtle border-0 px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-semibold text-success-emphasis">Cortes Agrupados por Período (Diario · Semanal · Mensual)</span>
        <ul class="nav nav-pills nav-sm gap-1" id="tabsCortes" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active btn-sm py-1 px-3 rounded-pill" data-bs-toggle="pill" data-bs-target="#cortePaneDiario" type="button" role="tab">Diario (<?= count($corteDiario) ?>)</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link btn-sm py-1 px-3 rounded-pill" data-bs-toggle="pill" data-bs-target="#cortePaneSemanal" type="button" role="tab">Semanal (<?= count($corteSemanal) ?>)</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link btn-sm py-1 px-3 rounded-pill" data-bs-toggle="pill" data-bs-target="#cortePaneMensual" type="button" role="tab">Mensual (<?= count($corteMensual) ?>)</button>
            </li>
        </ul>
    </div>
    <div class="card-body p-4">
        <div class="tab-content">
            <!-- Corte Diario -->
            <div class="tab-pane fade show active" id="cortePaneDiario" role="tabpanel">
                <div class="table-responsive" style="max-height: 260px; overflow-y: auto;">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th>Fecha (Día)</th>
                                <th class="text-center">Ventas</th>
                                <th class="text-end">Bruto</th>
                                <th class="text-end">Comisiones</th>
                                <th class="text-end">Devuelto</th>
                                <th class="text-end">Venta Neta</th>
                                <th class="text-end">Ver detalle</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($corteDiario as $cd): ?>
                            <tr>
                                <td class="fw-semibold font-monospace"><?= escapar($cd['periodo']) ?><?= $cd['periodo'] === $hoyStr ? ' <span class="badge bg-success ms-1">Hoy</span>' : '' ?></td>
                                <td class="text-center"><?= (int)$cd['num_ventas'] ?></td>
                                <td class="text-end">$<?= number_format((float)$cd['bruto'], 2) ?></td>
                                <td class="text-end small text-secondary">+$<?= number_format((float)$cd['comisiones'], 2) ?></td>
                                <td class="text-end text-danger">-$<?= number_format((float)$cd['devuelto'], 2) ?></td>
                                <td class="text-end fw-bold text-success">$<?= number_format((float)$cd['neto'], 2) ?></td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-outline-success btn-sm py-0" onclick="repFiltrarRango('<?= escapar($cd['periodo']) ?>','<?= escapar($cd['periodo']) ?>','Día <?= escapar($cd['periodo']) ?>')">Filtrar día</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (!$corteDiario): ?>
                            <tr><td colspan="7" class="text-center text-secondary py-3">Sin registros diarios.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Corte Semanal -->
            <div class="tab-pane fade" id="cortePaneSemanal" role="tabpanel">
                <div class="table-responsive" style="max-height: 260px; overflow-y: auto;">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th>Semana</th>
                                <th>Rango (Lunes a Domingo)</th>
                                <th class="text-center">Ventas</th>
                                <th class="text-end">Bruto</th>
                                <th class="text-end">Comisiones</th>
                                <th class="text-end">Devuelto</th>
                                <th class="text-end">Venta Neta</th>
                                <th class="text-end">Ver detalle</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($corteSemanal as $cs): ?>
                            <tr>
                                <td class="fw-semibold">Semana <?= str_pad((string)$cs['num_semana'], 2, '0', STR_PAD_LEFT) ?> · <?= escapar($cs['anio']) ?></td>
                                <td class="small font-monospace text-secondary"><?= escapar($cs['inicio_semana']) ?> al <?= escapar($cs['fin_semana']) ?></td>
                                <td class="text-center"><?= (int)$cs['num_ventas'] ?></td>
                                <td class="text-end">$<?= number_format((float)$cs['bruto'], 2) ?></td>
                                <td class="text-end small text-secondary">+$<?= number_format((float)$cs['comisiones'], 2) ?></td>
                                <td class="text-end text-danger">-$<?= number_format((float)$cs['devuelto'], 2) ?></td>
                                <td class="text-end fw-bold text-success">$<?= number_format((float)$cs['neto'], 2) ?></td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-outline-success btn-sm py-0" onclick="repFiltrarRango('<?= escapar($cs['inicio_semana']) ?>','<?= escapar($cs['fin_semana']) ?>','Semana <?= (int)$cs['num_semana'] ?> (<?= escapar($cs['inicio_semana']) ?> a <?= escapar($cs['fin_semana']) ?>)')">Filtrar semana</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (!$corteSemanal): ?>
                            <tr><td colspan="8" class="text-center text-secondary py-3">Sin registros semanales.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Corte Mensual -->
            <div class="tab-pane fade" id="cortePaneMensual" role="tabpanel">
                <div class="table-responsive" style="max-height: 260px; overflow-y: auto;">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th>Mes / Año</th>
                                <th class="text-center">Ventas</th>
                                <th class="text-end">Bruto</th>
                                <th class="text-end">Comisiones</th>
                                <th class="text-end">Devuelto</th>
                                <th class="text-end">Venta Neta</th>
                                <th class="text-end">Ver detalle</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($corteMensual as $cm):
                                [$anioM, $mesNum] = explode('-', (string)$cm['periodo_mes']);
                                $nombreMes = ($mesesEs[$mesNum] ?? $mesNum) . ' ' . $anioM;
                            ?>
                            <tr>
                                <td class="fw-semibold"><?= escapar($nombreMes) ?> <small class="text-secondary font-monospace">(<?= escapar($cm['periodo_mes']) ?>)</small></td>
                                <td class="text-center"><?= (int)$cm['num_ventas'] ?></td>
                                <td class="text-end">$<?= number_format((float)$cm['bruto'], 2) ?></td>
                                <td class="text-end small text-secondary">+$<?= number_format((float)$cm['comisiones'], 2) ?></td>
                                <td class="text-end text-danger">-$<?= number_format((float)$cm['devuelto'], 2) ?></td>
                                <td class="text-end fw-bold text-success">$<?= number_format((float)$cm['neto'], 2) ?></td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-outline-success btn-sm py-0" onclick="repFiltrarRango('<?= escapar($cm['inicio_mes']) ?>','<?= escapar($cm['fin_mes']) ?>','Mes <?= escapar($nombreMes) ?>')">Filtrar mes</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (!$corteMensual): ?>
                            <tr><td colspan="7" class="text-center text-secondary py-3">Sin registros mensuales.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Desglose por método de pago y Top Productos -->
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card border-0 rounded-4 shadow-sm h-100">
            <div class="card-header bg-success-subtle border-0 px-4 py-3">
                <span class="fw-semibold text-success-emphasis">Ingresos por método de pago y bancos</span>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive mb-3">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Método de Pago</th>
                                <th class="text-center">Ventas</th>
                                <th class="text-end">Bruto</th>
                                <th class="text-end">Devuelto</th>
                                <th class="text-end">Venta Neta</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($porMetodo as $metodoNombre => $datosM): ?>
                            <tr>
                                <td class="fw-semibold"><?= escapar($metodoNombre) ?></td>
                                <td class="text-center"><?= (int)$datosM['cantidad'] ?></td>
                                <td class="text-end">$<?= number_format($datosM['bruto'], 2) ?></td>
                                <td class="text-end text-danger">-$<?= number_format($datosM['devuelto'], 2) ?></td>
                                <td class="text-end fw-bold text-success">$<?= number_format($datosM['neto'], 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($porBanco): ?>
                <h3 class="h6 fw-bold text-secondary mt-3 mb-2">Desglose de cobros con Tarjeta por Banco:</h3>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Banco</th>
                                <th class="text-center">Operaciones</th>
                                <th class="text-end">Comisión Extra</th>
                                <th class="text-end">Total Cobrado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($porBanco as $bancoNom => $datosB): ?>
                            <tr>
                                <td class="fw-semibold"><?= escapar($bancoNom) ?></td>
                                <td class="text-center"><?= (int)$datosB['cantidad'] ?></td>
                                <td class="text-end text-danger">+$<?= number_format($datosB['comision'], 2) ?></td>
                                <td class="text-end fw-bold">$<?= number_format($datosB['total'], 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 rounded-4 shadow-sm h-100">
            <div class="card-header bg-success-subtle border-0 px-4 py-3">
                <span class="fw-semibold text-success-emphasis">Productos más vendidos</span>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive" style="max-height: 280px; overflow-y: auto;">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th>Producto</th>
                                <th class="text-center">Vendidos</th>
                                <th class="text-center">Devueltos</th>
                                <th class="text-center">Stock</th>
                                <th class="text-end">Ingreso Neto</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topProductos as $tp): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold small"><?= escapar($tp['nombre_producto']) ?></div>
                                    <small class="text-secondary font-monospace"><?= escapar($tp['cod_barras']) ?></small>
                                </td>
                                <td class="text-center fw-semibold"><?= (int)$tp['unidades_vendidas'] ?></td>
                                <td class="text-center text-danger"><?= (int)$tp['unidades_devueltas'] ?></td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border"><?= (int)$tp['stock_actual'] ?></span>
                                </td>
                                <td class="text-end fw-bold text-success">$<?= number_format((float)$tp['ingreso_neto'], 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (!$topProductos): ?>
                            <tr>
                                <td colspan="5" class="text-center text-secondary py-4">Aún no hay productos vendidos.</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filtros y Listado Detallado de Ventas -->
<div class="card border-0 rounded-4 shadow-sm">
    <div class="card-header bg-white border-bottom px-4 py-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1" for="repFiltroTexto">Buscar (Código, Cliente o Vendedor)</label>
                <input type="search" id="repFiltroTexto" class="form-control form-control-sm" placeholder="Escribe para filtrar..." oninput="repAplicarFiltros()">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1" for="repFiltroDesde">Desde fecha</label>
                <input type="date" id="repFiltroDesde" class="form-control form-control-sm" onchange="repAplicarFiltros()">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1" for="repFiltroHasta">Hasta fecha</label>
                <input type="date" id="repFiltroHasta" class="form-control form-control-sm" onchange="repAplicarFiltros()">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1" for="repFiltroMetodo">Método de pago</label>
                <select id="repFiltroMetodo" class="form-select form-select-sm" onchange="repAplicarFiltros()">
                    <option value="">Todos</option>
                    <option value="Efectivo">Efectivo</option>
                    <option value="Tarjeta">Tarjeta</option>
                    <option value="Transferencia">Transferencia</option>
                    <option value="Cuerpo">Pagar con cuerpo</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1" for="repFiltroEstado">Estado</label>
                <select id="repFiltroEstado" class="form-select form-select-sm" onchange="repAplicarFiltros()">
                    <option value="">Todos</option>
                    <option value="Completada">Completada</option>
                    <option value="Devuelta parcialmente">Devuelta parcialmente</option>
                    <option value="Devuelta totalmente">Devuelta totalmente</option>
                </select>
            </div>
            <div class="col-md-1 text-end">
                <button type="button" class="btn btn-outline-secondary btn-sm w-100" onclick="repLimpiarFiltros()">Limpiar</button>
            </div>
        </div>
    </div>

    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="repTablaVentas">
                <thead class="table-success">
                    <tr>
                        <th>Código</th>
                        <th>Fecha</th>
                        <th>Cliente</th>
                        <th>Vendedor</th>
                        <th>Método / Banco</th>
                        <th class="text-end">Subtotal</th>
                        <th class="text-end">Comisión</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Devuelto</th>
                        <th class="text-end">Neto</th>
                        <th class="text-center">Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($todasVentas as $v):
                        $bruto = (float)$v['total'];
                        $devuelto = (float)$v['monto_devuelto'];
                        $neto = max(0.0, round($bruto - $devuelto, 2));
                        $fechaSoloDia = substr((string)$v['fecha_venta'], 0, 10);
                        $estadoActual = (string)$v['estado'];
                        $badgeClase = $estadoActual === 'Completada'
                            ? 'bg-success-subtle text-success-emphasis'
                            : ($estadoActual === 'Devuelta totalmente' ? 'bg-danger-subtle text-danger-emphasis' : 'bg-warning-subtle text-warning-emphasis');
                    ?>
                    <tr class="rep-fila-venta"
                        data-texto="<?= escapar(strtolower($v['codigo_transaccion'] . ' ' . $v['nombre_persona'] . ' ' . $v['vendedor'] . ' ' . ($v['banco'] ?? ''))) ?>"
                        data-fecha="<?= escapar($fechaSoloDia) ?>"
                        data-metodo="<?= escapar($v['metodo_pago']) ?>"
                        data-estado="<?= escapar($estadoActual) ?>"
                        data-bruto="<?= $bruto ?>"
                        data-devuelto="<?= $devuelto ?>"
                        data-neto="<?= $neto ?>"
                        data-comision="<?= (float)$v['monto_extra'] ?>">
                        <td class="font-monospace small fw-semibold"><?= escapar($v['codigo_transaccion']) ?></td>
                        <td class="small text-secondary"><?= escapar($v['fecha_venta']) ?></td>
                        <td class="small fw-semibold"><?= escapar($v['nombre_persona']) ?></td>
                        <td class="small"><?= escapar($v['vendedor']) ?></td>
                        <td class="small">
                            <span class="fw-semibold"><?= escapar($v['metodo_pago']) ?></span>
                            <?php if ($v['banco']): ?>
                                <small class="d-block text-secondary"><?= escapar($v['banco']) ?> (+<?= number_format((float)$v['porcentaje_extra'], 0) ?>%)</small>
                            <?php endif; ?>
                        </td>
                        <td class="text-end small">$<?= number_format((float)$v['subtotal'], 2) ?></td>
                        <td class="text-end small">+$<?= number_format((float)$v['monto_extra'], 2) ?></td>
                        <td class="text-end fw-semibold">$<?= number_format($bruto, 2) ?></td>
                        <td class="text-end small text-danger">-$<?= number_format($devuelto, 2) ?></td>
                        <td class="text-end fw-bold text-success">$<?= number_format($neto, 2) ?></td>
                        <td class="text-center">
                            <span class="badge <?= $badgeClase ?>"><?= escapar($estadoActual) ?></span>
                        </td>
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-1">
                                <button type="button" class="btn btn-outline-success btn-sm" onclick="posVerTicket(<?= (int)$v['id'] ?>)">Ticket</button>
                                <?php if ($estadoActual !== 'Devuelta totalmente'): ?>
                                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="repIrADevolver(<?= (int)$v['id'] ?>)">Devolver</button>
                                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="repIrAGarantia(<?= (int)$v['id'] ?>)">Garantía</button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$todasVentas): ?>
                    <tr>
                        <td colspan="12" class="text-center text-secondary py-4">No hay ventas registradas para mostrar en el reporte.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php
    exit;
endif;

// ============================================================================
// SECCIÓN 4: MÓDULOS DE EMPLEADOS, USUARIOS Y PRODUCTOS (Formularios y Tablas)
// ============================================================================
$tabla = strtolower($opcion);
$registros = $conexion->query("SELECT * FROM $tabla ORDER BY id DESC")->fetchAll();
$puedeEditar = $rol === 'Administrador' || ($rol === 'Empleado' && $tabla === 'productos');
$puedeEliminar = $rol === 'Administrador';
$etiqueta = ['empleados'=>'empleado','usuarios'=>'usuario','productos'=>'producto'][$tabla];

$categoriasProductos = [];
if ($tabla === 'productos') {
    foreach ($registros as &$regProd) {
        $catProd = clasificarCategoriaProducto((string)$regProd['nombre'], (string)$regProd['especificaciones']);
        $regProd['categoria'] = $catProd;
        $categoriasProductos[$catProd] = ($categoriasProductos[$catProd] ?? 0) + 1;
    }
    unset($regProd);
    ksort($categoriasProductos);
}
?>
<header class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2"><div><span class="badge text-bg-success mb-2">Panel / <?= escapar($opcion) ?></span><h1 class="h3 fw-bold mb-0"><?= escapar($opcion) ?></h1></div><span class="badge rounded-pill text-bg-light border px-3 py-2"><?= count($registros) ?> registros</span></header>

<?php if ($puedeEditar): ?>
<div class="card border-0 rounded-4 shadow-sm mb-4"><div class="card-header bg-success-subtle border-0 px-4 py-3"><span class="fw-semibold text-success-emphasis">Formulario de <?= escapar($etiqueta) ?></span></div><div class="card-body p-4">
<h2 id="tituloFormulario" class="h5 mb-4">Agregar registro</h2><div id="avisoRegistro" class="d-none" role="alert"></div>
<form id="formularioRegistro" class="row g-3" autocomplete="off">
<input type="hidden" name="tabla" value="<?= escapar($tabla) ?>"><input type="hidden" name="accion" value="insertar"><input type="hidden" name="id" value=""><input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
<?php if ($tabla === 'productos'): ?>
<div class="col-md-6"><label class="form-label">Código de barras</label><input class="form-control" name="cod_barras" required></div>
<div class="col-md-6"><label class="form-label">Nombre</label><input class="form-control" name="nombre" required></div>
<div class="col-md-6"><label class="form-label">Cantidad</label><input type="number" min="0" class="form-control" name="cantidad" required></div>
<div class="col-md-6"><label class="form-label">Proveedores</label><input class="form-control" name="proveedores" required></div>
<div class="col-12"><label class="form-label">Especificaciones</label><textarea class="form-control" rows="2" name="especificaciones" required></textarea></div>
<div class="col-md-3"><label class="form-label">Caducidad</label><input type="date" class="form-control" name="fecha_caducidad" required></div>
<div class="col-md-3"><label class="form-label">Costo de compra</label><input type="number" min="0" step="0.01" class="form-control" name="costo_compra" required></div>
<div class="col-md-3"><label class="form-label">Precio de venta</label><input type="number" min="0" step="0.01" class="form-control" name="costo_venta" required></div>
<div class="col-md-3"><label class="form-label">Garantía (días)</label><input type="number" min="0" class="form-control" name="dias_garantia" value="30" required></div>
<?php else: ?>
<div class="col-md-6"><label class="form-label">Usuario</label><input class="form-control" name="usuario" autocomplete="off" required></div>
<div class="col-md-6"><label class="form-label">Alias</label><input class="form-control" name="alias" required></div>
<div class="col-md-6"><label class="form-label">Clave</label><input type="password" class="form-control" name="clave" autocomplete="new-password" required><div class="form-text">8 caracteres, mayúscula, minúscula, número y símbolo. Al editar, deja vacío para conservarla.</div></div>
<div class="col-md-6"><label class="form-label">Teléfono</label><input class="form-control" name="telefono" required></div>
<div class="col-md-6"><label class="form-label">Correo</label><input type="email" class="form-control" name="correo" required></div>
<div class="col-md-6"><label class="form-label">Sexo</label><select class="form-select" name="sexo" required><option value="">Selecciona</option><option>Femenino</option><option>Masculino</option><option>Otro</option></select></div>
<?php if ($tabla === 'empleados'): ?><div class="col-md-6"><label class="form-label">Tipo de cuenta</label><select class="form-select" name="rol" required><option value="">Selecciona</option><option>Administrador</option><option>Empleado</option></select></div><?php endif; ?>
<?php endif; ?>
<div class="col-12 d-flex gap-2"><button id="botonGuardar" type="submit" class="btn btn-success px-4">Guardar</button><button id="cancelarEdicion" type="button" class="btn btn-outline-secondary d-none" onclick="cancelarEdicion()">Cancelar edición</button></div>
</form></div></div>
<?php endif; ?>

<?php if ($tabla === 'productos'): ?>
<!-- Buscador rápido y clasificación por categoría para localizar productos y verificar stock al instante -->
<div class="card border-0 rounded-4 shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="row g-3 align-items-end mb-3">
            <div class="col-md-6">
                <label class="form-label small fw-semibold mb-1" for="prodFiltroTexto">Buscar producto (código, nombre, ID o proveedor)</label>
                <input
                    type="search"
                    id="prodFiltroTexto"
                    class="form-control"
                    placeholder="Ej. 75010001, Cargador, Teclado, Logitech, SSD..."
                    oninput="prodAplicarFiltros()">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1" for="prodFiltroCategoria">Filtrar por categoría</label>
                <select id="prodFiltroCategoria" class="form-select" onchange="prodAplicarFiltros()">
                    <option value="">Todas las categorías (<?= count($registros) ?>)</option>
                    <?php foreach ($categoriasProductos as $catNombre => $catTotal): ?>
                        <option value="<?= escapar($catNombre) ?>"><?= escapar($catNombre) ?> (<?= $catTotal ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-outline-secondary w-100" onclick="prodLimpiarFiltros()">Limpiar</button>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex flex-wrap gap-1" id="prodPillsCategorias">
                <button type="button" class="btn btn-sm btn-success rounded-pill px-3 prod-pill-cat" data-cat="" onclick="prodSeleccionarCategoria('',this)">
                    Todas (<?= count($registros) ?>)
                </button>
                <?php foreach ($categoriasProductos as $catNombre => $catTotal): ?>
                    <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 prod-pill-cat" data-cat="<?= escapar($catNombre) ?>" onclick="prodSeleccionarCategoria(<?= json_encode($catNombre, JSON_HEX_APOS | JSON_HEX_QUOT) ?>,this)">
                        <?= escapar($catNombre) ?> (<?= $catTotal ?>)
                    </button>
                <?php endforeach; ?>
            </div>
            <span class="badge bg-success-subtle text-success-emphasis px-3 py-2" id="prodContadorResultados">
                Mostrando <?= count($registros) ?> de <?= count($registros) ?> productos
            </span>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($tabla === 'productos' && $rol === 'Usuario'): ?>
<div class="card border-0 rounded-4 shadow-sm overflow-hidden">
    <div class="list-group list-group-flush">
        <?php foreach ($registros as $r):
            $textoBusqueda = strtolower($r['id'] . ' ' . $r['cod_barras'] . ' ' . $r['nombre'] . ' ' . $r['proveedores'] . ' ' . $r['especificaciones'] . ' ' . $r['categoria']);
        ?>
            <article class="list-group-item p-4 prod-item-filtrable"
                data-texto="<?= escapar($textoBusqueda) ?>"
                data-categoria="<?= escapar($r['categoria']) ?>">
                <div class="row align-items-center g-3">
                    <div class="col-md-7">
                        <div class="d-flex flex-wrap gap-1 mb-2">
                            <span class="badge rounded-pill bg-success-subtle text-success-emphasis"><?= escapar($r['categoria']) ?></span>
                            <span class="badge rounded-pill text-bg-light border font-monospace"><?= escapar($r['cod_barras']) ?></span>
                            <span class="badge rounded-pill <?= (int)$r['cantidad'] > 0 ? 'bg-primary-subtle text-primary-emphasis' : 'bg-danger-subtle text-danger-emphasis' ?>">Stock: <?= (int)$r['cantidad'] ?> uds.</span>
                        </div>
                        <h2 class="h5 fw-bold mb-2"><?= escapar($r['nombre']) ?></h2>
                        <p class="text-secondary mb-0"><?= nl2br(escapar($r['especificaciones'])) ?></p>
                    </div>
                    <div class="col-6 col-md-3">
                        <small class="text-secondary d-block">Caducidad · Garantía</small>
                        <span class="fw-semibold"><?= escapar($r['fecha_caducidad']) ?></span>
                        <small class="d-block text-success fw-semibold"><?= (int)($r['dias_garantia'] ?? 30) ?> días de garantía</small>
                    </div>
                    <div class="col-6 col-md-2 text-end">
                        <small class="text-secondary d-block">Precio de venta</small>
                        <span class="fs-4 fw-bold text-success">$<?= number_format((float)$r['costo_venta'], 2) ?></span>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
        <?php if (!$registros): ?>
            <div class="list-group-item text-center text-secondary p-5">No hay productos registrados.</div>
        <?php endif; ?>
        <div id="prodSinResultados" class="list-group-item text-center text-secondary p-4 d-none">
            No se encontraron productos que coincidan con tu búsqueda o categoría.
        </div>
    </div>
</div>
<?php else: ?>
<div class="card border-0 rounded-4 shadow-sm"><div class="card-body p-4"><h2 class="h5 mb-3">Listado de <?= escapar($opcion) ?></h2><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-success"><tr>
<?php if ($tabla === 'productos'): ?><th>ID</th><th>Código</th><th>Nombre</th><th>Categoría</th><th class="text-center">Stock</th><th>Proveedores</th><th>Especificaciones</th><th>Caducidad</th><th>Compra</th><th>Venta</th><th>Garantía</th>
<?php else: ?><th>ID</th><th>Usuario</th><th>Alias</th><th>Teléfono</th><th>Correo</th><th>Sexo</th><?php if ($tabla === 'empleados'): ?><th>Tipo</th><?php endif; ?><?php endif; ?><th>Acciones</th></tr></thead><tbody>
<?php foreach ($registros as $r):
    $atributosProd = '';
    if ($tabla === 'productos') {
        $textoBusqueda = strtolower($r['id'] . ' ' . $r['cod_barras'] . ' ' . $r['nombre'] . ' ' . $r['proveedores'] . ' ' . $r['especificaciones'] . ' ' . $r['categoria']);
        $atributosProd = ' class="prod-item-filtrable" data-texto="' . escapar($textoBusqueda) . '" data-categoria="' . escapar($r['categoria']) . '"';
        $stockCant = (int)$r['cantidad'];
        $claseStock = $stockCant === 0 ? 'bg-danger-subtle text-danger-emphasis' : ($stockCant <= 10 ? 'bg-warning-subtle text-warning-emphasis' : 'bg-success-subtle text-success-emphasis');
    }
?><tr<?= $atributosProd ?>>
<?php if ($tabla === 'productos'): ?><td><?= escapar($r['id']) ?></td><td class="font-monospace small"><?= escapar($r['cod_barras']) ?></td><td class="fw-semibold"><?= escapar($r['nombre']) ?></td><td><span class="badge rounded-pill bg-success-subtle text-success-emphasis"><?= escapar($r['categoria']) ?></span></td><td class="text-center"><span class="badge rounded-pill <?= $claseStock ?> px-2 py-1 fs-6"><?= $stockCant ?></span></td><td><?= escapar($r['proveedores']) ?></td><td class="small"><?= escapar($r['especificaciones']) ?></td><td class="small"><?= escapar($r['fecha_caducidad']) ?></td><td>$<?= number_format((float)$r['costo_compra'], 2) ?></td><td class="fw-semibold text-success">$<?= number_format((float)$r['costo_venta'], 2) ?></td><td class="small"><?= (int)($r['dias_garantia'] ?? 30) ?> días</td>
<?php else: ?><td><?= escapar($r['id']) ?></td><td><?= escapar($r['usuario']) ?></td><td><?= escapar($r['alias']) ?></td><td><?= escapar($r['telefono']) ?></td><td><?= escapar($r['correo']) ?></td><td><?= escapar($r['sexo']) ?></td><?php if ($tabla === 'empleados'): ?><td><?= escapar($r['rol']) ?></td><?php endif; ?><?php endif; ?>
<td><div class="d-flex gap-1"><button type="button" class="btn btn-outline-success btn-sm" onclick="editarRegistro('<?= $tabla ?>',<?= (int)$r['id'] ?>)">Editar</button><?php if ($puedeEliminar): ?><button type="button" class="btn btn-outline-danger btn-sm" onclick="eliminarRegistro('<?= $tabla ?>',<?= (int)$r['id'] ?>,this)">Eliminar</button><?php endif; ?></div></td></tr><?php endforeach; ?>
<?php if (!$registros): ?><tr><td colspan="12" class="text-center text-secondary py-4">Todavía no hay <?= escapar($opcion) ?>.</td></tr><?php endif; ?>
<?php if ($tabla === 'productos'): ?><tr id="prodSinResultados" class="d-none"><td colspan="12" class="text-center text-secondary py-4">No se encontraron productos que coincidan con tu búsqueda o categoría.</td></tr><?php endif; ?>
</tbody></table></div></div></div>
<?php endif; ?>
