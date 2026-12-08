# Inventario Verde

Proyecto completo PHP + MySQL + JavaScript + Bootstrap.
Diseño: login centrado, menú superior verde, formularios separados y catálogo horizontal para usuarios.

## Instalar en XAMPP

1. Copia la carpeta inventario_verde en C:\xampp\htdocs\LENGUAJES\p1\.
2. La aplicación usa la base automatas. Si ya tienes las tablas empleados, usuarios y productos de la versión anterior, puedes reutilizarlas: no necesitas importar otra vez el SQL ni crear otro administrador.
3. Para una instalación nueva, importa base_de_datos.sql desde phpMyAdmin.
4. Revisa conexion.php: host 127.0.0.1, puerto 3307, usuario root y contraseña vacía. Cambia esos datos si tu MySQL usa otro puerto o credenciales.
5. Si es una base nueva, abre http://localhost/LENGUAJES/p1/inventario_verde/crear_admin.php y crea el primer administrador. La página se bloquea cuando ya existe uno.
6. Abre http://localhost/LENGUAJES/p1/inventario_verde/index.php e inicia sesión.

## Permisos

- Administrador: agrega, edita y elimina empleados, usuarios y productos; realiza ventas en el Punto de Venta.
- Empleado (Vendedor): agrega y edita productos; realiza ventas en el Punto de Venta.
- Usuario (Cliente): consulta productos y realiza compras en el Punto de Venta.

## Punto de Venta (POS)

- Disponible para cliente (`Usuario`) y vendedor (`Empleado` / `Administrador`) con el mismo diseño.
- Registra el **código de transacción**, el **nombre del vendedor** y el **nombre del cliente**.
- Columna lateral de compra para ajustar cantidades, **cancelar un producto individual** o **cancelar toda la compra**.
- Validación de métodos de pago (**Efectivo**, **Tarjeta**, **Transferencia**):
  - **Efectivo**: impide la venta si el monto es menor al total y calcula el cambio exacto si es mayor.
  - **Tarjeta**: formato `0000-0000-0000-0000` con detección automática de banco por los primeros 4 dígitos y cargo porcentual extra:
    - `1000` (Banorte), `1100` (BBVA), `1110` (Banamex): **+8%** (`+0.08% Extra`)
    - `1111` (Banco Azteca), `1112` (Santander), `1122` (American Express): **+10%** (`+0.10% Extra`)
    - `1123` (Otro): **+15%** (`+0.15% Extra`)
- Descuenta automáticamente el stock en `productos`, guarda la venta en `ventas` y `detalle_ventas` (las tablas se crean automáticamente si no existen) y genera un **ticket imprimible de 8 cm (80 mm)**.

Las claves nuevas requieren 8 caracteres, mayúscula, minúscula, número y carácter especial.
Al editar una cuenta, deja la clave vacía para conservar la actual.
Eliminar quita la fila sin recargar la página. Al guardar, se actualiza la sección por AJAX.
No hay una contraseña de administrador predeterminada.

## Requisitos

PHP 8.1 o superior, PDO MySQL y conexión a Internet para Bootstrap y jQuery desde CDN.
Los archivos usan clases Bootstrap; no se requiere un archivo de estilos propio.
