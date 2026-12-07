<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Factura {{ $factura['numero_factura'] }} - DS TRANSPORTE S.R.L</title>
    <style>
        @page { margin: 14mm 12mm; }
        * { box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 9pt;
            color: #1a1a1a;
            margin: 0;
            padding: 0;
        }
        .no-print { text-align: right; margin-bottom: 10px; }
        .btn-print {
            background: #1a1a1a;
            color: #fff;
            border: none;
            padding: 10px 18px;
            font-weight: 800;
            font-size: 9pt;
            cursor: pointer;
            letter-spacing: .5px;
        }
        .top-bar { border-bottom: 4px solid #1a1a1a; padding-bottom: 12px; margin-bottom: 14px; }
        .top-bar table { width: 100%; border-collapse: collapse; }
        .top-bar td { padding: 0; vertical-align: middle; }
        .company-name { font-size: 22pt; font-weight: 900; letter-spacing: 2px; margin: 0; line-height: 1.1; }
        .company-details { font-size: 7.5pt; color: #555; line-height: 1.6; margin-top: 3px; }
        .logo-box { width: 72px; height: 72px; border: 3px solid #1a1a1a; padding: 4px; text-align: center; }
        .logo-box img { width: 100%; height: 100%; object-fit: contain; }
        .title-section { text-align: center; margin: 14px 0 18px; }
        .factura-title { font-size: 15pt; font-weight: 900; letter-spacing: 2px; margin: 0 0 4px; text-transform: uppercase; }
        .factura-numero { font-size: 13pt; font-weight: 900; font-family: monospace; letter-spacing: 1px; }
        .info-grid { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .info-grid td { border: 2px solid #1a1a1a; padding: 8px 10px; vertical-align: top; }
        .info-label { font-size: 6.8pt; font-weight: 800; text-transform: uppercase; color: #666; letter-spacing: .6px; }
        .info-value { font-size: 10pt; font-weight: 800; margin-top: 2px; }
        .summary-grid { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin-bottom: 16px; }
        .summary-box { border: 3px solid #1a1a1a; padding: 10px 8px; text-align: center; }
        .summary-box.usd { background: #f0fff0; border-color: #2f7d32; }
        .summary-box.bs { background: #fff8e1; border-color: #a06b00; }
        .summary-box.tc { background: #eef4ff; border-color: #24448c; }
        .summary-box.ton { background: #f5f5f5; }
        .summary-label { font-size: 6.8pt; font-weight: 800; text-transform: uppercase; color: #666; letter-spacing: .5px; }
        .summary-value { font-size: 13pt; font-weight: 900; margin-top: 3px; }
        table.detalle { width: 100%; border-collapse: collapse; }
        table.detalle thead th {
            background: #1a1a1a;
            color: #fff;
            font-size: 7pt;
            text-transform: uppercase;
            letter-spacing: .5px;
            padding: 7px 6px;
            border: 1px solid #1a1a1a;
            text-align: left;
        }
        table.detalle tbody td { padding: 5px 6px; border: 1px solid #bbb; font-size: 7.6pt; vertical-align: middle; }
        table.detalle tbody tr:nth-child(even) { background: #fafafa; }
        .right { text-align: right; }
        .center { text-align: center; }
        .mono { font-family: monospace; font-weight: 700; }
        .footer-total { background: #1a1a1a; color: #fff; font-weight: 800; font-size: 9pt; padding: 9px 10px; text-align: right; letter-spacing: .4px; }
        .footer-note { margin-top: 16px; padding-top: 8px; border-top: 2px solid #ccc; font-size: 6.8pt; color: #888; text-align: center; }
        @media print {
            .no-print { display: none !important; }
            body { font-size: 8.5pt; }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <button class="btn-print" onclick="window.print()"><i>&#128424;</i> IMPRIMIR FACTURA</button>
    </div>

    @php
        $logo = is_file(public_path('logo.png')) ? public_path('logo.png') : null;
        $logoUri = $logo ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($logo)) : null;
        $fmt = static fn ($n) => number_format((float) $n, 2, ',', '.');
        $tcMin = $factura['tipo_cambio_min'];
        $tcMax = $factura['tipo_cambio_max'];
        $tcTexto = $tcMin === null ? '—'
            : (round((float) $tcMin, 2) === round((float) $tcMax, 2)
                ? 'Bs. ' . $fmt($tcMin)
                : 'Bs. ' . $fmt($tcMin) . ' - ' . $fmt($tcMax));
    @endphp

    <div class="top-bar">
        <table>
            <tr>
                <td>
                    <h1 class="company-name">DS TRANSPORTE S.R.L</h1>
                    <div class="company-details">
                        <strong>NIT:</strong> 123456789012 &bull; <strong>Santa Cruz - Bolivia</strong><br>
                        <strong>Dirección:</strong> Av. Principal N° 1234, Zona Central
                    </div>
                </td>
                <td style="width:84px;text-align:right;">
                    <div class="logo-box">
                        @if($logoUri)
                            <img src="{{ $logoUri }}" alt="DS TRANSPORTE">
                        @endif
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="title-section">
        <div class="factura-title">Factura de Fletes</div>
        <div class="factura-numero">N° {{ $factura['numero_factura'] }}</div>
    </div>

    <table class="info-grid">
        <tr>
            <td style="width:50%;">
                <div class="info-label">Cliente</div>
                <div class="info-value">{{ $factura['cliente_nombre'] ?: '—' }}</div>
            </td>
            <td style="width:25%;">
                <div class="info-label">Fecha de facturación</div>
                <div class="info-value">
                    {{ $factura['fecha_factura'] ? \Carbon\Carbon::parse($factura['fecha_factura'])->format('d/m/Y') : '—' }}
                </div>
            </td>
            <td style="width:25%;">
                <div class="info-label">Forma de pago</div>
                <div class="info-value">{{ $factura['forma_pago'] }}</div>
            </td>
        </tr>
    </table>

    <table class="summary-grid">
        <tr>
            <td style="width:25%;">
                <div class="summary-box usd">
                    <div class="summary-label">Monto $us</div>
                    <div class="summary-value">$us {{ $fmt($factura['total_usd']) }}</div>
                </div>
            </td>
            <td style="width:25%;">
                <div class="summary-box bs">
                    <div class="summary-label">Monto Bs.</div>
                    <div class="summary-value">Bs. {{ $fmt($factura['total_bs']) }}</div>
                </div>
            </td>
            <td style="width:25%;">
                <div class="summary-box tc">
                    <div class="summary-label">Tipo de cambio facturado</div>
                    <div class="summary-value" style="font-size:10pt;">{{ $tcTexto }}</div>
                </div>
            </td>
            <td style="width:25%;">
                <div class="summary-box ton">
                    <div class="summary-label">Precio flete / ton</div>
                    <div class="summary-value" style="font-size:10pt;">
                        $us {{ $fmt($factura['precio_ton_usd']) }}<br>
                        <span style="font-size:8.5pt;">Bs. {{ $fmt($factura['precio_ton_bs']) }}</span>
                    </div>
                </div>
            </td>
        </tr>
    </table>

    <table class="detalle">
        <thead>
            <tr>
                <th style="width:11%;">Fecha</th>
                <th style="width:12%;">N° Doc</th>
                <th style="width:10%;">Unidad</th>
                <th style="width:27%;">Ruta</th>
                <th class="right" style="width:10%;">Toneladas</th>
                <th class="right" style="width:10%;">Monto $us</th>
                <th class="right" style="width:9%;">T. Cambio</th>
                <th class="right" style="width:11%;">Monto Bs.</th>
            </tr>
        </thead>
        <tbody>
            @forelse($fletes as $f)
                @php
                    $ruta = trim(($f->origen_real ?? '') . (($f->destino_real ?? '') ? ' → ' . $f->destino_real : ''));
                    $usd = $f->monto_usd !== null
                        ? (float) $f->monto_usd
                        : ((float) ($f->tipo_cambio ?? 0) > 0 ? (float) $f->monto / (float) $f->tipo_cambio : 0);
                @endphp
                <tr>
                    <td>{{ $f->fecha_ingreso ? \Carbon\Carbon::parse($f->fecha_ingreso)->format('d/m/Y') : '—' }}</td>
                    <td class="mono">{{ $f->nro_documento ?: '—' }}</td>
                    <td class="center">{{ $f->placa_vehiculo ?: '—' }}</td>
                    <td>{{ $ruta ?: ($f->concepto ?: '—') }}</td>
                    <td class="right">{{ $fmt($f->toneladas) }}</td>
                    <td class="right">{{ $fmt($usd) }}</td>
                    <td class="right mono">{{ $f->tipo_cambio ? $fmt($f->tipo_cambio) : '—' }}</td>
                    <td class="right" style="font-weight:800;">{{ $fmt($f->monto) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="center" style="padding:20px;font-weight:700;color:#999;">
                        La factura no tiene fletes registrados.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-total">
        TOTAL FACTURADO: $us {{ $fmt($factura['total_usd']) }} &nbsp;|&nbsp; Bs. {{ $fmt($factura['total_bs']) }}
        &nbsp;|&nbsp; {{ $fmt($factura['toneladas']) }} TN &nbsp;|&nbsp; {{ $factura['cantidad_fletes'] }} FLETE(S)
    </div>

    <div class="footer-note">
        DS TRANSPORTE S.R.L - Sistema de Control de Gestión de Transporte &bull;
        Factura {{ $factura['numero_factura'] }} &bull; Documento oficial de gestión interna
    </div>

</body>
</html>
