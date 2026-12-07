@extends('layouts.master')

@section('title', 'Dashboard')
@vite(['resources/css/app.css', 'resources/js/app.js'])
@push('styles')
<style>
#reporteTableDash tbody tr:not([id^="dash-detalle-"]):hover { background: var(--primary-soft) !important; }
.modal-overlay-fact {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.6);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9999;
}
.modal-content-fact {
    max-width: 560px;
    width: 95%;
    max-height: 90vh;
    overflow-y: auto;
}
.modal-overlay-fact .form-control {
    font-size: 0.9rem;
}
</style>
@endpush

@section('content')
<div class="main-container w-full">
    <header class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3 bg-white text-black p-4 rounded-3 shadow-heavy animate-slide-up">
        <div class="header-decoration">
            <h1 class="fs-title mb-0 text-black">PANEL DE CONTROL</h1>
            <p class="font-bold small text-black uppercase">Monitoreo de Flota y Control Operativo</p>
        </div>
        <a href="{{ route('vehiculos.create') }}" class="btn-bento btn-bento-primary border-black py-1 px-2 fs-mid font-bold rounded-3 text-decoration-none hover-scale btn-press">
            <i class="fas fa-plus me-1"></i> NUEVA UNIDAD
        </a>
    </header>

    <div id="dashboardLoading" class="text-center py-5">
        <h2 class="font-bold fs-mid">CONECTANDO...</h2>
    </div>

    <div id="dashboardContent" class="scroll-content" style="display:none;">
        <!-- Reportes Rápidos -->
        <div id="quickStats" class="row g-3 mb-4" style="display:none;">
            <div class="col-md-3 col-6">
                <div class="p-3 text-center" style="background:var(--mint);border:4px solid var(--line);">
                    <div class="small fw-bold text-uppercase" style="color:var(--muted);">Unidades Activas</div>
                    <div class="fs-4 fw-bold" style="color:var(--success);" id="statUnidadesActivas">0</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="p-3 text-center" style="background:var(--sun-soft);border:4px solid var(--line);">
                    <div class="small fw-bold text-uppercase" style="color:var(--muted);">Ingresos del Mes</div>
                    <div class="fs-4 fw-bold" style="color:var(--success);" id="statIngresosMes">Bs. 0.00</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="p-3 text-center" style="background:var(--coral-soft);border:4px solid var(--line);">
                    <div class="small fw-bold text-uppercase" style="color:var(--muted);">Gastos del Mes</div>
                    <div class="fs-4 fw-bold" style="color:var(--soft-danger);" id="statGastosMes">Bs. 0.00</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="p-3 text-center" style="background:var(--line);border:4px solid var(--line);">
                    <div class="small fw-bold text-uppercase" style="color:var(--muted);">Pendientes Fact.</div>
                    <div class="fs-4 fw-bold" id="statPendientesFacturar">0</div>
                </div>
            </div>
        </div>

        {{-- Movimientos del mes por tipo. La devolución (monto negativo) se
             muestra aparte porque su efecto es contrario al del gasto. --}}
        <div id="quickDetalle" class="row g-3 mb-4" style="display:none;">
            <div class="col-md-3 col-6">
                <div class="p-2 text-center" style="background:#fff;border:3px solid var(--line-strong);">
                    <div class="small fw-bold text-uppercase text-secondary">Período</div>
                    <div class="fw-bold" id="statPeriodo">—</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="p-2 text-center" style="background:var(--mint);border:3px solid var(--line-strong);">
                    <div class="small fw-bold text-uppercase text-secondary">Personal Activo</div>
                    <div class="fs-5 fw-bold" style="color:var(--success);" id="statPersonal">0</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="p-2 text-center" style="background:var(--sky-soft);border:3px solid var(--line-strong);">
                    <div class="small fw-bold text-uppercase text-secondary">Stock Bajo / Mínimo</div>
                    <div class="fs-5 fw-bold" id="statStockBajo">0</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="p-2 text-center" style="background:var(--sun-soft);border:3px solid var(--line-strong);">
                    <div class="small fw-bold text-uppercase text-secondary">Devoluciones (Bs)</div>
                    <div class="fs-5 fw-bold" style="color:var(--ink);" id="statDevoluciones">Bs. 0.00</div>
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-3" id="estadoFilter">
            <button class="btn font-bold uppercase btn-filtro-activo" data-estado="1">ACTIVO</button>
            <button class="btn font-bold uppercase btn-filtro-inactivo" data-estado="2">MANTENIMIENTO</button>
            <button class="btn font-bold uppercase btn-filtro-inactivo" data-estado="3">VENDIDO</button>
            <button class="btn font-bold uppercase btn-filtro-inactivo" data-estado="">TODOS</button>
        </div>

        <div class="bento-card" style="padding: 0; overflow: hidden; border:4px solid var(--line); box-shadow: 6px 6px 0px var(--sun);">
        <div class="bg-white text-black font-bold p-3 border-bottom border-black d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="small uppercase font-bold text-black"><i class="fas fa-truck me-2"></i> Monitoreo de Flota Activa</span>
                <div class="d-flex gap-1">
                    <button class="btn btn-sm font-bold border-black px-2 py-1" style="background:var(--primary);color:#fff;font-size:.7rem;" onclick="sortVehiculos('asc')" title="A-Z"><i class="fas fa-sort-alpha-down"></i> ASC</button>
                    <button class="btn btn-sm font-bold border-black px-2 py-1" style="background:var(--primary);color:#fff;font-size:.7rem;" onclick="sortVehiculos('desc')" title="Z-A"><i class="fas fa-sort-alpha-up"></i> DESC</button>
                    <button class="btn btn-sm font-bold border-black px-2 py-1" style="background:var(--primary);color:#fff;font-size:.7rem;" onclick="sortVehiculos('abc')" title="Alfabético"><i class="fas fa-sort-amount-down"></i> ABC</button>
                    <button class="btn btn-sm font-bold border-black px-2 py-1" style="background:var(--primary);color:#fff;font-size:.7rem;" onclick="sortVehiculos('ultimo')" title="Último añadido"><i class="fas fa-clock"></i> ÚLTIMO</button>
                </div>
            </div>
            <span class="badge bg-black text-white px-2 py-1 x-small font-bold" id="totalUnidades">TOTAL UNIDADES: 0</span>
        </div>

            <div class="table-responsive-brutalist">
                <table class="table-excel mb-0" id="vehiculosTable">
                    <thead>
                        <tr>

                            <th class="text-center">Estado</th>
                            <th class="text-center">Placa</th>
                            <th class="text-center">Categoría</th>
                            <th class="text-center">Conductor</th>
                            <th class="text-center">Acciones</th>
                            <th class="text-center">TN</th>
                            <th class="text-center">Ingresos (Mes)</th>
                            <th class="text-center">Egresos (Mes)</th>
                            <th class="text-center">Diferencia</th>
                        </tr>
                    </thead>
                    <tbody id="vehiculosBody">
                        <tr>
                            <td colspan="9" class="text-center py-5 opacity-50 small">CARGANDO DATOS...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal-overlay" id="reporteModal" style="display:none; z-index: 10000;">
    <div class="bento-detail-modal" style="max-width: 1200px; border:6px solid var(--line);">
        <div class="d-flex justify-content-between align-items-center no-print" style="background: var(--primary);color:#fff;padding:18px 24px;">
            <div>
                <h3 class="mb-0 fw-bold fs-4"><i class="fas fa-file-invoice-dollar me-2"></i> REPORTE: <span id="reportePlaca"></span></h3>
                <p class="mb-0 small fw-bold text-white-50">Balance de Ingresos y Gastos</p>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-sm fw-bold" style="background:var(--primary);color:#fff;border:2px solid var(--primary);padding:6px 14px;" onclick="window.print()">
                    <i class="fas fa-print"></i> IMPRIMIR
                </button>
                <button class="btn btn-sm fw-bold" style="background:#fff;color:var(--ink);border:2px solid var(--line-strong);padding:6px 14px;" onclick="cerrarReporte()"><i class="fas fa-xmark me-1"></i> CERRAR</button>
            </div>
        </div>
        <div class="no-print d-flex flex-wrap gap-2 align-items-center" style="padding:12px 24px;border-bottom:3px solid var(--line-strong);background:var(--surface);">
            <span class="fw-bold small text-uppercase" style="color:var(--muted);">FILTROS:</span>
            <select id="rfDashTipo" class="form-select form-select-sm border-black" style="width:auto;">
                <option value="TODO">TODOS</option>
                <option value="INGRESOS">SOLO INGRESOS</option>
                <option value="GASTOS">SOLO GASTOS</option>
            </select>
            <input type="date" id="rfDashDesde" class="form-control form-control-sm border-black" style="width:auto;">
            <span class="fw-bold small text-uppercase" style="color:var(--muted);">AL</span>
            <input type="date" id="rfDashHasta" class="form-control form-control-sm border-black" style="width:auto;">
            <button class="btn btn-sm btn-dark border-black fw-bold" onclick="aplicarFiltrosDash()">APLICAR</button>
            <button class="btn btn-sm border-black fw-bold" style="background:#fff;color: var(--ink);" onclick="limpiarFiltrosDash()">LIMPIAR</button>
        </div>
        <div class="detail-scroll" id="reporteContent" style="padding:20px 24px;">
        </div>
    </div>
