// ============================================================================
// ARCHIVO: js/reportes_productos.js
// MÓDULO: Reportes (Diario, Semanal, Mensual, CSV) y Buscador/Categorías de Productos
// ============================================================================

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
    const etq = document.getElementById("repEtiquetaPeriodoActivo")?.textContent || "";
    exportarTablaExcel(
        "#repTablaVentas",
        "Reporte de Ventas" + (etq ? " (" + etq + ")" : ""),
        "reporte_ventas_inventario_verde.csv",
        true
    );
}

// =====================================================
// 6. GENERADOR UNIVERSAL DE REPORTES EXCEL (CSV) Y PDF
//    (Con encabezado del negocio para todos los módulos)
// =====================================================

function repLimpiarTextoCelda(celda) {
    const clon = celda.cloneNode(true);
    // Si hay selects o inputs (ej. seguimiento de garantías), tomar solo su valor actual
    clon.querySelectorAll("select").forEach(function (sel) {
        const span = document.createElement("span");
        span.textContent = " " + (sel.options[sel.selectedIndex]?.text || sel.value || "");
        sel.replaceWith(span);
    });
    clon.querySelectorAll("input").forEach(function (inp) {
        const span = document.createElement("span");
        span.textContent = inp.value ? " - " + inp.value : "";
        inp.replaceWith(span);
    });
    clon.querySelectorAll("button").forEach(function (btn) {
        btn.remove();
    });
    return (clon.textContent || "").replace(/\s+/g, " ").trim();
}

function repExtraerFilasTabla(selectorTabla, omitirUltimaCol = true) {
    const tabla = document.querySelector(selectorTabla);
    if (!tabla) return { encabezados: [], filas: [] };

    const encabezados = [];
    const filas = [];

    const ths = tabla.querySelectorAll("thead tr th");
    const limite = omitirUltimaCol && ths.length > 1 ? ths.length - 1 : ths.length;
    for (let i = 0; i < limite; i++) {
        encabezados.push(repLimpiarTextoCelda(ths[i]));
    }

    tabla.querySelectorAll("tbody tr").forEach(function (tr) {
        if (tr.classList.contains("d-none")) return;
        const tds = tr.querySelectorAll("td");
        if (tds.length < 2) return; // Ignorar fila de "No hay registros"
        const limiteFila = omitirUltimaCol && tds.length > 1 ? tds.length - 1 : tds.length;
        const fila = [];
        for (let i = 0; i < limiteFila; i++) {
            fila.push(repLimpiarTextoCelda(tds[i]));
        }
        filas.push(fila);
    });

    return { encabezados: encabezados, filas: filas };
}

