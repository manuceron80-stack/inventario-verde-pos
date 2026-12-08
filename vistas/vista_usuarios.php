<?php
// ============================================================================
// ARCHIVO: vistas/vista_usuarios.php
// MÓDULO: Vista CRUD de Usuarios (Clientes)
// ============================================================================

$registros = $conexion->query('SELECT * FROM usuarios ORDER BY id DESC')->fetchAll();
?>
<header class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <span class="badge text-bg-success mb-2">Panel / Usuarios</span>
        <h1 class="h3 fw-bold mb-0">Usuarios</h1>
    </div>
    <span class="badge rounded-pill text-bg-light border px-3 py-2"><?= count($registros) ?> registros</span>
</header>

<!-- Formulario para agregar o editar usuarios -->
<div class="card border-0 rounded-4 shadow-sm mb-4">
    <div class="card-header bg-success-subtle border-0 px-4 py-3">
        <span class="fw-semibold text-success-emphasis">Formulario de usuario</span>
    </div>
    <div class="card-body p-4">
        <h2 id="tituloFormulario" class="h5 mb-4">Agregar registro</h2>
        <div id="avisoRegistro" class="d-none" role="alert"></div>
        <form id="formularioRegistro" class="row g-3" autocomplete="off">
            <input type="hidden" name="tabla" value="usuarios">
            <input type="hidden" name="accion" value="insertar">
            <input type="hidden" name="id" value="">
            <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">

            <div class="col-md-6"><label class="form-label">Usuario</label><input class="form-control" name="usuario" autocomplete="off" required></div>
            <div class="col-md-6"><label class="form-label">Alias</label><input class="form-control" name="alias" required></div>
            <div class="col-md-6">
                <label class="form-label">Clave</label>
                <input type="password" class="form-control" name="clave" autocomplete="new-password" required>
                <div class="form-text">8 caracteres, mayúscula, minúscula, número y símbolo. Al editar, deja vacío para conservarla.</div>
            </div>
            <div class="col-md-6"><label class="form-label">Teléfono</label><input class="form-control" name="telefono" required></div>
            <div class="col-md-6"><label class="form-label">Correo</label><input type="email" class="form-control" name="correo" required></div>
            <div class="col-md-6">
                <label class="form-label">Sexo</label>
                <select class="form-select" name="sexo" required>
                    <option value="">Selecciona</option>
                    <option>Femenino</option>
                    <option>Masculino</option>
                    <option>Otro</option>
                </select>
            </div>
            <div class="col-12 d-flex gap-2">
                <button id="botonGuardar" type="submit" class="btn btn-success px-4">Guardar</button>
                <button id="cancelarEdicion" type="button" class="btn btn-outline-secondary d-none" onclick="cancelarEdicion()">Cancelar edición</button>
            </div>
        </form>
    </div>
</div>

<!-- Tabla listado de usuarios -->
<div class="card border-0 rounded-4 shadow-sm">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h5 mb-0">Listado de Usuarios</h2>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-success btn-sm rounded-pill px-3" onclick="exportarTablaExcel('#tablaUsuarios','Reporte de Usuarios','reporte_usuarios.csv',true)">Reporte Excel (CSV)</button>
                <button type="button" class="btn btn-success btn-sm rounded-pill px-3" onclick="imprimirReportePDF('#tablaUsuarios','Reporte de Usuarios',true)">Reporte PDF</button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="tablaUsuarios">
                <thead class="table-success">
                    <tr>
                        <th>ID</th>
                        <th>Usuario</th>
                        <th>Alias</th>
                        <th>Teléfono</th>
                        <th>Correo</th>
                        <th>Sexo</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($registros as $r): ?>
                    <tr>
                        <td><?= escapar($r['id']) ?></td>
                        <td><?= escapar($r['usuario']) ?></td>
                        <td><?= escapar($r['alias']) ?></td>
                        <td><?= escapar($r['telefono']) ?></td>
                        <td><?= escapar($r['correo']) ?></td>
                        <td><?= escapar($r['sexo']) ?></td>
                        <td>
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-outline-success btn-sm" onclick="editarRegistro('usuarios',<?= (int)$r['id'] ?>)">Editar</button>
                                <button type="button" class="btn btn-outline-danger btn-sm" onclick="eliminarRegistro('usuarios',<?= (int)$r['id'] ?>,this)">Eliminar</button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$registros): ?>
                    <tr><td colspan="7" class="text-center text-secondary py-4">Todavía no hay Usuarios.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
