(function () {
    'use strict';

    const colores = {
        navy: '#1B2340',
        bg: '#FFFFFF',
        bs: '#2A5BFF',
        usd: '#E0A100',
        coral: '#FF8A5B',
        pos: '#0F766E',
        neg: '#B42318',
        muted: '#6B7594',
        grid: 'rgba(27, 35, 64, 0.08)',
    };

    const formatoNumero = new Intl.NumberFormat('es-BO', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

    function numero(valor, decimales) {
        const n = Number(valor);
        if (!Number.isFinite(n)) {
            return '0,00';
        }
        if (typeof decimales === 'number') {
            return new Intl.NumberFormat('es-BO', {
                minimumFractionDigits: decimales,
                maximumFractionDigits: decimales,
            }).format(n);
        }
        return formatoNumero.format(n);
    }

    function bs(valor) {
        return 'Bs ' + numero(valor);
    }

    function usd(valor) {
        return '$us ' + numero(valor);
    }

    function entero(valor) {
        const n = Number(valor);
        return Number.isFinite(n) ? new Intl.NumberFormat('es-BO').format(n) : '0';
    }

    function moneda(valor, tipo) {
        return tipo === 'bs' ? bs(valor) : usd(valor);
    }

    function escaparHtml(texto) {
        return String(texto ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function normalizar(texto) {
        return String(texto ?? '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .trim();
    }

    function claseDiferencia(valor) {
        return Number(valor) >= 0 ? 'doc-pos' : 'doc-neg';
    }

    function prefiereMovimientoReducido() {
        return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    window.DocUtilidades = {
        colores: colores,
        numero: numero,
        entero: entero,
        bs: bs,
        usd: usd,
        moneda: moneda,
        escaparHtml: escaparHtml,
        normalizar: normalizar,
        claseDiferencia: claseDiferencia,
        prefiereMovimientoReducido: prefiereMovimientoReducido,
    };
})();