</div>

<!-- MODAL REGISTRAR FLETE DESDE UNIDADES -->
<div class="modal-overlay-fact" id="modalFleteDashboard" style="display:none;z-index:9999;" onclick="if(event.target===this)cerrarModalFleteDash()">
    <div class="modal-content-fact" onclick="event.stopPropagation()" style="max-width:560px;width:95%;max-height:90vh;overflow-y:auto;">
        <div class="p-3" style="background: var(--primary);color:#fff;display:flex;justify-content:space-between;align-items:center;">
            <h3 class="mb-0 fw-bold fs-5"><i class="fas fa-plus-circle me-2"></i> REGISTRAR FLETE</h3>
            <button class="btn btn-sm text-white fw-bold" onclick="cerrarModalFleteDash()" style="font-size:1.5rem;line-height:1;">×</button>
        </div>
        <div class="p-3" style="background:#fff;border:4px solid var(--line);border-top:none;">
            <form id="formFleteDash" onsubmit="return guardarFleteDash(event)">
                @csrf
                <div class="mb-3 p-2 text-center fw-bold fs-5" style="background:var(--primary);color:#fff;border:3px solid var(--line-strong);" id="fleteDashUnidad">UNIDAD: —</div>
                <input type="hidden" id="fd_id_vehiculo_val">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="fw-bold small text-uppercase">FECHA <span class="text-danger">*</span></label>
                        <input type="date" class="form-control fw-bold" id="fd_fecha_ingreso" style="border-radius:10px;border:3px solid var(--line-strong);padding:10px;" required>
                    </div>
                    <div class="col-md-6">
                        <label class="fw-bold small text-uppercase">CONDUCTOR</label>
                        <input type="hidden" id="fd_id_personal" value="">
                        <div id="fd_conductor_display" class="form-control fw-bold d-flex justify-content-between align-items-center" style="border-radius:0;border:3px solid var(--line-strong);padding:10px;background:var(--surface);">
                            <span id="fd_conductor_nombre">SELECCIONE...</span>
                            <button type="button" id="fd_btn_cambiar_conductor" class="btn btn-sm fw-bold" style="border:2px solid var(--line-strong);background:#fff;padding:2px 10px;display:none;" onclick="cargarTodosConductores()">CAMBIAR</button>
                        </div>
                        <select class="form-control fw-bold" id="fd_id_personal_select" style="border-radius:10px;border:3px solid var(--line-strong);padding:10px;display:none;" onchange="seleccionarConductor(this)">
                            <option value="">SELECCIONE...</option>
                        </select>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="fw-bold small text-uppercase">RUTA</label>
                        <select class="form-control fw-bold" id="fd_id_tramo" style="border-radius:10px;border:3px solid var(--line-strong);padding:10px;" onchange="seleccionarRuta(this)">
                            <option value="">SELECCIONE RUTA...</option>
                        </select>
                        <button type="button" id="btnAplicarRutaDash" class="btn btn-sm fw-bold mt-2 w-100" style="border-radius:999px;border:3px solid var(--line-strong);padding:10px;background:var(--primary);color:#fff;">
                            <i class="fas fa-rotate-right me-1"></i> APLICAR RUTA
                        </button>
                    </div>
                    <div class="col-md-6">
                        <label class="fw-bold small text-uppercase">TIPO DE CAMBIO (Bs/USD)</label>
                        <input type="number" step="0.01" class="form-control fw-bold" id="fd_tipo_cambio" style="border-radius:10px;border:3px solid var(--line-strong);padding:10px;background:var(--primary-soft)!important;cursor:not-allowed;" min="0" placeholder="6.96" readonly value="{{ $tipoCambioVigente ?? '' }}">
                        <small class="d-block mt-1 fw-bold" style="color:#666;font-size:0.7rem;">
                            Automático por la FECHA del flete
                        </small>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="fw-bold small text-uppercase">TARIFA (US$/TON)</label>
                        <input type="number" step="0.01" class="form-control fw-bold" id="fd_precio_ton_usd" style="border-radius:10px;border:3px solid var(--line-strong);padding:10px;background:var(--primary-soft)!important;cursor:not-allowed;" min="0" placeholder="US$ por tonelada" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="fw-bold small text-uppercase">TARIFA (Bs/TON)</label>
                        <input type="number" step="0.01" class="form-control fw-bold" id="fd_precio_ton" style="border-radius:10px;border:3px solid var(--line-strong);padding:10px;background:var(--primary-soft)!important;cursor:not-allowed;" min="0" placeholder="Bs por tonelada" readonly>
                        <small class="d-block mt-1 fw-bold" style="color:#666;font-size:0.7rem;">
                            = US$/TON &times; TC de trabajo
                        </small>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="fw-bold small text-uppercase" style="font-size:0.9rem;">TONELADAS</label>
                        <input type="number" step="0.01" class="form-control fw-bold" id="fd_toneladas" style="border-radius:10px;border:3px solid var(--line-strong);padding:12px;font-size:1.1rem;" min="0" value="0">
                    </div>
                    <div class="col-md-4">
                        <label class="fw-bold small text-uppercase" style="font-size:0.9rem;">MONTO (US$) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" class="form-control fw-bold" id="fd_monto_usd" style="border-radius:10px;border:3px solid var(--line-strong);padding:12px;background:var(--primary-soft)!important;cursor:not-allowed;font-size:1.1rem;" required min="0" placeholder="0.00" readonly>
                        <small class="d-block mt-1 fw-bold" style="color:#666;font-size:0.7rem;">= TONELADAS &times; US$/TON</small>
                    </div>
                    <div class="col-md-4">
                        <label class="fw-bold small text-uppercase" style="font-size:0.9rem;">MONTO (Bs)</label>
                        <input type="number" step="0.01" class="form-control fw-bold" id="fd_monto" style="border-radius:10px;border:3px solid var(--line-strong);padding:12px;background:var(--primary-soft)!important;cursor:not-allowed;font-size:1.1rem;" required min="0" placeholder="0.00" readonly>
                        <small class="d-block mt-1 fw-bold" style="color:#666;font-size:0.7rem;">= US$ &times; TC de trabajo</small>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-12">
                        <label class="fw-bold small text-uppercase" style="font-size:0.9rem;">CLIENTE / PROVEEDOR</label>
                        <input type="text" class="form-control fw-bold" id="fd_cliente_nombre" style="border-radius:10px;border:3px solid var(--line-strong);padding:12px;font-size:1.1rem;" placeholder="INDUSTRIAS OLEAGINOSAS S.A.">
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-12">
                        <label class="fw-bold small text-uppercase" style="font-size:0.9rem;">CONCEPTO <span class="text-danger">*</span></label>
                        <input type="text" class="form-control fw-bold" id="fd_concepto" style="border-radius:10px;border:3px solid var(--line-strong);padding:12px;font-size:1.1rem;" required placeholder="TRANSPORTE DE SOYA">
                    </div>
                </div>
                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn fw-bold flex-grow-1 d-flex align-items-center justify-content-center gap-2" style="background: var(--primary);color:#fff;border:4px solid var(--line);padding:12px;font-size:1rem;" id="btnGuardarFleteDash">
                        <i class="fas fa-save"></i> GUARDAR FLETE
                    </button>
                    <button type="button" class="btn fw-bold" style="border:4px solid var(--line);padding:12px;font-size:1rem;" onclick="cerrarModalFleteDash()">CANCELAR</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let vehiculos = [];
