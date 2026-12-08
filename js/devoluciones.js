// ============================================================================
// ARCHIVO: js/devoluciones.js
// MÓDULO: Devoluciones y Reembolsos (Búsqueda, cálculo de reembolso y comprobante)
// ============================================================================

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
