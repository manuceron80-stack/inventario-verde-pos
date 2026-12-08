// ============================================================================
// ARCHIVO: funciones.js
// ÍNDICE DE SECCIONES:
//   1. Validación de contraseña e Inicio de Sesión (Login)
//   2. Navegación AJAX del Panel y CRUD de Empleados, Usuarios y Productos
//   3. Punto de Venta (POS): Carrito, Cancelaciones, Métodos de Pago, Bancos y Ticket 8 cm
//   4. Devoluciones y Reembolsos: Búsqueda de venta, Reintegro de stock y Comprobante
//   5. Reportes de Ventas: Filtros en tiempo real y Exportación a CSV (Excel)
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

// =====================================================
// 3. PUNTO DE VENTA (POS)
// =====================================================

// Tabla de prefijos de los primeros 4 números de la tarjeta, banco al que pertenece y % extra
const POS_BANCOS_TARJETA = {
    "1000": { banco: "Banorte",          porcentaje: 8,  etiqueta: "+0.08% Extra (8%)" },
    "1100": { banco: "BBVA",             porcentaje: 8,  etiqueta: "+0.08% Extra (8%)" },
    "1110": { banco: "Banamex",          porcentaje: 8,  etiqueta: "+0.08% Extra (8%)" },
    "1111": { banco: "Banco Azteca",     porcentaje: 10, etiqueta: "+0.10% Extra (10%)" },
    "1112": { banco: "Santander",        porcentaje: 10, etiqueta: "+0.10% Extra (10%)" },
    "1122": { banco: "American Express", porcentaje: 10, etiqueta: "+0.10% Extra (10%)" },
    "1123": { banco: "Otro",             porcentaje: 15, etiqueta: "+0.15% Extra (15%)" }
};

window.posCarrito = [];

function posEscaparHtml(texto) {
    const div = document.createElement("div");
    div.textContent = texto == null ? "" : String(texto);
    return div.innerHTML;
}

function posInicializarVista() {
    window.posCarrito = [];
    posRenderizarCarrito();
}

function posGenerarCodigo() {
    const campo = document.getElementById("posCodigoTransaccion");
    if (!campo) return;
    const ahora = new Date();
    const pad = (n) => String(n).padStart(2, "0");
    const fecha =
        ahora.getFullYear() +
        pad(ahora.getMonth() + 1) +
        pad(ahora.getDate()) +
        "-" +
        pad(ahora.getHours()) +
        pad(ahora.getMinutes()) +
        pad(ahora.getSeconds());
    const azar = Math.floor(100 + Math.random() * 900);
    campo.value = "VTA-" + fecha + "-" + azar;
}

function posFiltrarProductos(consulta) {
    const filtro = String(consulta || "").trim().toLowerCase();
    document.querySelectorAll(".pos-fila-producto").forEach(function (fila) {
        const codigo = fila.getAttribute("data-codigo") || "";
        const nombre = fila.getAttribute("data-nombre") || "";
        const coincide = filtro === "" || codigo.includes(filtro) || nombre.includes(filtro);
        fila.classList.toggle("d-none", !coincide);
    });
}

function posMostrarAviso(mensaje, esError = true) {
    const aviso = document.getElementById("posAvisoVenta");
    if (!aviso) return;
    if (!mensaje) {
        aviso.className = "d-none";
        aviso.textContent = "";
        return;
    }
    aviso.className = "alert py-2 px-3 small mb-3 " + (esError ? "alert-danger" : "alert-success");
    aviso.textContent = mensaje;
}

function posAgregarProducto(producto) {
    posMostrarAviso("");
    const inputCant = document.getElementById("posCantProd_" + producto.id);
    const cantidadAgregar = inputCant ? parseInt(inputCant.value, 10) : 1;

    if (isNaN(cantidadAgregar) || cantidadAgregar < 1) {
        posMostrarAviso("Ingresa una cantidad válida mayor o igual a 1.");
        return;
    }

    const existente = window.posCarrito.find(function (item) {
        return item.id === producto.id;
    });

    const nuevaCantidad = (existente ? existente.cantidad : 0) + cantidadAgregar;
    if (nuevaCantidad > producto.stock) {
        posMostrarAviso(
            'No hay suficiente stock para "' +
                producto.nombre +
                '" (Disponible: ' +
                producto.stock +
                ")."
        );
        return;
    }

    if (existente) {
        existente.cantidad = nuevaCantidad;
    } else {
        window.posCarrito.push({
            id: producto.id,
            cod_barras: producto.cod_barras,
            nombre: producto.nombre,
            precio: Number(producto.precio),
            stock: Number(producto.stock),
            cantidad: cantidadAgregar
        });
    }

    if (inputCant) {
        inputCant.value = 1;
    }

    posRenderizarCarrito();
}

function posCambiarCantidadItem(id, delta) {
    posMostrarAviso("");
    const item = window.posCarrito.find(function (x) {
        return x.id === id;
    });
    if (!item) return;

    const nueva = item.cantidad + delta;
    if (nueva <= 0) {
        posCancelarProducto(id);
        return;
    }
    if (nueva > item.stock) {
        posMostrarAviso('Stock máximo alcanzado para "' + item.nombre + '" (' + item.stock + " uds.).");
        return;
    }
    item.cantidad = nueva;
    posRenderizarCarrito();
}

// Cancela un producto individual de la compra.
function posCancelarProducto(id) {
    posMostrarAviso("");
    window.posCarrito = window.posCarrito.filter(function (item) {
        return item.id !== id;
    });
    posRenderizarCarrito();
}

// Cancela/elimina el último producto agregado a la compra.
function posCancelarUltimoProducto() {
    posMostrarAviso("");
    if (window.posCarrito.length === 0) return;
    window.posCarrito.pop();
    posRenderizarCarrito();
}

// Simula el estado de conexión de red de la terminal bancaria.
function posCambiarConexionTerminal() {
    const check = document.getElementById("posTerminalConectada");
    const estadoTexto = document.getElementById("posEstadoRedTexto");
    const camposTarjeta = document.getElementById("posCamposTarjetaInteractivos");
    const conectada = check ? check.checked : true;

    if (estadoTexto) {
        estadoTexto.textContent = conectada
            ? "● Terminal en línea (Conexión activa)"
            : "✗ Sin conexión de red (Terminal fuera de línea)";
        estadoTexto.className = conectada ? "text-success fw-semibold" : "text-danger fw-bold";
    }
    if (camposTarjeta) {
        camposTarjeta.style.opacity = conectada ? "1" : "0.5";
        camposTarjeta.style.pointerEvents = conectada ? "auto" : "none";
    }
    posMostrarAviso(
        conectada ? "" : "La terminal bancaria no tiene conexión a la red. No es posible cobrar con tarjeta en este momento."
    );
}

// Cancela toda la compra actual.
function posCancelarTodaLaCompra() {
    if (window.posCarrito.length === 0) return;
    if (!confirm("¿Seguro que deseas cancelar toda la compra actual?")) {
        return;
    }
    window.posCarrito = [];
    const selectMetodo = document.getElementById("posMetodoPago");
    if (selectMetodo) selectMetodo.value = "";
    const inputEfectivo = document.getElementById("posMontoEfectivo");
    if (inputEfectivo) inputEfectivo.value = "";
    const inputTarjeta = document.getElementById("posCodigoTarjeta");
    if (inputTarjeta) inputTarjeta.value = "";
    const selectBanco = document.getElementById("posBancoTarjeta");
    if (selectBanco) selectBanco.value = "";
    posCambiarMetodoPago();
    posGenerarCodigo();
    posMostrarAviso("Compra cancelada correctamente.", false);
    posRenderizarCarrito();
}

