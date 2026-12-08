// ============================================================================
// ARCHIVO: js/garantias.js
// MÓDULO: Garantías de Productos (Vigencia, póliza, cambio de estado y comprobante)
// ============================================================================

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
