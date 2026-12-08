<?php
// ============================================================================
// ARCHIVO: vistas/vista_reportes.php
// MÓDULO: Vista de Reportes de Ventas (Cortes Diario, Semanal, Mensual, KPIs y CSV)
// ============================================================================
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

    // Consultas adicionales para el Centro de Reportes (Usuarios, Empleados, Productos, Devoluciones, Garantías)
    $repUsuarios     = $conexion->query("SELECT id, usuario, alias, telefono, correo, sexo FROM usuarios ORDER BY id DESC")->fetchAll();
    $repEmpleados    = $conexion->query("SELECT id, usuario, alias, telefono, correo, sexo, rol FROM empleados ORDER BY id DESC")->fetchAll();
    $repProductos    = $conexion->query("SELECT * FROM productos ORDER BY id DESC")->fetchAll();
    $repDevoluciones = $conexion->query("SELECT * FROM devoluciones ORDER BY id DESC")->fetchAll();
    $repGarantias    = $conexion->query("SELECT * FROM garantias ORDER BY id DESC")->fetchAll();
?>
<header class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <span class="badge text-bg-success mb-2">Panel / Centro de Reportes</span>
        <h1 class="h3 fw-bold mb-0">Reportes Generales (Excel y PDF)</h1>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-success btn-sm rounded-pill px-3" onclick="repExportarCSV()">
            Ventas Excel (CSV)
        </button>
        <button type="button" class="btn btn-success btn-sm rounded-pill px-3" onclick="imprimirReportePDF('#repTablaVentas','Reporte de Ventas',true,document.getElementById('repEtiquetaPeriodoActivo')?.textContent||'')">
            Ventas PDF
        </button>
    </div>
</header>

<!-- Pestañas del Centro de Reportes para cada módulo -->
<ul class="nav nav-pills gap-2 mb-4" id="tabsCentroReportes" role="tablist">
    <li class="nav-item" role="presentation"><button class="nav-link active rounded-pill px-3" data-bs-toggle="pill" data-bs-target="#repPaneVentas" type="button" role="tab">Ventas (<?= count($todasVentas) ?>)</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link rounded-pill px-3" data-bs-toggle="pill" data-bs-target="#repPaneUsuarios" type="button" role="tab">Usuarios (<?= count($repUsuarios) ?>)</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link rounded-pill px-3" data-bs-toggle="pill" data-bs-target="#repPaneEmpleados" type="button" role="tab">Empleados (<?= count($repEmpleados) ?>)</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link rounded-pill px-3" data-bs-toggle="pill" data-bs-target="#repPaneProductos" type="button" role="tab">Productos (<?= count($repProductos) ?>)</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link rounded-pill px-3" data-bs-toggle="pill" data-bs-target="#repPaneDevoluciones" type="button" role="tab">Devoluciones (<?= count($repDevoluciones) ?>)</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link rounded-pill px-3" data-bs-toggle="pill" data-bs-target="#repPaneGarantias" type="button" role="tab">Garantías (<?= count($repGarantias) ?>)</button></li>
</ul>

<div class="tab-content" id="tabsCentroReportesContenido">
<div class="tab-pane fade show active" id="repPaneVentas" role="tabpanel">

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
</div><!-- /repPaneVentas -->

<!-- ==================== REPORTE DE USUARIOS ==================== -->
<div class="tab-pane fade" id="repPaneUsuarios" role="tabpanel">
    <div class="card border-0 rounded-4 shadow-sm">
        <div class="card-header bg-success-subtle border-0 px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="fw-semibold text-success-emphasis">Reporte de Usuarios / Clientes (<?= count($repUsuarios) ?>)</span>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-success btn-sm rounded-pill px-3" onclick="exportarTablaExcel('#repTablaUsuarios','Reporte de Usuarios','reporte_usuarios.csv',false)">Exportar Excel (CSV)</button>
                <button type="button" class="btn btn-success btn-sm rounded-pill px-3" onclick="imprimirReportePDF('#repTablaUsuarios','Reporte de Usuarios',false)">Imprimir / Guardar PDF</button>
            </div>
        </div>
        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="repTablaUsuarios">
                    <thead class="table-success">
                        <tr><th>ID</th><th>Usuario</th><th>Alias</th><th>Teléfono</th><th>Correo</th><th>Sexo</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($repUsuarios as $ru): ?>
                        <tr>
                            <td><?= (int)$ru['id'] ?></td>
                            <td class="fw-semibold"><?= escapar($ru['usuario']) ?></td>
                            <td><?= escapar($ru['alias']) ?></td>
                            <td><?= escapar($ru['telefono']) ?></td>
                            <td><?= escapar($ru['correo']) ?></td>
                            <td><?= escapar($ru['sexo']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$repUsuarios): ?><tr><td colspan="6" class="text-center text-secondary py-4">Sin usuarios registrados.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ==================== REPORTE DE EMPLEADOS ==================== -->
