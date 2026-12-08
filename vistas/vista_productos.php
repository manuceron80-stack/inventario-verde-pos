<?php
// ============================================================================
// ARCHIVO: vistas/vista_productos.php
// MÓDULO: Vista CRUD de Productos (Formulario, Buscador, Categorías e Inventario)
// ============================================================================

$registros = $conexion->query('SELECT * FROM productos ORDER BY id DESC')->fetchAll();
$puedeEditar = $rol === 'Administrador' || $rol === 'Empleado';
$puedeEliminar = $rol === 'Administrador';

$categoriasProductos = [];
foreach ($registros as &$regProd) {
    $catProd = clasificarCategoriaProducto((string)$regProd['nombre'], (string)$regProd['especificaciones']);
    $regProd['categoria'] = $catProd;
    $categoriasProductos[$catProd] = ($categoriasProductos[$catProd] ?? 0) + 1;
}
unset($regProd);
ksort($categoriasProductos);
?>
<header class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <span class="badge text-bg-success mb-2">Panel / Productos</span>
        <h1 class="h3 fw-bold mb-0">Productos</h1>
    </div>
    <span class="badge rounded-pill text-bg-light border px-3 py-2"><?= count($registros) ?> registros</span>
</header>

<?php if ($puedeEditar): ?>
<!-- Formulario de alta y edición de productos -->
<div class="card border-0 rounded-4 shadow-sm mb-4">
    <div class="card-header bg-success-subtle border-0 px-4 py-3">
        <span class="fw-semibold text-success-emphasis">Formulario de producto</span>
    </div>
    <div class="card-body p-4">
        <h2 id="tituloFormulario" class="h5 mb-4">Agregar registro</h2>
        <div id="avisoRegistro" class="d-none" role="alert"></div>
        <form id="formularioRegistro" class="row g-3" autocomplete="off">
            <input type="hidden" name="tabla" value="productos">
            <input type="hidden" name="accion" value="insertar">
            <input type="hidden" name="id" value="">
            <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">

            <div class="col-md-6"><label class="form-label">Código de barras</label><input class="form-control" name="cod_barras" required></div>
            <div class="col-md-6"><label class="form-label">Nombre</label><input class="form-control" name="nombre" required></div>
            <div class="col-md-6"><label class="form-label">Cantidad</label><input type="number" min="0" class="form-control" name="cantidad" required></div>
            <div class="col-md-6"><label class="form-label">Proveedores</label><input class="form-control" name="proveedores" required></div>
            <div class="col-12"><label class="form-label">Especificaciones</label><textarea class="form-control" rows="2" name="especificaciones" required></textarea></div>
            <div class="col-md-3"><label class="form-label">Caducidad</label><input type="date" class="form-control" name="fecha_caducidad" required></div>
            <div class="col-md-3"><label class="form-label">Costo de compra</label><input type="number" min="0" step="0.01" class="form-control" name="costo_compra" required></div>
            <div class="col-md-3"><label class="form-label">Precio de venta</label><input type="number" min="0" step="0.01" class="form-control" name="costo_venta" required></div>
            <div class="col-md-3"><label class="form-label">Garantía (días)</label><input type="number" min="0" class="form-control" name="dias_garantia" value="90" required></div>

            <div class="col-12 d-flex gap-2">
                <button id="botonGuardar" type="submit" class="btn btn-success px-4">Guardar</button>
                <button id="cancelarEdicion" type="button" class="btn btn-outline-secondary d-none" onclick="cancelarEdicion()">Cancelar edición</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Buscador rápido y clasificación por categoría -->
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

<?php if ($rol === 'Usuario'): ?>
<!-- Catálogo en tarjetas para Clientes -->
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
                        <small class="d-block text-success fw-semibold"><?= (int)($r['dias_garantia'] ?? 90) ?> días de garantía</small>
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
<!-- Tabla de inventario para Administradores y Empleados -->
<div class="card border-0 rounded-4 shadow-sm">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h5 mb-0">Listado de Productos</h2>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-success btn-sm rounded-pill px-3" onclick="exportarTablaExcel('#tablaProductos','Reporte de Productos e Inventario','reporte_productos.csv',true)">Reporte Excel (CSV)</button>
                <button type="button" class="btn btn-success btn-sm rounded-pill px-3" onclick="imprimirReportePDF('#tablaProductos','Reporte de Productos e Inventario',true)">Reporte PDF</button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="tablaProductos">
                <thead class="table-success">
                    <tr>
                        <th>ID</th>
                        <th>Código</th>
                        <th>Nombre</th>
                        <th>Categoría</th>
                        <th class="text-center">Stock</th>
                        <th>Proveedores</th>
                        <th>Especificaciones</th>
                        <th>Caducidad</th>
                        <th>Compra</th>
                        <th>Venta</th>
                        <th>Garantía</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($registros as $r):
                        $textoBusqueda = strtolower($r['id'] . ' ' . $r['cod_barras'] . ' ' . $r['nombre'] . ' ' . $r['proveedores'] . ' ' . $r['especificaciones'] . ' ' . $r['categoria']);
                        $stockCant = (int)$r['cantidad'];
                        $claseStock = $stockCant === 0 ? 'bg-danger-subtle text-danger-emphasis' : ($stockCant <= 10 ? 'bg-warning-subtle text-warning-emphasis' : 'bg-success-subtle text-success-emphasis');
                    ?>
                    <tr class="prod-item-filtrable" data-texto="<?= escapar($textoBusqueda) ?>" data-categoria="<?= escapar($r['categoria']) ?>">
                        <td><?= escapar($r['id']) ?></td>
                        <td class="font-monospace small"><?= escapar($r['cod_barras']) ?></td>
                        <td class="fw-semibold"><?= escapar($r['nombre']) ?></td>
                        <td><span class="badge rounded-pill bg-success-subtle text-success-emphasis"><?= escapar($r['categoria']) ?></span></td>
                        <td class="text-center"><span class="badge rounded-pill <?= $claseStock ?> px-2 py-1 fs-6"><?= $stockCant ?></span></td>
                        <td><?= escapar($r['proveedores']) ?></td>
                        <td class="small"><?= escapar($r['especificaciones']) ?></td>
                        <td class="small"><?= escapar($r['fecha_caducidad']) ?></td>
                        <td>$<?= number_format((float)$r['costo_compra'], 2) ?></td>
                        <td class="fw-semibold text-success">$<?= number_format((float)$r['costo_venta'], 2) ?></td>
                        <td class="small"><?= (int)($r['dias_garantia'] ?? 90) ?> días</td>
                        <td>
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-outline-success btn-sm" onclick="editarRegistro('productos',<?= (int)$r['id'] ?>)">Editar</button>
                                <?php if ($puedeEliminar): ?>
                                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="eliminarRegistro('productos',<?= (int)$r['id'] ?>,this)">Eliminar</button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$registros): ?>
                    <tr><td colspan="12" class="text-center text-secondary py-4">Todavía no hay Productos.</td></tr>
                    <?php endif; ?>
                    <tr id="prodSinResultados" class="d-none">
                        <td colspan="12" class="text-center text-secondary py-4">No se encontraron productos que coincidan con tu búsqueda o categoría.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>
