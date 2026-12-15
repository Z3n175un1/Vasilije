@extends('layouts.master')

@section('title', 'Repartición de Gastos')

@push('styles')
<style>
    .rep-tabs { display:flex; border:4px solid var(--line); background:#fff; }
    .rep-tab {
        flex:1; border:none; border-right:4px solid var(--line); padding:14px 10px;
        font-weight:800; font-size:.92rem; background:#fff; color:var(--ink); transition:all .18s;
    }
    .rep-tab:last-child { border-right:none; }
    .rep-tab.active { background:var(--primary); color:#fff; }
    .reparto-card { border:4px solid var(--line); background:#fff; }
    .reparto-card-header { background:var(--primary); color:#fff; padding:14px 18px; }
    .reparto-table { width:100%; border-collapse:collapse; }
    .reparto-table th {
        background:var(--primary); color:#fff; font-size:.78rem; text-transform:uppercase;
        letter-spacing:.5px; padding:9px 8px; border:2px solid var(--line-strong); text-align:left;
    }
    .reparto-table td { padding:7px 8px; border:1px solid var(--line); vertical-align:middle; }
    .reparto-form label { font-weight:800; font-size:.78rem; text-transform:uppercase; letter-spacing:.4px; }
    .reparto-form .form-control, .reparto-form .form-select {
        border-radius:8px; border:3px solid var(--line-strong); font-weight:700;
    }
    .chip-total { padding:8px 14px; border:3px solid var(--line-strong); font-weight:800; }
    .chip-ok { background:var(--mint); color:var(--success); }
    .chip-bad { background:var(--coral-soft); color:var(--danger); }
    .modo-btn { border:3px solid var(--line-strong); background:#fff; font-weight:800; padding:9px 14px; }
    .modo-btn.active { background:var(--sun); }
    .camion-item { border:3px solid var(--line-strong); background:#fff; padding:10px 12px; }
    .camion-item.seleccionado { background:var(--sun-soft); }
    .stat-card { border:4px solid var(--line); background:#fff; padding:14px 16px; }
    .stat-card .label { font-size:.72rem; font-weight:800; text-transform:uppercase; letter-spacing:.5px; color:var(--muted); }
    .stat-card .value { font-size:1.35rem; font-weight:900; }
    .pago-badge { font-size:.72rem; padding:5px 9px; border:2px solid var(--line-strong); font-weight:800; }
    .pago-pagado { background:var(--mint); color:var(--success); }
    .pago-pendiente { background:var(--sun-soft); color:#8a6d00; }
    .saldo-pos { color:var(--success); }
    .saldo-neg { color:var(--danger); }
</style>
@endpush

@section('content')
<div class="main-container w-full">
    <header class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3 bg-white text-black p-4 rounded-3 shadow-heavy">
        <div class="header-decoration">
            <h1 class="fs-title mb-0 text-black">REPARTICIÓN DE GASTOS</h1>
            <p class="font-bold small text-black uppercase mb-0">
                Cuotas, camiones y saldo neto por unidad
            </p>
        </div>
        <a href="{{ route('gastos-generales.index') }}"
           class="btn-bento btn-bento-outline py-1 px-3 fs-mid font-bold rounded-3 text-decoration-none">
            <i class="fas fa-file-invoice-dollar me-1"></i> VER GASTOS
        </a>
    </header>

    @if(session('success'))
        <div class="alert fw-bold" style="border:3px solid var(--success);background:var(--mint);color:var(--success);">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert fw-bold" style="border:3px solid var(--danger);background:var(--coral-soft);color:var(--danger);">
            <i class="fas fa-triangle-exclamation me-2"></i>{{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert fw-bold" style="border:3px solid var(--danger);background:var(--coral-soft);color:var(--danger);">
            <i class="fas fa-triangle-exclamation me-2"></i>Revise los datos del reparto:
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- PESTAÑAS --}}
    <div class="rep-tabs mb-4">
        <button type="button" class="rep-tab active" id="repTabBtnReparticiones" onclick="switchRepTab('reparticiones')">
            <i class="fas fa-diagram-project me-1"></i> REPARTICIONES
        </button>
        <button type="button" class="rep-tab" id="repTabBtnGastos" onclick="switchRepTab('gastos')">
            <i class="fas fa-truck me-1"></i> REP. GASTOS
        </button>
        <button type="button" class="rep-tab" id="repTabBtnIngreso" onclick="switchRepTab('ingreso')">
            <i class="fas fa-scale-balanced me-1"></i> REP. INGRESO
        </button>
    </div>

    {{-- ==================== TAB 1: REPARTICIONES ==================== --}}
    <div id="repTabReparticiones">
        <div class="row g-4">
            <div class="col-xl-5">
                <div class="reparto-card">
                    <div class="reparto-card-header d-flex align-items-center gap-2">
                        <i class="fas fa-diagram-project"></i>
                        <span class="fw-bold fs-5">NUEVO REPARTO</span>
                    </div>
                    <form method="POST" action="{{ route('reparticion.store') }}" class="reparto-form p-3" id="formReparto">
                        @csrf

                        <div class="mb-3">
                            <label class="d-block mb-1">GASTO A REPARTIR (opcional)</label>
                            <select name="id_gasto_general" id="repartoGasto" class="form-select" onchange="cargarGastoReparto()">
                                <option value="">— REPARTO MANUAL (sin gasto registrado) —</option>
                                @foreach($gastos as $g)
                                    <option value="{{ $g->id_gasto_general }}"
                                            data-concepto="{{ $g->concepto }}"
                                            data-monto="{{ $g->monto }}"
                                            data-documento="{{ $g->nro_documento }}">
                                        {{ $g->nro_documento }} · {{ \Illuminate\Support\Str::limit($g->concepto, 40) }} · Bs. {{ number_format((float) $g->monto, 2, ',', '.') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="d-block mb-1">CONCEPTO <span class="text-danger">*</span></label>
                            <input type="text" name="concepto" id="repartoConcepto" class="form-control"
                                   value="{{ old('concepto') }}" maxlength="255" placeholder="SERVICIO / GASTO A REPARTIR">
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-6">
                                <label class="d-block mb-1">FECHA <span class="text-danger">*</span></label>
                                <input type="date" name="fecha" class="form-control"
                                       value="{{ old('fecha', date('Y-m-d')) }}" required>
                            </div>
                            <div class="col-6">
                                <label class="d-block mb-1">MONTO TOTAL (Bs) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0.01" name="monto_total" id="repartoMonto"
                                       class="form-control" value="{{ old('monto_total') }}" placeholder="0.00">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="d-block mb-2">¿CÓMO SE REPARTE?</label>
                            <div class="d-flex gap-2">
                                <button type="button" class="modo-btn active" id="modoCuotasBtn" onclick="setModoReparto('cuotas')">
                                    <i class="fas fa-list-ol me-1"></i> CUOTAS / DESTINOS
                                </button>
                                <button type="button" class="modo-btn" id="modoCamionesBtn" onclick="setModoReparto('camiones')">
                                    <i class="fas fa-truck me-1"></i> A CAMIONES
                                </button>
                            </div>
                        </div>

                        {{-- MODO CUOTAS --}}
                        <div id="seccionCuotas">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="mb-0">CUOTAS / DESTINOS <span class="text-danger">*</span></label>
                                <button type="button" class="btn btn-sm fw-bold" style="border:3px solid var(--line-strong);background:var(--sun);"
                                        onclick="agregarCuotaReparto()">
                                    <i class="fas fa-plus me-1"></i> AGREGAR
                                </button>
                            </div>

                            <div class="table-responsive mb-3" style="border:3px solid var(--line-strong);">
                                <table class="reparto-table mb-0">
                                    <thead>
                                        <tr>
                                            <th style="width:52%;">DESTINO / CUOTA</th>
                                            <th style="width:34%;">MONTO (Bs)</th>
                                            <th style="width:14%;"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="cuotasReparto">
                                        @for($i = 0; $i < 2; $i++)
                                            <tr>
                                                <td><input type="text" name="detalles[{{ $i }}][destino]" class="form-control" maxlength="255" placeholder="Ej: CUOTA 1 - SERVICIO X"></td>
                                                <td><input type="number" step="0.01" min="0.01" name="detalles[{{ $i }}][monto]" class="form-control cuota-monto" placeholder="0.00"></td>
                                                <td class="text-center"><button type="button" class="btn btn-sm fw-bold" style="background:var(--coral);color:#fff;border:2px solid var(--line-strong);" onclick="quitarCuotaReparto(this)"><i class="fas fa-trash"></i></button></td>
                                            </tr>
                                        @endfor
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- MODO CAMIONES --}}
                        <div id="seccionCamiones" style="display:none;">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <label class="mb-0">CAMIONES (PLACAS)</label>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-sm fw-bold" style="border:3px solid var(--line-strong);background:var(--sun);"
                                            onclick="repartirATodosCamiones()">
                                        <i class="fas fa-users me-1"></i> ¿REPARTIR A TODOS LOS CAMIONES?
                                    </button>
                                    <button type="button" class="btn btn-sm fw-bold" style="border:3px solid var(--line-strong);background:#fff;"
                                            onclick="distribuirCamionesEquitativo()">
                                        <i class="fas fa-scale-balanced me-1"></i> EQUITATIVO
                                    </button>
                                </div>
                            </div>

                            <div class="d-flex flex-column gap-2 mb-3" style="max-height:320px;overflow:auto;">
                                @forelse($vehiculos as $v)
                                    <div class="camion-item d-flex justify-content-between align-items-center gap-2" id="camionItem{{ $v->id_vehiculo }}">
                                        <label class="d-flex align-items-center gap-2 mb-0" style="cursor:pointer;">
                                            <input type="checkbox" class="form-check-input camion-check" style="width:22px;height:22px;border:2px solid var(--line-strong);"
                                                   data-id="{{ $v->id_vehiculo }}" onchange="toggleCamionReparto(this)">
                                            <span class="fw-bold font-monospace">{{ $v->placa_vehiculo }}</span>
                                            <span class="small" style="color:var(--muted);">{{ $v->marca }} {{ $v->modelo }}</span>
                                        </label>
                                        <input type="number" step="0.01" min="0.01" class="form-control camion-monto"
                                               name="detalles[v{{ $v->id_vehiculo }}][monto]" disabled
                                               style="max-width:150px;" placeholder="0.00">
                                        <input type="hidden" name="detalles[v{{ $v->id_vehiculo }}][id_vehiculo]" value="{{ $v->id_vehiculo }}" disabled>
                                    </div>
                                @empty
                                    <div class="alert fw-bold mb-0" style="border:3px solid var(--line);">No hay camiones activos.</div>
                                @endforelse
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <span class="chip-total" id="chipTotalCuotas">CUOTAS: Bs. 0.00</span>
                            <span class="chip-total chip-bad" id="chipFaltante">FALTANTE: Bs. 0.00</span>
                        </div>

                        <div class="mb-3">
                            <label class="d-block mb-1">OBSERVACIONES</label>
                            <textarea name="observaciones" class="form-control" rows="2" maxlength="2000" placeholder="OBSERVACIONES...">{{ old('observaciones') }}</textarea>
                        </div>

                        <button type="submit" class="btn w-100 fw-bold" style="background:var(--primary);color:#fff;border:4px solid var(--line);padding:12px;">
                            <i class="fas fa-save me-1"></i> GUARDAR REPARTO
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-xl-7">
                <div class="reparto-card">
                    <div class="reparto-card-header d-flex justify-content-between align-items-center">
                        <span class="fw-bold fs-5"><i class="fas fa-list me-2"></i>REPARTOS REGISTRADOS</span>
                        <span class="badge" style="background:#fff;color:var(--primary);font-size:.9rem;">{{ $repartos->count() }}</span>
                    </div>

                    <div class="p-3">
                        @forelse($repartos as $r)
                            @php
                                $filas = $detalles[$r->id_reparto] ?? collect();
                                $pagadas = $filas->where('estado_pago', 'PAGADO')->count();
                            @endphp
                            <div class="mb-3" style="border:3px solid var(--line-strong);">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3" style="background:var(--surface);">
                                    <div class="d-flex flex-column">
                                        <span class="fw-bold fs-6">{{ $r->concepto }}</span>
                                        <span class="small fw-bold" style="color:var(--muted);">
                                            {{ $r->fecha }} ·
                                            {{ $r->gasto_documento ? 'GASTO ' . $r->gasto_documento : 'SIN GASTO VINCULADO' }}
                                            @if($r->creado_por_nombre) · {{ $r->creado_por_nombre }} @endif
                                            · PAGADAS {{ $pagadas }}/{{ $filas->count() }}
                                        </span>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge px-3 py-2" style="background:var(--primary);color:#fff;font-size:.95rem;">
                                            Bs. {{ number_format((float) $r->monto_total, 2, ',', '.') }}
                                        </span>
                                        <button type="button" class="btn btn-sm fw-bold" style="border:3px solid var(--line-strong);background:#fff;"
                                                onclick="toggleReparto({{ $r->id_reparto }})">
                                            <i class="fas fa-eye me-1"></i> VER
                                        </button>
                                        @can('eliminar', 'gastos_generales')
                                            <form method="POST" action="{{ route('reparticion.destroy', $r->id_reparto) }}"
                                                  onsubmit="return confirm('¿Eliminar este reparto? El gasto no se modifica.');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-sm fw-bold" style="background:var(--danger);color:#fff;border:2px solid var(--line-strong);">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </div>

                                <div id="repartoDetalle{{ $r->id_reparto }}" style="display:none;padding:0 12px 12px;">
                                    <table class="reparto-table mt-2">
                                        <thead>
                                            <tr>
                                                <th>DESTINO / CUOTA</th>
                                                <th style="text-align:right;">MONTO (Bs)</th>
                                                <th style="text-align:right;">%</th>
                                                <th style="text-align:center;">PAGO</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($filas as $d)
                                                <tr>
                                                    <td class="fw-bold">
                                                        {{ $d->destino }}
                                                        @if($d->placa_vehiculo)
                                                            <span class="badge ms-1" style="background:var(--primary);color:#fff;border:2px solid var(--line-strong);">CAMION</span>
                                                        @endif
                                                        @if($d->observaciones)
                                                            <div class="small" style="color:var(--muted);">{{ $d->observaciones }}</div>
                                                        @endif
                                                    </td>
                                                    <td class="fw-bold" style="text-align:right;">{{ number_format((float) $d->monto, 2, ',', '.') }}</td>
                                                    <td class="fw-bold" style="text-align:right;">
                                                        {{ (float) $r->monto_total > 0 ? number_format(((float) $d->monto / (float) $r->monto_total) * 100, 1) : '0.0' }}%
                                                    </td>
                                                    <td class="text-center">
                                                        @if(strtoupper((string) $d->estado_pago) === 'PAGADO')
                                                            <span class="pago-badge pago-pagado d-inline-block mb-1"><i class="fas fa-check me-1"></i>PAGADO</span>
                                                            @if($d->fecha_pago)
                                                                <div class="small" style="color:var(--muted);">{{ \Carbon\Carbon::parse($d->fecha_pago)->format('d/m/Y H:i') }}</div>
                                                            @endif
                                                        @else
                                                            <span class="pago-badge pago-pendiente d-inline-block mb-1">PENDIENTE</span>
                                                        @endif
                                                        <form method="POST" action="{{ route('reparticion.detalle.pagar', $d->id_detalle) }}" class="mt-1">
                                                            @csrf @method('PATCH')
                                                            <button type="submit" class="btn btn-sm fw-bold w-100"
                                                                    style="border:2px solid var(--line-strong);background:{{ strtoupper((string) $d->estado_pago) === 'PAGADO' ? '#fff' : 'var(--success)' }};color:{{ strtoupper((string) $d->estado_pago) === 'PAGADO' ? 'var(--ink)' : '#fff' }};">
                                                                <i class="fas fa-{{ strtoupper((string) $d->estado_pago) === 'PAGADO' ? 'rotate-left' : 'check' }} me-1"></i>
                                                                {{ strtoupper((string) $d->estado_pago) === 'PAGADO' ? 'REVERTIR' : 'PAGO REALIZADO' }}
                                                            </button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-5">
                                <i class="fas fa-diagram-project" style="font-size:56px;opacity:.2;"></i>
                                <h4 class="mt-3 fw-bold">AÚN NO HAY REPARTOS</h4>
                                <p class="fw-bold small" style="color:var(--muted);">Cree el primero con el formulario de la izquierda.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ==================== TAB 2: REP. GASTOS ==================== --}}
    <div id="repTabGastos" style="display:none;">
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="label">Total repartido a camiones</div>
                    <div class="value" style="color:var(--primary);">Bs. {{ number_format((float) $cuotasCamion->sum('monto'), 2, ',', '.') }}</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="label">Cuotas pendientes</div>
                    <div class="value" style="color:var(--danger);">Bs. {{ number_format((float) $cuotasCamion->where('estado_pago', 'PENDIENTE')->sum('monto'), 2, ',', '.') }}</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="label">Cuotas pagadas</div>
                    <div class="value" style="color:var(--success);">Bs. {{ number_format((float) $cuotasCamion->where('estado_pago', 'PAGADO')->sum('monto'), 2, ',', '.') }}</div>
                </div>
            </div>
        </div>

        <div class="reparto-card">
            <div class="reparto-card-header"><i class="fas fa-truck me-2"></i>GASTOS REPARTIDOS POR CAMIÓN</div>
            <div class="table-responsive p-3">
                <table class="reparto-table">
                    <thead>
                        <tr>
                            <th>FECHA</th>
                            <th>REPARTO / CONCEPTO</th>
                            <th>GASTO</th>
                            <th>PLACA</th>
                            <th style="text-align:right;">MONTO (Bs)</th>
                            <th style="text-align:center;">PAGO</th>
                            <th style="text-align:center;">ACCIÓN</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($cuotasCamion as $c)
                            <tr>
                                <td class="fw-bold">{{ $c->reparto_fecha }}</td>
                                <td class="fw-bold">{{ $c->reparto_concepto }}</td>
                                <td class="fw-bold">{{ $c->gasto_documento ?: '—' }}</td>
                                <td class="fw-bold font-monospace">{{ $c->placa_vehiculo }}</td>
                                <td class="fw-bold" style="text-align:right;">{{ number_format((float) $c->monto, 2, ',', '.') }}</td>
                                <td class="text-center">
                                    @if(strtoupper((string) $c->estado_pago) === 'PAGADO')
                                        <span class="pago-badge pago-pagado">PAGADO</span>
                                    @else
                                        <span class="pago-badge pago-pendiente">PENDIENTE</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <form method="POST" action="{{ route('reparticion.detalle.pagar', $c->id_detalle) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn btn-sm fw-bold"
                                                style="border:2px solid var(--line-strong);background:{{ strtoupper((string) $c->estado_pago) === 'PAGADO' ? '#fff' : 'var(--success)' }};color:{{ strtoupper((string) $c->estado_pago) === 'PAGADO' ? 'var(--ink)' : '#fff' }};">
                                            <i class="fas fa-{{ strtoupper((string) $c->estado_pago) === 'PAGADO' ? 'rotate-left' : 'check' }}"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center py-5 fw-bold">NO HAY CUOTAS ASIGNADAS A CAMIONES</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ==================== TAB 3: REP. INGRESO ==================== --}}
    <div id="repTabIngreso" style="display:none;">
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="label">Ingresos de la flota</div>
                    <div class="value saldo-pos">Bs. {{ number_format((float) $totalesCamiones['ingresos'], 2, ',', '.') }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="label">Gastos de unidad</div>
                    <div class="value saldo-neg">Bs. {{ number_format((float) $totalesCamiones['gastos'], 2, ',', '.') }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="label">Repartos a camiones</div>
                    <div class="value saldo-neg">Bs. {{ number_format((float) $totalesCamiones['repartos'], 2, ',', '.') }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="label">Saldo neto de la flota</div>
                    <div class="value {{ $totalesCamiones['saldo'] >= 0 ? 'saldo-pos' : 'saldo-neg' }}">Bs. {{ number_format((float) $totalesCamiones['saldo'], 2, ',', '.') }}</div>
                </div>
            </div>
        </div>

        <div class="alert fw-bold" style="border:3px solid var(--success);background:var(--mint);color:var(--success);">
            <i class="fas fa-hand-holding-dollar me-2"></i>
            DISPONIBLE PARA SOCIOS (suma de saldos positivos): Bs. {{ number_format((float) $totalesCamiones['socios'], 2, ',', '.') }}
            <div class="small mt-1" style="color:var(--ink);font-weight:600;">
                Cada camión es la base del socio: saldo = ingresos - gastos de la unidad - repartos asignados.
                Los saldos negativos quedan como deuda de la unidad y se compensan antes de repartir.
            </div>
        </div>

        <div class="reparto-card">
            <div class="reparto-card-header"><i class="fas fa-scale-balanced me-2"></i>ESTADO DE CUENTA POR CAMIÓN</div>
            <div class="table-responsive p-3">
                <table class="reparto-table">
                    <thead>
                        <tr>
                            <th>PLACA</th>
                            <th>MARCA / MODELO</th>
                            <th style="text-align:right;">INGRESOS</th>
                            <th style="text-align:right;">GASTOS UNIDAD</th>
                            <th style="text-align:right;">REPARTOS</th>
                            <th style="text-align:right;">SALDO NETO</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($resumenCamiones as $c)
                            <tr>
                                <td class="fw-bold font-monospace">{{ $c->placa_vehiculo }}</td>
                                <td class="fw-bold">{{ trim(($c->marca ?? '') . ' ' . ($c->modelo ?? '')) ?: '—' }}</td>
                                <td class="fw-bold" style="text-align:right;color:var(--success);">{{ number_format((float) $c->ingresos, 2, ',', '.') }}</td>
                                <td class="fw-bold" style="text-align:right;color:var(--danger);">{{ number_format((float) $c->gastos, 2, ',', '.') }}</td>
                                <td class="fw-bold" style="text-align:right;color:var(--danger);">{{ number_format((float) $c->repartos, 2, ',', '.') }}</td>
                                <td class="fw-bold {{ $c->saldo >= 0 ? 'saldo-pos' : 'saldo-neg' }}" style="text-align:right;">
                                    {{ number_format((float) $c->saldo, 2, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-5 fw-bold">NO HAY CAMIONES REGISTRADOS</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr style="background:var(--surface);">
                            <td colspan="2" class="fw-bold">TOTALES</td>
                            <td class="fw-bold" style="text-align:right;">{{ number_format((float) $totalesCamiones['ingresos'], 2, ',', '.') }}</td>
                            <td class="fw-bold" style="text-align:right;">{{ number_format((float) $totalesCamiones['gastos'], 2, ',', '.') }}</td>
                            <td class="fw-bold" style="text-align:right;">{{ number_format((float) $totalesCamiones['repartos'], 2, ',', '.') }}</td>
                            <td class="fw-bold {{ $totalesCamiones['saldo'] >= 0 ? 'saldo-pos' : 'saldo-neg' }}" style="text-align:right;">{{ number_format((float) $totalesCamiones['saldo'], 2, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let cuotaIdx = 2;
let modoReparto = 'cuotas';

function switchRepTab(tab) {
    ['Reparticiones', 'Gastos', 'Ingreso'].forEach(function (nombre) {
        document.getElementById('repTab' + nombre).style.display = 'none';
        document.getElementById('repTabBtn' + nombre).classList.remove('active');
    });
    const id = tab.charAt(0).toUpperCase() + tab.slice(1);
    document.getElementById('repTab' + id).style.display = 'block';
    document.getElementById('repTabBtn' + id).classList.add('active');
}

function setModoReparto(modo) {
    modoReparto = modo;
    const esCuotas = modo === 'cuotas';

    document.getElementById('modoCuotasBtn').classList.toggle('active', esCuotas);
    document.getElementById('modoCamionesBtn').classList.toggle('active', !esCuotas);
    document.getElementById('seccionCuotas').style.display = esCuotas ? 'block' : 'none';
    document.getElementById('seccionCamiones').style.display = esCuotas ? 'none' : 'block';

    document.querySelectorAll('#cuotasReparto input').forEach(i => i.disabled = !esCuotas);
    document.querySelectorAll('#seccionCamiones .camion-check').forEach(c => c.disabled = !esCuotas ? false : true);

    if (!esCuotas) {
        // Al entrar en modo camiones, las cuotas libres se apagan.
        document.querySelectorAll('#cuotasReparto input').forEach(i => i.disabled = true);
    } else {
        document.querySelectorAll('#seccionCamiones .camion-monto, #seccionCamiones input[type="hidden"]').forEach(i => i.disabled = true);
        document.querySelectorAll('#seccionCamiones .camion-check').forEach(c => c.checked = false);
        document.querySelectorAll('.camion-item').forEach(i => i.classList.remove('seleccionado'));
    }

    recalcularReparto();
}

function toggleCamionReparto(chk) {
    const item = chk.closest('.camion-item');
    const monto = item.querySelector('.camion-monto');
    const hidden = item.querySelector('input[type="hidden"]');

    monto.disabled = !chk.checked;
    hidden.disabled = !chk.checked;
    item.classList.toggle('seleccionado', chk.checked);

    if (!chk.checked) monto.value = '';

    recalcularReparto();
}

function repartirATodosCamiones() {
    document.querySelectorAll('#seccionCamiones .camion-check').forEach(function (chk) {
        chk.checked = true;
        const item = chk.closest('.camion-item');
        item.querySelector('.camion-monto').disabled = false;
        item.querySelector('input[type="hidden"]').disabled = false;
        item.classList.add('seleccionado');
    });
    distribuirCamionesEquitativo();
}

function distribuirCamionesEquitativo() {
    const total = Math.abs(parseFloat(document.getElementById('repartoMonto').value) || 0);
    const montos = Array.from(document.querySelectorAll('#seccionCamiones .camion-monto'))
        .filter(i => !i.disabled && i.closest('.camion-item').querySelector('.camion-check').checked);

    if (montos.length === 0) {
        Swal.fire('Sin camiones', 'Seleccione al menos un camión.', 'warning');
        return;
    }

    if (total <= 0) {
        Swal.fire('Monto requerido', 'Indique el monto total a repartir.', 'warning');
        return;
    }

    const base = Math.floor((total / montos.length) * 100) / 100;
    let acumulado = 0;

    montos.forEach(function (input, index) {
        const esUltimo = index === montos.length - 1;
        const valor = esUltimo ? Math.round((total - acumulado) * 100) / 100 : base;
        input.value = valor.toFixed(2);
        acumulado += valor;
    });

    recalcularReparto();
}

function agregarCuotaReparto() {
    const tbody = document.getElementById('cuotasReparto');
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td><input type="text" name="detalles[${cuotaIdx}][destino]" class="form-control" maxlength="255" placeholder="Ej: CUOTA 2 - SERVICIO Y"></td>
        <td><input type="number" step="0.01" min="0.01" name="detalles[${cuotaIdx}][monto]" class="form-control cuota-monto" placeholder="0.00"></td>
        <td class="text-center"><button type="button" class="btn btn-sm fw-bold" style="background:var(--coral);color:#fff;border:2px solid var(--line-strong);" onclick="quitarCuotaReparto(this)"><i class="fas fa-trash"></i></button></td>`;
    tbody.appendChild(tr);
    cuotaIdx++;
    recalcularReparto();
}

function quitarCuotaReparto(btn) {
    const tbody = document.getElementById('cuotasReparto');
    if (tbody.querySelectorAll('tr').length <= 1) {
        Swal.fire('Reparto mínimo', 'Debe haber al menos una cuota o destino.', 'warning');
        return;
    }
    btn.closest('tr').remove();
    recalcularReparto();
}

function cargarGastoReparto() {
    const sel = document.getElementById('repartoGasto');
    const opt = sel.options[sel.selectedIndex];
    const monto = document.getElementById('repartoMonto');
    const concepto = document.getElementById('repartoConcepto');

    if (sel.value) {
        concepto.value = opt.dataset.concepto || '';
        monto.value = Math.abs(parseFloat(opt.dataset.monto || 0)).toFixed(2);
        monto.readOnly = true;
        monto.style.background = 'var(--primary-soft)';
    } else {
        monto.readOnly = false;
        monto.style.background = '';
    }

    recalcularReparto();
}

function recalcularReparto() {
    const total = Math.abs(parseFloat(document.getElementById('repartoMonto').value) || 0);
    let suma = 0;

    if (modoReparto === 'cuotas') {
        document.querySelectorAll('#cuotasReparto .cuota-monto').forEach(input => {
            suma += Math.abs(parseFloat(input.value) || 0);
        });
    } else {
        document.querySelectorAll('#seccionCamiones .camion-monto').forEach(input => {
            if (!input.disabled) suma += Math.abs(parseFloat(input.value) || 0);
        });
    }

    const chipTotal = document.getElementById('chipTotalCuotas');
    const chipFaltante = document.getElementById('chipFaltante');
    const falta = total - suma;

    chipTotal.textContent = 'CUOTAS: Bs. ' + fmtReparto(suma);
    chipFaltante.textContent = 'FALTANTE: Bs. ' + fmtReparto(falta);

    const ok = total > 0 && Math.abs(falta) <= 0.01;
    chipFaltante.classList.toggle('chip-ok', ok);
    chipFaltante.classList.toggle('chip-bad', !ok);
}

function fmtReparto(n) {
    return (Math.round((Number(n) || 0) * 100) / 100).toLocaleString('es-BO', {
        minimumFractionDigits: 2, maximumFractionDigits: 2
    });
}

function toggleReparto(id) {
    const el = document.getElementById('repartoDetalle' + id);
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
}

document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('repartoMonto').addEventListener('input', recalcularReparto);
    document.getElementById('cuotasReparto').addEventListener('input', recalcularReparto);
    document.getElementById('seccionCamiones').addEventListener('input', recalcularReparto);

    document.getElementById('formReparto').addEventListener('submit', function (e) {
        const total = Math.abs(parseFloat(document.getElementById('repartoMonto').value) || 0);
        let suma = 0;

        if (modoReparto === 'cuotas') {
            document.querySelectorAll('#cuotasReparto .cuota-monto').forEach(input => {
                suma += Math.abs(parseFloat(input.value) || 0);
            });
        } else {
            document.querySelectorAll('#seccionCamiones .camion-monto').forEach(input => {
                if (!input.disabled) suma += Math.abs(parseFloat(input.value) || 0);
            });
            const seleccionados = document.querySelectorAll('#seccionCamiones .camion-check:checked').length;
            if (seleccionados === 0) {
                e.preventDefault();
                Swal.fire('Sin camiones', 'Seleccione al menos un camión.', 'warning');
                return;
            }
        }

        if (total <= 0) {
            e.preventDefault();
            Swal.fire('Monto requerido', 'Indique el monto total a repartir.', 'warning');
            return;
        }

        if (Math.abs(total - suma) > 0.01) {
            e.preventDefault();
            Swal.fire('No cuadra', 'Las cuotas suman Bs. ' + fmtReparto(suma) + ' y el total es Bs. ' + fmtReparto(total) + '.', 'warning');
        }
    });

    recalcularReparto();
});
</script>
@endpush