<div class="tab-pane fade" id="repPaneEmpleados" role="tabpanel">
    <div class="card border-0 rounded-4 shadow-sm">
        <div class="card-header bg-success-subtle border-0 px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="fw-semibold text-success-emphasis">Reporte de Empleados y Administradores (<?= count($repEmpleados) ?>)</span>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-success btn-sm rounded-pill px-3" onclick="exportarTablaExcel('#repTablaEmpleados','Reporte de Empleados','reporte_empleados.csv',false)">Exportar Excel (CSV)</button>
                <button type="button" class="btn btn-success btn-sm rounded-pill px-3" onclick="imprimirReportePDF('#repTablaEmpleados','Reporte de Empleados',false)">Imprimir / Guardar PDF</button>
            </div>
        </div>
        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="repTablaEmpleados">
                    <thead class="table-success">
                        <tr><th>ID</th><th>Usuario</th><th>Alias</th><th>Teléfono</th><th>Correo</th><th>Sexo</th><th>Rol</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($repEmpleados as $re): ?>
                        <tr>
                            <td><?= (int)$re['id'] ?></td>
                            <td class="fw-semibold"><?= escapar($re['usuario']) ?></td>
                            <td><?= escapar($re['alias']) ?></td>
                            <td><?= escapar($re['telefono']) ?></td>
                            <td><?= escapar($re['correo']) ?></td>
                            <td><?= escapar($re['sexo']) ?></td>
                            <td><span class="badge bg-success-subtle text-success-emphasis"><?= escapar($re['rol']) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$repEmpleados): ?><tr><td colspan="7" class="text-center text-secondary py-4">Sin empleados registrados.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ==================== REPORTE DE PRODUCTOS ==================== -->
<div class="tab-pane fade" id="repPaneProductos" role="tabpanel">
    <div class="card border-0 rounded-4 shadow-sm">
        <div class="card-header bg-success-subtle border-0 px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="fw-semibold text-success-emphasis">Reporte de Productos e Inventario (<?= count($repProductos) ?>)</span>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-success btn-sm rounded-pill px-3" onclick="exportarTablaExcel('#repTablaProductos','Reporte de Productos e Inventario','reporte_productos.csv',false)">Exportar Excel (CSV)</button>
                <button type="button" class="btn btn-success btn-sm rounded-pill px-3" onclick="imprimirReportePDF('#repTablaProductos','Reporte de Productos e Inventario',false)">Imprimir / Guardar PDF</button>
            </div>
        </div>
        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="repTablaProductos">
                    <thead class="table-success">
                        <tr><th>ID</th><th>Código</th><th>Nombre</th><th>Categoría</th><th class="text-center">Stock</th><th>Proveedor</th><th>Caducidad</th><th class="text-end">Compra</th><th class="text-end">Venta</th><th>Garantía</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($repProductos as $rp):
                            $catRp = clasificarCategoriaProducto((string)$rp['nombre'], (string)$rp['especificaciones']);
                        ?>
                        <tr>
                            <td><?= (int)$rp['id'] ?></td>
                            <td class="font-monospace small"><?= escapar($rp['cod_barras']) ?></td>
                            <td class="fw-semibold small"><?= escapar($rp['nombre']) ?></td>
                            <td><span class="badge bg-success-subtle text-success-emphasis"><?= escapar($catRp) ?></span></td>
                            <td class="text-center fw-bold"><?= (int)$rp['cantidad'] ?></td>
                            <td class="small"><?= escapar($rp['proveedores']) ?></td>
                            <td class="small"><?= escapar($rp['fecha_caducidad']) ?></td>
                            <td class="text-end small">$<?= number_format((float)$rp['costo_compra'], 2) ?></td>
                            <td class="text-end fw-semibold text-success">$<?= number_format((float)$rp['costo_venta'], 2) ?></td>
                            <td class="small"><?= (int)($rp['dias_garantia'] ?? 90) ?> días</td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$repProductos): ?><tr><td colspan="10" class="text-center text-secondary py-4">Sin productos registrados.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ==================== REPORTE DE DEVOLUCIONES ==================== -->
