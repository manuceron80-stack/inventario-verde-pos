// ============================================================================
// ARCHIVO: js/punto_venta.js
// MÓDULO: Punto de Venta (Carrito, Cancelaciones, Bancos, Efectivo y Ticket 8 cm)
// ============================================================================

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
