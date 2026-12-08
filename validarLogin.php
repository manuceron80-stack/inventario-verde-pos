<?php
// ============================================================================
// ARCHIVO: validarLogin.php
// DESCRIPCIÓN: Valida el inicio de sesión buscando primero en la tabla
//   "empleados" (Administrador / Empleado) y luego en "usuarios" (Cliente).
// ============================================================================

require_once 'comun.php';
require_once 'conexion.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponder(false, 'Solicitud no válida.');

$usuario = trim((string)($_POST['usuario'] ?? ''));
$clave = (string)($_POST['clave'] ?? '');
if ($usuario === '' || $clave === '') jsonResponder(false, 'Escribe usuario y contraseña.');

// 1. Buscar la cuenta en la tabla de empleados (Administradores y Vendedores)
$consulta = $conexion->prepare('SELECT id, usuario, clave, rol FROM empleados WHERE usuario = ? LIMIT 1');
$consulta->execute([$usuario]);
$cuenta = $consulta->fetch();

// 2. Si no está en empleados, buscar en la tabla de usuarios (Clientes)
if (!$cuenta) {
    $consulta = $conexion->prepare('SELECT id, usuario, clave FROM usuarios WHERE usuario = ? LIMIT 1');
    $consulta->execute([$usuario]);
    $cuenta = $consulta->fetch();
    if ($cuenta) $cuenta['rol'] = 'Usuario';
}

// 3. Verificar la contraseña encriptada con password_verify
if (!$cuenta || !password_verify($clave, $cuenta['clave'])) jsonResponder(false, 'Usuario o contraseña incorrectos.');

// 4. Guardar los datos del usuario en la sesión y generar token CSRF
session_regenerate_id(true);
$_SESSION['id'] = (int)$cuenta['id'];
$_SESSION['usuario'] = $cuenta['usuario'];
$_SESSION['rol'] = $cuenta['rol'];
$_SESSION['csrf'] = bin2hex(random_bytes(32));
jsonResponder(true, 'Bienvenido.');