<div class="tab-pane fade" id="repPaneDevoluciones" role="tabpanel">
    <div class="card border-0 rounded-4 shadow-sm">
        <div class="card-header bg-success-subtle border-0 px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="fw-semibold text-success-emphasis">Reporte de Devoluciones y Reembolsos (<?= count($repDevoluciones) ?>)</span>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-success btn-sm rounded-pill px-3" onclick="exportarTablaExcel('#repTablaDevoluciones','Reporte de Devoluciones','reporte_devoluciones.csv',false)">Exportar Excel (CSV)</button>
                <button type="button" class="btn btn-success btn-sm rounded-pill px-3" onclick="imprimirReportePDF('#repTablaDevoluciones','Reporte de Devoluciones',false)">Imprimir / Guardar PDF</button>
            </div>
        </div>
        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="repTablaDevoluciones">
                    <thead class="table-success">
                        <tr><th>Cód. Devolución</th><th>Venta Origen</th><th>Tipo</th><th>Motivo</th><th>Inventario</th><th>Registrado por</th><th>Fecha</th><th class="text-end">Reembolsado</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($repDevoluciones as $rd): ?>
                        <tr>
                            <td class="font-monospace small fw-semibold"><?= escapar($rd['codigo_devolucion']) ?></td>
                            <td class="font-monospace small"><?= escapar($rd['codigo_transaccion']) ?></td>
                            <td><?= escapar($rd['tipo_devolucion']) ?></td>
                            <td class="small"><?= escapar($rd['motivo']) ?></td>
                            <td><?= (int)$rd['reintegrar_stock'] === 1 ? 'Stock reintegrado' : 'Merma' ?></td>
                            <td class="small"><?= escapar($rd['registrado_por']) ?></td>
                            <td class="small"><?= escapar($rd['fecha_devolucion']) ?></td>
                            <td class="text-end fw-bold text-danger">-$<?= number_format((float)$rd['monto_reembolsado'], 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$repDevoluciones): ?><tr><td colspan="8" class="text-center text-secondary py-4">Sin devoluciones registradas.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ==================== REPORTE DE GARANTÍAS ==================== -->
<div class="tab-pane fade" id="repPaneGarantias" role="tabpanel">
    <div class="card border-0 rounded-4 shadow-sm">
        <div class="card-header bg-success-subtle border-0 px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="fw-semibold text-success-emphasis">Reporte de Garantías de Productos (<?= count($repGarantias) ?>)</span>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-success btn-sm rounded-pill px-3" onclick="exportarTablaExcel('#repTablaGarantias','Reporte de Garantías','reporte_garantias.csv',false)">Exportar Excel (CSV)</button>
                <button type="button" class="btn btn-success btn-sm rounded-pill px-3" onclick="imprimirReportePDF('#repTablaGarantias','Reporte de Garantías',false)">Imprimir / Guardar PDF</button>
            </div>
        </div>
        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="repTablaGarantias">
                    <thead class="table-success">
                        <tr><th>Cód. Garantía</th><th>Venta</th><th>Cliente</th><th>Producto</th><th>Compra</th><th>Vence</th><th>Solicitud</th><th>Falla</th><th>Estado</th><th>Diagnóstico</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($repGarantias as $rg): ?>
                        <tr>
                            <td class="font-monospace small fw-semibold"><?= escapar($rg['codigo_garantia']) ?></td>
                            <td class="font-monospace small"><?= escapar($rg['codigo_transaccion']) ?></td>
                            <td class="small"><?= escapar($rg['cliente']) ?></td>
                            <td class="small fw-semibold"><?= escapar($rg['nombre_producto']) ?> (x<?= (int)$rg['cantidad'] ?>)</td>
                            <td class="small"><?= escapar($rg['fecha_compra']) ?></td>
                            <td class="small"><?= escapar($rg['fecha_vencimiento']) ?> (<?= (int)$rg['dias_garantia'] ?>d)</td>
                            <td class="small"><?= escapar($rg['tipo_solicitud']) ?></td>
                            <td class="small"><?= escapar($rg['falla_reportada']) ?></td>
                            <td><span class="badge bg-success-subtle text-success-emphasis"><?= escapar($rg['estado']) ?></span></td>
                            <td class="small"><?= escapar($rg['diagnostico'] ?: 'Sin diagnóstico') ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$repGarantias): ?><tr><td colspan="10" class="text-center text-secondary py-4">Sin garantías registradas.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</div><!-- /tabsCentroReportesContenido -->
