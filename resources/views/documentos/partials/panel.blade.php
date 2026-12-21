@php
    $panel = $datos['panel'] ?? [];
    $cajas = $panel['cajas_bancos'] ?? ['bs' => 0, 'usd' => 0, 'detalle' => []];
    $porPagar = $panel['cuentas_por_pagar'] ?? ['cantidad' => 0, 'bs' => 0, 'usd' => 0];
    $porFacturar = $panel['fletes_por_facturar'] ?? ['cantidad' => 0, 'bs' => 0, 'usd' => 0];

    $fmt = static fn ($n): string => number_format((float) $n, 2, ',', '.');
    $detalleBs = array_values(array_filter($cajas['detalle'] ?? [], static fn ($c): bool => ($c['moneda'] ?? 'BOB') !== 'USD'));
    $detalleUsd = array_values(array_filter($cajas['detalle'] ?? [], static fn ($c): bool => ($c['moneda'] ?? 'BOB') === 'USD'));
@endphp

<aside class="doc-panel" id="docPanel" aria-label="Panel financiero">
    <div class="doc-panel-cabecera">
        <div>
            <span class="doc-panel-kicker">Resumen financiero</span>
            <h2>Cajas y bancos</h2>
        </div>
    </div>

    {{-- 1. Saldo total y cuentas bancarias --}}
    <div class="doc-panel-grupo">
        <span class="doc-panel-label">Saldo total</span>
        <strong
            class="doc-panel-total doc-num"
            data-panel-monto="cajas"
            data-bs="{{ $fmt($cajas['bs']) }}"
            data-usd="{{ $fmt($cajas['usd']) }}"
        >Bs {{ $fmt($cajas['bs']) }}</strong>

        <div class="doc-panel-detalle" data-panel-detalle="bs">
            @forelse ($detalleBs as $cuenta)
                <button type="button" class="doc-panel-cuenta doc-panel-cuenta-btn" data-banco-id="{{ $cuenta['id'] ?? '' }}" aria-label="Ver ingresos mensuales de {{ $cuenta['nombre'] }}">
                    <span>
                        <strong>{{ $cuenta['nombre'] }}</strong>
                        @if (!empty($cuenta['tipo']))
                            <small>{{ $cuenta['tipo'] }}</small>
                        @endif
                    </span>
                    <span class="doc-num">Bs {{ $fmt($cuenta['saldo']) }}</span>
                </button>
            @empty
                <p class="doc-panel-vacio">Sin cuentas en bolivianos.</p>
            @endforelse
        </div>

        <div class="doc-panel-detalle" data-panel-detalle="usd" hidden>
            @forelse ($detalleUsd as $cuenta)
                <button type="button" class="doc-panel-cuenta doc-panel-cuenta-btn" data-banco-id="{{ $cuenta['id'] ?? '' }}" aria-label="Ver ingresos mensuales de {{ $cuenta['nombre'] }}">
                    <span>
                        <strong>{{ $cuenta['nombre'] }}</strong>
                        @if (!empty($cuenta['tipo']))
                            <small>{{ $cuenta['tipo'] }}</small>
                        @endif
                    </span>
                    <span class="doc-num">$us {{ $fmt($cuenta['saldo']) }}</span>
                </button>
            @empty
                <p class="doc-panel-vacio">Sin cuentas en dólares.</p>
            @endforelse
        </div>
    </div>

    {{-- 2. Cuentas por pagar y fletes por facturar --}}
    <div class="doc-panel-grupo">
        <div class="doc-panel-item">
            <span class="doc-panel-label">Cuentas por pagar</span>
            <strong class="doc-panel-monto doc-num">Bs {{ $fmt($porPagar['bs']) }}</strong>
            <strong class="doc-panel-monto doc-panel-monto-usd doc-num">$us {{ $fmt($porPagar['usd']) }}</strong>
            <small>{{ $porPagar['cantidad'] }} {{ $porPagar['cantidad'] === 1 ? 'obligación a crédito' : 'obligaciones a crédito' }}</small>
        </div>

        <div class="doc-panel-item">
            <span class="doc-panel-label">Fletes por facturar</span>
            <strong class="doc-panel-monto doc-num">Bs {{ $fmt($porFacturar['bs']) }}</strong>
            <strong class="doc-panel-monto doc-panel-monto-usd doc-num">$us {{ $fmt($porFacturar['usd']) }}</strong>
            <small>{{ $porFacturar['cantidad'] }} {{ $porFacturar['cantidad'] === 1 ? 'flete pendiente' : 'fletes pendientes' }}</small>
        </div>
    </div>
</aside>
