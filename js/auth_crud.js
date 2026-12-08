// ============================================================================
// ARCHIVO: js/auth_crud.js
// MÓDULO: Login, requisitos de contraseña, navegación del panel y CRUD general
// ============================================================================

// =====================================================
// 1. VALIDACIÓN DE CONTRASEÑA E INICIO DE SESIÓN
// =====================================================

function marcarRequisito(id, cumple, texto) {
    const etiqueta = document.getElementById(id);

    if (!etiqueta) {
        return;
    }

    etiqueta.textContent = (cumple ? "✓ " : "✗ ") + texto;
    etiqueta.classList.toggle("text-success", cumple);
    etiqueta.classList.toggle("text-danger", !cumple);
}

function cumpleRequisitosClave(clave) {
    return (
        clave.length >= 8 &&
        /[A-Z]/.test(clave) &&
        /[a-z]/.test(clave) &&
        /[0-9]/.test(clave) &&
        /[^A-Za-z0-9]/.test(clave)
);
}

function revisarRequisitosClave() {
    const campo = document.getElementById("clave");

    if (!campo) {
        return false;
    }

    const clave = campo.value;

    marcarRequisito(
        "requisitoMinimo",
        clave.length >= 8,
        "Mínimo 8 caracteres"
    );

    marcarRequisito(
        "requisitoMayuscula",
        /[A-Z]/.test(clave),
        "Una letra mayúscula"
    );

    marcarRequisito(
        "requisitoMinuscula",
        /[a-z]/.test(clave),
        "Una letra minúscula"
    );

    marcarRequisito(
        "requisitoNumero",
        /[0-9]/.test(clave),
        "Un número"
    );

    marcarRequisito(
        "requisitoEspecial",
        /[^A-Za-z0-9]/.test(clave),
        "Un carácter especial"
    );

    return cumpleRequisitosClave(clave);
}

$(document).ready(function () {
    $("#clave").on("input change", revisarRequisitosClave);
    revisarRequisitosClave();
});

// Inicio de sesión.
$(document).on("submit", "#formularioLogin", function (evento) {
    evento.preventDefault();

    const formulario = this;
    const usuario = formulario.elements["usuario"].value.trim();
    const mensaje = $("#mensaje");

    mensaje.addClass("d-none").text("");

    if (usuario === "" || !revisarRequisitosClave()) {
        mensaje
            .text("Escribe tu usuario y una contraseña que cumpla todos los requisitos.")
            .removeClass("d-none");
        return;
    }

    $.ajax({
        type: "POST",
        url: "validarLogin.php",
        data: $(formulario).serialize(),
        dataType: "json",

        success: function (respuesta) {
            if (respuesta.correcto) {
                window.location.href = "panel.php";
            } else {
                mensaje
                    .text(respuesta.mensaje)
                    .removeClass("d-none");
            }
        },

        error: function () {
            mensaje
                .text("No se pudo iniciar sesión.")
                .removeClass("d-none");
        }
    });
});

function nombreSeccion(tabla) {
    return tabla.charAt(0).toUpperCase() + tabla.slice(1);
}

// Carga las secciones dentro del panel.
function mostrarVistas(div, opc, boton = null, alCargar = null) {
    const contenedor = document.getElementById("contenedor1");

    if (div !== 1 || !contenedor) {
        return;
    }

    if (boton) {
        document
            .querySelectorAll("#menuPrincipal .nav-link")
            .forEach(function (enlace) {
                enlace.classList.remove("active");
            });

        boton.classList.add("active");
    }

    $.ajax({
        type: "POST",
        url: "vistas.php",
        data: {
            opc: opc
        },

        success: function (respuesta) {
            contenedor.innerHTML = respuesta;
            if (opc === "Ventas") {
                posInicializarVista();
            }
            if (typeof alCargar === "function") {
                alCargar();
            }
        },

        error: function (xhr) {
            contenedor.textContent =
                xhr.responseText || "No se pudo cargar esta sección.";
        }
    });
}

function mostrarMensaje(mensaje, correcto) {
    const aviso = document.getElementById("avisoRegistro");

    if (!aviso) {
        alert(mensaje);
        return;
    }

    aviso.textContent = mensaje;
    aviso.className =
        "alert " + (correcto ? "alert-success" : "alert-danger");
}