function exportarTablaExcel(selectorTabla, tituloReporte, nombreArchivo, omitirUltimaCol = true) {
    const datos = repExtraerFilasTabla(selectorTabla, omitirUltimaCol);
    if (!datos.encabezados.length) {
        alert("No hay datos visibles para exportar.");
        return;
    }

    const ahora = new Date().toLocaleString("es-MX");
    const esc = (v) => '"' + String(v).replace(/"/g, '""') + '"';

    const lineas = [
        esc("INVENTARIO VERDE - SISTEMA DE GESTIÓN Y PUNTO DE VENTA"),
        esc(tituloReporte),
        esc("Fecha de generación: " + ahora + " | Total de registros: " + datos.filas.length),
        "",
        datos.encabezados.map(esc).join(",")
    ];

    datos.filas.forEach(function (fila) {
        lineas.push(fila.map(esc).join(","));
    });

    const csvContenido = "\uFEFF" + lineas.join("\r\n");
    const blob = new Blob([csvContenido], { type: "text/csv;charset=utf-8;" });
    const url = URL.createObjectURL(blob);
    const enlace = document.createElement("a");
    enlace.href = url;
    enlace.download = nombreArchivo || "reporte_inventario_verde.csv";
    document.body.appendChild(enlace);
    enlace.click();
    document.body.removeChild(enlace);
    URL.revokeObjectURL(url);
}

function imprimirReportePDF(selectorTabla, tituloReporte, omitirUltimaCol = true, subtituloExtra = "") {
    const datos = repExtraerFilasTabla(selectorTabla, omitirUltimaCol);
    if (!datos.encabezados.length) {
        alert("No hay datos visibles para generar el reporte PDF.");
        return;
    }

    const ahora = new Date().toLocaleString("es-MX");
    const escHtml = (t) => {
        const d = document.createElement("div");
        d.textContent = t == null ? "" : String(t);
        return d.innerHTML;
    };

    let headHtml = "<tr>";
    datos.encabezados.forEach(function (h) {
        headHtml += "<th>" + escHtml(h) + "</th>";
    });
    headHtml += "</tr>";

    let bodyHtml = "";
    if (datos.filas.length === 0) {
        bodyHtml = '<tr><td colspan="' + datos.encabezados.length + '" style="text-align:center;color:#666;padding:14px;">Sin registros para los filtros seleccionados.</td></tr>';
    } else {
        datos.filas.forEach(function (fila) {
            bodyHtml += "<tr>";
            fila.forEach(function (col) {
                bodyHtml += "<td>" + escHtml(col) + "</td>";
            });
            bodyHtml += "</tr>";
        });
    }

    const sub = subtituloExtra ? '<div class="sub">' + escHtml(subtituloExtra) + "</div>" : "";
    const htmlDoc =
        '<!doctype html><html lang="es"><head><meta charset="utf-8">' +
        "<title>" + escHtml(tituloReporte) + " - Inventario Verde</title>" +
        "<style>" +
        "body{font-family:Arial,Helvetica,sans-serif;color:#111;margin:20px;font-size:11.5px;}" +
        ".header{border-bottom:3px solid #198754;padding-bottom:10px;margin-bottom:14px;display:flex;justify-content:space-between;align-items:flex-end;}" +
        ".empresa{font-size:20px;font-weight:bold;color:#0f5132;letter-spacing:0.5px;}" +
        ".titulo{font-size:14px;font-weight:bold;margin-top:3px;}" +
        ".sub{font-size:11px;color:#555;margin-top:2px;}" +
        ".meta{text-align:right;font-size:11px;color:#444;}" +
        "table{width:100%;border-collapse:collapse;margin-top:8px;}" +
        "th{background:#d1e7dd;color:#0f5132;border:1px solid #999;padding:6px 5px;text-align:left;font-size:10.5px;}" +
        "td{border:1px solid #ccc;padding:5px;vertical-align:top;font-size:10.5px;}" +
        "tr:nth-child(even) td{background:#f8f9fa;}" +
        ".footer{margin-top:16px;font-size:10px;color:#666;text-align:center;border-top:1px solid #ddd;padding-top:8px;}" +
        "@media print{@page{size:landscape;margin:12mm;}.no-print{display:none;}}" +
        "</style></head><body>" +
        '<div class="no-print" style="margin-bottom:14px;text-align:right;">' +
        '<button onclick="window.print()" style="background:#198754;color:#fff;border:none;padding:8px 18px;border-radius:20px;font-weight:bold;cursor:pointer;">Guardar como PDF / Imprimir</button>' +
        "</div>" +
        '<div class="header">' +
        '<div><div class="empresa">INVENTARIO VERDE</div><div class="titulo">' + escHtml(tituloReporte) + "</div>" + sub + "</div>" +
        '<div class="meta"><div><strong>Fecha:</strong> ' + escHtml(ahora) + "</div><div><strong>Registros:</strong> " + datos.filas.length + "</div></div>" +
        "</div>" +
        "<table><thead>" + headHtml + "</thead><tbody>" + bodyHtml + "</tbody></table>" +
        '<div class="footer">Reporte generado por el sistema Inventario Verde · Punto de Venta, Devoluciones y Garantías</div>' +
        "<script>window.onload=function(){setTimeout(function(){window.print();},300);};</script>" +
        "</body></html>";

    const ventana = window.open("", "_blank", "width=1100,height=750");
    if (!ventana) {
        alert("Permite ventanas emergentes en tu navegador para abrir la vista de impresión PDF.");
        return;
    }
    ventana.document.open();
    ventana.document.write(htmlDoc);
    ventana.document.close();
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



