<?php
// ============================================================================
// ARCHIVO: panel.php
// DESCRIPCIÓN: Pantalla principal del sistema después de iniciar sesión.
//   - Contiene la barra de navegación superior con las secciones:
//     Empleados, Usuarios, Productos, Punto de venta, Devoluciones y Reportes.
//   - Incluye los estilos CSS para el Ticket de 8 cm (en pantalla e impresión).
//   - Incluye el contenedor principal (#contenedor1) donde se cargan las vistas por AJAX.
//   - Incluye la ventana modal (#modalTicket) para visualizar e imprimir tickets.
// ============================================================================

require_once 'comun.php';
if (empty($_SESSION['id'])) { header('Location: index.php'); exit; }
$rol = $_SESSION['rol'];
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Panel | Inventario Verde</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Estilos del Ticket de 8 cm (80mm) para vista previa e impresión térmica -->
    <style>
        .ticket-8cm {
            width: 8cm;
            max-width: 100%;
            margin: 0 auto;
            padding: 0.45cm 0.35cm;
            background: #fff;
            color: #000;
            font-family: "Courier New", Courier, monospace;
            font-size: 12px;
            line-height: 1.35;
            border: 1px dashed #999;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.08);
        }
        .ticket-8cm .ticket-divisor {
            border-top: 1px dashed #000;
            margin: 6px 0;
        }
        .ticket-8cm table {
            width: 100%;
            font-size: 11.5px;
            border-collapse: collapse;
        }
        .ticket-8cm th,
        .ticket-8cm td {
            padding: 2px 0;
            vertical-align: top;
        }
        /* Configuración de impresión exclusiva para el ticket en tamaño 80mm (8 cm) */
        @media print {
            @page {
                size: 80mm auto;
                margin: 0;
            }
            body * {
                visibility: hidden !important;
            }
            #areaImpresionTicket,
            #areaImpresionTicket * {
                visibility: visible !important;
            }
            #areaImpresionTicket {
                position: absolute;
                left: 0;
                top: 0;
                width: 8cm !important;
                max-width: 8cm !important;
                margin: 0 !important;
                padding: 0.3cm !important;
                border: none !important;
                box-shadow: none !important;
            }
            .modal,
            .modal-dialog,
            .modal-content,
            .modal-body {
                position: static !important;
                margin: 0 !important;
                padding: 0 !important;
                border: none !important;
                box-shadow: none !important;
                background: transparent !important;
                overflow: visible !important;
            }
        }
    </style>
</head>
<body class="bg-body-tertiary">
    <!-- ==================================================================== -->
    <!-- BARRA DE MENÚ SUPERIOR (Navegación por secciones mediante AJAX)      -->
    <!-- ==================================================================== -->
    <nav class="navbar navbar-expand-lg bg-success shadow-sm" data-bs-theme="dark">
        <div class="container py-2">
            <a class="navbar-brand fw-bold" href="panel.php">Inventario Verde</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal" aria-controls="menuPrincipal" aria-expanded="false" aria-label="Abrir menú">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="menuPrincipal">
                <div class="navbar-nav ms-lg-4 gap-lg-2">
                    <?php if ($rol === 'Administrador'): ?>
                        <!-- Secciones exclusivas del Administrador -->
                        <button type="button" class="nav-link px-3" onclick="mostrarVistas(1,'Empleados',this)">Empleados</button>
                        <button type="button" class="nav-link px-3" onclick="mostrarVistas(1,'Usuarios',this)">Usuarios</button>
                    <?php endif; ?>
                    <!-- Secciones disponibles para Clientes y Vendedores -->
                    <button type="button" class="nav-link px-3" onclick="mostrarVistas(1,'Productos',this)">Productos</button>
                    <button type="button" class="nav-link px-3" onclick="mostrarVistas(1,'Ventas',this)">Punto de venta</button>
                    <button type="button" class="nav-link px-3" onclick="mostrarVistas(1,'Devoluciones',this)">Devoluciones y Garantías</button>
                    <button type="button" class="nav-link px-3" onclick="mostrarVistas(1,'Reportes',this)">Reportes de ventas</button>
                </div>
                <a class="btn btn-outline-light btn-sm ms-lg-auto my-2 my-lg-0 rounded-pill px-3" href="salir.php">Cerrar sesión</a>
            </div>
        </div>
    </nav>

    <!-- Barra informativa con el nombre del usuario conectado y su rol -->
    <div class="bg-white border-bottom">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
            <span class="text-secondary">Hola, <strong class="text-dark"><?= escapar($_SESSION['usuario']) ?></strong></span>
            <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-2"><?= escapar($rol) ?></span>
        </div>
    </div>

    <!-- ==================================================================== -->
    <!-- CONTENEDOR PRINCIPAL (Aquí se inyecta el HTML de vistas.php)         -->
    <!-- ==================================================================== -->
    <main class="container py-4 py-md-5" id="contenedor1">
        <div class="rounded-4 bg-success-subtle p-4 p-md-5">
            <span class="badge text-bg-success mb-3">Tu espacio de trabajo</span>
            <h1 class="h2 fw-bold text-success-emphasis">Todo listo para comenzar</h1>
            <p class="text-secondary mb-0">Elige una sección en el menú superior para consultar o administrar la información.</p>
        </div>
    </main>

    <!-- ==================================================================== -->
    <!-- MODAL DEL TICKET DE VENTA / COMPROBANTE DE DEVOLUCIÓN (Formato 8 cm) -->
    <!-- ==================================================================== -->
    <div class="modal fade" id="modalTicket" tabindex="-1" aria-labelledby="modalTicketLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow">
                <div class="modal-header bg-success text-white border-0 rounded-top-4">
                    <h5 class="modal-title fw-bold" id="modalTicketLabel">Ticket de Venta</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body bg-body-tertiary py-4">
                    <div id="areaImpresionTicket" class="ticket-8cm"></div>
                </div>
                <div class="modal-footer border-0 justify-content-between">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-success rounded-pill px-4" onclick="window.print()">Imprimir ticket</button>
                </div>
            </div>
        </div>
    </div>

    <script>window.CSRF_TOKEN = <?= json_encode($_SESSION['csrf'] ?? '') ?>;</script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Scripts separados por módulo CRUD -->
    <script src="js/auth_crud.js"></script>
    <script src="js/punto_venta.js"></script>
    <script src="js/devoluciones.js"></script>
    <script src="js/garantias.js"></script>
    <script src="js/reportes_productos.js"></script>
</body>
</html>
