<?php
require_once "comun.php";

if (!empty($_SESSION["id"])) {
    header("Location: panel.php");
    exit;
}
?>

<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Acceso | Inventario Verde</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">
</head>

<body class="bg-success-subtle">

    <main class="container min-vh-100 d-flex flex-column justify-content-center py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-5">

                <div class="text-center mb-4">
                    <span class="badge rounded-pill text-bg-success px-3 py-2 mb-3">
                        INVENTARIO VERDE
                    </span>

                    <h1 class="h2 fw-bold text-success-emphasis">
                        Bienvenido
                    </h1>

                    <p class="text-secondary">
                        Tu inventario, organizado y a la mano.
                    </p>
                </div>

                <div class="card border-0 rounded-4 shadow">
                    <div class="card-body p-4 p-md-5">

                        <h2 class="h4 mb-4">Accede a tu cuenta</h2>

                        <?php if (isset($_GET["creado"])): ?>
                            <div class="alert alert-success">
                                Administrador creado. Ya puedes iniciar sesión.
                            </div>
                        <?php endif; ?>

                        <form id="formularioLogin">

                            <div class="form-floating mb-3">
                                <input
                                    type="text"
                                    id="usuario"
                                    name="usuario"
                                    class="form-control"
                                    placeholder="Usuario"
                                    autocomplete="username"
                                    required>

                                <label for="usuario">Usuario</label>
                            </div>

                            <div class="form-floating mb-3">
                                <input
                                    type="password"
                                    id="clave"
                                    name="clave"
                                    class="form-control"
                                    placeholder="Contraseña"
                                    autocomplete="current-password"
                                    required>

                                <label for="clave">Contraseña</label>
                            </div>

                            <div class="bg-body-tertiary rounded-3 p-3 mb-4">
                                <p class="small fw-semibold mb-2">
                                    Requisitos de la contraseña
                                </p>

                                <div class="small">
                                    <div id="requisitoMinimo" class="text-danger">
                                        ✗ Mínimo 8 caracteres
                                    </div>

                                    <div id="requisitoMayuscula" class="text-danger">
                                        ✗ Una letra mayúscula
                                    </div>

                                    <div id="requisitoMinuscula" class="text-danger">
                                        ✗ Una letra minúscula
                                    </div>

                                    <div id="requisitoNumero" class="text-danger">
                                        ✗ Un número
                                    </div>

                                    <div id="requisitoEspecial" class="text-danger">
                                        ✗ Un carácter especial
                                    </div>
                                </div>
                            </div>

                            <div
                                id="mensaje"
                                class="alert alert-danger d-none"
                                role="alert"
                                aria-live="polite">
                            </div>

                            <button
                                type="submit"
                                class="btn btn-success btn-lg w-100 rounded-pill">
                                Iniciar sesión
                            </button>

                        </form>
                    </div>
                </div>

                <p class="small text-secondary text-center mt-4">
                    Sistema de productos · Empleados · Usuarios
                </p>

            </div>
        </div>
    </main>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="js/auth_crud.js"></script>

</body>
</html>