<?php
require_once 'comun.php';
require_once 'conexion.php';
$total = (int)$conexion->query("SELECT COUNT(*) FROM empleados WHERE rol = 'Administrador'")->fetchColumn();
if ($total > 0) { header('Location: index.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim((string)($_POST['usuario'] ?? ''));
    $alias = trim((string)($_POST['alias'] ?? ''));
    $clave = (string)($_POST['clave'] ?? '');
    $telefono = trim((string)($_POST['telefono'] ?? ''));
    $correo = trim((string)($_POST['correo'] ?? ''));
    $sexo = trim((string)($_POST['sexo'] ?? ''));


    if ($usuario === '' || $alias === '' || $telefono === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)
        || !in_array($sexo, ['Femenino','Masculino','Otro'], true) || !claveValida($clave)) {
        $error = 'Completa los datos y usa una clave de 8 caracteres con mayúscula, minúscula, número y símbolo.';
    } else {

        $consulta = $conexion->prepare('SELECT usuario FROM usuarios WHERE usuario = ? UNION SELECT usuario FROM empleados WHERE usuario = ?');
        $consulta->execute([$usuario, $usuario]);
        if ($consulta->fetch()) $error = 'Ese usuario ya existe.';
        else {
            
            $consulta = $conexion->prepare('INSERT INTO empleados (usuario, alias, clave, telefono, correo, sexo, rol) VALUES (?,?,?,?,?,?,?)');
            $consulta->execute([$usuario,$alias,password_hash($clave,PASSWORD_DEFAULT),$telefono,$correo,$sexo,'Administrador']);
            header('Location: index.php?creado=1'); exit;
        }
    }
}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Primer administrador</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="bg-light"><main class="container py-5" style="max-width:680px"><div class="card border-0 rounded-4 shadow-sm"><div class="card-body p-4 p-md-5">
<span class="badge text-bg-success mb-3">Configuración inicial</span><h1 class="h3">Crear administrador</h1>
<p class="text-secondary">Solo se usa una vez. Después, el administrador puede agregar empleados y usuarios.</p>
<?php if ($error): ?><div class="alert alert-danger"><?= escapar($error) ?></div><?php endif; ?>
<form method="post" class="row g-3" autocomplete="off">
<div class="col-md-6"><label class="form-label">Usuario</label><input class="form-control" name="usuario" required></div>
<div class="col-md-6"><label class="form-label">Alias</label><input class="form-control" name="alias" required></div>
<div class="col-md-6"><label class="form-label">Clave</label><input type="password" class="form-control" name="clave" autocomplete="new-password" required></div>
<div class="col-md-6"><label class="form-label">Teléfono</label><input class="form-control" name="telefono" required></div>
<div class="col-md-6"><label class="form-label">Correo</label><input type="email" class="form-control" name="correo" required></div>
<div class="col-md-6"><label class="form-label">Sexo</label><select class="form-select" name="sexo" required><option value="">Selecciona</option><option>Femenino</option><option>Masculino</option><option>Otro</option></select></div>
<div class="col-12"><button class="btn btn-success px-4">Crear administrador</button></div></form></div></div></main></body></html>