function posRenderizarCarrito() {
    const contenedor = document.getElementById("posContenedorCarrito");
    const resumen = document.getElementById("posResumenArticulos");
    const btnCancelarTodo = document.getElementById("posBtnCancelarTodo");
    const btnCancelarUltimo = document.getElementById("posBtnCancelarUltimo");

    if (!contenedor) return;

    const totalUnidades = window.posCarrito.reduce(function (acc, item) {
        return acc + item.cantidad;
    }, 0);

    if (resumen) {
        resumen.textContent =
            totalUnidades + (totalUnidades === 1 ? " artículo en la compra" : " artículos en la compra");
    }

    if (btnCancelarTodo) {
        btnCancelarTodo.disabled = window.posCarrito.length === 0;
    }
    if (btnCancelarUltimo) {
        btnCancelarUltimo.disabled = window.posCarrito.length === 0;
    }

    if (window.posCarrito.length === 0) {
        contenedor.innerHTML =
            '<div class="text-center text-secondary py-4 border rounded-3 bg-body-tertiary">' +
            "Agrega productos del catálogo para iniciar la venta." +
            "</div>";
        posActualizarTotales();
        return;
    }

    let html = '<div class="list-group list-group-flush border rounded-3 overflow-hidden">';
    window.posCarrito.forEach(function (item) {
        const importe = (item.precio * item.cantidad).toFixed(2);
        html +=
            '<div class="list-group-item py-2 px-3">' +
            '<div class="d-flex justify-content-between align-items-start gap-2">' +
            "<div>" +
            '<div class="fw-semibold small">' +
            posEscaparHtml(item.nombre) +
            "</div>" +
            '<small class="text-secondary font-monospace">' +
            posEscaparHtml(item.cod_barras) +
            " · $" +
            item.precio.toFixed(2) +
            " c/u</small>" +
            "</div>" +
            '<button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" title="Cancelar este producto" onclick="posCancelarProducto(' +
            item.id +
            ')">✕ Cancelar</button>' +
            "</div>" +
            '<div class="d-flex justify-content-between align-items-center mt-2">' +
            '<div class="btn-group btn-group-sm" role="group">' +
            '<button type="button" class="btn btn-outline-secondary py-0 px-2" onclick="posCambiarCantidadItem(' +
            item.id +
            ', -1)">−</button>' +
            '<span class="btn btn-light disabled py-0 px-3 fw-semibold text-dark">' +
            item.cantidad +
            "</span>" +
            '<button type="button" class="btn btn-outline-secondary py-0 px-2" onclick="posCambiarCantidadItem(' +
            item.id +
            ', 1)">+</button>' +
            "</div>" +
            '<span class="fw-bold text-success">$' +
            importe +
            "</span>" +
            "</div>" +
            "</div>";
    });
    html += "</div>";

    contenedor.innerHTML = html;
    posActualizarTotales();
}

function posCambiarMetodoPago() {
    posMostrarAviso("");
    const selectMetodo = document.getElementById("posMetodoPago");
    const metodo = selectMetodo ? selectMetodo.value : "";

    const secEfectivo = document.getElementById("posSeccionEfectivo");
    const secTarjeta = document.getElementById("posSeccionTarjeta");
    const secTransferencia = document.getElementById("posSeccionTransferencia");
    const secCuerpo = document.getElementById("posSeccionCuerpo");

    if (secEfectivo) secEfectivo.classList.toggle("d-none", metodo !== "Efectivo");
    if (secTarjeta) secTarjeta.classList.toggle("d-none", metodo !== "Tarjeta");
    if (secTransferencia) secTransferencia.classList.toggle("d-none", metodo !== "Transferencia");
    if (secCuerpo) secCuerpo.classList.toggle("d-none", metodo !== "Cuerpo");

    posActualizarTotales();
}

function posFormatearNumeroTarjeta(digitos) {
    const limpio = digitos.replace(/\D/g, "").slice(0, 16);
    const bloques = limpio.match(/.{1,4}/g);
    return bloques ? bloques.join("-") : "";
}

function posAlEscribirTarjeta(input) {
    if (!input) return;
    const soloDigitos = input.value.replace(/\D/g, "").slice(0, 16);
    input.value = posFormatearNumeroTarjeta(soloDigitos);

    const selectBanco = document.getElementById("posBancoTarjeta");
    const estadoTarjeta = document.getElementById("posEstadoTarjeta");

    if (soloDigitos.length >= 4) {
        const prefijo = soloDigitos.slice(0, 4);
        const info = POS_BANCOS_TARJETA[prefijo];

        if (info) {
            if (selectBanco) selectBanco.value = prefijo;
            if (estadoTarjeta) {
                estadoTarjeta.className = "alert alert-success py-2 px-3 small mb-2";
                estadoTarjeta.innerHTML =
                    "<strong>Banco detectado: " +
                    posEscaparHtml(info.banco) +
                    "</strong> (" +
                    posEscaparHtml(prefijo) +
                    ") · Se aplica <strong>" +
                    posEscaparHtml(info.etiqueta) +
                    "</strong>";
            }
        } else {
            if (selectBanco) selectBanco.value = "";
            if (estadoTarjeta) {
                estadoTarjeta.className = "alert alert-danger py-2 px-3 small mb-2";
                estadoTarjeta.innerHTML =
                    "Los primeros 4 números (<strong>" +
                    posEscaparHtml(prefijo) +
                    "</strong>) no corresponden a ningún banco registrado en la tabla.";
            }
        }
    } else {
        if (selectBanco) selectBanco.value = "";
        if (estadoTarjeta) {
            estadoTarjeta.className = "alert alert-secondary py-2 px-3 small mb-2";
            estadoTarjeta.textContent =
                "Escribe los primeros 4 dígitos de la tarjeta para identificar el banco.";
        }
    }

    posActualizarTotales();
}

function posAlSeleccionarBanco(prefijo) {
    const inputTarjeta = document.getElementById("posCodigoTarjeta");
    if (!inputTarjeta) return;

    const digitosActuales = inputTarjeta.value.replace(/\D/g, "");
    const resto = digitosActuales.length > 4 ? digitosActuales.slice(4, 16) : "";

    if (prefijo && POS_BANCOS_TARJETA[prefijo]) {
        inputTarjeta.value = posFormatearNumeroTarjeta(prefijo + resto);
    }
    posAlEscribirTarjeta(inputTarjeta);
}

function posCalcularResumenActual() {
    const subtotal = window.posCarrito.reduce(function (acc, item) {
        return acc + item.precio * item.cantidad;
    }, 0);
    const subtotalRedondeado = Math.round(subtotal * 100) / 100;

    const selectMetodo = document.getElementById("posMetodoPago");
    const metodo = selectMetodo ? selectMetodo.value : "";

    let porcentajeExtra = 0;
    let montoExtra = 0;
    let infoBanco = null;
    let prefijoTarjeta = "";
    let digitosTarjeta = "";

    if (metodo === "Tarjeta") {
        const inputTarjeta = document.getElementById("posCodigoTarjeta");
        digitosTarjeta = inputTarjeta ? inputTarjeta.value.replace(/\D/g, "") : "";
        if (digitosTarjeta.length >= 4) {
            prefijoTarjeta = digitosTarjeta.slice(0, 4);
            if (POS_BANCOS_TARJETA[prefijoTarjeta]) {
                infoBanco = POS_BANCOS_TARJETA[prefijoTarjeta];
                porcentajeExtra = infoBanco.porcentaje;
                montoExtra = Math.round(subtotalRedondeado * (porcentajeExtra / 100) * 100) / 100;
            }
        }
    }

    const total = Math.round((subtotalRedondeado + montoExtra) * 100) / 100;

    return {
        subtotal: subtotalRedondeado,
        metodo: metodo,
        porcentajeExtra: porcentajeExtra,
        montoExtra: montoExtra,
        infoBanco: infoBanco,
        prefijoTarjeta: prefijoTarjeta,
        digitosTarjeta: digitosTarjeta,
        total: total
    };
}

