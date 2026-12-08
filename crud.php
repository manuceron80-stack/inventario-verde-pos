<?php
// ============================================================================
// ARCHIVO: crud.php
// DESCRIPCIÓN: Enrutador central de operaciones CRUD (AJAX).
//   Valida sesión y token CSRF, y delega cada módulo a su archivo en crud/:
//     - empleados    -> crud/crud_empleados.php
//     - usuarios     -> crud/crud_usuarios.php
//     - productos    -> crud/crud_productos.php
//     - ventas       -> crud/crud_ventas.php
//     - devoluciones -> crud/crud_devoluciones.php
//     - garantias    -> crud/crud_garantias.php
// ============================================================================

require_once __DIR__ . '/comun.php';
require_once __DIR__ . '/conexion.php';
sesionRequerida();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals((string)($_SESSION['csrf'] ?? ''), (string)($_POST['csrf'] ?? ''))) {
    jsonResponder(false, 'Solicitud no válida. Recarga la página.');
}

$accion = (string)($_POST['accion'] ?? '');
$tabla  = strtolower(trim((string)($_POST['tabla'] ?? '')));
$rol    = (string)$_SESSION['rol'];

$rutasCrud = [
    'empleados'    => __DIR__ . '/crud/crud_empleados.php',
    'usuarios'     => __DIR__ . '/crud/crud_usuarios.php',
    'productos'    => __DIR__ . '/crud/crud_productos.php',
    'ventas'       => __DIR__ . '/crud/crud_ventas.php',
    'devoluciones' => __DIR__ . '/crud/crud_devoluciones.php',
    'garantias'    => __DIR__ . '/crud/crud_garantias.php',
];

if (!isset($rutasCrud[$tabla])) {
    jsonResponder(false, 'Sección o tabla no válida.');
}

require $rutasCrud[$tabla];