let tramos = [];
let currentFilter = '1';
let sortMode = 'asc';
let configDataDash = { tipo_cambio: 6.96, precio_tonelada_usd: 13 };

document.addEventListener('DOMContentLoaded', function() {
    loadVehiculos();
    loadDashboardStats();
    loadTramos();
    fetch('{{ url("api/config") }}', { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(res => { if (res.success) configDataDash = res.data; });

    document.getElementById('estadoFilter')?.addEventListener('click', function(e) {
        const btn = e.target.closest('button');
        if (!btn) return;
        currentFilter = btn.dataset.estado;
        document.querySelectorAll('#estadoFilter .btn').forEach(b => {
            b.className = 'btn font-bold uppercase btn-filtro-inactivo';
        });
        btn.className = 'btn font-bold uppercase btn-filtro-activo';
        loadVehiculos();
    });
});

function loadDashboardStats() {
    fetch('{{ url("api/dashboard/stats") }}', {
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    })
    .then(r => r.json())
    .then(res => {
        if (!res.success || !res.data) return;
        const d = res.data;
        document.getElementById('quickStats').style.display = 'flex';
        document.getElementById('quickDetalle').style.display = 'flex';
        if (d.vehiculos) {
            document.getElementById('statUnidadesActivas').textContent = d.vehiculos.activos || 0;
        }
        document.getElementById('statIngresosMes').textContent = 'Bs. ' + bs(d.ingresos_mes || 0);
        document.getElementById('statGastosMes').textContent = 'Bs. ' + bs(d.gastos_mes || 0);
        document.getElementById('statPendientesFacturar').textContent = d.pendientes_facturar || 0;
        document.getElementById('statPersonal').textContent = d.personal_activo || 0;
        document.getElementById('statStockBajo').textContent = d.stock_bajo || 0;
        document.getElementById('statDevoluciones').textContent = 'Bs. ' + bs(d.devoluciones_mes || 0);
        document.getElementById('statPeriodo').textContent = d.mes || '—';
    })
    .catch(() => {});
}

function loadVehiculos() {
    const url = `{{ url('api/vehiculos') }}?estado=${currentFilter}`;
    fetch(url, {
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    })
    .then(r => r.json())
    .then(res => {
        document.getElementById('dashboardLoading').style.display = 'none';
        document.getElementById('dashboardContent').style.display = 'block';
        if (res.success) {
            vehiculos = res.data || [];
            aplicarSort();
        }
    })
    .catch(() => {
        document.getElementById('dashboardLoading').innerHTML = '<h2 class="font-bold fs-mid text-danger">ERROR DE CONEXIÓN</h2>';
    });
}

function aplicarSort() {
    let data = [...vehiculos];
    if (sortMode === 'asc') {
        data.sort((a, b) => (a.placa_vehiculo || '').localeCompare(b.placa_vehiculo || ''));
    } else if (sortMode === 'desc') {
        data.sort((a, b) => (b.placa_vehiculo || '').localeCompare(a.placa_vehiculo || ''));
    } else if (sortMode === 'abc') {
        data.sort((a, b) => (a.marca || '').localeCompare(b.marca || '') || (a.placa_vehiculo || '').localeCompare(b.placa_vehiculo || ''));
    } else {
        data.sort((a, b) => (b.id_vehiculo || 0) - (a.id_vehiculo || 0));
    }
    renderVehiculos(data);
}

function sortVehiculos(mode) {
    sortMode = mode;
    aplicarSort();
}

function renderVehiculos(data) {
    const tbody = document.getElementById('vehiculosBody');
    document.getElementById('totalUnidades').textContent = `TOTAL UNIDADES: ${data.length}`;

    if (data.length === 0) {
        tbody.innerHTML = '<tr><td colspan="9" class="text-center py-5 opacity-50 small">NO HAY VEHÍCULOS REGISTRADOS EN EL SISTEMA</td></tr>';
        return;
    }

    tbody.innerHTML = data.map(v => {
        const estadoColors = {
            1: { dot: '#7bd389', bg: 'var(--mint)', text: 'var(--success)', label: 'ACTIVO' },
            2: { dot: '#ffc857', bg: 'var(--tangerine-soft)', text: 'var(--ink)', label: 'MANTENIMIENTO' },
            3: { dot: '#d6336c', bg: 'var(--coral-soft)', text: 'var(--soft-danger)', label: 'VENDIDO' }
        };
        const ec = estadoColors[v.estado] || estadoColors[3];
        const diff = (v.total_ingresos || 0) - (v.total_gastos || 0);
        const id = Number(v.id_vehiculo);
        // Placa y conductor van escapados: ambos los escribe un usuario.
        const placa = esc(v.placa_vehiculo || '—');

        return `<tr>
            <td class="text-center cursor-pointer" onclick="filtrarPorEstado(${Number(v.estado)})">
                <div class="d-flex align-items-center gap-2 justify-content-center">
                    <span style="width:18px;height:18px;border:2px solid var(--line-strong);display:inline-block;border-radius:50%;background:${ec.dot}"></span>
                    <span class="badge font-bold uppercase" style="background:${ec.bg};color:${ec.text};font-size:12px;padding:6px 14px;border:3px solid var(--line-strong);">${esc(ec.label)}</span>
                </div>
            </td>
            <td class="text-center">
                <span class="badge bg-black text-white px-4 py-3 font-bold border border-white" style="letter-spacing:2px;font-family:monospace;font-size:1.25rem;">${placa}</span>
            </td>
            <td class="uppercase font-bold text-black fs-mid text-center">${txt(v.tipo_vehiculo)}</td>
            <td class="font-bold text-black fs-mid text-center"><i class="fas fa-user-tie me-2 text-warning"></i> ${txt(v.conductor || 'SIN CONDUCTOR')}</td>
            <td class="text-center align-middle">
                <div class="d-flex gap-2 justify-content-center align-items-center">
                    <button class="btn-action-mini bg-success text-white border-black" onclick="mostrarOpcionesIngreso(${id})" title="INGRESO / VENTA" ${(v.estado != 1 && v.estado != 2) ? 'disabled style="opacity:0.35"' : ''} style="width:40px;height:40px;border-width:2px;border-radius:999px;display:flex;align-items:center;justify-content:center;">
                        <i class="fas fa-dollar-sign" style="font-size:1rem;"></i>
                    </button>
                    <button class="btn-action-mini bg-danger text-white border-black" onclick="prepararGasto(${id})" title="REGISTRAR GASTO (-Bs)" ${(v.estado != 1 && v.estado != 2) ? 'disabled style="opacity:0.35"' : ''} style="width:40px;height:40px;border-width:2px;border-radius:999px;display:flex;align-items:center;justify-content:center;">
                        <i class="fas fa-minus-circle" style="font-size:1rem;"></i>
                    </button>
                    <span style="width:2px;height:28px;background: var(--primary);display:inline-block;"></span>
                    <button class="btn-action-mini bg-warning text-black border-black" onclick="editarVehiculo(${id})" title="EDITAR" style="width:40px;height:40px;border-width:2px;border-radius:999px;display:flex;align-items:center;justify-content:center;">
                        <i class="fas fa-pencil-alt" style="font-size:1rem;"></i>
                    </button>
                    <button class="btn-action-mini bg-white text-black border-black" onclick="abrirReporte(${id}, '${placa}')" title="REPORTES" style="width:40px;height:40px;border-width:2px;border-radius:999px;display:flex;align-items:center;justify-content:center;">
                        <i class="fas fa-file-invoice-dollar text-warning" style="font-size:1rem;"></i>
                    </button>
                    <span style="width:2px;height:28px;background: var(--primary);display:inline-block;"></span>
                    <button class="btn-action-mini border-black" onclick="eliminarUnidad(${id}, '${placa}')" title="DAR DE BAJA" style="width:40px;height:40px;border-width:2px;border-radius:999px;display:flex;align-items:center;justify-content:center;background:var(--soft-danger);color:#fff;">
                        <i class="fas fa-trash" style="font-size:1rem;"></i>
                    </button>
                </div>
            </td>
            <td class="font-bold text-center">${txt(v.capacidad)}</td>
            <td class="font-bold text-center" style="color:var(--success);">${formatCurrency(v.total_ingresos || 0)}</td>
            <td class="font-bold text-center" style="color:var(--soft-danger);">${formatCurrency(v.total_gastos || 0)}</td>
            <td class="font-bold text-center" style="color:${diff >= 0 ? 'var(--success)' : 'var(--soft-danger)'}">${formatCurrency(diff)}</td>
        </tr>`;
    }).join('');
}

function loadTramos() {
    fetch('{{ url("api/tramos") }}', {
        headers: { 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) tramos = res.data || [];
        const sel = document.getElementById('fd_id_tramo');
        if (sel) {
            // `data-origen` y `data-destino` son los que rellenan los campos.
            // Sin ellos el select mostraba la ruta pero ORIGEN y DESTINO
            // seguian en su placeholder.
            sel.innerHTML = '<option value="">SELECCIONE RUTA...</option>' +
                tramos.map(t => `<option value="${t.id_tramo}" data-origen="${window.esc(t.origen || '')}" data-destino="${window.esc(t.destino || '')}" data-precio-ton="${t.precio_dolar_tonelada || 0}" data-km="${t.kilometros || 0}">${window.esc(t.origen || '')} → ${window.esc(t.destino || '')}</option>`).join('');

            // El modal puede haberse abierto antes de que volviera el fetch.
            // Si ya hay una ruta elegida, se aplica para no dejarla a medias.
            if (sel.value) seleccionarRuta(sel);
        }
    });
}

/**
 * Aplica la ruta elegida a los campos que dependen de ella.
 *
 * Lee del `data-` de la opcion y no del array `tramos`: si el fetch todavia
 * no volvio, `find` fallaba en silencio y no rellenaba nada.
 */
function seleccionarRuta(select) {
    const opt = select.options[select.selectedIndex];
    const precioTon = document.getElementById('fd_precio_ton_usd');

    // Volver a "SELECCIONE RUTA..." limpia: si no, el select muestra una
    // ruta y los campos de abajo los datos de otra.
    if (!opt || !opt.value) {
        precioTon.value = '';
        recalcularMontoDash();
        return;
    }

    const precio = parseFloat(opt.dataset.precioTon) || 0;
    precioTon.value = precio ? precio.toFixed(2) : '';

    // Las toneladas no se tocan: son del flete, no de la ruta. Se recalcula
    // el monto para que se vea el efecto del nuevo US$/TON sobre lo escrito.
    recalcularMontoDash();
}

/**
 * MONTO (US$) = TONELADAS x TARIFA (US$/TON), MONTO (Bs) = US$ x TC de
 * trabajo y TARIFA (Bs/TON) = US$/TON x TC de trabajo.
 *
 * Antes solo recalculaba con toneladas > 0 y sin salida: cuando el modal se
 * abria restaurando el `localStorage`, el monto conservaba el valor de la
 * carga anterior en vez de toneladas x US$/TON de esta.
 */
function recalcularMontoDash() {
    const ton = parseFloat(document.getElementById('fd_toneladas').value) || 0;
    const precioTon = parseFloat(document.getElementById('fd_precio_ton_usd').value) || 0;
    const tc = parseFloat(document.getElementById('fd_tipo_cambio').value) || 0;

    const montoUsd = document.getElementById('fd_monto_usd');
    const monto = document.getElementById('fd_monto');
    const precioBs = document.getElementById('fd_precio_ton');

    if (ton > 0 && precioTon > 0) {
        montoUsd.value = (ton * precioTon).toFixed(2);
    } else {
        // Sin datos suficientes el total va a 0, no un numero viejo.
        montoUsd.value = '0';
    }

    monto.value = ((parseFloat(montoUsd.value) || 0) * tc).toFixed(2);

    // La tarifa en Bs/TON viaja al TC con el que se esta trabajando.
    precioBs.value = (precioTon * tc).toFixed(2);
}

document.addEventListener('input', function(e) {
    if (e.target.id && e.target.id.startsWith('fd_')) {
        // El monto es derivado (toneladas x Bs/TON): guardarlo y restaurarlo
        // hacia que el modal abriera con el total de la carga anterior.
        const derivados = ['fd_monto', 'fd_monto_usd', 'fd_precio_ton'];

        if (!derivados.includes(e.target.id)) {
            const savedValues = JSON.parse(localStorage.getItem('fleteValues') || '{}');
            savedValues[e.target.id] = e.target.value;
            localStorage.setItem('fleteValues', JSON.stringify(savedValues));
        }
    }
    if (e.target.id === 'fd_toneladas' || e.target.id === 'fd_precio_ton_usd') {
        recalcularMontoDash();
    }
});

// Volver a marcar la MISMA ruta no dispara `onchange`, asi que sin esto el
// operador se equivoca de ruta y no tiene forma de recargarla.
document.getElementById('btnAplicarRutaDash')?.addEventListener('click', function () {
    seleccionarRuta(document.getElementById('fd_id_tramo'));
});

function filtrarPorEstado(estado) {
    currentFilter = String(estado);
    document.querySelectorAll('#estadoFilter .btn').forEach(b => {
        b.className = 'btn font-bold uppercase ' + (b.dataset.estado === currentFilter ? 'btn-filtro-activo' : 'btn-filtro-inactivo');
    });
    loadVehiculos();
}

function prepararGasto(id) {
    window.location.href = `{{ url('gastos/crear') }}?id_vehiculo=${id}`;
}

function mostrarOpcionesIngreso(id) {
    const v = vehiculos.find(x => x.id_vehiculo == id);
    if (!v) return;
    Swal.fire({
        title: 'SELECCIONE OPCIÓN',
        html: `<div style="display:flex;flex-direction:column;gap:12px;padding:8px;">
            <button class="btn fw-bold py-3" style="border:4px solid var(--line);background:var(--sun-soft);font-size:1.1rem;border-radius:999px;" onclick="prepararIngreso(${Number(id)});Swal.close()">
                <i class="fas fa-truck me-2 text-warning"></i> REGISTRAR FLETE (INGRESO)
            </button>
            <button class="btn fw-bold py-3" style="border:4px solid var(--line);background:var(--coral-soft);font-size:1.1rem;border-radius:999px;" onclick="venderVehiculo(${Number(id)},'${esc(v.placa_vehiculo)}');Swal.close()">
                <i class="fas fa-handshake me-2 text-danger"></i> VENTA DE VEHÍCULO
            </button>
        </div>`,
        showConfirmButton: false,
        showCloseButton: true,
        width: 420,
    });
}

function venderVehiculo(id, placa) {
    Swal.fire({
        title: '¿MARCAR COMO VENDIDO?',
        html: `<div class="text-start">
            <p class="fw-bold mb-2">Unidad: <span class="text-danger">${placa}</span></p>
            <p class="mb-0 small">Se cambiará el estado a <strong>VENDIDO</strong> y no aparecerá en unidades activas.</p>
        </div>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'SÍ, MARCAR VENDIDO',
        cancelButtonText: 'CANCELAR',
        confirmButtonColor: '#d6336c',
    }).then(result => {
        if (!result.isConfirmed) return;
        fetch('{{ url("api/vehiculos/vender") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
            body: JSON.stringify({ id_vehiculo: id })
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                Swal.fire({ icon: 'success', title: 'VEHÍCULO VENDIDO', text: `Unidad ${placa} marcada como VENDIDO`, timer: 1500, showConfirmButton: false });
                loadVehiculos();
            } else {
                Swal.fire('Error', res.message || 'Error al marcar como vendido', 'error');
            }
        });
    });
}

function eliminarUnidad(id, placa) {
    Swal.fire({
        title: 'ELIMINAR UNIDAD',
        html: `<div class="text-start">
            <p class="fw-bold mb-2">Unidad: <span class="text-danger">${placa}</span></p>
            <p class="mb-0 small">Se cambiará el estado a <strong>VENDIDO</strong> y se eliminará del listado activo.</p>
        </div>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'SÍ, ELIMINAR',
        cancelButtonText: 'CANCELAR',
        confirmButtonColor: '#d6336c',
    }).then(result => {
        if (!result.isConfirmed) return;
        fetch('{{ url("api/vehiculos/vender") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
            body: JSON.stringify({ id_vehiculo: id })
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                Swal.fire({ icon: 'success', title: 'ELIMINADO', text: `Unidad ${placa} dada de baja`, timer: 1500, showConfirmButton: false });
                loadVehiculos();
            } else {
                Swal.fire('Error', res.message || 'Error al eliminar', 'error');
            }
        });
    });
}

