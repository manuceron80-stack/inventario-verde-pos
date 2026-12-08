<?php
// ============================================================================
// ARCHIVO: vistas/vista_devoluciones.php
// MÓDULO: Vista de Devoluciones y Reembolsos (incluye pestaña de Garantías)
// ============================================================================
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
    <div class="card-header bg-white border-bottom px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="fw-semibold">Historial de devoluciones realizadas</span>
            <span class="badge text-bg-light border"><?= count($historialDevoluciones) ?> registros</span>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-success btn-sm rounded-pill px-3" onclick="exportarTablaExcel('#tablaHistorialDevoluciones','Reporte de Devoluciones y Reembolsos','reporte_devoluciones.csv',true)">Reporte Excel (CSV)</button>
            <button type="button" class="btn btn-success btn-sm rounded-pill px-3" onclick="imprimirReportePDF('#tablaHistorialDevoluciones','Reporte de Devoluciones y Reembolsos',true)">Reporte PDF</button>
        </div>
    </div>
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="tablaHistorialDevoluciones">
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

    <?php require __DIR__ . "/vista_garantias.php"; ?>
</div>
