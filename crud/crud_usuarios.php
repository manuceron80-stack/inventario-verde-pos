<?php
// ============================================================================
// ARCHIVO: crud/crud_usuarios.php
// MÓDULO: CRUD de Usuarios (Clientes)
// OPERACIONES: insertar | obtener | actualizar | eliminar
// ============================================================================

if ($rol !== 'Administrador') {
    jsonResponder(false, 'No tienes permiso para administrar usuarios.');
}

if (!in_array($accion, ['insertar', 'obtener', 'actualizar', 'eliminar'], true)) {
    jsonResponder(false, 'Acción no válida para usuarios.');
}

try {
    $id = null;

    // Validar que el registro exista para obtener, actualizar o eliminar
    if ($accion !== 'insertar') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id < 1) jsonResponder(false, 'ID de usuario no válido.');
        $q = $conexion->prepare('SELECT id FROM usuarios WHERE id = ?');
        $q->execute([$id]);
        if (!$q->fetch()) jsonResponder(false, 'No se encontró el usuario.');
    }

    // 1. OBTENER UN USUARIO PARA EDITAR
    if ($accion === 'obtener') {
        $q = $conexion->prepare('SELECT id, usuario, alias, telefono, correo, sexo FROM usuarios WHERE id = ?');
        $q->execute([$id]);
        jsonResponder(true, 'Usuario encontrado.', ['datos' => $q->fetch()]);
    }

    // 2. ELIMINAR UN USUARIO
    if ($accion === 'eliminar') {
        $q = $conexion->prepare('DELETE FROM usuarios WHERE id = ?');
        $q->execute([$id]);
        jsonResponder(true, 'Usuario eliminado.');
    }

    // 3. VALIDAR CAMPOS PARA INSERTAR O ACTUALIZAR
    $usuario  = trim((string)($_POST['usuario'] ?? ''));
    $alias    = trim((string)($_POST['alias'] ?? ''));
    $clave    = (string)($_POST['clave'] ?? '');
    $telefono = trim((string)($_POST['telefono'] ?? ''));
    $correo   = trim((string)($_POST['correo'] ?? ''));
    $sexo     = trim((string)($_POST['sexo'] ?? ''));

    if ($usuario === '' || $alias === '' || $telefono === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL) || !in_array($sexo, ['Femenino', 'Masculino', 'Otro'], true)) {
        jsonResponder(false, 'Completa correctamente todos los campos.');
    }
    if (($accion === 'insertar' || $clave !== '') && !claveValida($clave)) {
        jsonResponder(false, 'La clave necesita 8 caracteres, mayúscula, minúscula, número y símbolo.');
    }

    // Verificar que el nombre de usuario no exista en empleados ni en usuarios
    $q = $conexion->prepare("SELECT 'empleados' origen, id FROM empleados WHERE usuario = ? UNION ALL SELECT 'usuarios' origen, id FROM usuarios WHERE usuario = ?");
    $q->execute([$usuario, $usuario]);
    foreach ($q->fetchAll() as $fila) {
        if (!($accion === 'actualizar' && $fila['origen'] === 'usuarios' && (int)$fila['id'] === $id)) {
            jsonResponder(false, 'Ese usuario ya existe.');
        }
    }

    // 4. INSERTAR NUEVO USUARIO
    if ($accion === 'insertar') {
        $q = $conexion->prepare('INSERT INTO usuarios (usuario, alias, clave, telefono, correo, sexo) VALUES (?, ?, ?, ?, ?, ?)');
        $q->execute([$usuario, $alias, password_hash($clave, PASSWORD_DEFAULT), $telefono, $correo, $sexo]);
        jsonResponder(true, 'Usuario guardado.');
    }

    // 5. ACTUALIZAR USUARIO EXISTENTE
    $campos  = ['usuario = ?', 'alias = ?', 'telefono = ?', 'correo = ?', 'sexo = ?'];
    $valores = [$usuario, $alias, $telefono, $correo, $sexo];
    if ($clave !== '') {
        $campos[]  = 'clave = ?';
        $valores[] = password_hash($clave, PASSWORD_DEFAULT);
    }
    $valores[] = $id;
    $q = $conexion->prepare('UPDATE usuarios SET ' . implode(', ', $campos) . ' WHERE id = ?');
    $q->execute($valores);
    jsonResponder(true, 'Usuario actualizado.');
} catch (PDOException $e) {
    jsonResponder(false, 'No se pudo completar la operación de usuarios en la base de datos.');
}