// Guarda o actualiza empleados, usuarios y productos.
$(document).on("submit", "#formularioRegistro", function (evento) {
    evento.preventDefault();

    const formulario = this;
    const tabla = formulario.elements["tabla"].value;
    const accion = formulario.elements["accion"].value;

    if (tabla !== "productos") {
        const clave = formulario.elements["clave"].value;

        // Al editar, una clave vacía conserva la anterior.
        if (
            (accion === "insertar" || clave !== "") &&
            !cumpleRequisitosClave(clave)
        ) {
            mostrarMensaje(
                "La clave necesita 8 caracteres, mayúscula, minúscula, número y símbolo.",
                false
            );
            return;
        }
    }

    $.ajax({
        type: "POST",
        url: "crud.php",
        data: $(formulario).serialize(),
        dataType: "json",

        success: function (respuesta) {
            if (respuesta.correcto) {
                mostrarVistas(1, nombreSeccion(tabla));
            } else {
                mostrarMensaje(respuesta.mensaje, false);
            }
        },

        error: function () {
            mostrarMensaje("No se pudo guardar el registro.", false);
        }
    });
});

// Obtiene un registro y coloca sus datos en el formulario.
function editarRegistro(tabla, id) {
    $.ajax({
        type: "POST",
        url: "crud.php",
        dataType: "json",
        data: {
            accion: "obtener",
            tabla: tabla,
            id: id,
            csrf: window.CSRF_TOKEN
        },

        success: function (respuesta) {
            if (!respuesta.correcto) {
                alert(respuesta.mensaje);
                return;
            }

            const formulario = document.getElementById("formularioRegistro");

            if (!formulario) {
                return;
            }

            const datos = respuesta.datos;

            formulario.elements["accion"].value = "actualizar";
            formulario.elements["id"].value = datos.id;

            if (tabla === "productos") {
                const campos = [
                    "cod_barras",
                    "nombre",
                    "cantidad",
                    "proveedores",
                    "especificaciones",
                    "fecha_caducidad",
                    "costo_compra",
                    "costo_venta",
                    "dias_garantia"
                ];

                campos.forEach(function (campo) {
                    if (formulario.elements[campo]) {
                        formulario.elements[campo].value = datos[campo];
                    }
                });
            } else {
                const campos = [
                    "usuario",
                    "alias",
                    "telefono",
                    "correo",
                    "sexo"
                ];

                campos.forEach(function (campo) {
                    formulario.elements[campo].value = datos[campo];
                });

                formulario.elements["clave"].value = "";
                formulario.elements["clave"].required = false;

                if (tabla === "empleados") {
                    formulario.elements["rol"].value = datos.rol;
                }
            }

            document.getElementById("tituloFormulario").textContent =
                "Editar registro";

            document.getElementById("botonGuardar").textContent =
                "Guardar cambios";

            document.getElementById("cancelarEdicion")
                .classList.remove("d-none");

            document.getElementById("avisoRegistro").className = "d-none";

            formulario.scrollIntoView({
                behavior: "smooth",
                block: "start"
            });
        },

        error: function () {
            alert("No se pudieron cargar los datos.");
        }
    });
}

// Regresa el formulario al modo de agregar.
function cancelarEdicion() {
    const formulario = document.getElementById("formularioRegistro");

    if (!formulario) {
        return;
    }

    formulario.reset();
    formulario.elements["accion"].value = "insertar";
    formulario.elements["id"].value = "";

    if (formulario.elements["clave"]) {
        formulario.elements["clave"].required = true;
    }

    document.getElementById("tituloFormulario").textContent =
        "Agregar registro";

    document.getElementById("botonGuardar").textContent = "Guardar";

    document.getElementById("cancelarEdicion").classList.add("d-none");
    document.getElementById("avisoRegistro").className = "d-none";
}

// Elimina solo la fila correspondiente.
function eliminarRegistro(tabla, id, boton) {
    if (!confirm("¿Seguro que deseas eliminar este registro?")) {
        return;
    }

    $.ajax({
        type: "POST",
        url: "crud.php",
        dataType: "json",
        data: {
            accion: "eliminar",
            tabla: tabla,
            id: id,
            csrf: window.CSRF_TOKEN
        },

        success: function (respuesta) {
            if (respuesta.correcto) {
                boton.closest("tr").remove();
            } else {
                alert(respuesta.mensaje);
            }
        },

        error: function () {
            alert("No se pudo eliminar el registro.");
        }
    });
}
