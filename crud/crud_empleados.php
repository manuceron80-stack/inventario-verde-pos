<?php
// ============================================================================
// ARCHIVO: crud/crud_empleados.php
// MÓDULO: CRUD de Empleados (Administradores y Vendedores)
// OPERACIONES: insertar | obtener | actualizar | eliminar
// ============================================================================

if ($rol !== 'Administrador') {
    jsonResponder(false, 'No tienes permiso para administrar empleados.');
}

if (!in_array($accion, ['insertar', 'obtener', 'actualizar', 'eliminar'], true)) {
    jsonResponder(false, 'Acción no válida para empleados.');
}

try {
    $id = null;

    // Validar que el registro exista para obtener, actualizar o eliminar
    if ($accion !== 'insertar') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id < 1) jsonResponder(false, 'ID de empleado no válido.');
        $q = $conexion->prepare('SELECT id FROM empleados WHERE id = ?');
        $q->execute([$id]);
        if (!$q->fetch()) jsonResponder(false, 'No se encontró el empleado.');
    }

    // 1. OBTENER UN EMPLEADO PARA EDITAR
    if ($accion === 'obtener') {
        $q = $conexion->prepare('SELECT id, usuario, alias, telefono, correo, sexo, rol FROM empleados WHERE id = ?');
        $q->execute([$id]);
        jsonResponder(true, 'Empleado encontrado.', ['datos' => $q->fetch()]);
    }

    // 2. ELIMINAR UN EMPLEADO
    if ($accion === 'eliminar') {
        if ($id === (int)$_SESSION['id']) {
            jsonResponder(false, 'No puedes eliminar tu propia cuenta.');
        }
        $q = $conexion->prepare('DELETE FROM empleados WHERE id = ?');
        $q->execute([$id]);
        jsonResponder(true, 'Empleado eliminado.');
    }

    // 3. VALIDAR CAMPOS PARA INSERTAR O ACTUALIZAR
    $usuario  = trim((string)($_POST['usuario'] ?? ''));
    $alias    = trim((string)($_POST['alias'] ?? ''));
    $clave    = (string)($_POST['clave'] ?? '');
    $telefono = trim((string)($_POST['telefono'] ?? ''));
    $correo   = trim((string)($_POST['correo'] ?? ''));
    $sexo     = trim((string)($_POST['sexo'] ?? ''));
    $tipo     = trim((string)($_POST['rol'] ?? ''));

    if ($usuario === '' || $alias === '' || $telefono === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL) || !in_array($sexo, ['Femenino', 'Masculino', 'Otro'], true)) {
        jsonResponder(false, 'Completa correctamente todos los campos.');
    }
    if (($accion === 'insertar' || $clave !== '') && !claveValida($clave)) {
        jsonResponder(false, 'La clave necesita 8 caracteres, mayúscula, minúscula, número y símbolo.');
    }
    if (!in_array($tipo, ['Administrador', 'Empleado'], true)) {
        jsonResponder(false, 'Elige un tipo de cuenta.');
    }
    if ($accion === 'actualizar' && $id === (int)$_SESSION['id'] && $tipo !== 'Administrador') {
        jsonResponder(false, 'No puedes quitarte tu propio rol de administrador.');
    }

    // Verificar que el nombre de usuario no exista ni en empleados ni en usuarios
    $q = $conexion->prepare("SELECT 'empleados' origen, id FROM empleados WHERE usuario = ? UNION ALL SELECT 'usuarios' origen, id FROM usuarios WHERE usuario = ?");
    $q->execute([$usuario, $usuario]);
    foreach ($q->fetchAll() as $fila) {
        if (!($accion === 'actualizar' && $fila['origen'] === 'empleados' && (int)$fila['id'] === $id)) {
            jsonResponder(false, 'Ese usuario ya existe.');
        }
    }

    // 4. INSERTAR NUEVO EMPLEADO
    if ($accion === 'insertar') {
        $q = $conexion->prepare('INSERT INTO empleados (usuario, alias, clave, telefono, correo, sexo, rol) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $q->execute([$usuario, $alias, password_hash($clave, PASSWORD_DEFAULT), $telefono, $correo, $sexo, $tipo]);
        jsonResponder(true, 'Empleado guardado.');
    }

    // 5. ACTUALIZAR EMPLEADO EXISTENTE
    $campos  = ['usuario = ?', 'alias = ?', 'telefono = ?', 'correo = ?', 'sexo = ?', 'rol = ?'];
    $valores = [$usuario, $alias, $telefono, $correo, $sexo, $tipo];
    if ($clave !== '') {
        $campos[]  = 'clave = ?';
        $valores[] = password_hash($clave, PASSWORD_DEFAULT);
    }
    $valores[] = $id;
    $q = $conexion->prepare('UPDATE empleados SET ' . implode(', ', $campos) . ' WHERE id = ?');
    $q->execute($valores);
    jsonResponder(true, 'Empleado actualizado.');
} catch (PDOException $e) {
    jsonResponder(false, 'No se pudo completar la operación de empleados en la base de datos.');
}
