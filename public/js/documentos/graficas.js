(function () {
    'use strict';

    const U = window.DocUtilidades;
    let grafica = null;

    function destruir() {
        if (grafica) {
            grafica.destroy();
            grafica = null;
        }
    }

    function opcionesBase() {
        const reducido = U.prefiereMovimientoReducido();

        return {
            responsive: true,
            maintainAspectRatio: false,
            animation: reducido ? false : { duration: 350 },
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        boxWidth: 9,
                        padding: 14,
                        color: '#4A5475',
                        font: { family: "'Plus Jakarta Sans', system-ui, sans-serif", size: 12, weight: '600' },
                    },
                },
                tooltip: {
                    backgroundColor: U.colores.navy,
                    titleColor: '#FFD23F',
                    bodyColor: '#FFFFFF',
                    padding: 10,
                    cornerRadius: 8,
                    titleFont: { family: "'Plus Jakarta Sans', system-ui, sans-serif", size: 12, weight: '700' },
                    bodyFont: { family: "'Plus Jakarta Sans', system-ui, sans-serif", size: 12 },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        color: U.colores.muted,
                        font: { family: "'Plus Jakarta Sans', system-ui, sans-serif", size: 11, weight: '600' },
                    },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: U.colores.grid },
                    border: { display: false },
                    ticks: {
                        color: U.colores.muted,
                        font: { family: "'Plus Jakarta Sans', system-ui, sans-serif", size: 11 },
                    },
                },
            },
        };
    }

    function crear(canvasId, config) {
        if (typeof window.Chart === 'undefined') {
            return null;
        }

        const canvas = document.getElementById(canvasId);
        if (!canvas) {
            return null;
        }

        window.Chart.defaults.font.family = "'Plus Jakarta Sans', system-ui, sans-serif";
        window.Chart.defaults.color = '#4A5475';

        destruir();
        grafica = new window.Chart(canvas, config);

        return grafica;
    }

    function mensual(canvasId, meses, filtro) {
        const opciones = opcionesBase();

        if (filtro === 'toneladas') {
            opciones.plugins.legend.display = false;
            opciones.scales.y.title = { display: true, text: 'Toneladas (t)', color: U.colores.pos, font: { size: 11, weight: '700' } };
            opciones.plugins.tooltip.callbacks = {
                label: function (contexto) {
                    return 'Toneladas: ' + U.numero(contexto.parsed.y) + ' t';
                },
            };

            return crear(canvasId, {
                type: 'bar',
                data: {
                    labels: meses.map(function (m) { return m.nombre; }),
                    datasets: [
                        {
                            label: 'Toneladas',
                            data: meses.map(function (m) { return Number(m.toneladas || 0); }),
                            backgroundColor: U.colores.pos,
                            borderRadius: 6,
                            maxBarThickness: 34,
                        },
                    ],
                },
                options: opciones,
            });
        }

        const simbolo = { bs: 'Bs', usd: '$us' };

        opciones.scales.y.title = { display: true, text: 'Bs', color: U.colores.bs, font: { size: 11, weight: '700' } };
        opciones.scales.y1 = {
            beginAtZero: true,
            position: 'right',
            grid: { drawOnChartArea: false },
            border: { display: false },
            title: { display: true, text: '$us', color: U.colores.usd, font: { size: 11, weight: '700' } },
            ticks: {
                color: U.colores.muted,
                font: { family: "'Plus Jakarta Sans', system-ui, sans-serif", size: 11 },
            },
        };
        opciones.plugins.tooltip.callbacks = {
            label: function (contexto) {
                const tipo = contexto.dataset.yAxisID === 'y1' ? 'usd' : 'bs';
                return contexto.dataset.label + ': ' + simbolo[tipo] + ' ' + U.numero(contexto.parsed.y);
            },
        };

        return crear(canvasId, {
            type: 'bar',
            data: {
                labels: meses.map(function (m) { return m.nombre; }),
                datasets: [
                    {
                        type: 'bar',
                        label: 'Ingresos Bs',
                        data: meses.map(function (m) { return Number(m.ingresos_bs); }),
                        backgroundColor: U.colores.bs,
                        borderRadius: 6,
                        maxBarThickness: 30,
                        yAxisID: 'y',
                        order: 3,
                    },
                    {
                        type: 'bar',
                        label: 'Gastos Bs',
                        data: meses.map(function (m) { return Number(m.gastos_bs); }),
                        backgroundColor: U.colores.coral,
                        borderRadius: 6,
                        maxBarThickness: 30,
                        yAxisID: 'y',
                        order: 3,
                    },
                    {
                        type: 'line',
                        label: 'Ingresos $us',
                        data: meses.map(function (m) { return Number(m.ingresos_usd); }),
                        borderColor: U.colores.usd,
                        backgroundColor: U.colores.usd,
                        borderWidth: 2.5,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        tension: 0.35,
                        yAxisID: 'y1',
                        order: 1,
                    },
                    {
                        type: 'line',
                        label: 'Gastos $us',
                        data: meses.map(function (m) { return Number(m.gastos_usd); }),
                        borderColor: U.colores.neg,
                        backgroundColor: U.colores.neg,
                        borderWidth: 2.5,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        tension: 0.35,
                        yAxisID: 'y1',
                        order: 1,
                    },
                ],
            },
            options: opciones,
        });
    }

    function ingresosGastosUnidad(canvasId, unidades) {
        const opciones = opcionesBase();

        opciones.scales.y.title = { display: true, text: 'Bs', color: U.colores.bs, font: { size: 11, weight: '700' } };
        opciones.plugins.tooltip.callbacks = {
            label: function (contexto) {
                return contexto.dataset.label + ': Bs ' + U.numero(contexto.parsed.y);
            },
        };

        return crear(canvasId, {
            type: 'bar',
            data: {
                labels: unidades.map(function (u) { return u.placa; }),
                datasets: [
                    {
                        label: 'Ingresos',
                        data: unidades.map(function (u) { return Number(u.ingresos_bs || 0); }),
                        backgroundColor: U.colores.bs,
                        borderRadius: 6,
                        maxBarThickness: 26,
                    },
                    {
                        label: 'Gastos',
                        data: unidades.map(function (u) { return Number(u.gastos_bs || 0); }),
                        backgroundColor: U.colores.coral,
                        borderRadius: 6,
                        maxBarThickness: 26,
                    },
                ],
            },
            options: opciones,
        });
    }

    function diferenciasMes(canvasId, unidades) {
        const opciones = opcionesBase();
        const datos = unidades.map(function (u) { return Number(u.diferencia_usd); });
        const colores = datos.map(function (valor) {
            return valor >= 0 ? U.colores.pos : U.colores.neg;
        });

        opciones.plugins.legend.display = false;
        opciones.scales.y.title = { display: true, text: 'Diferencia ($us)', color: U.colores.muted, font: { size: 11, weight: '700' } };
        opciones.plugins.tooltip.callbacks = {
            title: function (items) {
                return items.length ? items[0].label : '';
            },
            label: function (contexto) {
                return 'Diferencia: $us ' + U.numero(contexto.parsed.y);
            },
        };

        return crear(canvasId, {
            type: 'bar',
            data: {
                labels: unidades.map(function (u) { return u.placa; }),
                datasets: [
                    {
                        label: 'Diferencia $us',
                        data: datos,
                        backgroundColor: colores,
                        borderColor: colores,
                        borderWidth: 1,
                        borderRadius: 6,
                        maxBarThickness: 46,
                    },
                ],
            },
            options: opciones,
        });
    }

    function rutasUnidad(canvasId, rutas, moneda) {
        const opciones = opcionesBase();
        const esUsd = moneda === 'usd';
        const simbolo = esUsd ? '$us' : 'Bs';
        const ingresos = rutas.map(function (r) { return Number(esUsd ? r.monto_usd : r.monto_bs); });
        const gastos = rutas.map(function (r) { return Number(esUsd ? r.gastos_usd : r.gastos_bs); });

        opciones.scales.y.title = { display: true, text: simbolo, color: esUsd ? U.colores.usd : U.colores.bs, font: { size: 11, weight: '700' } };
        opciones.plugins.tooltip.callbacks = {
            label: function (contexto) {
                return contexto.dataset.label + ': ' + simbolo + ' ' + U.numero(contexto.parsed.y);
            },
        };

        return crear(canvasId, {
            type: 'bar',
            data: {
                labels: rutas.map(function (r) { return r.ruta; }),
                datasets: [
                    {
                        label: 'Ingresos',
                        data: ingresos,
                        backgroundColor: U.colores.bs,
                        borderRadius: 6,
                        maxBarThickness: 46,
                    },
                    {
                        label: 'Gastos',
                        data: gastos,
                        backgroundColor: U.colores.coral,
                        borderRadius: 6,
                        maxBarThickness: 46,
                    },
                ],
            },
            options: opciones,
        });
    }

    window.DocGraficas = {
        destruir: destruir,
        mensual: mensual,
        ingresosGastosUnidad: ingresosGastosUnidad,
        diferenciasMes: diferenciasMes,
        rutasUnidad: rutasUnidad,
    };
})();