function posActualizarTotales() {
    const datos = posCalcularResumenActual();

    const elSubtotal = document.getElementById("posSubtotalTexto");
    const filaComision = document.getElementById("posFilaComision");
    const elEtiquetaComision = document.getElementById("posEtiquetaComision");
    const elMontoComision = document.getElementById("posMontoComisionTexto");
    const elTotal = document.getElementById("posTotalTexto");

    if (elSubtotal) elSubtotal.textContent = "$" + datos.subtotal.toFixed(2);

    if (filaComision) {
        if (datos.metodo === "Tarjeta" && datos.infoBanco) {
            filaComision.classList.remove("d-none");
            if (elEtiquetaComision) {
                elEtiquetaComision.textContent =
                    "Comisión " + datos.infoBanco.banco + " (" + datos.infoBanco.etiqueta + "):";
            }
            if (elMontoComision) {
                elMontoComision.textContent = "+$" + datos.montoExtra.toFixed(2);
            }
        } else {
            filaComision.classList.add("d-none");
        }
    }

    if (elTotal) elTotal.textContent = "$" + datos.total.toFixed(2);

    // Validación en vivo de efectivo y cálculo de cambio
    const estadoEfectivo = document.getElementById("posEstadoEfectivo");
    const inputEfectivo = document.getElementById("posMontoEfectivo");

    if (datos.metodo === "Efectivo" && estadoEfectivo && inputEfectivo) {
        const valorRaw = inputEfectivo.value.trim();
        const montoEfectivo = parseFloat(valorRaw);

        if (valorRaw === "" || isNaN(montoEfectivo)) {
            estadoEfectivo.className = "small fw-semibold text-secondary";
            estadoEfectivo.textContent =
                "Ingresa el efectivo recibido (Total a cubrir: $" + datos.total.toFixed(2) + ").";
        } else if (montoEfectivo < datos.total) {
            const faltante = (datos.total - montoEfectivo).toFixed(2);
            estadoEfectivo.className = "small fw-bold text-danger";
            estadoEfectivo.textContent =
                "✗ El efectivo es menor al total (Faltan $" +
                faltante +
                "). No se permite realizar la venta.";
        } else {
            const cambio = (montoEfectivo - datos.total).toFixed(2);
            estadoEfectivo.className = "small fw-bold text-success";
            estadoEfectivo.textContent =
                "✓ Pago válido. Cambio exacto a dejar: $" + cambio;
        }
    }
}

function posProcesarVenta() {
    posMostrarAviso("");

    const inputCodigo = document.getElementById("posCodigoTransaccion");
    const inputPersona = document.getElementById("posNombrePersona");
    const inputContraparte = document.getElementById("posContraparte");
    const inputRefTransf = document.getElementById("posRefTransferencia");

    const codigoTransaccion = inputCodigo ? inputCodigo.value.trim() : "";
    const nombrePersona = inputPersona ? inputPersona.value.trim() : "";
    const contraparte = inputContraparte ? inputContraparte.value.trim() : "";

    if (codigoTransaccion === "" || nombrePersona === "") {
        posMostrarAviso("Debes registrar el código de la transacción y el nombre del cliente o vendedor.");
        return;
    }

    if (window.posCarrito.length === 0) {
        posMostrarAviso("Agrega al menos un producto a la columna de compra antes de pagar.");
        return;
    }

    const resumen = posCalcularResumenActual();

    if (!resumen.metodo) {
        posMostrarAviso("Selecciona un método de pago (Efectivo, Tarjeta o Transferencia).");
        return;
    }

    let montoEfectivoEnviar = 0;

    if (resumen.metodo === "Efectivo") {
        const inputEfectivo = document.getElementById("posMontoEfectivo");
        const valEfectivo = inputEfectivo ? parseFloat(inputEfectivo.value) : NaN;
        if (isNaN(valEfectivo) || valEfectivo < resumen.total) {
            posMostrarAviso(
                "El monto en efectivo es menor al total de la venta ($" +
                    resumen.total.toFixed(2) +
                    "). No se permite realizar la venta."
            );
            return;
        }
        montoEfectivoEnviar = valEfectivo;
    } else if (resumen.metodo === "Tarjeta") {
        const checkTerminal = document.getElementById("posTerminalConectada");
        if (checkTerminal && !checkTerminal.checked) {
            posMostrarAviso(
                "Error de red: La terminal bancaria está desconectada. Activa la conexión de red de la terminal para cobrar con tarjeta."
            );
            return;
        }
        if (!resumen.infoBanco) {
            posMostrarAviso(
                "Los primeros 4 dígitos de la tarjeta deben pertenecer a un banco válido (1000 Banorte, 1100 BBVA, 1110 Banamex, 1111 Banco Azteca, 1112 Santander, 1122 American Express, 1123 Otro)."
            );
            return;
        }
        if (resumen.digitosTarjeta.length !== 16) {
            posMostrarAviso(
                "Completa los 16 dígitos del código de la tarjeta (formato 0000-0000-0000-0000)."
            );
            return;
        }
    }

    const btnPagar = document.getElementById("posBtnPagar");
    if (btnPagar) btnPagar.disabled = true;

    $.ajax({
        type: "POST",
        url: "crud.php",
        dataType: "json",
        data: {
            accion: "registrar_venta",
            tabla: "ventas",
            csrf: window.CSRF_TOKEN,
            codigo_transaccion: codigoTransaccion,
            nombre_persona: nombrePersona,
            contraparte: contraparte,
            metodo_pago: resumen.metodo,
            monto_efectivo: montoEfectivoEnviar,
            codigo_tarjeta: resumen.digitosTarjeta,
            referencia_transferencia: inputRefTransf ? inputRefTransf.value.trim() : "",
            items: JSON.stringify(
                window.posCarrito.map(function (x) {
                    return { id: x.id, cantidad: x.cantidad };
                })
            )
        },
        success: function (respuesta) {
            if (btnPagar) btnPagar.disabled = false;

            if (!respuesta.correcto) {
                posMostrarAviso(respuesta.mensaje);
                return;
            }

            posMostrarTicketModal(respuesta.venta, respuesta.detalles);
            mostrarVistas(1, "Ventas");
        },
        error: function () {
            if (btnPagar) btnPagar.disabled = false;
            posMostrarAviso("No se pudo procesar la venta. Intenta de nuevo.");
        }
    });
}

function posVerTicket(idVenta) {
    $.ajax({
        type: "POST",
        url: "crud.php",
        dataType: "json",
        data: {
            accion: "obtener_ticket",
            tabla: "ventas",
            id: idVenta,
            csrf: window.CSRF_TOKEN
        },
        success: function (respuesta) {
            if (!respuesta.correcto) {
                alert(respuesta.mensaje);
                return;
            }
            posMostrarTicketModal(respuesta.venta, respuesta.detalles);
        },
        error: function () {
            alert("No se pudo cargar el ticket.");
        }
    });
}