function seleccionarConductor(select) {
    const id = select.value;
    document.getElementById('fd_id_personal').value = id;
    const nombre = id ? select.options[select.selectedIndex].text : 'SIN CONDUCTOR';
    document.getElementById('fd_conductor_nombre').textContent = nombre;
    document.getElementById('fd_conductor_display').style.display = 'flex';
    document.getElementById('fd_id_personal_select').style.display = 'none';
    document.getElementById('fd_btn_cambiar_conductor').style.display = id ? 'inline-block' : 'none';
}

function cargarTodosConductores() {
    const sel = document.getElementById('fd_id_personal_select');
    sel.innerHTML = '<option value="">SELECCIONE...</option>';
    fetch('{{ url("api/personal") }}', {
        headers: { 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            (res.data || []).filter(p => p.estado == 1).forEach(p => {
                const opt = document.createElement('option');
                opt.value = p.id_personal;
                opt.textContent = (p.nombres || '') + ' ' + (p.apellidos || '');
                if (p.id_personal == document.getElementById('fd_id_personal').value) opt.selected = true;
                sel.appendChild(opt);
            });
        }
        sel.innerHTML += '<option value="">— QUITAR CONDUCTOR —</option>';
    });
    document.getElementById('fd_conductor_display').style.display = 'none';
    sel.style.display = 'block';
    sel.focus();
}

