(function () {
    'use strict';

    const U = window.DocUtilidades;
    const POR_PAGINA = 15;

    function esc(texto) {
        return U.escaparHtml(texto);
    }

    function celda(etiqueta, valor, clases) {
        return '<span class="doc-fila-celda ' + (clases || '') + '" data-etiqueta="' + esc(etiqueta) + '">' + valor + '</span>';
    }

    function cabeceraLista(primera) {
        return (
            '<div class="doc-lista-cabecera" aria-hidden="true">' +
                '<span>' + esc(primera) + '</span>' +
                '<span>Toneladas</span>' +
                '<span>Bs ingresos</span>' +
                '<span>Bs gastos</span>' +
                '<span>Bs diferencia</span>' +
                '<span>$us ingresos</span>' +
                '<span>$us gastos</span>' +
                '<span>$us diferencia</span>' +
            '</div>'
        );
    }

    function celdasCifras(item) {
        return (
            celda('Toneladas', U.numero(item.toneladas)) +
            celda('Bs ingresos', U.bs(item.ingresos_bs), 'doc-monto-bs') +
            celda('Bs gastos', U.bs(item.gastos_bs), 'doc-gasto') +
            celda('Bs diferencia', U.bs(item.diferencia_bs), U.claseDiferencia(item.diferencia_bs)) +
            celda('$us ingresos', U.usd(item.ingresos_usd), 'doc-monto-usd') +
            celda('$us gastos', U.usd(item.gastos_usd), 'doc-gasto') +
            celda('$us diferencia', U.usd(item.diferencia_usd), U.claseDiferencia(item.diferencia_usd))
        );
    }

    function fechaCorta(fecha) {
        const partes = String(fecha || '').split('-');
        if (partes.length !== 3) {
            return fecha || '\u2014';
        }
        return partes[2] + '/' + partes[1] + '/' + partes[0];
    }

    function estadoFactura(viaje) {
        const estado = String(viaje.estado_factura || '').trim().toUpperCase();
        const numero = String(viaje.numero_factura || '').trim();
        if (estado === 'FACTURADA' || estado === 'COBRADA' || estado === 'PAGADA') {
            return numero ? 'Facturada N\u00b0 ' + numero : 'Facturada';
        }
        if (estado === 'PENDIENTE' || estado === '') {
            return 'Pendiente';
        }
        return estado;
    }

    function tarjetas(datos) {
        const t = datos.totales || {};
        const anio = datos.anio;
        const totalUnidades = Number(t.unidades || 0);

        return (
            '<div class="doc-tarjetas">' +
                '<button type="button" class="doc-tarjeta doc-tarjeta-crema" data-accion="abrir-meses" aria-expanded="false">' +
                    '<span class="doc-tarjeta-etiqueta">Unidades registradas</span>' +
                    '<strong class="doc-tarjeta-valor doc-num">' + U.entero(totalUnidades) + '</strong>' +
                    '<span class="doc-tarjeta-pie">' +
                        (totalUnidades === 1 ? '1 placa en el periodo' : U.entero(totalUnidades) + ' placas en el periodo') +
                        '<span class="doc-tarjeta-indicador">Ver estadística <i class="fas fa-arrow-down" aria-hidden="true"></i></span>' +
                    '</span>' +
                '</button>' +
                '<button type="button" class="doc-tarjeta doc-tarjeta-menta doc-tarjeta-bs" data-accion="abrir-meses" aria-expanded="false">' +
                    '<span class="doc-tarjeta-etiqueta">Total Bs</span>' +
                    '<strong class="doc-tarjeta-valor doc-num">' + U.bs(t.ingresos_bs) + '</strong>' +
                    '<span class="doc-tarjeta-pie">Ingresos del año ' + esc(anio) + '</span>' +
                '</button>' +
                '<button type="button" class="doc-tarjeta doc-tarjeta-coral doc-tarjeta-usd" data-accion="abrir-meses" aria-expanded="false">' +
                    '<span class="doc-tarjeta-etiqueta">Total $us</span>' +
                    '<strong class="doc-tarjeta-valor doc-num">' + U.usd(t.ingresos_usd) + '</strong>' +
                    '<span class="doc-tarjeta-pie">Ingresos del año ' + esc(anio) + '</span>' +
                '</button>' +
            '</div>'
        );
    }

    function filaMes(mes) {
        return (
            '<button type="button" class="doc-fila" data-nivel="mes" data-mes="' + esc(mes.mes) + '" aria-label="Ver detalle de ' + esc(mes.nombre) + '">' +
                '<span class="doc-fila-nombre">' +
                    esc(mes.nombre) +
                    '<small>' + U.entero(mes.total_unidades) + ' ' + (Number(mes.total_unidades) === 1 ? 'unidad' : 'unidades') + '</small>' +
                '</span>' +
                celdasCifras(mes) +
            '</button>'
        );
    }

    function seccionMeses(datos, filtro) {
        const meses = datos.meses || [];
        const total = datos.total_anual || {};
        const anio = datos.anio;
        const t = datos.totales || {};
        const filtroActivo = filtro === 'toneladas' ? 'toneladas' : 'ingresos-gastos';
        const vacio = Number(t.unidades || 0) === 0 &&
            Number(t.ingresos_bs || 0) === 0 &&
            Number(t.gastos_bs || 0) === 0 &&
            Number(t.toneladas || 0) === 0;

        const grafica = vacio
            ? '<div class="doc-grafica"><div class="doc-grafica-vacia">Aún no hay viajes ni gastos registrados en ' + esc(anio) + '.</div></div>'
            : '<div class="doc-grafica"><canvas id="docChartMeses" role="img" aria-label="' +
                (filtroActivo === 'toneladas'
                    ? 'Gráfica de toneladas transportadas por mes'
                    : 'Gráfica de ingresos y gastos mensuales en bolivianos (barras) y dólares (líneas)') +
              '"></canvas></div>';

        const filas = meses.map(filaMes).join('');
        const filaTotal =
            '<div class="doc-fila doc-fila-total" aria-label="Total anual">' +
                '<span class="doc-fila-nombre">Total <small>Año ' + esc(anio) + '</small></span>' +
                celda('Toneladas', U.numero(total.toneladas)) +
                celda('Bs ingresos', U.bs(total.ingresos_bs), 'doc-monto-bs') +
                celda('Bs gastos', U.bs(total.gastos_bs), 'doc-gasto') +
                celda('Bs diferencia', U.bs(total.diferencia_bs), U.claseDiferencia(total.diferencia_bs)) +
                celda('$us ingresos', U.usd(total.ingresos_usd), 'doc-monto-usd') +
                celda('$us gastos', U.usd(total.gastos_usd), 'doc-gasto') +
                celda('$us diferencia', U.usd(total.diferencia_usd), U.claseDiferencia(total.diferencia_usd)) +
            '</div>';

        return (
            '<section class="doc-seccion" aria-labelledby="docTituloMeses">' +
                '<div class="doc-seccion-cabecera">' +
                    '<div>' +
                        '<h2 class="doc-seccion-titulo" id="docTituloMeses">Estadística por meses</h2>' +
                        '<p class="doc-seccion-sub">Ingresos, gastos, toneladas y diferencia por mes · Año ' + esc(anio) + '</p>' +
                    '</div>' +
                    '<div class="doc-seccion-acciones">' +
                        '<span class="doc-chip doc-chip-tons">Toneladas totales: ' + U.numero(total.toneladas) + ' t</span>' +
                        '<label class="doc-filtro">' +
                            '<span>Ver</span>' +
                            '<select class="doc-select" data-filtro-meses aria-label="Tipo de estadística mensual">' +
                                '<option value="ingresos-gastos"' + (filtroActivo === 'ingresos-gastos' ? ' selected' : '') + '>Ingreso vs gastos</option>' +
                                '<option value="toneladas"' + (filtroActivo === 'toneladas' ? ' selected' : '') + '>Toneladas total</option>' +
                            '</select>' +
                        '</label>' +
                        '<button type="button" class="doc-boton-colapsar" data-accion="colapsar-meses">' +
                            '<i class="fas fa-chevron-up" aria-hidden="true"></i> Ocultar' +
                        '</button>' +
                    '</div>' +
                '</div>' +
                grafica +
                '<div class="doc-lista">' +
                    cabeceraLista('Mes') +
                    filas +
                    filaTotal +
                '</div>' +
            '</section>'
        );
    }

    function filaUnidadMes(unidad, mes) {
        return (
            '<button type="button" class="doc-fila" data-nivel="unidad" data-mes="' + esc(mes.mes) + '" data-unidad="' + esc(unidad.id) + '" aria-label="Ver viajes y gastos de la unidad ' + esc(unidad.placa) + ' en ' + esc(mes.nombre) + '">' +
                '<span class="doc-fila-nombre">' +
                    esc(unidad.placa) +
                    '<small>' + esc(unidad.ruta_principal) + '</small>' +
                '</span>' +
                celdasCifras(unidad) +
            '</button>'
        );
    }

    function dato(etiqueta, valor, clases) {
        return (
            '<div class="doc-dato ' + (clases || '') + '">' +
                '<span class="doc-dato-etiqueta">' + esc(etiqueta) + '</span>' +
                '<strong class="doc-dato-valor doc-num">' + valor + '</strong>' +
            '</div>'
        );
    }

    function datoBoton(etiqueta, valor, accion, clases, activo) {
        return (
            '<button type="button" class="doc-dato doc-dato-btn ' + (clases || '') + (activo ? ' doc-dato-activo' : '') + '" data-accion="' + esc(accion) + '" aria-pressed="' + (activo ? 'true' : 'false') + '">' +
                '<span class="doc-dato-etiqueta">' + esc(etiqueta) + '</span>' +
                '<strong class="doc-dato-valor doc-num">' + valor + '</strong>' +
            '</button>'
        );
    }

    function paginar(items, pagina) {
        const total = items.length;
        const totalPaginas = Math.max(1, Math.ceil(total / POR_PAGINA));
        const actual = Math.min(Math.max(1, Number(pagina) || 1), totalPaginas);
        const desde = (actual - 1) * POR_PAGINA;
        const visibles = items.slice(desde, desde + POR_PAGINA);

        return {
            total: total,
            totalPaginas: totalPaginas,
            actual: actual,
            desde: desde,
            hasta: Math.min(total, desde + POR_PAGINA),
            visibles: visibles,
        };
    }

    function paginacion(estado, etiqueta) {
        if (estado.totalPaginas <= 1) {
            return '';
        }

        let inicio = Math.max(1, estado.actual - 2);
        const fin = Math.min(estado.totalPaginas, inicio + 4);
        inicio = Math.max(1, fin - 4);

        let botones = '';
        botones +=
            '<button type="button" class="doc-pagina-btn" data-accion="pagina" data-pagina="' + (estado.actual - 1) + '"' +
                (estado.actual <= 1 ? ' disabled' : '') + ' aria-label="Página anterior">' +
                '<i class="fas fa-chevron-left" aria-hidden="true"></i>' +
            '</button>';

        for (let numero = inicio; numero <= fin; numero++) {
            botones +=
                '<button type="button" class="doc-pagina-btn' + (numero === estado.actual ? ' doc-pagina-actual' : '') + '"' +
                    ' data-accion="pagina" data-pagina="' + numero + '"' +
                    (numero === estado.actual ? ' aria-current="page"' : '') +
                    '>' + U.entero(numero) + '</button>';
        }

        botones +=
            '<button type="button" class="doc-pagina-btn" data-accion="pagina" data-pagina="' + (estado.actual + 1) + '"' +
                (estado.actual >= estado.totalPaginas ? ' disabled' : '') + ' aria-label="Página siguiente">' +
                '<i class="fas fa-chevron-right" aria-hidden="true"></i>' +
            '</button>';

        return (
            '<nav class="doc-paginacion" aria-label="Paginación de ' + esc(etiqueta) + '">' +
                '<span class="doc-paginacion-info">' +
                    'Mostrando ' + U.entero(estado.desde + 1) + '\u2013' + U.entero(estado.hasta) +
                    ' de ' + U.entero(estado.total) +
                '</span>' +
                '<div class="doc-pagina-botones">' + botones + '</div>' +
            '</nav>'
        );
    }

    function tablaViajes(viajes, pagina, titulo, mostrarPlaca) {
        const estado = paginar(viajes, pagina);
        if (estado.total === 0) {
            return '<div class="doc-vacio" role="status">No hay viajes registrados para ' + esc(titulo.toLowerCase()) + '.</div>';
        }

        const filas = estado.visibles.map(function (v) {
            return (
                '<tr>' +
                    '<td class="doc-tabla-doc">' +
                        esc(v.nro_documento || '\u2014') +
                        (mostrarPlaca && v.placa ? '<small>' + esc(v.placa) + '</small>' : '') +
                    '</td>' +
                    '<td>' + esc(fechaCorta(v.fecha)) + '</td>' +
                    '<td class="doc-tabla-ruta">' + esc(v.ruta || '\u2014') + '</td>' +
                    '<td class="doc-num">' + U.numero(v.toneladas) + '</td>' +
                    '<td class="doc-num doc-monto-bs">' +
                        U.bs(v.ingreso_bs) +
                        '<small>' + U.usd(v.ingreso_usd) + '</small>' +
                    '</td>' +
                    '<td>' + esc(v.conductor || 'Sin conductor') + '</td>' +
                    '<td><span class="doc-estado-factura">' + esc(estadoFactura(v)) + '</span></td>' +
                '</tr>'
            );
        }).join('');

        return (
            '<div class="doc-tabla-envoltura">' +
                '<table class="doc-tabla doc-tabla-viajes">' +
                    '<caption class="doc-sr-only">' + esc(titulo) + '</caption>' +
                    '<thead>' +
                        '<tr>' +
                            '<th scope="col">Nro doc.</th>' +
                            '<th scope="col">Fecha</th>' +
                            '<th scope="col">Ruta</th>' +
                            '<th scope="col" class="doc-num">Toneladas</th>' +
                            '<th scope="col" class="doc-num">Ingreso</th>' +
                            '<th scope="col">Conductor</th>' +
                            '<th scope="col">Facturación</th>' +
                        '</tr>' +
                    '</thead>' +
                    '<tbody>' + filas + '</tbody>' +
                '</table>' +
            '</div>' +
            paginacion(estado, titulo)
        );
    }

    function tablaGastos(gastos, pagina, titulo, mostrarPlaca) {
        const estado = paginar(gastos, pagina);
        if (estado.total === 0) {
            return '<div class="doc-vacio" role="status">No hay gastos registrados para ' + esc(titulo.toLowerCase()) + '.</div>';
        }

        const filas = estado.visibles.map(function (g) {
            const tipo = [g.tipo_gasto, g.concepto].filter(Boolean).join(' · ');
            return (
                '<tr>' +
                    '<td class="doc-tabla-doc">' +
                        esc(g.nro_documento || '\u2014') +
                        (mostrarPlaca && g.placa ? '<small>' + esc(g.placa) + '</small>' : '') +
                    '</td>' +
                    '<td>' + esc(fechaCorta(g.fecha)) + '</td>' +
                    '<td>' + esc(tipo || '\u2014') + '</td>' +
                    '<td class="doc-tabla-ruta">' + esc(g.ruta || '\u2014') + '</td>' +
                    '<td class="doc-num doc-gasto">' + U.bs(g.monto_bs) + '</td>' +
                    '<td class="doc-num doc-gasto">' + U.usd(g.monto_usd) + '</td>' +
                    '<td>' + esc(g.proveedor || '\u2014') + '</td>' +
                '</tr>'
            );
        }).join('');

        return (
            '<div class="doc-tabla-envoltura">' +
                '<table class="doc-tabla doc-tabla-gastos">' +
                    '<caption class="doc-sr-only">' + esc(titulo) + '</caption>' +
                    '<thead>' +
                        '<tr>' +
                            '<th scope="col">Nro doc.</th>' +
                            '<th scope="col">Fecha</th>' +
                            '<th scope="col">Tipo / Concepto</th>' +
                            '<th scope="col">Ruta</th>' +
                            '<th scope="col" class="doc-num">Monto Bs</th>' +
                            '<th scope="col" class="doc-num">Monto $us</th>' +
                            '<th scope="col">Proveedor</th>' +
                        '</tr>' +
                    '</thead>' +
                    '<tbody>' + filas + '</tbody>' +
                '</table>' +
            '</div>' +
            paginacion(estado, titulo)
        );
    }

    function detalleMes(datos, mes, filtro, detalle, pagina) {
        const unidades = mes.unidades || [];
        const viajes = mes.viajes || [];
        const gastos = mes.gastos || [];
        const termino = U.normalizar(filtro);
        const visibles = termino === ''
            ? unidades
            : unidades.filter(function (u) {
                return U.normalizar(u.placa + ' ' + u.ruta_principal).indexOf(termino) !== -1;
            });
        const detalleActivo = detalle === 'gastos' ? 'gastos' : (detalle === 'viajes' ? 'viajes' : null);

        const lista = visibles.length === 0
            ? '<div class="doc-vacio" role="status">' +
                (unidades.length === 0
                    ? 'No hay unidades activas en este mes.'
                    : 'No hay unidades que coincidan con la búsqueda.') +
              '</div>'
            : '<div class="doc-lista">' +
                cabeceraLista('Unidad') +
                visibles.map(function (u) { return filaUnidadMes(u, mes); }).join('') +
              '</div>';

        const grafica = unidades.length === 0
            ? '<div class="doc-grafica"><div class="doc-grafica-vacia">No hay unidades activas en ' + esc(mes.nombre) + '.</div></div>'
            : '<div class="doc-grafica"><canvas id="docChartMes" role="img" aria-label="Gráfica de ingresos vs gastos por unidad en ' + esc(mes.nombre) + '"></canvas></div>';

        const contenidoPrincipal = detalleActivo === null
            ? '<section class="doc-seccion" aria-labelledby="docTituloUnidadesMes">' +
                '<div class="doc-seccion-cabecera">' +
                    '<div>' +
                        '<h2 class="doc-seccion-titulo" id="docTituloUnidadesMes">Unidades activas del mes</h2>' +
                        '<p class="doc-seccion-sub">Selecciona una unidad para ver sus viajes y gastos</p>' +
                    '</div>' +
                    '<div class="doc-seccion-acciones">' +
                        '<span class="doc-chip">' + U.entero(visibles.length) + ' de ' + U.entero(unidades.length) + '</span>' +
                    '</div>' +
                '</div>' +
                lista +
            '</section>'
            : '<section class="doc-seccion" aria-labelledby="docTituloTablaMes">' +
                '<div class="doc-seccion-cabecera">' +
                    '<div>' +
                        '<h2 class="doc-seccion-titulo" id="docTituloTablaMes">' +
                            (detalleActivo === 'gastos' ? 'Gastos del mes' : 'Viajes del mes') +
                        '</h2>' +
                        '<p class="doc-seccion-sub">' +
                            (detalleActivo === 'gastos'
                                ? 'Todos los gastos registrados en ' + esc(mes.nombre)
                                : 'Todos los viajes registrados en ' + esc(mes.nombre) + ' · 15 por página') +
                        '</p>' +
                    '</div>' +
                    '<div class="doc-seccion-acciones">' +
                        '<span class="doc-chip">' +
                            (detalleActivo === 'gastos' ? U.entero(gastos.length) + ' gastos' : U.entero(viajes.length) + ' viajes') +
                        '</span>' +
                        '<button type="button" class="doc-boton-colapsar" data-accion="ver-unidades">' +
                            '<i class="fas fa-arrow-left" aria-hidden="true"></i> Ver unidades' +
                        '</button>' +
                    '</div>' +
                '</div>' +
                (detalleActivo === 'gastos'
                    ? tablaGastos(gastos, pagina, 'Gastos de ' + mes.nombre, true)
                    : tablaViajes(viajes, pagina, 'Viajes de ' + mes.nombre, true)) +
            '</section>';

        return (
            '<section class="doc-seccion" aria-labelledby="docTituloMes">' +
                '<div class="doc-seccion-cabecera">' +
                    '<div>' +
                        '<h2 class="doc-seccion-titulo" id="docTituloMes">' + esc(mes.nombre) + ' ' + esc(datos.anio) + '</h2>' +
                        '<p class="doc-seccion-sub">' +
                            U.entero(mes.total_unidades) + ' ' + (Number(mes.total_unidades) === 1 ? 'unidad activa' : 'unidades activas') +
                            ' · ' + U.entero(viajes.length) + ' ' + (viajes.length === 1 ? 'viaje' : 'viajes') +
                        '</p>' +
                    '</div>' +
                    '<div class="doc-seccion-acciones">' +
                        '<span class="doc-chip doc-chip-tons">Toneladas: ' + U.numero(mes.toneladas) + ' t</span>' +
                        '<span class="doc-chip doc-chip-bs">Ingresos ' + U.bs(mes.ingresos_bs) + '</span>' +
                        '<span class="doc-chip doc-chip-usd">Ingresos ' + U.usd(mes.ingresos_usd) + '</span>' +
                    '</div>' +
                '</div>' +
                '<div class="doc-resumen-grid">' +
                    datoBoton('Ingresos Bs', U.bs(mes.ingresos_bs), 'ver-viajes', 'doc-dato-bs', detalleActivo === 'viajes') +
                    datoBoton('Gastos Bs', U.bs(mes.gastos_bs), 'ver-gastos', 'doc-dato-gasto', detalleActivo === 'gastos') +
                    dato('Diferencia Bs', U.bs(mes.diferencia_bs), Number(mes.diferencia_bs) >= 0 ? 'doc-dato-pos' : 'doc-dato-neg') +
                    datoBoton('Ingresos $us', U.usd(mes.ingresos_usd), 'ver-viajes', 'doc-dato-usd', detalleActivo === 'viajes') +
                    datoBoton('Gastos $us', U.usd(mes.gastos_usd), 'ver-gastos', 'doc-dato-gasto', detalleActivo === 'gastos') +
                    dato('Toneladas transportadas', U.numero(mes.toneladas) + ' t', 'doc-dato-tons') +
                '</div>' +
                '<h3 class="doc-seccion-titulo" style="font-size:15px;margin:4px 0 2px">Ingresos vs gastos por unidad</h3>' +
                '<p class="doc-seccion-sub" style="margin-bottom:8px">Montos en bolivianos por unidad · ' + esc(mes.nombre) + ' ' + esc(datos.anio) + '</p>' +
                grafica +
            '</section>' +
            contenidoPrincipal
        );
    }

    function detalleUnidad(datos, mes, unidadId, detalle, pagina) {
        const unidad = (mes.unidades || []).find(function (u) {
            return String(u.id) === String(unidadId);
        });

        if (!unidad) {
            return '<section class="doc-seccion"><div class="doc-vacio">La unidad no tiene actividad registrada en ' + esc(mes.nombre) + '.</div></section>';
        }

        const viajes = unidad.viajes || [];
        const gastos = unidad.gastos || [];
        const detalleActivo = detalle === 'gastos' ? 'gastos' : 'viajes';
        const tabla = detalleActivo === 'gastos'
            ? tablaGastos(gastos, pagina, 'Gastos de ' + unidad.placa + ' en ' + mes.nombre, false)
            : tablaViajes(viajes, pagina, 'Viajes de ' + unidad.placa + ' en ' + mes.nombre, false);

        return (
            '<section class="doc-seccion" aria-labelledby="docTituloUnidad">' +
                '<div class="doc-resumen-unidad doc-unidad-activa">' +
                    '<span class="doc-placa" id="docTituloUnidad"><i class="fas fa-truck" aria-hidden="true"></i>' + esc(unidad.placa) + '</span>' +
                    '<span class="doc-resumen-meta">Ruta principal: ' + esc(unidad.ruta_principal) + '</span>' +
                    '<span class="doc-resumen-meta">Precio por tonelada: ' + U.bs(unidad.precio_tonelada) + '/t</span>' +
                    '<span class="doc-resumen-meta">' + esc(mes.nombre) + ' ' + esc(datos.anio) + '</span>' +
                '</div>' +
                '<div class="doc-resumen-grid">' +
                    datoBoton('Ingresos Bs', U.bs(unidad.ingresos_bs), 'ver-viajes', 'doc-dato-bs', detalleActivo === 'viajes') +
                    datoBoton('Gastos Bs', U.bs(unidad.gastos_bs), 'ver-gastos', 'doc-dato-gasto', detalleActivo === 'gastos') +
                    dato('Diferencia Bs', U.bs(unidad.diferencia_bs), Number(unidad.diferencia_bs) >= 0 ? 'doc-dato-pos' : 'doc-dato-neg') +
                    datoBoton('Ingresos $us', U.usd(unidad.ingresos_usd), 'ver-viajes', 'doc-dato-usd', detalleActivo === 'viajes') +
                    datoBoton('Gastos $us', U.usd(unidad.gastos_usd), 'ver-gastos', 'doc-dato-gasto', detalleActivo === 'gastos') +
                    dato('Toneladas transportadas', U.numero(unidad.toneladas) + ' t', 'doc-dato-tons') +
                '</div>' +
            '</section>' +
            '<section class="doc-seccion" aria-labelledby="docTituloTablaUnidad">' +
                '<div class="doc-seccion-cabecera">' +
                    '<div>' +
                        '<h2 class="doc-seccion-titulo" id="docTituloTablaUnidad">' +
                            (detalleActivo === 'gastos' ? 'Gastos de la unidad' : 'Viajes de la unidad') +
                        '</h2>' +
                        '<p class="doc-seccion-sub">' +
                            (detalleActivo === 'gastos'
                                ? 'Todos los gastos de ' + esc(unidad.placa) + ' en ' + esc(mes.nombre)
                                : 'Todos los viajes de ' + esc(unidad.placa) + ' en ' + esc(mes.nombre) + ' · 15 por página') +
                        '</p>' +
                    '</div>' +
                    '<div class="doc-seccion-acciones">' +
                        '<span class="doc-chip">' +
                            (detalleActivo === 'gastos' ? U.entero(gastos.length) + ' gastos' : U.entero(viajes.length) + ' viajes') +
                        '</span>' +
                    '</div>' +
                '</div>' +
                tabla +
            '</section>'
        );
    }

    function filaBancoMes(mes) {
        const diferenciaBs = Number(mes.diferencia_bs || 0);
        const diferenciaUsd = Number(mes.diferencia_usd || 0);
        const cantidad = Number(mes.cantidad || 0);

        return (
            '<tr>' +
                '<td class="doc-tabla-mes doc-tabla-ruta">' +
                    esc(mes.nombre) +
                    '<small>' + U.entero(cantidad) + ' ' + (cantidad === 1 ? 'ingreso' : 'ingresos') + '</small>' +
                '</td>' +
                '<td class="doc-num doc-monto-bs">' + U.bs(mes.ingresos_bs) + '</td>' +
                '<td class="doc-num doc-monto-usd">' + U.usd(mes.ingresos_usd) + '</td>' +
                '<td class="doc-num ' + U.claseDiferencia(diferenciaBs) + '">' + U.bs(diferenciaBs) + '</td>' +
                '<td class="doc-num ' + U.claseDiferencia(diferenciaUsd) + '">' + U.usd(diferenciaUsd) + '</td>' +
            '</tr>'
        );
    }

    function detalleBanco(datos, banco) {
        const meses = banco.ingresos_meses || [];
        const total = banco.ingresos_totales || { cantidad: 0, bs: 0, usd: 0 };
        const saldo = Number(banco.saldo || 0);
        const esUsd = banco.moneda === 'USD';
        const saldoTexto = esUsd ? U.usd(saldo) : U.bs(saldo);
        const filas = meses.map(filaBancoMes).join('');
        const filaTotal =
            '<tr class="doc-tabla-total">' +
                '<td class="doc-tabla-ruta">Total <small>Año ' + esc(datos.anio) + '</small></td>' +
                '<td class="doc-num doc-monto-bs">' + U.bs(total.bs) + '</td>' +
                '<td class="doc-num doc-monto-usd">' + U.usd(total.usd) + '</td>' +
                '<td class="doc-num">&mdash;</td>' +
                '<td class="doc-num">&mdash;</td>' +
            '</tr>';

        return (
            '<section class="doc-seccion" aria-labelledby="docTituloBanco">' +
                '<div class="doc-resumen-unidad">' +
                    '<span class="doc-placa" id="docTituloBanco"><i class="fas fa-building-columns" aria-hidden="true"></i>' + esc(banco.nombre) + '</span>' +
                    (banco.tipo ? '<span class="doc-resumen-meta">Tipo de cuenta: ' + esc(banco.tipo) + '</span>' : '') +
                    '<span class="doc-resumen-meta">Ingresos mensuales · Año ' + esc(datos.anio) + '</span>' +
                '</div>' +
                '<div class="doc-resumen-grid doc-resumen-grid-banco">' +
                    dato('Saldo actual', saldoTexto, esUsd ? 'doc-dato-usd' : 'doc-dato-bs') +
                    dato('Ingresos Bs', U.bs(total.bs), 'doc-dato-bs') +
                    dato('Ingresos $us', U.usd(total.usd), 'doc-dato-usd') +
                    dato('Ingresos registrados', U.entero(total.cantidad)) +
                '</div>' +
                '<div class="doc-seccion-cabecera">' +
                    '<div>' +
                        '<h3 class="doc-seccion-titulo" style="font-size:15px">Ingresos a la cuenta por mes</h3>' +
                        '<p class="doc-seccion-sub">Diferencia calculada contra el mes anterior</p>' +
                    '</div>' +
                    '<div class="doc-seccion-acciones">' +
                        '<span class="doc-chip doc-chip-bs">Bs</span>' +
                        '<span class="doc-chip doc-chip-usd">$us</span>' +
                    '</div>' +
                '</div>' +
                '<div class="doc-tabla-envoltura">' +
                    '<table class="doc-tabla">' +
                        '<caption class="doc-sr-only">Ingresos mensuales de la cuenta ' + esc(banco.nombre) + '</caption>' +
                        '<thead>' +
                            '<tr>' +
                                '<th scope="col">Mes</th>' +
                                '<th scope="col" class="doc-num">Ingresos Bs</th>' +
                                '<th scope="col" class="doc-num">Ingresos $us</th>' +
                                '<th scope="col" class="doc-num">Diferencia Bs</th>' +
                                '<th scope="col" class="doc-num">Diferencia $us</th>' +
                            '</tr>' +
                        '</thead>' +
                        '<tbody>' + filas + filaTotal + '</tbody>' +
                    '</table>' +
                '</div>' +
            '</section>'
        );
    }

    window.DocComponentes = {
        tarjetas: tarjetas,
        seccionMeses: seccionMeses,
        detalleMes: detalleMes,
        detalleUnidad: detalleUnidad,
        detalleBanco: detalleBanco,
    };
})();