function posMostrarTicketModal(venta, detalles) {
    const contenedor = document.getElementById("areaImpresionTicket");
    if (!contenedor) return;

    const subtotal = parseFloat(venta.subtotal || 0).toFixed(2);
    const porcentajeExtra = parseFloat(venta.porcentaje_extra || 0);
    const montoExtra = parseFloat(venta.monto_extra || 0).toFixed(2);
    const total = parseFloat(venta.total || 0).toFixed(2);
    const recibido = parseFloat(venta.monto_recibido || 0).toFixed(2);
    const cambio = parseFloat(venta.cambio || 0).toFixed(2);

    let filasProductos = "";
    (detalles || []).forEach(function (d) {
        const cant = d.cantidad;
        const precio = parseFloat(d.precio_unitario).toFixed(2);
        const imp = parseFloat(d.importe).toFixed(2);
        filasProductos +=
            "<tr>" +
            '<td colspan="3" style="padding-top:3px;font-weight:bold;">' +
            posEscaparHtml(d.nombre_producto) +
            "</td>" +
            "</tr>" +
            "<tr>" +
            "<td>" +
            cant +
            " x $" +
            precio +
            "</td>" +
            "<td>" +
            posEscaparHtml(d.cod_barras) +
            "</td>" +
            '<td style="text-align:right;font-weight:bold;">$' +
            imp +
            "</td>" +
            "</tr>";
    });

    let bloquePagoExtra = "";
    if (venta.metodo_pago === "Tarjeta") {
        const etiquetaPizarron =
            porcentajeExtra === 8
                ? "+0.08% Extra (8%)"
                : porcentajeExtra === 10
                ? "+0.10% Extra (10%)"
                : "+0.15% Extra (" + porcentajeExtra + "%)";
        bloquePagoExtra =
            '<div style="display:flex;justify-content:space-between;">' +
            "<span>Banco:</span><strong>" +
            posEscaparHtml(venta.banco || "N/A") +
            "</strong></div>" +
            '<div style="display:flex;justify-content:space-between;">' +
            "<span>Tarjeta:</span><span>" +
            posEscaparHtml(venta.codigo_tarjeta || "") +
            "</span></div>" +
            '<div style="display:flex;justify-content:space-between;">' +
            "<span>Comisión (" +
            etiquetaPizarron +
            "):</span><strong>+$" +
            montoExtra +
            "</strong></div>";
    } else if (venta.metodo_pago === "Efectivo") {
        bloquePagoExtra =
            '<div style="display:flex;justify-content:space-between;">' +
            "<span>Efectivo recibido:</span><span>$" +
            recibido +
            "</span></div>" +
            '<div style="display:flex;justify-content:space-between;font-weight:bold;">' +
            "<span>Cambio entregado:</span><span>$" +
            cambio +
            "</span></div>";
    } else if (venta.metodo_pago === "Transferencia" && venta.codigo_tarjeta) {
        bloquePagoExtra =
            '<div style="display:flex;justify-content:space-between;">' +
            "<span>Referencia:</span><span>" +
            posEscaparHtml(venta.codigo_tarjeta) +
            "</span></div>";
    }

    contenedor.innerHTML =
        '<div style="text-align:center;">' +
        '<div style="font-size:15px;font-weight:bold;letter-spacing:1px;">INVENTARIO VERDE</div>' +
        "<div>Punto de Venta</div>" +
        '<div style="font-size:11px;">Fecha: ' +
        posEscaparHtml(venta.fecha_venta) +
        "</div>" +
        "</div>" +
        '<div class="ticket-divisor"></div>' +
        "<div><strong>Cód. Transacción:</strong> " +
        posEscaparHtml(venta.codigo_transaccion) +
        "</div>" +
        "<div><strong>Cliente:</strong> " +
        posEscaparHtml(venta.nombre_persona) +
        "</div>" +
        "<div><strong>Vendedor:</strong> " +
        posEscaparHtml(venta.vendedor) +
        "</div>" +
        '<div class="ticket-divisor"></div>' +
        "<table>" +
        "<thead>" +
        '<tr style="border-bottom:1px dashed #000;">' +
        '<th style="text-align:left;">Cant x P.U.</th>' +
        '<th style="text-align:left;">Código</th>' +
        '<th style="text-align:right;">Importe</th>' +
        "</tr>" +
        "</thead>" +
        "<tbody>" +
        filasProductos +
        "</tbody>" +
        "</table>" +
        '<div class="ticket-divisor"></div>' +
        '<div style="display:flex;justify-content:space-between;">' +
        "<span>SUBTOTAL:</span><strong>$" +
        subtotal +
        "</strong></div>" +
        '<div style="display:flex;justify-content:space-between;">' +
        "<span>MÉTODO DE PAGO:</span><strong>" +
        posEscaparHtml(venta.metodo_pago) +
        "</strong></div>" +
        bloquePagoExtra +
        '<div class="ticket-divisor"></div>' +
        '<div style="display:flex;justify-content:space-between;font-size:14px;font-weight:bold;">' +
        "<span>TOTAL PAGADO:</span><span>$" +
        total +
        "</span></div>" +
        '<div class="ticket-divisor"></div>' +
        '<div style="text-align:center;font-size:11px;margin-top:6px;">' +
        "¡Gracias por su compra!<br>Conserve este ticket para cualquier aclaración." +
        "</div>";

    const modalEl = document.getElementById("modalTicket");
    if (modalEl && window.bootstrap) {
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    }
}

// =====================================================
// 4. DEVOLUCIONES Y REEMBOLSOS
// =====================================================

window.devVentaActual = null;
window.devDetallesActuales = [];

function devGenerarCodigo() {
    const campo = document.getElementById("devCodigoDevolucion");
    if (!campo) return;
    const ahora = new Date();
    const pad = (n) => String(n).padStart(2, "0");
    const fecha =
        ahora.getFullYear() +
        pad(ahora.getMonth() + 1) +
        pad(ahora.getDate()) +
        "-" +
        pad(ahora.getHours()) +
        pad(ahora.getMinutes()) +
        pad(ahora.getSeconds());
    const azar = Math.floor(100 + Math.random() * 900);
    campo.value = "DEV-" + fecha + "-" + azar;
}

function devMostrarAvisoBusqueda(mensaje, esError = true) {
    const el = document.getElementById("devAvisoBusqueda");
    if (!el) return;
    if (!mensaje) {
        el.className = "d-none";
        el.textContent = "";
        return;
    }
    el.className = "alert py-2 px-3 small mb-3 " + (esError ? "alert-danger" : "alert-success");
    el.textContent = mensaje;
}

function devMostrarAvisoProcesar(mensaje, esError = true) {
    const el = document.getElementById("devAvisoProcesar");
    if (!el) return;
    if (!mensaje) {
        el.className = "d-none";
        el.textContent = "";
        return;
    }
    el.className = "alert py-2 px-3 small mb-3 " + (esError ? "alert-danger" : "alert-success");
    el.textContent = mensaje;
}

function devBuscarVenta() {
    const input = document.getElementById("devInputBuscar");
    const criterio = input ? input.value.trim() : "";
    if (criterio === "") {
        devMostrarAvisoBusqueda("Escribe un código de transacción o selecciona una venta de la lista.");
        return;
    }
    devEjecutarBusqueda({ criterio: criterio });
}

function devBuscarVentaPorId(idVenta) {
    devEjecutarBusqueda({ venta_id: idVenta });
}

function devEjecutarBusqueda(parametros) {
    devMostrarAvisoBusqueda("");
    devMostrarAvisoProcesar("");

    $.ajax({
        type: "POST",
        url: "crud.php",
        dataType: "json",
        data: Object.assign(
            {
                accion: "buscar_venta",
                tabla: "devoluciones",
                csrf: window.CSRF_TOKEN
            },
            parametros
        ),
        success: function (respuesta) {
            if (!respuesta.correcto) {
                devMostrarAvisoBusqueda(respuesta.mensaje, true);
                return;
            }
            window.devVentaActual = respuesta.venta;
            window.devDetallesActuales = respuesta.detalles || [];
            devRenderizarVentaCargada();
        },
        error: function () {
            devMostrarAvisoBusqueda("Error al consultar la venta.");
        }
    });
}

function devRenderizarVentaCargada() {
    const v = window.devVentaActual;
    const detalles = window.devDetallesActuales;
    const resumenBox = document.getElementById("devResumenVentaOriginal");
    const contenedorDetalle = document.getElementById("devContenedorDetalle");
    const formOpciones = document.getElementById("devFormularioOpciones");
    const btnTodo = document.getElementById("devBtnSeleccionarTodo");

    if (!v || !contenedorDetalle) return;

    if (resumenBox) {
        resumenBox.classList.remove("d-none");
        resumenBox.innerHTML =
            '<div class="fw-bold text-success-emphasis mb-2">Transacción localizada: ' +
            posEscaparHtml(v.codigo_transaccion) +
            "</div>" +
            '<div class="d-flex justify-content-between mb-1"><span>Cliente:</span><strong>' +
            posEscaparHtml(v.nombre_persona) +
            "</strong></div>" +
            '<div class="d-flex justify-content-between mb-1"><span>Vendedor:</span><span>' +
            posEscaparHtml(v.vendedor) +
            "</span></div>" +
            '<div class="d-flex justify-content-between mb-1"><span>Método de pago:</span><strong>' +
            posEscaparHtml(v.metodo_pago) +
            (v.banco ? " (" + posEscaparHtml(v.banco) + " +" + parseFloat(v.porcentaje_extra).toFixed(0) + "%)" : "") +
            "</strong></div>" +
            '<div class="d-flex justify-content-between mb-1"><span>Total cobrado:</span><strong>$' +
            parseFloat(v.total).toFixed(2) +
            "</strong></div>" +
            '<div class="d-flex justify-content-between mb-1"><span>Monto ya devuelto:</span><strong class="text-danger">-$' +
            parseFloat(v.monto_devuelto || 0).toFixed(2) +
            "</strong></div>" +
            '<div class="d-flex justify-content-between"><span>Estado actual:</span><span class="badge bg-success-subtle text-success-emphasis">' +
            posEscaparHtml(v.estado) +
            "</span></div>";
    }

    let hayDisponibles = false;
    let html =
        '<div class="table-responsive"><table class="table table-hover align-middle mb-0">' +
        '<thead class="table-light"><tr>' +
        "<th>Producto</th>" +
        '<th class="text-center">Comprados</th>' +
        '<th class="text-center">Ya devueltos</th>' +
        '<th class="text-center">Disponibles</th>' +
        '<th class="text-end">Precio Unit.</th>' +
        '<th class="text-center" style="width:140px;">Cant. a devolver</th>' +
        "</tr></thead><tbody>";

    detalles.forEach(function (d) {
        const comprados = parseInt(d.cantidad, 10);
        const devueltos = parseInt(d.cantidad_devuelta || 0, 10);
        const disponibles = Math.max(0, comprados - devueltos);
        const precio = parseFloat(d.precio_unitario).toFixed(2);

        if (disponibles > 0) {
            hayDisponibles = true;
        }

        html +=
            "<tr>" +
            "<td>" +
            '<div class="fw-semibold small">' +
            posEscaparHtml(d.nombre_producto) +
            "</div>" +
            '<small class="text-secondary font-monospace">' +
            posEscaparHtml(d.cod_barras) +
            "</small>" +
            "</td>" +
            '<td class="text-center">' +
            comprados +
            "</td>" +
            '<td class="text-center text-danger">' +
            devueltos +
            "</td>" +
            '<td class="text-center"><span class="badge ' +
            (disponibles > 0 ? "bg-success-subtle text-success-emphasis" : "bg-secondary-subtle text-secondary") +
            '">' +
            disponibles +
            "</span></td>" +
            '<td class="text-end">$' +
            precio +
            "</td>" +
            '<td class="text-center">' +
            (disponibles > 0
                ? '<input type="number" min="0" max="' +
                  disponibles +
                  '" value="0" class="form-control form-control-sm text-center dev-input-cant" data-detalle-id="' +
                  d.id +
                  '" data-precio="' +
                  d.precio_unitario +
                  '" data-max="' +
                  disponibles +
                  '" oninput="devCalcularReembolso()">'
                : '<span class="small text-secondary">Devuelto</span>') +
            "</td>" +
            "</tr>";
    });

    html += "</tbody></table></div>";
    contenedorDetalle.innerHTML = html;

    if (formOpciones) {
        formOpciones.classList.toggle("d-none", !hayDisponibles);
    }
    if (btnTodo) {
        btnTodo.classList.toggle("d-none", !hayDisponibles);
    }

    devCalcularReembolso();
}

