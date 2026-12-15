<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Gestión - DS TRANSPORTE S.R.L</title>
    <style>
        @page {
            margin: 15mm 12mm 20mm 12mm;
            padding: 0;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 8.5pt;
            line-height: 1.35;
            color: #1a1a1a;
            margin: 0;
            padding: 0;
        }
        .top-bar {
            width: 100%;
            border-bottom: 3px solid #1a1a1a;
            padding-bottom: 14px;
            margin-bottom: 14px;
        }
        .top-bar table {
            width: 100%;
            border-collapse: collapse;
        }
        .top-bar td {
            padding: 0;
            border: none;
            vertical-align: middle;
        }
        .logo-box {
            width: 64px;
            height: 64px;
            background: #ffffff;
            border: 2px solid #1a1a1a;
            padding: 4px;
            text-align: right;
        }
        .logo-box img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .company-info {
            text-align: left;
        }
        .company-name {
            font-size: 20pt;
            font-weight: 900;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: #1a1a1a;
            margin: 0 0 2px 0;
            line-height: 1.1;
        }
        .company-details {
            font-size: 7.5pt;
            color: var(--muted);
            line-height: 1.5;
        }
        .company-details strong {
            color: #1a1a1a;
        }
        .report-title-section {
            text-align: center;
            margin-bottom: 16px;
            padding: 10px 0;
            border-bottom: 2px solid var(--line);
        }
        .report-title {
            font-size: 13pt;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #1a1a1a;
            margin: 0 0 3px 0;
        }
        .report-period {
            font-size: 9pt;
            font-weight: 700;
            color: #666;
            margin: 0;
        }
        .summary-grid {
            width: 100%;
            margin-bottom: 16px;
            border-collapse: collapse;
        }
        .summary-grid td {
            padding: 0;
            vertical-align: middle;
        }
        .summary-box {
            margin: 0 4px;
            padding: 10px 8px;
            text-align: center;
            border: 2.5px solid #1a1a1a;
        }
        .summary-box.ingresos { border-color: var(--success); background: #f0fff0; }
        .summary-box.egresos { border-color: var(--danger); background: #fff0f0; }
        .summary-box.balance { border-color: #1a1a1a; background: var(--sun-soft); }
        .summary-label {
            font-size: 6.5pt;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--muted);
            letter-spacing: 0.5px;
        }
        .summary-value {
            font-size: 14pt;
            font-weight: 900;
            margin-top: 3px;
        }
        .summary-box.ingresos .summary-value { color: var(--success); }
        .summary-box.egresos .summary-value { color: var(--danger); }
        .summary-box.balance .summary-value { color: #1a1a1a; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 0;
        }
        thead th {
            background: #1a1a1a;
            color: var(--primary);
            font-weight: 800;
            font-size: 7pt;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            padding: 8px 6px;
            border: 1px solid #1a1a1a;
            text-align: left;
        }
        thead th.right { text-align: right; }
        thead th.center { text-align: center; }
        tbody td {
            padding: 5px 6px;
            border: 1px solid var(--line);
            font-size: 7.5pt;
            vertical-align: middle;
        }
        tbody td.right { text-align: right; }
        tbody td.center { text-align: center; }
        tbody tr:nth-child(even) { background: #fafafa; }
        tbody tr.row-ingreso { border-left: 3px solid var(--success); }
        tbody tr.row-egreso { border-left: 3px solid var(--danger); }
        .badge-tipo {
            display: inline-block;
            padding: 1px 8px;
            font-weight: 800;
            font-size: 6pt;
            letter-spacing: 0.4px;
            border: 1.5px solid #1a1a1a;
        }
        .badge-ingreso { background: var(--mint); color: var(--success); }
        .badge-egreso { background: var(--coral-soft); color: var(--danger); }
        .footer-total {
            background: #1a1a1a;
            color: var(--primary);
            font-weight: 800;
            font-size: 8.5pt;
            padding: 8px 10px;
            text-align: right;
            letter-spacing: 0.4px;
        }
        .footer-note {
            margin-top: 14px;
            padding-top: 8px;
            border-top: 2px solid var(--line);
            font-size: 6.5pt;
            color: #999;
            text-align: center;
        }
        .watermark {
            position: fixed;
            bottom: 8mm;
            right: 8mm;
            font-size: 42pt;
            color: rgba(0,0,0,0.03);
            font-weight: 900;
            transform: rotate(-15deg);
            z-index: -1;
        }
    </style>
</head>
<body>

    <div class="watermark">DS TRANSPORTE S.R.L</div>

    <!-- TOP BAR: Company Info (izquierda) + Logo (derecha) -->
    <div class="top-bar">
        <table>
            <tr>
                <td>
                    <div class="company-info">
                        <div class="company-name">DS TRANSPORTE S.R.L</div>
                        <div class="company-details">
                            <strong>NIT:</strong> 123456789012 &bull;
                            <strong>Santa Cruz - Bolivia</strong><br>
                            <strong>Dirección:</strong> Av. Principal N° 1234, Zona Central
                        </div>
                    </div>
                </td>
                <td style="width:72px;">
                    <div class="logo-box">
                        @if($logoDataUri)
                            <img src="{{ $logoDataUri }}" alt="DS TRANSPORTE">
                        @endif
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <!-- REPORT TITLE -->
    <div class="report-title-section">
        <h2 class="report-title">Reporte de Fletes y Salidas</h2>
        <p class="report-period">{{ date('d/m/Y', strtotime($fechaInicio)) }} al {{ date('d/m/Y', strtotime($fechaFin)) }}</p>
    </div>

    <!-- SUMMARY -->
    @php
        $balance = $totalIngresos - $totalEgresos;
    @endphp
    <table class="summary-grid">
        <tr>
            <td style="width:33.33%;">
                <div class="summary-box ingresos">
                    <div class="summary-label">Total Ingresos</div>
                    <div class="summary-value">Bs. {{ number_format($totalIngresos, 2, ',', '.') }}</div>
                </div>
            </td>
            <td style="width:33.33%;">
                <div class="summary-box egresos">
                    <div class="summary-label">Total Egresos</div>
                    <div class="summary-value">Bs. {{ number_format($totalEgresos, 2, ',', '.') }}</div>
                </div>
            </td>
            <td style="width:33.33%;">
                <div class="summary-box balance">
                    <div class="summary-label">Balance Neto</div>
                    <div class="summary-value">Bs. {{ number_format($balance, 2, ',', '.') }}</div>
                </div>
            </td>
        </tr>
    </table>

    <!-- TABLE -->
    <table>
        <thead>
            <tr>
                <th style="width:8%;">N° Doc</th>
                <th style="width:10%;">Fecha</th>
                <th style="width:7%;">Tipo</th>
                <th style="width:25%;">Recorrido</th>
                <th style="width:9%;">Unidad</th>
                <th style="width:12%;">Gastos</th>
                <th class="right" style="width:12%;">Ingreso</th>
                <th class="right" style="width:12%;">Egreso</th>
                <th style="width:5%;">Detalle</th>
            </tr>
        </thead>
        <tbody>
            @forelse($todo as $item)
                @php
                    $recorrido = $item->tipo_registro === 'INGRESO'
                        ? ($item->origen ?? '') . ($item->destino ? ' → ' . $item->destino : '')
                        : ($item->concepto ?? '—');
                    $gastos = $item->tipo_registro === 'INGRESO' ? 'FLETE' : ($item->tipo_gasto ?? '—');
                    $detalle = $item->tipo_registro === 'INGRESO'
                        ? ($item->cliente_nombre ?? '—')
                        : ($item->proveedor ?? '—');
                @endphp
                <tr class="row-{{ strtolower($item->tipo_registro) }}">
                    <td class="center" style="font-weight:700;font-family:monospace;">{{ $item->nro_documento ?? '—' }}</td>
                    <td style="font-weight:600;">{{ $item->fecha ? date('d/m/Y', strtotime($item->fecha)) : '—' }}</td>
                    <td class="center">
                        <span class="badge-tipo {{ $item->tipo_registro === 'INGRESO' ? 'badge-ingreso' : 'badge-egreso' }}">
                            {{ $item->tipo_registro === 'INGRESO' ? 'INGRESO' : ($item->tipo_registro === 'REPARTO' ? 'REPARTO' : 'EGRESO') }}
                        </span>
                    </td>
                    <td style="font-weight:600;">{{ $recorrido ?: '—' }}</td>
                    <td class="center">{{ $item->placa_vehiculo ?? '—' }}</td>
                    <td style="font-weight:600;">{{ $gastos }}</td>
                    <td class="right" style="font-weight:700;color:var(--success);">
                        {{ $item->tipo_registro === 'INGRESO' ? number_format($item->ingreso, 2, ',', '.') : '—' }}
                    </td>
                    <td class="right" style="font-weight:700;color:var(--danger);">
                        @if($item->tipo_registro === 'INGRESO')
                            —
                        @elseif($item->tipo_registro === 'REPARTO')
                            {{ number_format($item->monto_reparto ?? 0, 2, ',', '.') }}*
                        @else
                            {{ number_format($item->egreso, 2, ',', '.') }}
                        @endif
                    </td>
                    <td style="font-size:6.5pt;">{{ $detalle }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="text-align:center;padding:25px;font-weight:700;color:#999;">
                        No se encontraron registros para el período seleccionado
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- FOOTER TOTALS -->
    <div class="footer-total">
        <span style="margin-right:20px;">TOTAL INGRESOS: Bs. {{ number_format($totalIngresos, 2, ',', '.') }}</span>
        <span style="margin-right:20px;">|</span>
        <span style="margin-right:20px;">TOTAL EGRESOS: Bs. {{ number_format($totalEgresos, 2, ',', '.') }}</span>
        <span style="margin-right:20px;">|</span>
        <span>BALANCE: Bs. {{ number_format($balance, 2, ',', '.') }}</span>
    </div>

    <!-- FOOTER NOTE -->
    <div class="footer-note">
        DS TRANSPORTE S.R.L - Sistema de Control de Gestión de Transporte &bull;
        Generado {{ date('d/m/Y \a \l\a\s H:i') }} &bull;
        {{ count($todo) }} registro(s) &bull;
        Documento oficial de gestión interna
    </div>

@if(!empty($autoPrint))
<script>
    window.onload = function () {
        setTimeout(function () { window.print(); }, 500);
    };
</script>
@endif
</body>
</html>