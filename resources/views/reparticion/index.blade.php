@extends('layouts.master')

@section('title', 'Repartición de Gastos')

@push('styles')
<style>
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
</style>
@endpush

@section('content')
<div class="main-container w-full">
    <header class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3 bg-white text-black p-4 rounded-3 shadow-heavy">
        <div class="header-decoration">
            <h1 class="fs-title mb-0 text-black">REPARTICIÓN DE GASTOS</h1>
            <p class="font-bold small text-black uppercase mb-0">
                Separe un gasto en cuotas o destinos para saber a dónde se dirige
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

    <div class="row g-4">
        {{-- ==================== FORMULARIO ==================== --}}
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

        {{-- ==================== LISTADO ==================== --}}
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
                        @endphp
                        <div class="mb-3" style="border:3px solid var(--line-strong);">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3" style="background:var(--surface);">
                                <div class="d-flex flex-column">
                                    <span class="fw-bold fs-6">{{ $r->concepto }}</span>
                                    <span class="small fw-bold" style="color:var(--muted);">
                                        {{ $r->fecha }} ·
                                        {{ $r->gasto_documento ? 'GASTO ' . $r->gasto_documento : 'SIN GASTO VINCULADO' }}
                                        @if($r->creado_por_nombre) · {{ $r->creado_por_nombre }} @endif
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
                                        <tr><th>DESTINO / CUOTA</th><th style="text-align:right;">MONTO (Bs)</th><th style="text-align:right;">%</th></tr>
                                    </thead>
                                    <tbody>
                                        @foreach($filas as $d)
                                            <tr>
                                                <td class="fw-bold">
                                                    {{ $d->destino }}
                                                    @if($d->observaciones)
                                                        <div class="small" style="color:var(--muted);">{{ $d->observaciones }}</div>
                                                    @endif
                                                </td>
                                                <td class="fw-bold" style="text-align:right;">{{ number_format((float) $d->monto, 2, ',', '.') }}</td>
                                                <td class="fw-bold" style="text-align:right;">
                                                    {{ (float) $r->monto_total > 0 ? number_format(((float) $d->monto / (float) $r->monto_total) * 100, 1) : '0.0' }}%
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
@endsection

@push('scripts')
<script>
let cuotaIdx = {{ 2 }};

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
    if (tbody.querySelectorAll('tr').length <= 2) {
        Swal.fire('Reparto mínimo', 'Debe haber al menos dos cuotas o destinos.', 'warning');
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

    document.querySelectorAll('#cuotasReparto .cuota-monto').forEach(input => {
        suma += Math.abs(parseFloat(input.value) || 0);
    });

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

    document.getElementById('formReparto').addEventListener('submit', function (e) {
        const total = Math.abs(parseFloat(document.getElementById('repartoMonto').value) || 0);
        let suma = 0;
        document.querySelectorAll('#cuotasReparto .cuota-monto').forEach(input => {
            suma += Math.abs(parseFloat(input.value) || 0);
        });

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