function devMarcarTodaLaVenta() {
    document.querySelectorAll(".dev-input-cant").forEach(function (inp) {
        inp.value = inp.getAttribute("data-max") || "0";
    });
    devCalcularReembolso();
}

function devCalcularReembolso() {
    const v = window.devVentaActual;
    if (!v) return;

    let subtotalDev = 0;
    let totalUnidades = 0;

    document.querySelectorAll(".dev-input-cant").forEach(function (inp) {
        const max = parseInt(inp.getAttribute("data-max"), 10) || 0;
        let val = parseInt(inp.value, 10) || 0;
        if (val < 0) {
            val = 0;
            inp.value = 0;
        }
        if (val > max) {
            val = max;
            inp.value = max;
        }
        const precio = parseFloat(inp.getAttribute("data-precio")) || 0;
        subtotalDev += val * precio;
        totalUnidades += val;
    });

    subtotalDev = Math.round(subtotalDev * 100) / 100;
    const porcExtra = parseFloat(v.porcentaje_extra || 0);
    const extraDev = porcExtra > 0 ? Math.round(subtotalDev * (porcExtra / 100) * 100) / 100 : 0;
    const totalReembolso = Math.round((subtotalDev + extraDev) * 100) / 100;

    const elTexto = document.getElementById("devMontoReembolsoTexto");
    const elDesglose = document.getElementById("devDesgloseReembolso");

    if (elTexto) {
        elTexto.textContent = "$" + totalReembolso.toFixed(2);
    }
    if (elDesglose) {
        if (totalUnidades === 0) {
            elDesglose.textContent = "Selecciona las cantidades a devolver";
        } else if (porcExtra > 0) {
            elDesglose.textContent =
                totalUnidades +
                " uds. · Subtotal: $" +
                subtotalDev.toFixed(2) +
                " + Comisión tarjeta (" +
                porcExtra +
                "%): $" +
                extraDev.toFixed(2);
        } else {
            elDesglose.textContent = totalUnidades + " unidades seleccionadas para reembolso";
        }
    }
}

function devProcesarDevolucion() {
    devMostrarAvisoProcesar("");
    const v = window.devVentaActual;
    if (!v) {
        devMostrarAvisoProcesar("Primero busca y selecciona una venta.");
        return;
    }

    const inputCod = document.getElementById("devCodigoDevolucion");
    const selectMotivo = document.getElementById("devMotivoSelect");
    const inputObs = document.getElementById("devObservaciones");
    const checkStock = document.getElementById("devReintegrarStock");

    const codigoDevolucion = inputCod ? inputCod.value.trim() : "";
    const motivoBase = selectMotivo ? selectMotivo.value.trim() : "";
    const obs = inputObs ? inputObs.value.trim() : "";
    const motivoFinal = obs !== "" ? motivoBase + " - " + obs : motivoBase;
    const reintegrar = checkStock && checkStock.checked ? "1" : "0";

    const items = [];
    document.querySelectorAll(".dev-input-cant").forEach(function (inp) {
        const cant = parseInt(inp.value, 10) || 0;
        const detId = parseInt(inp.getAttribute("data-detalle-id"), 10) || 0;
        if (cant > 0 && detId > 0) {
            items.push({ detalle_id: detId, cantidad: cant });
        }
    });

    if (items.length === 0) {
        devMostrarAvisoProcesar("Indica al menos 1 unidad a devolver en la tabla de productos.");
        return;
    }

    const btnConfirmar = document.getElementById("devBtnConfirmar");
    if (btnConfirmar) btnConfirmar.disabled = true;

    $.ajax({
        type: "POST",
        url: "crud.php",
        dataType: "json",
        data: {
            accion: "registrar_devolucion",
            tabla: "devoluciones",
            csrf: window.CSRF_TOKEN,
            venta_id: v.id,
            codigo_devolucion: codigoDevolucion,
            motivo: motivoFinal,
            reintegrar_stock: reintegrar,
            items: JSON.stringify(items)
        },
        success: function (respuesta) {
            if (btnConfirmar) btnConfirmar.disabled = false;
            if (!respuesta.correcto) {
                devMostrarAvisoProcesar(respuesta.mensaje, true);
                return;
            }
            devMostrarComprobanteModal(respuesta.devolucion, respuesta.detalles);
            mostrarVistas(1, "Devoluciones");
        },
        error: function () {
            if (btnConfirmar) btnConfirmar.disabled = false;
            devMostrarAvisoProcesar("No se pudo registrar la devolución.");
        }
    });
}

function devVerComprobante(idDevolucion) {
    $.ajax({
        type: "POST",
        url: "crud.php",
        dataType: "json",
        data: {
            accion: "obtener_comprobante",
            tabla: "devoluciones",
            id: idDevolucion,
            csrf: window.CSRF_TOKEN
        },
        success: function (respuesta) {
            if (!respuesta.correcto) {
                alert(respuesta.mensaje);
                return;
            }
            devMostrarComprobanteModal(respuesta.devolucion, respuesta.detalles);
        },
        error: function () {
            alert("No se pudo cargar el comprobante de devolución.");
        }
    });
}

