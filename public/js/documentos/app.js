(function () {
    'use strict';

    const U = window.DocUtilidades;
    const C = window.DocComponentes;
    const G = window.DocGraficas;

    const estado = {
        vista: 'meses',
        mes: null,
        unidadId: null,
        bancoId: null,
        filtro: '',
        panelMoneda: 'bs',
        filtroMeses: 'ingresos-gastos',
        detalle: null,
        pagina: 1,
    };

    let datos = null;
    let contenido = null;
    let migas = null;
    let buscador = null;
    let panel = null;

    function obtenerMes(numero) {
        return (datos.meses || []).find(function (m) {
            return Number(m.mes) === Number(numero);
        }) || null;
    }

    function obtenerUnidad(mes, unidadId) {
        if (!mes) {
            return null;
        }
        return (mes.unidades || []).find(function (u) {
            return String(u.id) === String(unidadId);
        }) || null;
    }

    function obtenerBanco(bancoId) {
        const detalle = (datos && datos.panel && datos.panel.cajas_bancos && datos.panel.cajas_bancos.detalle) || [];
        return detalle.find(function (b) {
            return String(b.id) === String(bancoId);
        }) || null;
    }

    function crearBotonMiga(texto, destino) {
        return '<button type="button" class="doc-crumb" data-crumb="' + destino + '">' + U.escaparHtml(texto) + '</button>';
    }

    function renderMigas() {
        if (!migas) {
            return;
        }

        if (estado.vista === 'totales') {
            migas.innerHTML = '';
            return;
        }

        if (estado.vista === 'banco') {
            const banco = obtenerBanco(estado.bancoId);
            const partes = [];
            partes.push(crearBotonMiga('Estadística por meses', 'meses'));
            if (banco) {
                partes.push('<span class="doc-migas-sep" aria-hidden="true">/</span>');
                partes.push('<span class="doc-crumb" aria-current="page">' + U.escaparHtml(banco.nombre) + '</span>');
            }
            migas.innerHTML = partes.join('');
            return;
        }

        const mes = estado.mes ? obtenerMes(estado.mes) : null;
        const unidad = estado.vista === 'unidad' && mes ? obtenerUnidad(mes, estado.unidadId) : null;
        const partes = [];

        if (estado.vista === 'meses') {
            partes.push('<span class="doc-crumb" aria-current="page">Estadística por meses</span>');
        } else {
            partes.push(crearBotonMiga('Estadística por meses', 'meses'));
            if (mes) {
                partes.push('<span class="doc-migas-sep" aria-hidden="true">/</span>');
                if (estado.vista === 'mes') {
                    partes.push('<span class="doc-crumb" aria-current="page">' + U.escaparHtml(mes.nombre) + '</span>');
                } else {
                    partes.push(crearBotonMiga(mes.nombre, 'mes'));
                    if (unidad) {
                        partes.push('<span class="doc-migas-sep" aria-hidden="true">/</span>');
                        partes.push('<span class="doc-crumb" aria-current="page">' + U.escaparHtml(unidad.placa) + '</span>');
                    }
                }
            }
        }

        migas.innerHTML = partes.join('');
    }

    function actualizarBuscador() {
        if (!buscador) {
            return;
        }

        if (estado.vista === 'mes') {
            buscador.placeholder = 'Buscar unidad en el mes...';
            buscador.removeAttribute('aria-disabled');
        } else if (estado.vista === 'banco') {
            buscador.placeholder = 'El buscador no aplica en el detalle del banco.';
            buscador.setAttribute('aria-disabled', 'true');
        } else {
            buscador.placeholder = 'El buscador filtra unidades en el detalle del mes...';
            buscador.setAttribute('aria-disabled', 'true');
        }
    }

    function actualizarBancoActivo() {
        if (!panel) {
            return;
        }

        panel.querySelectorAll('[data-banco-id]').forEach(function (boton) {
            const activo = estado.vista === 'banco' &&
                String(estado.bancoId) === String(boton.getAttribute('data-banco-id'));
            boton.classList.toggle('activa', activo);
        });
    }

    function mostrarFalloGrafica(canvasId) {
        const canvas = document.getElementById(canvasId);
        if (!canvas) {
            return;
        }
        const contenedor = canvas.parentElement;
        if (contenedor) {
            contenedor.innerHTML = '<div class="doc-grafica-vacia">No se pudo cargar la gráfica.</div>';
        }
    }

    function dibujarGraficas() {
        if (estado.vista === 'mes') {
            const mes = obtenerMes(estado.mes);
            if (mes && (mes.unidades || []).length > 0 && document.getElementById('docChartMes')) {
                const grafica = G.ingresosGastosUnidad('docChartMes', mes.unidades);
                if (!grafica) {
                    mostrarFalloGrafica('docChartMes');
                }
            }
            return;
        }

        if (estado.vista !== 'meses') {
            return;
        }

        const meses = datos.meses || [];
        const totales = datos.totales || {};
        const vacio = Number(totales.unidades || 0) === 0 &&
            Number(totales.ingresos_bs || 0) === 0 &&
            Number(totales.gastos_bs || 0) === 0 &&
            Number(totales.toneladas || 0) === 0;

        if (!vacio && document.getElementById('docChartMeses')) {
            const grafica = G.mensual('docChartMeses', meses, estado.filtroMeses);
            if (!grafica) {
                mostrarFalloGrafica('docChartMeses');
            }
        }
    }

    function render() {
        G.destruir();

        let html = '';

        if (estado.vista === 'totales') {
            html = C.tarjetas(datos);
        } else if (estado.vista === 'meses') {
            html = C.tarjetas(datos) + C.seccionMeses(datos, estado.filtroMeses);
        } else if (estado.vista === 'mes') {
            const mes = obtenerMes(estado.mes);
            if (mes) {
                html = C.detalleMes(datos, mes, estado.filtro, estado.detalle, estado.pagina);
            } else {
                estado.vista = 'meses';
                html = C.tarjetas(datos) + C.seccionMeses(datos, estado.filtroMeses);
            }
        } else if (estado.vista === 'unidad') {
            const mes = obtenerMes(estado.mes);
            if (mes) {
                html = C.detalleUnidad(datos, mes, estado.unidadId, estado.detalle, estado.pagina);
            } else {
                estado.vista = 'meses';
                html = C.tarjetas(datos) + C.seccionMeses(datos, estado.filtroMeses);
            }
        } else if (estado.vista === 'banco') {
            const banco = obtenerBanco(estado.bancoId);
            if (banco) {
                html = C.detalleBanco(datos, banco);
            } else {
                estado.vista = 'meses';
                html = C.tarjetas(datos) + C.seccionMeses(datos, estado.filtroMeses);
            }
        }

        contenido.innerHTML = html;
        renderMigas();
        actualizarBuscador();
        actualizarBancoActivo();

        if (estado.vista === 'meses' || estado.vista === 'totales') {
            contenido.querySelectorAll('[data-accion="abrir-meses"]').forEach(function (boton) {
                boton.setAttribute('aria-expanded', estado.vista === 'meses' ? 'true' : 'false');
            });
        }

        dibujarGraficas();
    }

    function irAMeses() {
        estado.vista = 'meses';
        estado.mes = null;
        estado.unidadId = null;
        estado.bancoId = null;
        estado.detalle = null;
        estado.pagina = 1;
        render();
    }

    function irAMes(numero) {
        estado.vista = 'mes';
        estado.mes = Number(numero);
        estado.unidadId = null;
        estado.bancoId = null;
        estado.detalle = null;
        estado.pagina = 1;
        render();
    }

    function irAUnidad(numeroMes, unidadId) {
        estado.vista = 'unidad';
        estado.mes = Number(numeroMes);
        estado.unidadId = unidadId;
        estado.bancoId = null;
        estado.detalle = 'viajes';
        estado.pagina = 1;
        render();
    }

    function manejarClickContenido(evento) {
        const accion = evento.target.closest('[data-accion]');
        if (accion) {
            const nombre = accion.getAttribute('data-accion');
            if (nombre === 'abrir-meses') {
                irAMeses();
                return;
            }
            if (nombre === 'colapsar-meses') {
                estado.vista = 'totales';
                render();
                return;
            }
            if (nombre === 'ver-viajes') {
                estado.detalle = 'viajes';
                estado.pagina = 1;
                render();
                return;
            }
            if (nombre === 'ver-gastos') {
                estado.detalle = 'gastos';
                estado.pagina = 1;
                render();
                return;
            }
            if (nombre === 'ver-unidades') {
                estado.detalle = null;
                estado.pagina = 1;
                render();
                return;
            }
            if (nombre === 'pagina') {
                const pagina = Number(accion.getAttribute('data-pagina') || 1);
                estado.pagina = pagina > 0 ? pagina : 1;
                render();
                return;
            }
        }

        const fila = evento.target.closest('[data-nivel]');
        if (fila) {
            const nivel = fila.getAttribute('data-nivel');
            if (nivel === 'mes') {
                irAMes(fila.getAttribute('data-mes'));
                return;
            }
            if (nivel === 'unidad') {
                irAUnidad(fila.getAttribute('data-mes'), fila.getAttribute('data-unidad'));
            }
        }
    }

    function manejarClickMigas(evento) {
        const boton = evento.target.closest('[data-crumb]');
        if (!boton) {
            return;
        }

        const destino = boton.getAttribute('data-crumb');
        if (destino === 'meses') {
            irAMeses();
        } else if (destino === 'mes') {
            estado.vista = 'mes';
            estado.unidadId = null;
            estado.detalle = null;
            estado.pagina = 1;
            render();
        }
    }

    function manejarCambioFiltro(evento) {
        const objetivo = evento.target;
        if (!objetivo || !objetivo.matches || !objetivo.matches('[data-filtro-meses]')) {
            return;
        }

        estado.filtroMeses = objetivo.value === 'toneladas' ? 'toneladas' : 'ingresos-gastos';
        render();
    }

    function manejarBusqueda(evento) {
        estado.filtro = evento.target.value || '';
        estado.pagina = 1;
        if (estado.vista === 'mes') {
            render();
        }
    }

    function aplicarMonedaPanel(moneda) {
        if (!panel) {
            return;
        }

        estado.panelMoneda = moneda === 'usd' ? 'usd' : 'bs';

        panel.querySelectorAll('[data-panel-moneda]').forEach(function (boton) {
            const activo = boton.getAttribute('data-panel-moneda') === estado.panelMoneda;
            boton.classList.toggle('activo', activo);
            boton.setAttribute('aria-pressed', activo ? 'true' : 'false');
        });

        panel.querySelectorAll('[data-panel-monto]').forEach(function (elemento) {
            const valor = elemento.getAttribute(estado.panelMoneda === 'usd' ? 'data-usd' : 'data-bs');
            elemento.textContent = (estado.panelMoneda === 'usd' ? '$us ' : 'Bs ') + (valor || '0,00');
        });

        panel.querySelectorAll('[data-panel-detalle]').forEach(function (elemento) {
            elemento.hidden = elemento.getAttribute('data-panel-detalle') !== estado.panelMoneda;
        });
    }

    function manejarClickPanel(evento) {
        const botonMoneda = evento.target.closest('[data-panel-moneda]');
        if (botonMoneda) {
            aplicarMonedaPanel(botonMoneda.getAttribute('data-panel-moneda'));
            return;
        }

        const botonBanco = evento.target.closest('[data-banco-id]');
        if (botonBanco) {
            const bancoId = botonBanco.getAttribute('data-banco-id');
            if (bancoId) {
                estado.vista = 'banco';
                estado.bancoId = bancoId;
                estado.detalle = null;
                estado.pagina = 1;
                render();
            }
        }
    }

    function iniciar() {
        const fuente = document.getElementById('doc-datos');
        contenido = document.getElementById('docContenido');
        migas = document.getElementById('docMigas');
        buscador = document.getElementById('docBuscar');
        panel = document.getElementById('docPanel');

        if (!fuente || !contenido) {
            return;
        }

        try {
            datos = JSON.parse(fuente.textContent || '{}');
        } catch (error) {
            contenido.innerHTML = '<section class="doc-seccion"><div class="doc-vacio">No se pudieron leer los datos del tablero.</div></section>';
            return;
        }

        contenido.addEventListener('click', manejarClickContenido);
        contenido.addEventListener('change', manejarCambioFiltro);
        if (migas) {
            migas.addEventListener('click', manejarClickMigas);
        }
        if (buscador) {
            buscador.addEventListener('input', manejarBusqueda);
        }
        if (panel) {
            panel.addEventListener('click', manejarClickPanel);
        }

        aplicarMonedaPanel('bs');
        render();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', iniciar);
    } else {
        iniciar();
    }
})();