function prepararIngreso(id) {
    const v = vehiculos.find(x => x.id_vehiculo == id);
    if (!v) return;
    document.getElementById('fleteDashUnidad').textContent = 'UNIDAD: ' + (v.placa_vehiculo || '—');
    document.getElementById('fd_id_vehiculo_val').value = id;

    // Cargar valores guardados del localStorage o usar defaults
    const savedValues = JSON.parse(localStorage.getItem('fleteValues') || '{}');

    document.getElementById('fd_id_tramo').value = savedValues.fd_id_tramo || '';
    document.getElementById('fd_cliente_nombre').value = savedValues.fd_cliente_nombre || 'INDUSTRIAS OLEAGINOSAS S.A.';
    document.getElementById('fd_toneladas').value = savedValues.fd_toneladas || '0';
    document.getElementById('fd_concepto').value = savedValues.fd_concepto || 'TRANSPORTE DE SOYA';
    document.getElementById('fd_fecha_ingreso').value = savedValues.fd_fecha_ingreso || new Date().toISOString().split('T')[0];

    // Ruta, tarifas y montos NO se restauran: se derivan de la ruta y de las
    // toneladas. Restaurarlos directo era el bug: el modal abria mostrando
    // el total del flete anterior y el operador enviaba el guardado sin
    // tocar nada.
    const selTramo = document.getElementById('fd_id_tramo');
    if (selTramo.value) {
        seleccionarRuta(selTramo);
    }

    // Siempre al final: el monto se recalcula desde toneladas x Bs/TON, nunca
    // desde lo que quedara guardado de la carga anterior.
    recalcularMontoDash();

    // Set conductor from vehicle data directly
    const conductorId = v.id_personal;
    const conductorNombre = v.conductor || '';
    document.getElementById('fd_id_personal').value = conductorId || '';
    document.getElementById('fd_conductor_nombre').textContent = conductorNombre || 'SIN CONDUCTOR';
    document.getElementById('fd_conductor_display').style.display = 'flex';
    document.getElementById('fd_id_personal_select').style.display = 'none';
    document.getElementById('fd_btn_cambiar_conductor').style.display = conductorId ? 'inline-block' : 'none';

    document.getElementById('modalFleteDashboard').style.display = 'flex';
}