function devMostrarComprobanteModal(dev, detalles) {
    const contenedor = document.getElementById("areaImpresionTicket");
    if (!contenedor) return;

    let filas = "";
    (detalles || []).forEach(function (d) {
        const cant = d.cantidad_devuelta;
        const precio = parseFloat(d.precio_unitario).toFixed(2);
        const imp = parseFloat(d.importe_devuelto).toFixed(2);
        filas +=
            "<tr>" +
            '<td colspan="3" style="padding-top:3px;font-weight:bold;">' +
            posEscaparHtml(d.nombre_producto) +
            "</td>" +
            "</tr>" +
            "<tr>" +
            "<td>" +
            cant +
            " x $" +
            precio +
            "</td>" +
            "<td>" +
            posEscaparHtml(d.cod_barras) +
            "</td>" +
            '<td style="text-align:right;font-weight:bold;">-$' +
            imp +
            "</td>" +
            "</tr>";
    });

    const reembolso = parseFloat(dev.monto_reembolsado || 0).toFixed(2);
    const stockTexto = parseInt(dev.reintegrar_stock, 10) === 1 ? "Sí (Reintegrado)" : "No (Merma)";

    contenedor.innerHTML =
        '<div style="text-align:center;">' +
        '<div style="font-size:15px;font-weight:bold;letter-spacing:1px;">INVENTARIO VERDE</div>' +
        "<div><strong>COMPROBANTE DE DEVOLUCIÓN</strong></div>" +
        '<div style="font-size:11px;">Fecha: ' +
        posEscaparHtml(dev.fecha_devolucion) +
        "</div>" +
        "</div>" +
        '<div class="ticket-divisor"></div>' +
        "<div><strong>Cód. Devolución:</strong> " +
        posEscaparHtml(dev.codigo_devolucion) +
        "</div>" +
        "<div><strong>Venta Origen:</strong> " +
        posEscaparHtml(dev.codigo_transaccion) +
        "</div>" +
        "<div><strong>Tipo:</strong> Devolución " +
        posEscaparHtml(dev.tipo_devolucion) +
        "</div>" +
        "<div><strong>Cliente:</strong> " +
        posEscaparHtml(dev.nombre_persona || "") +
        "</div>" +
        "<div><strong>Atendió:</strong> " +
        posEscaparHtml(dev.registrado_por || "") +
        "</div>" +
        "<div><strong>Motivo:</strong> " +
        posEscaparHtml(dev.motivo) +
        "</div>" +
        "<div><strong>Retorno a stock:</strong> " +
        stockTexto +
        "</div>" +
        '<div class="ticket-divisor"></div>' +
        "<table>" +
        "<thead>" +
        '<tr style="border-bottom:1px dashed #000;">' +
        '<th style="text-align:left;">Cant x P.U.</th>' +
        '<th style="text-align:left;">Código</th>' +
        '<th style="text-align:right;">Reembolso</th>' +
        "</tr>" +
        "</thead>" +
        "<tbody>" +
        filas +
        "</tbody>" +
        "</table>" +
        '<div class="ticket-divisor"></div>' +
        '<div style="display:flex;justify-content:space-between;font-size:14px;font-weight:bold;">' +
        "<span>TOTAL REEMBOLSADO:</span><span>-$" +
        reembolso +
        "</span></div>" +
        '<div class="ticket-divisor"></div>' +
        '<div style="text-align:center;font-size:11px;margin-top:6px;">' +
        "Devolución aplicada correctamente." +
        "</div>";

    const modalEl = document.getElementById("modalTicket");
    if (modalEl && window.bootstrap) {
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    }
}

// =====================================================
// 5. REPORTES DE VENTAS
// =====================================================

// Filtra las filas del reporte por texto, fechas, método de pago y estado en tiempo real
function repAplicarFiltros() {
    const fTexto = (document.getElementById("repFiltroTexto")?.value || "").trim().toLowerCase();
    const fDesde = document.getElementById("repFiltroDesde")?.value || "";
    const fHasta = document.getElementById("repFiltroHasta")?.value || "";
    const fMetodo = document.getElementById("repFiltroMetodo")?.value || "";
    const fEstado = document.getElementById("repFiltroEstado")?.value || "";

    let sumaBruto = 0;
    let sumaDevuelto = 0;
    let sumaNeto = 0;
    let sumaComision = 0;
    let conteo = 0;

    document.querySelectorAll(".rep-fila-venta").forEach(function (fila) {
        const texto = fila.getAttribute("data-texto") || "";
        const fecha = fila.getAttribute("data-fecha") || "";
        const metodo = fila.getAttribute("data-metodo") || "";
        const estado = fila.getAttribute("data-estado") || "";

        const cumpleTexto = fTexto === "" || texto.includes(fTexto);
        const cumpleDesde = fDesde === "" || fecha >= fDesde;
        const cumpleHasta = fHasta === "" || fecha <= fHasta;
        const cumpleMetodo = fMetodo === "" || metodo === fMetodo;
        const cumpleEstado = fEstado === "" || estado === fEstado;

        const visible = cumpleTexto && cumpleDesde && cumpleHasta && cumpleMetodo && cumpleEstado;
        fila.classList.toggle("d-none", !visible);

        if (visible) {
            conteo++;
            sumaBruto += parseFloat(fila.getAttribute("data-bruto") || "0");
            sumaDevuelto += parseFloat(fila.getAttribute("data-devuelto") || "0");
            sumaNeto += parseFloat(fila.getAttribute("data-neto") || "0");
            sumaComision += parseFloat(fila.getAttribute("data-comision") || "0");
        }
    });

    const elBruto = document.getElementById("repKpiBruto");
    const elTrans = document.getElementById("repKpiTransacciones");
    const elDev = document.getElementById("repKpiDevuelto");
    const elNeto = document.getElementById("repKpiNeto");
    const elCom = document.getElementById("repKpiComision");

    if (elBruto) elBruto.textContent = "$" + sumaBruto.toFixed(2);
    if (elTrans) elTrans.textContent = conteo + " transacciones filtradas";
    if (elDev) elDev.textContent = "-$" + sumaDevuelto.toFixed(2);
    if (elNeto) elNeto.textContent = "$" + sumaNeto.toFixed(2);
    if (elCom) elCom.textContent = "$" + sumaComision.toFixed(2);
}

function repLimpiarFiltros() {
    const ids = ["repFiltroTexto", "repFiltroDesde", "repFiltroHasta", "repFiltroMetodo", "repFiltroEstado"];
    ids.forEach(function (id) {
        const el = document.getElementById(id);
        if (el) el.value = "";
    });
    const etq = document.getElementById("repEtiquetaPeriodoActivo");
    if (etq) etq.textContent = "Mostrando: Histórico completo";
    document.querySelectorAll(".rep-btn-periodo").forEach(function (b) {
        const esTodos = b.getAttribute("data-periodo") === "todos";
        b.classList.toggle("btn-success", esTodos);
        b.classList.toggle("btn-outline-success", !esTodos);
    });
    repAplicarFiltros();
}

function repAplicarPeriodoRapido(periodo, desde, hasta, boton) {
    const elDesde = document.getElementById("repFiltroDesde");
    const elHasta = document.getElementById("repFiltroHasta");
    if (elDesde) elDesde.value = desde || "";
    if (elHasta) elHasta.value = hasta || "";

    document.querySelectorAll(".rep-btn-periodo").forEach(function (b) {
        b.classList.remove("btn-success");
        b.classList.add("btn-outline-success");
    });
    if (boton) {
        boton.classList.remove("btn-outline-success");
        boton.classList.add("btn-success");
    }

    const etiquetas = {
        diario: "Mostrando: Reporte Diario (" + desde + ")",
        semanal: "Mostrando: Reporte Semanal (" + desde + " al " + hasta + ")",
        mensual: "Mostrando: Reporte Mensual (" + desde + " al " + hasta + ")",
        todos: "Mostrando: Histórico completo"
    };
    const etq = document.getElementById("repEtiquetaPeriodoActivo");
    if (etq) etq.textContent = etiquetas[periodo] || "Mostrando: Personalizado";

    repAplicarFiltros();
}

function repFiltrarRango(desde, hasta, etiquetaTexto) {
    const elDesde = document.getElementById("repFiltroDesde");
    const elHasta = document.getElementById("repFiltroHasta");
    if (elDesde) elDesde.value = desde || "";
    if (elHasta) elHasta.value = hasta || "";

    document.querySelectorAll(".rep-btn-periodo").forEach(function (b) {
        b.classList.remove("btn-success");
        b.classList.add("btn-outline-success");
    });
    const etq = document.getElementById("repEtiquetaPeriodoActivo");
    if (etq) etq.textContent = "Mostrando: " + etiquetaTexto;

    repAplicarFiltros();

    const tabla = document.getElementById("repTablaVentas");
    if (tabla) {
        tabla.scrollIntoView({ behavior: "smooth", block: "start" });
    }
}

function repIrADevolver(idVenta) {
    mostrarVistas(1, "Devoluciones", null, function () {
        const sel = document.getElementById("devSelectVenta");
        if (sel) sel.value = String(idVenta);
        devBuscarVentaPorId(idVenta);
    });
}

function repIrAGarantia(idVenta) {
    mostrarVistas(1, "Devoluciones", null, function () {
        const tabBtn = document.getElementById("tabBtnGarantias");
        if (tabBtn && window.bootstrap) {
            bootstrap.Tab.getOrCreateInstance(tabBtn).show();
        }
        const sel = document.getElementById("garSelectVenta");
        if (sel) sel.value = String(idVenta);
        garBuscarVentaPorId(idVenta);
    });
}

