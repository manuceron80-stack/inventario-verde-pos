<?php
// ============================================================================
// ARCHIVO: vistas.php
// DESCRIPCIÓN: Enrutador central de vistas del panel (AJAX).
//   Valida sesión y permisos por rol, y carga el archivo correspondiente en vistas/:
//     - Empleados    -> vistas/vista_empleados.php
//     - Usuarios     -> vistas/vista_usuarios.php
//     - Productos    -> vistas/vista_productos.php
//     - Ventas       -> vistas/vista_ventas.php
//     - Devoluciones -> vistas/vista_devoluciones.php (incluye vista_garantias.php)
//     - Reportes     -> vistas/vista_reportes.php
// ============================================================================

require_once __DIR__ . '/comun.php';
require_once __DIR__ . '/conexion.php';

if (empty($_SESSION['id'])) {
    http_response_code(401);
    exit('Inicia sesión.');
}

$opcion = (string)($_POST['opc'] ?? '');
$rol    = (string)$_SESSION['rol'];

$rutasVistas = [
    'Empleados'    => __DIR__ . '/vistas/vista_empleados.php',
    'Usuarios'     => __DIR__ . '/vistas/vista_usuarios.php',
    'Productos'    => __DIR__ . '/vistas/vista_productos.php',
    'Ventas'       => __DIR__ . '/vistas/vista_ventas.php',
    'Devoluciones' => __DIR__ . '/vistas/vista_devoluciones.php',
    'Reportes'     => __DIR__ . '/vistas/vista_reportes.php',
];

if (!isset($rutasVistas[$opcion])) {
    http_response_code(400);
    exit('Opción no válida.');
}

if (in_array($opcion, ['Empleados', 'Usuarios'], true) && $rol !== 'Administrador') {
    http_response_code(403);
    exit('Acceso denegado.');
}

require $rutasVistas[$opcion];
