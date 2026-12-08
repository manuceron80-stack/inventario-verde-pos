<?php
// ============================================================================
// ARCHIVO: vistas/vista_garantias.php
// MÓDULO: Vista de Garantías de Productos (Validación de vigencia, póliza e historial)
// ============================================================================
?>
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
            <div class="card-header bg-white border-bottom px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="fw-semibold">Historial y seguimiento de garantías</span>
                    <span class="badge text-bg-light border"><?= count($historialGarantias) ?> registradas</span>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-success btn-sm rounded-pill px-3" onclick="exportarTablaExcel('#tablaHistorialGarantias','Reporte de Garantías de Productos','reporte_garantias.csv',true)">Reporte Excel (CSV)</button>
                    <button type="button" class="btn btn-success btn-sm rounded-pill px-3" onclick="imprimirReportePDF('#tablaHistorialGarantias','Reporte de Garantías de Productos',true)">Reporte PDF</button>
                </div>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="tablaHistorialGarantias">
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