function cerrarModalFleteDash() {
    document.getElementById('modalFleteDashboard').style.display = 'none';
}

function guardarFleteDash(event) {
    event.preventDefault();
    const data = {
        id_vehiculo: document.getElementById('fd_id_vehiculo_val').value,
        id_personal: document.getElementById('fd_id_personal').value || null,
        // Sin esto la ruta no se guardaba: el envio se arma a mano campo por
        // campo y este faltaba, aunque el select viniera con la ruta elegida.
        id_tramo: document.getElementById('fd_id_tramo').value || null,
        cliente_nombre: document.getElementById('fd_cliente_nombre').value,
        monto: document.getElementById('fd_monto').value,
        monto_usd: document.getElementById('fd_monto_usd').value,
        tipo_cambio: document.getElementById('fd_tipo_cambio').value || null,
        toneladas: document.getElementById('fd_toneladas').value || 0,
        concepto: document.getElementById('fd_concepto').value,
        fecha_ingreso: document.getElementById('fd_fecha_ingreso').value,
    };
    if (!data.monto || parseFloat(data.monto) <= 0) { Swal.fire('Requerido', 'El monto debe ser mayor a 0', 'warning'); return; }

    document.getElementById('btnGuardarFleteDash').disabled = true;
    document.getElementById('btnGuardarFleteDash').innerHTML = '<i class="fas fa-spinner fa-spin"></i> GUARDANDO...';

    fetch('{{ route("facturacion.store") }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
        body: JSON.stringify(data)
    })
    .then(async r => {
        const text = await r.text();
        try { return JSON.parse(text); }
        catch (e) { return { success: false, message: 'Error del servidor: HTTP ' + r.status + ' - ' + text.substring(0, 200) }; }
    })
    .then(res => {
        document.getElementById('btnGuardarFleteDash').disabled = false;
        document.getElementById('btnGuardarFleteDash').innerHTML = '<i class="fas fa-save"></i> GUARDAR FLETE';
        if (res.success) {
            Swal.fire({ icon: 'success', title: 'FLETE REGISTRADO', text: res.message || 'Ingreso registrado exitosamente', timer: 2000, showConfirmButton: false });
            cerrarModalFleteDash();
            loadVehiculos();
        } else {
            Swal.fire('Error', res.message || 'Error al guardar el flete', 'error');
        }
    });
}