function repExportarCSV() {
    const filas = document.querySelectorAll("#repTablaVentas tr");
    if (!filas.length) return;

    const lineas = [];
    filas.forEach(function (tr) {
        if (tr.classList.contains("d-none")) return;
        const celdas = tr.querySelectorAll("th, td");
        if (!celdas.length) return;
        const valores = [];
        // Exportar todas las columnas excepto la última de "Acciones"
        for (let i = 0; i < celdas.length - 1; i++) {
            const limpio = celdas[i].innerText.replace(/\s+/g, " ").trim().replace(/"/g, '""');
            valores.push('"' + limpio + '"');
        }
        lineas.push(valores.join(","));
    });

    const csvContenido = "\uFEFF" + lineas.join("\r\n");
    const blob = new Blob([csvContenido], { type: "text/csv;charset=utf-8;" });
    const url = URL.createObjectURL(blob);
    const enlace = document.createElement("a");
    enlace.href = url;
    enlace.download = "reporte_ventas_inventario_verde.csv";
    document.body.appendChild(enlace);
    enlace.click();
    document.body.removeChild(enlace);
    URL.revokeObjectURL(url);
}

// =====================================================
// 6. GARANTÍAS DE PRODUCTOS
// =====================================================

window.garVentaActual = null;
window.garDetallesActuales = [];

function garGenerarCodigo() {
    const campo = document.getElementById("garCodigo");
    if (!campo) return;
    const ahora = new Date();
    const pad = (n) => String(n).padStart(2, "0");
    const fecha =
        ahora.getFullYear() +
        pad(ahora.getMonth() + 1) +
        pad(ahora.getDate()) +
        "-" +
        pad(ahora.getHours()) +
        pad(ahora.getMinutes()) +
        pad(ahora.getSeconds());
    const azar = Math.floor(100 + Math.random() * 900);
    campo.value = "GAR-" + fecha + "-" + azar;
}

function garMostrarAvisoBusqueda(mensaje, esError = true) {
    const el = document.getElementById("garAvisoBusqueda");
    if (!el) return;
    if (!mensaje) {
        el.className = "d-none";
        el.textContent = "";
        return;
    }
    el.className = "alert py-2 px-3 small mb-3 " + (esError ? "alert-danger" : "alert-success");
    el.textContent = mensaje;
}

function garMostrarAvisoGuardar(mensaje, esError = true) {
    const el = document.getElementById("garAvisoGuardar");
    if (!el) return;
    if (!mensaje) {
        el.className = "d-none";
        el.textContent = "";
        return;
    }
    el.className = "alert py-2 px-3 small mb-3 " + (esError ? "alert-danger" : "alert-success");
    el.textContent = mensaje;
}

function garBuscarVenta() {
    const input = document.getElementById("garInputBuscar");
    const criterio = input ? input.value.trim() : "";
    if (criterio === "") {
        garMostrarAvisoBusqueda("Escribe un código de transacción o selecciona una venta.");
        return;
    }
    garEjecutarBusqueda({ criterio: criterio });
}

function garBuscarVentaPorId(idVenta) {
    garEjecutarBusqueda({ venta_id: idVenta });
}

function garEjecutarBusqueda(parametros) {
    garMostrarAvisoBusqueda("");
    garMostrarAvisoGuardar("");

    $.ajax({
        type: "POST",
        url: "crud.php",
        dataType: "json",
        data: Object.assign(
            {
                accion: "buscar_venta_garantia",
                tabla: "garantias",
                csrf: window.CSRF_TOKEN
            },
            parametros
        ),
        success: function (respuesta) {
            if (!respuesta.correcto) {
                garMostrarAvisoBusqueda(respuesta.mensaje, true);
                return;
            }
            window.garVentaActual = respuesta.venta;
            window.garDetallesActuales = respuesta.detalles || [];
            garRenderizarVenta();
        },
        error: function () {
            garMostrarAvisoBusqueda("No se pudo consultar la venta para garantía.");
        }
    });
}

function garRenderizarVenta() {
    const v = window.garVentaActual;
    const detalles = window.garDetallesActuales;
    const resumenBox = document.getElementById("garResumenVenta");
    const contenedor = document.getElementById("garContenedorProductos");
    const formGar = document.getElementById("garFormulario");

    if (!v || !contenedor) return;

    if (resumenBox) {
        resumenBox.classList.remove("d-none");
        resumenBox.innerHTML =
            '<div class="fw-bold text-success-emphasis mb-2">Venta localizada: ' +
            posEscaparHtml(v.codigo_transaccion) +
            "</div>" +
            '<div class="d-flex justify-content-between mb-1"><span>Cliente:</span><strong>' +
            posEscaparHtml(v.nombre_persona) +
            "</strong></div>" +
            '<div class="d-flex justify-content-between mb-1"><span>Fecha compra:</span><span>' +
            posEscaparHtml(v.fecha_venta) +
            "</span></div>" +
            '<div class="d-flex justify-content-between"><span>Estado venta:</span><span class="badge bg-success-subtle text-success-emphasis">' +
            posEscaparHtml(v.estado) +
            "</span></div>";
    }

    let html =
        '<div class="table-responsive"><table class="table table-sm table-hover align-middle mb-0">' +
        '<thead class="table-light"><tr>' +
        "<th>Producto</th>" +
        '<th class="text-center">Uds.</th>' +
        '<th class="text-center">Plazo</th>' +
        '<th class="text-center">Vigencia</th>' +
        '<th class="text-end">Seleccionar</th>' +
        "</tr></thead><tbody>";

    let primerVigente = null;
    detalles.forEach(function (d) {
        const disponibles = Math.max(0, parseInt(d.cantidad, 10) - parseInt(d.cantidad_devuelta || 0, 10));
        const vigente = Boolean(d.vigente) && disponibles > 0;
        const diasRest = parseInt(d.dias_restantes, 10);

        let badgeVig = "";
        if (disponibles < 1) {
            badgeVig = '<span class="badge bg-secondary-subtle text-secondary">Devuelto</span>';
        } else if (d.vigente) {
            badgeVig =
                '<span class="badge bg-success-subtle text-success-emphasis">Vigente (' +
                diasRest +
                "d rest.)</span><small class='d-block text-secondary'>Vence: " +
                posEscaparHtml(d.fecha_vencimiento) +
                "</small>";
        } else {
            badgeVig =
                '<span class="badge bg-danger-subtle text-danger-emphasis">Vencida (' +
                Math.abs(diasRest) +
                "d atrás)</span><small class='d-block text-secondary'>Venció: " +
                posEscaparHtml(d.fecha_vencimiento) +
                "</small>";
        }

        if (vigente && !primerVigente) {
            primerVigente = { id: d.id, nombre: d.nombre_producto, max: disponibles, vence: d.fecha_vencimiento, dias: d.dias_garantia };
        }

        html +=
            "<tr>" +
            "<td><div class='fw-semibold small'>" +
            posEscaparHtml(d.nombre_producto) +
            "</div><small class='text-secondary font-monospace'>" +
            posEscaparHtml(d.cod_barras) +
            "</small></td>" +
            "<td class='text-center'>" +
            disponibles +
            "</td>" +
            "<td class='text-center small'>" +
            d.dias_garantia +
            " días</td>" +
            "<td class='text-center small'>" +
            badgeVig +
            "</td>" +
            "<td class='text-end'>" +
            (vigente
                ? '<button type="button" class="btn btn-outline-success btn-sm" onclick="garSeleccionarItem(' +
                  d.id +
                  ')">Elegir</button>'
                : '<button type="button" class="btn btn-outline-secondary btn-sm" disabled>No aplica</button>') +
            "</td>" +
            "</tr>";
    });

    html += "</tbody></table></div>";
    contenedor.innerHTML = html;

    if (formGar) {
        formGar.classList.toggle("d-none", !primerVigente);
    }
    if (primerVigente) {
        garSeleccionarItem(primerVigente.id);
    }
}

function garSeleccionarItem(detalleId) {
    const item = window.garDetallesActuales.find(function (x) {
        return Number(x.id) === Number(detalleId);
    });
    if (!item) return;

    const disponibles = Math.max(1, parseInt(item.cantidad, 10) - parseInt(item.cantidad_devuelta || 0, 10));
    const hid = document.getElementById("garDetalleSeleccionado");
    const cantInp = document.getElementById("garCantidad");
    const texto = document.getElementById("garProductoElegidoTexto");

    if (hid) hid.value = String(item.id);
    if (cantInp) {
        cantInp.max = String(disponibles);
        cantInp.value = "1";
    }
    if (texto) {
        texto.innerHTML =
            "<strong>Producto seleccionado:</strong> " +
            posEscaparHtml(item.nombre_producto) +
            " (" +
            item.dias_garantia +
            " días de garantía · Vigente hasta <strong>" +
            posEscaparHtml(item.fecha_vencimiento) +
            "</strong>)";
    }
}

function garProcesarGarantia() {
    garMostrarAvisoGuardar("");
    const v = window.garVentaActual;
    if (!v) {
        garMostrarAvisoGuardar("Primero busca y valida una venta.");
        return;
    }

    const detId = parseInt(document.getElementById("garDetalleSeleccionado")?.value || "0", 10);
    const codigo = (document.getElementById("garCodigo")?.value || "").trim();
    const cantidad = parseInt(document.getElementById("garCantidad")?.value || "0", 10);
    const tipo = (document.getElementById("garTipoSolicitud")?.value || "").trim();
    const falla = (document.getElementById("garFalla")?.value || "").trim();
    const diagnostico = (document.getElementById("garDiagnostico")?.value || "").trim();

    if (!detId || !codigo || !cantidad || cantidad < 1 || !falla) {
        garMostrarAvisoGuardar("Selecciona un producto vigente y describe la falla reportada.");
        return;
    }

    const btn = document.getElementById("garBtnRegistrar");
    if (btn) btn.disabled = true;

    $.ajax({
        type: "POST",
        url: "crud.php",
        dataType: "json",
        data: {
            accion: "registrar_garantia",
            tabla: "garantias",
            csrf: window.CSRF_TOKEN,
            venta_id: v.id,
            detalle_venta_id: detId,
            codigo_garantia: codigo,
            cantidad: cantidad,
            tipo_solicitud: tipo,
            falla_reportada: falla,
            diagnostico: diagnostico
        },
        success: function (respuesta) {
            if (btn) btn.disabled = false;
            if (!respuesta.correcto) {
                garMostrarAvisoGuardar(respuesta.mensaje, true);
                return;
            }
            garMostrarComprobanteModal(respuesta.garantia);
            mostrarVistas(1, "Devoluciones", null, function () {
                const tabBtn = document.getElementById("tabBtnGarantias");
                if (tabBtn && window.bootstrap) {
                    bootstrap.Tab.getOrCreateInstance(tabBtn).show();
                }
            });
        },
        error: function () {
            if (btn) btn.disabled = false;
            garMostrarAvisoGuardar("No se pudo registrar la garantía.");
        }
    });
}

function garActualizarEstado(idGarantia) {
    const estado = document.getElementById("garEstadoSel_" + idGarantia)?.value || "";
    const diagnostico = (document.getElementById("garDiagInp_" + idGarantia)?.value || "").trim();

    $.ajax({
        type: "POST",
        url: "crud.php",
        dataType: "json",
        data: {
            accion: "actualizar_estado_garantia",
            tabla: "garantias",
            csrf: window.CSRF_TOKEN,
            id: idGarantia,
            estado: estado,
            diagnostico: diagnostico
        },
        success: function (respuesta) {
            if (!respuesta.correcto) {
                alert(respuesta.mensaje);
                return;
            }
            mostrarVistas(1, "Devoluciones", null, function () {
                const tabBtn = document.getElementById("tabBtnGarantias");
                if (tabBtn && window.bootstrap) {
                    bootstrap.Tab.getOrCreateInstance(tabBtn).show();
                }
            });
        },
        error: function () {
            alert("No se pudo actualizar el estado de la garantía.");
        }
    });
}

function garVerComprobante(idGarantia) {
    $.ajax({
        type: "POST",
        url: "crud.php",
        dataType: "json",
        data: {
            accion: "obtener_comprobante_garantia",
            tabla: "garantias",
            csrf: window.CSRF_TOKEN,
            id: idGarantia
        },
        success: function (respuesta) {
            if (!respuesta.correcto) {
                alert(respuesta.mensaje);
                return;
            }
            garMostrarComprobanteModal(respuesta.garantia);
        },
        error: function () {
            alert("No se pudo cargar el comprobante de garantía.");
        }
    });
}

function garMostrarComprobanteModal(g) {
    const contenedor = document.getElementById("areaImpresionTicket");
    if (!contenedor || !g) return;

    contenedor.innerHTML =
        '<div style="text-align:center;">' +
        '<div style="font-size:15px;font-weight:bold;letter-spacing:1px;">INVENTARIO VERDE</div>' +
        "<div><strong>PÓLIZA / COMPROBANTE DE GARANTÍA</strong></div>" +
        '<div style="font-size:11px;">Registro: ' +
        posEscaparHtml(g.fecha_registro) +
        "</div>" +
        "</div>" +
        '<div class="ticket-divisor"></div>' +
        "<div><strong>Cód. Garantía:</strong> " +
        posEscaparHtml(g.codigo_garantia) +
        "</div>" +
        "<div><strong>Venta Origen:</strong> " +
        posEscaparHtml(g.codigo_transaccion) +
        "</div>" +
        "<div><strong>Cliente:</strong> " +
        posEscaparHtml(g.cliente) +
        "</div>" +
        "<div><strong>Atendió:</strong> " +
        posEscaparHtml(g.registrado_por) +
        "</div>" +
        '<div class="ticket-divisor"></div>' +
        "<div><strong>Producto:</strong> " +
        posEscaparHtml(g.nombre_producto) +
        "</div>" +
        "<div><strong>Código:</strong> " +
        posEscaparHtml(g.cod_barras) +
        " · <strong>Cant:</strong> " +
        posEscaparHtml(g.cantidad) +
        "</div>" +
        "<div><strong>Compra:</strong> " +
        posEscaparHtml(g.fecha_compra) +
        "</div>" +
        "<div><strong>Vigencia:</strong> " +
        posEscaparHtml(g.dias_garantia) +
        " días (Hasta " +
        posEscaparHtml(g.fecha_vencimiento) +
        ")</div>" +
        '<div class="ticket-divisor"></div>' +
        "<div><strong>Solicitud:</strong> " +
        posEscaparHtml(g.tipo_solicitud) +
        "</div>" +
        "<div><strong>Estado:</strong> " +
        posEscaparHtml(g.estado) +
        "</div>" +
        "<div><strong>Falla reportada:</strong> " +
        posEscaparHtml(g.falla_reportada) +
        "</div>" +
        (g.diagnostico
            ? "<div><strong>Diagnóstico:</strong> " + posEscaparHtml(g.diagnostico) + "</div>"
            : "") +
        '<div class="ticket-divisor"></div>' +
        '<div style="text-align:center;font-size:11px;margin-top:6px;">' +
        "Conserve este comprobante para dar seguimiento a su garantía." +
        "</div>";

    const modalEl = document.getElementById("modalTicket");
    if (modalEl && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}

// =====================================================
// 7. BUSCADOR Y FILTRO POR CATEGORÍA EN PRODUCTOS
// =====================================================

function prodAplicarFiltros() {
    const texto = (document.getElementById("prodFiltroTexto")?.value || "").trim().toLowerCase();
    const categoria = document.getElementById("prodFiltroCategoria")?.value || "";
    const items = document.querySelectorAll(".prod-item-filtrable");

    let visibles = 0;
    items.forEach(function (el) {
        const dataTexto = el.getAttribute("data-texto") || "";
        const dataCat = el.getAttribute("data-categoria") || "";
        const coincide =
            (texto === "" || dataTexto.includes(texto)) &&
            (categoria === "" || dataCat === categoria);

        el.classList.toggle("d-none", !coincide);
        if (coincide) visibles++;
    });

    const contador = document.getElementById("prodContadorResultados");
    if (contador) {
        contador.textContent = "Mostrando " + visibles + " de " + items.length + " productos";
    }

    const sinRes = document.getElementById("prodSinResultados");
    if (sinRes) {
        sinRes.classList.toggle("d-none", visibles > 0 || items.length === 0);
    }

    document.querySelectorAll(".prod-pill-cat").forEach(function (btn) {
        const esActiva = (btn.getAttribute("data-cat") || "") === categoria;
        btn.classList.toggle("btn-success", esActiva);
        btn.classList.toggle("btn-outline-success", !esActiva);
    });
}

function prodSeleccionarCategoria(categoria, boton) {
    const sel = document.getElementById("prodFiltroCategoria");
    if (sel) sel.value = categoria || "";
    prodAplicarFiltros();
}

function prodLimpiarFiltros() {
    const inp = document.getElementById("prodFiltroTexto");
    const sel = document.getElementById("prodFiltroCategoria");
    if (inp) inp.value = "";
    if (sel) sel.value = "";
    prodAplicarFiltros();
}