function editarVehiculo(id) {
    window.location.href = `{{ url('vehiculos/${id}/editar') }}`;
}

let _reportVehiculoId = null;
let _reportPlacaTexto = '';

function fIsolocal(d) {
    const pad = n => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

function abrirReporte(id, placa) {
    _reportVehiculoId = id;
    _reportPlacaTexto = placa;
    document.getElementById('reportePlaca').textContent = placa;
    document.getElementById('reporteModal').style.display = 'flex';

    const hoy = new Date();
    document.getElementById('rfDashTipo').value = 'TODO';
    document.getElementById('rfDashDesde').value = fIsolocal(new Date(hoy.getFullYear(), hoy.getMonth(), 1));
    document.getElementById('rfDashHasta').value = fIsolocal(hoy);

    cargarReporteDash();
}

function aplicarFiltrosDash() {
    if (_reportVehiculoId === null) return;
    cargarReporteDash();
}

function limpiarFiltrosDash() {
    if (_reportVehiculoId === null) return;
    const hoy = new Date();
    document.getElementById('rfDashTipo').value = 'TODO';
    document.getElementById('rfDashDesde').value = fIsolocal(new Date(hoy.getFullYear(), hoy.getMonth(), 1));
    document.getElementById('rfDashHasta').value = fIsolocal(hoy);
    cargarReporteDash();
}

async function borrarMovimientoDash(index) {
    const item = (window._reportDataDash || [])[index];
    if (!item) return;
    const esIngreso = item.tipo_registro === 'INGRESO';
    const url = esIngreso ? `{{ url('facturacion') }}/${item.id}` : `{{ url('gastos') }}/${item.id}`;
    const accion = esIngreso ? 'ANULAR este flete' : 'ELIMINAR este gasto';
    if (!confirm(`¿Seguro que deseas ${accion}?\n\n${item.concepto || item.recorrido || ''}\n\nBs. ${esIngreso ? parseFloat(item.ingreso || 0).toFixed(2) : parseFloat(item.egreso || 0).toFixed(2)}`)) return;
    try {
        const r = await fetch(url, {
            method: 'DELETE',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
        });
        const datos = await r.clone().json().catch(() => ({}));
        if (r.ok && datos.success) {
            abrirReporte(_reportVehiculoId, _reportPlacaTexto);
        } else {
            alert(datos.message || 'No se pudo borrar el registro.');
        }
    } catch {
        alert('ERROR de red al intentar borrar el registro.');
    }
}

function cargarReporteDash() {
    const desde = document.getElementById('rfDashDesde').value;
    const hasta = document.getElementById('rfDashHasta').value;
    const tipo = document.getElementById('rfDashTipo').value;

    const extra = [];
    if (desde) extra.push(`fecha_inicio=${desde}`);
    if (hasta) extra.push(`fecha_fin=${hasta}`);
    if (tipo && tipo !== 'TODO') extra.push(`tipo=${tipo}`);

    fetch(`{{ url('api/reportes/filtro') }}?id_vehiculo=${_reportVehiculoId}${extra.length ? '&' + extra.join('&') : ''}`, {
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    })
    .then(r => r.json())
    .then(res => {
        let html = '';
        if (res.success && res.data) {
            window._reportDataDash = res.data;
            const totalIngresos = parseFloat(res.resumen?.total_ingresos || 0);
            const totalEgresos = parseFloat(res.resumen?.total_egresos || 0);
            const balance = totalIngresos - totalEgresos;
            const toneladas = res.data.filter(i => i.tipo_registro === 'INGRESO').reduce((s, i) => s + parseFloat(i.toneladas || 0), 0);

            html = `
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <div class="p-3 text-center" style="background:var(--mint);border:3px solid var(--line-strong);">
                            <div class="small fw-bold text-uppercase" style="color:var(--muted);">Total Ingresos</div>
                            <div class="fs-5 fw-bold" style="color:var(--success);">Bs. ${totalIngresos.toFixed(2)}</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 text-center" style="background:var(--coral-soft);border:3px solid var(--line-strong);">
                            <div class="small fw-bold text-uppercase" style="color:var(--muted);">Total Egresos</div>
                            <div class="fs-5 fw-bold" style="color:var(--danger);">Bs. ${totalEgresos.toFixed(2)}</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 text-center" style="background:var(--sun-soft);border:3px solid var(--line-strong);">
                            <div class="small fw-bold text-uppercase" style="color:var(--muted);">Balance Neto</div>
                            <div class="fs-5 fw-bold" style="color:${balance >= 0 ? 'var(--success)' : 'var(--danger)'};">Bs. ${balance.toFixed(2)}</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 text-center" style="background:var(--line);border:3px solid var(--line-strong);">
                            <div class="small fw-bold text-uppercase" style="color:var(--muted);">Toneladas</div>
                            <div class="fs-5 fw-bold">${toneladas.toFixed(2)} tn</div>
                        </div>
                    </div>
                </div>
                <div style="border:3px solid var(--line-strong);max-height:55vh;overflow-y:auto;">
                    <table class="table mb-0" id="reporteTableDash">
                        <thead class="sticky-top" style="background: var(--primary);color:#fff;">
                            <tr>
                                <th style="padding:10px 12px;border:1px solid var(--ink);">FECHA</th>
                                <th style="padding:10px 12px;border:1px solid var(--ink);">TIPO</th>
                                <th style="padding:10px 12px;border:1px solid var(--ink);">RECORRIDO</th>
                                <th style="padding:10px 12px;border:1px solid var(--ink);text-align:right;">TONELADAS</th>
                                <th style="padding:10px 12px;border:1px solid var(--ink);text-align:center;width:40px;">ED</th>
                                <th style="padding:10px 12px;border:1px solid var(--ink);text-align:center;width:40px;">DEL</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${res.data.map((item, i) => {
                                const recorrido = item.tipo_registro === 'INGRESO'
                                    ? ((item.origen || '') + (item.destino ? ' → ' + item.destino : ''))
                                    : (item.concepto || '—');
                                const monto = item.tipo_registro === 'INGRESO'
                                    ? parseFloat(item.ingreso || 0).toFixed(2)
                                    : parseFloat(item.egreso || 0).toFixed(2);
                                const ton = parseFloat(item.toneladas || 0).toFixed(2);
                                const celdaToneladas = item.tipo_registro === 'INGRESO'
                                    ? `${ton} tn`
                                    : '—';
                                const bg = item.tipo_registro === 'INGRESO' ? 'var(--mint)' : 'var(--coral-soft)';
                                const color = item.tipo_registro === 'INGRESO' ? 'var(--success)' : 'var(--danger)';
                                const detalle = item.tipo_registro === 'INGRESO'
                                    ? '<span class="fw-bold">BS:</span> ' + monto + ' | <span class="fw-bold">CLIENTE:</span> ' + (item.cliente_nombre || '—') + ' | <span class="fw-bold">COND:</span> ' + (item.conductor_asignado || '—') + ' | <span class="fw-bold">TN:</span> ' + (parseFloat(item.toneladas || 0)) + ' | <span class="fw-bold">PAGO:</span> ' + (item.tipo_pago || '—')
                                    : '<span class="fw-bold">TIPO:</span> ' + (item.tipo_gasto || '—') + ' | <span class="fw-bold">PROV:</span> ' + (item.proveedor || '—') + ' | <span class="fw-bold">KM:</span> ' + (item.kilometraje || '—') + ' | <span class="fw-bold">BS:</span> ' + monto;
                                const editUrl = item.tipo_registro === 'INGRESO'
                                    ? `{{ url('facturacion') }}/${item.id}/editar`
                                    : `{{ url('gastos') }}/${item.id}/editar`;
                                const botonBorrar = item.tipo_registro === 'CONSUMO'
                                    ? '<span style="opacity:.25;">✖</span>'
                                    : `<button class="btn btn-sm border-black fw-bold" style="padding:2px 8px;font-size:.75rem;background:var(--coral);color:#fff;" onclick="event.stopPropagation();borrarMovimientoDash(${i});" title="BORRAR"><i class="fas fa-trash"></i></button>`;
                                return `
                                <tr class="dash-tr-${i}" style="cursor:pointer;border-left:4px solid ${color};" onclick="toggleDetalleDash(${i})">
                                    <td style="padding:8px 12px;border:1px solid var(--line);white-space:nowrap;font-weight:600;">${item.fecha ? item.fecha.split(' ')[0] : '—'}</td>
                                    <td style="padding:8px 12px;border:1px solid var(--line);">
                                        <span class="badge fw-bold px-3 py-1" style="border:2px solid var(--line-strong);background:${bg};color: var(--ink);">${item.tipo_registro === 'INGRESO' ? '↑ INGRESO' : '↓ EGRESO'}</span>
                                    </td>
                                    <td style="padding:8px 12px;border:1px solid var(--line);font-weight:600;">${recorrido || '—'}</td>
                                    <td style="padding:8px 12px;border:1px solid var(--line);text-align:right;font-weight:700;color:${color};">${celdaToneladas}</td>
                                    <td style="padding:8px 12px;border:1px solid var(--line);text-align:center;">
                                        <a href="${editUrl}" class="btn btn-sm btn-warning border-black fw-bold" style="padding:2px 8px;font-size:.75rem;" onclick="event.stopPropagation();" title="EDITAR"><i class="fas fa-edit"></i></a>
                                    </td>
                                    <td style="padding:8px 12px;border:1px solid var(--line);text-align:center;font-weight:700;font-size:0.85rem;">${botonBorrar}</td>
                                </tr>
                                <tr id="dash-detalle-${i}" style="display:none;">
                                    <td colspan="6" style="padding:0;border:3px solid var(--line-strong);border-top:none;background:var(--surface);">
                                        <div style="padding:12px 16px;">
                                            <div class="mb-1"><span class="fw-bold">N° DOC:</span> ${item.nro_documento || '—'}</div>
                                            <div class="mb-1">${detalle}</div>
                                            ${item.observaciones ? '<div class="mb-0"><span class="fw-bold">OBS:</span> ' + item.observaciones + '</div>' : ''}
                                        </div>
                                    </td>
                                </tr>`;
                            }).join('')}
                            ${res.data.length === 0 ? '<tr><td colspan="6" class="text-center py-5 fw-bold opacity-50">NO SE REGISTRARON MOVIMIENTOS</td></tr>' : ''}
                        </tbody>
                    </table>
                </div>
                <div class="mt-3 text-end fw-bold" style="font-size:0.9rem;">
                    TOTAL INGRESOS: <span style="color:var(--success);">Bs. ${totalIngresos.toFixed(2)}</span>
                    &nbsp;|&nbsp;
                    TOTAL EGRESOS: <span style="color:var(--danger);">Bs. ${totalEgresos.toFixed(2)}</span>
                    &nbsp;|&nbsp;
                    BALANCE: <span style="color:${balance >= 0 ? 'var(--success)' : 'var(--danger)'};">Bs. ${balance.toFixed(2)}</span>
                </div>`;
        } else {
            html = '<div class="text-center py-5"><h4 class="fw-bold">SIN DATOS DISPONIBLES</h4></div>';
        }
        document.getElementById('reporteContent').innerHTML = html;
    })
    .catch(() => {
        document.getElementById('reporteContent').innerHTML = '<div class="text-center py-5"><h4 class="fw-bold text-danger">ERROR AL CARGAR REPORTE</h4></div>';
    });
}

function cerrarReporte() {
    document.getElementById('reporteModal').style.display = 'none';
}

function toggleDetalleDash(index) {
    const row = document.getElementById('dash-detalle-' + index);
    if (!row) return;
    const isHidden = row.style.display === 'none';
    row.style.display = isHidden ? 'table-row' : 'none';
    const tr = document.querySelector('.dash-tr-' + index);
    if (tr) tr.style.background = isHidden ? 'var(--sun-soft)' : '';
}

function formatCurrency(val) {
    return 'Bs. ' + parseFloat(val || 0).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}
</script>
@endpush
