<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\EstadoFactura;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * REPARTICION DE GASTOS.
 *
 * Permite separar un gasto en cuotas/destinos y, ademas, cargar cuotas
 * directamente a los camiones (placas). Cada cuota puede marcarse como
 * PAGADA para dejar constancia de que se verifico el pago.
 *
 * El gasto vinculado NO se modifica: su monto total se sigue contabilizando
 * una vez; el reparto es una asignacion de responsabilidad.
 */
class ReparticionController extends Controller
{
    public function index(): View
    {
        $gastos = DB::table('global.gastos_generales')
            ->where('estado', 'ACTIVO')
            ->orderByDesc('fecha_gasto')
            ->orderByDesc('id_gasto_general')
            ->get(['id_gasto_general', 'nro_documento', 'concepto', 'monto', 'fecha_gasto']);

        $vehiculos = DB::table('global.vehiculos')
            ->whereIn('estado', [1, 2])
            ->orderByRaw("LPAD(REGEXP_REPLACE(placa_vehiculo, '[^0-9]', '', 'g'), 10, '0')")
            ->get(['id_vehiculo', 'placa_vehiculo', 'marca', 'modelo']);

        $repartos = DB::table('global.repartos as r')
            ->leftJoin('global.gastos_generales as gg', 'r.id_gasto_general', '=', 'gg.id_gasto_general')
            ->leftJoin('global.usuarios as u', 'r.creado_por', '=', 'u.id_usuario')
            ->select(
                'r.*',
                'gg.nro_documento as gasto_documento',
                DB::raw("COALESCE(gg.concepto, '') as gasto_concepto"),
                DB::raw("COALESCE(u.nombres || ' ' || u.apellidos, '') as creado_por_nombre")
            )
            ->orderByDesc('r.fecha')
            ->orderByDesc('r.id_reparto')
            ->get();

        $detalles = DB::table('global.reparto_detalles as rd')
            ->leftJoin('global.vehiculos as v', 'rd.id_vehiculo', '=', 'v.id_vehiculo')
            ->whereIn('rd.id_reparto', $repartos->pluck('id_reparto'))
            ->orderBy('rd.id_detalle')
            ->select('rd.*', 'v.placa_vehiculo')
            ->get()
            ->groupBy('id_reparto');

        // Cuotas cargadas a camiones, para la pestaña Rep. Gastos.
        $cuotasCamion = DB::table('global.reparto_detalles as rd')
            ->join('global.repartos as r', 'rd.id_reparto', '=', 'r.id_reparto')
            ->join('global.vehiculos as v', 'rd.id_vehiculo', '=', 'v.id_vehiculo')
            ->leftJoin('global.gastos_generales as gg', 'r.id_gasto_general', '=', 'gg.id_gasto_general')
            ->whereNotNull('rd.id_vehiculo')
            ->orderByDesc('r.fecha')
            ->orderByDesc('r.id_reparto')
            ->orderBy('rd.id_detalle')
            ->select(
                'rd.*',
                'r.concepto as reparto_concepto',
                'r.fecha as reparto_fecha',
                'v.placa_vehiculo',
                DB::raw("COALESCE(gg.nro_documento, '') as gasto_documento")
            )
            ->get();

        // Estado de cuenta por camion (Rep. Ingreso).
        $ingresosPorCamion = DB::table('global.ingresos')
            ->where('estado_factura', '!=', EstadoFactura::Anulada->value)
            ->select('id_vehiculo', DB::raw('SUM(monto) as total'))
            ->groupBy('id_vehiculo')
            ->pluck('total', 'id_vehiculo');

        $gastosPorCamion = DB::table('global.gastos')
            ->select('id_vehiculo', DB::raw('SUM(monto) as total'))
            ->groupBy('id_vehiculo')
            ->pluck('total', 'id_vehiculo');

        $repartosPorCamion = DB::table('global.reparto_detalles')
            ->whereNotNull('id_vehiculo')
            ->select('id_vehiculo', DB::raw('SUM(monto) as total'))
            ->groupBy('id_vehiculo')
            ->pluck('total', 'id_vehiculo');

        $resumenCamiones = $vehiculos->map(function ($v) use ($ingresosPorCamion, $gastosPorCamion, $repartosPorCamion) {
            $ingresos = round((float) ($ingresosPorCamion[$v->id_vehiculo] ?? 0), 2);
            $gastos = round((float) ($gastosPorCamion[$v->id_vehiculo] ?? 0), 2);
            $repartos = round((float) ($repartosPorCamion[$v->id_vehiculo] ?? 0), 2);

            return (object) [
                'id_vehiculo' => $v->id_vehiculo,
                'placa_vehiculo' => $v->placa_vehiculo,
                'marca' => $v->marca,
                'modelo' => $v->modelo,
                'ingresos' => $ingresos,
                'gastos' => $gastos,
                'repartos' => $repartos,
                'saldo' => round($ingresos - $gastos - $repartos, 2),
            ];
        });

        $totalesCamiones = [
            'ingresos' => round($resumenCamiones->sum('ingresos'), 2),
            'gastos' => round($resumenCamiones->sum('gastos'), 2),
            'repartos' => round($resumenCamiones->sum('repartos'), 2),
            'saldo' => round($resumenCamiones->sum('saldo'), 2),
            // Lo que queda por repartir a los socios: solo saldos positivos.
            'socios' => round($resumenCamiones->filter(fn ($c) => $c->saldo > 0)->sum('saldo'), 2),
        ];

        return view('reparticion.index', compact(
            'gastos',
            'vehiculos',
            'repartos',
            'detalles',
            'cuotasCamion',
            'resumenCamiones',
            'totalesCamiones'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('crear', 'gastos_generales'), 403, 'Sin permisos para repartir gastos.');

        $datos = $request->validate([
            'id_gasto_general' => ['nullable', 'integer', 'exists:gastos_generales,id_gasto_general'],
            'concepto' => ['nullable', 'string', 'max:255'],
            'monto_total' => ['nullable', 'numeric', 'min:0.01'],
            'fecha' => ['required', 'date'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'detalles' => ['required', 'array', 'min:1'],
            'detalles.*.id_vehiculo' => ['nullable', 'integer', 'exists:vehiculos,id_vehiculo'],
            'detalles.*.destino' => ['nullable', 'string', 'max:255'],
            'detalles.*.monto' => ['required', 'numeric', 'min:0.01'],
            'detalles.*.observaciones' => ['nullable', 'string', 'max:500'],
        ], [
            'detalles.required' => 'Agregue al menos una cuota o destino para repartir el gasto.',
            'detalles.min' => 'El reparto debe tener al menos una cuota.',
            'detalles.*.monto.required' => 'Cada cuota necesita un monto.',
        ]);

        $gasto = null;
        if (! empty($datos['id_gasto_general'])) {
            $gasto = DB::table('global.gastos_generales')
                ->where('id_gasto_general', $datos['id_gasto_general'])
                ->first();

            if (! $gasto) {
                throw ValidationException::withMessages(['id_gasto_general' => 'El gasto seleccionado no existe.']);
            }
        }

        $concepto = trim((string) ($datos['concepto'] ?? '')) ?: ($gasto->concepto ?? '');
        if ($concepto === '') {
            throw ValidationException::withMessages(['concepto' => 'Indique el concepto del reparto.']);
        }

        // Con gasto vinculado manda su monto; sin gasto se exige el total.
        $montoTotal = $gasto
            ? abs((float) $gasto->monto)
            : (float) ($datos['monto_total'] ?? 0);

        if ($montoTotal <= 0) {
            throw ValidationException::withMessages(['monto_total' => 'El monto total debe ser mayor a cero.']);
        }

        $suma = collect($datos['detalles'])->sum(fn ($d) => (float) $d['monto']);

        // Tolerancia de un centavo por redondeos de cuotas.
        if (abs($suma - $montoTotal) > 0.01) {
            throw ValidationException::withMessages([
                'detalles' => sprintf(
                    'Las cuotas suman Bs. %s y el total es Bs. %s. Deben coincidir.',
                    number_format($suma, 2),
                    number_format($montoTotal, 2)
                ),
            ]);
        }

        // Si la cuota apunta a un camion, el destino es su placa.
        $placas = DB::table('global.vehiculos')
            ->whereIn('id_vehiculo', collect($datos['detalles'])->pluck('id_vehiculo')->filter())
            ->pluck('placa_vehiculo', 'id_vehiculo');

        foreach ($datos['detalles'] as $indice => $detalle) {
            $idVehiculo = ! empty($detalle['id_vehiculo']) ? (int) $detalle['id_vehiculo'] : null;

            if ($idVehiculo && ! $placas->has($idVehiculo)) {
                throw ValidationException::withMessages([
                    "detalles.{$indice}.id_vehiculo" => 'La unidad seleccionada no existe.',
                ]);
            }

            if (! $idVehiculo && trim((string) ($detalle['destino'] ?? '')) === '') {
                throw ValidationException::withMessages([
                    "detalles.{$indice}.destino" => 'Cada cuota necesita un destino o una unidad.',
                ]);
            }
        }

        DB::transaction(function () use ($datos, $request, $gasto, $concepto, $montoTotal, $suma, $placas): void {
            $id = DB::table('global.repartos')->insertGetId([
                'id_gasto_general' => $gasto->id_gasto_general ?? null,
                'concepto' => $concepto,
                'monto_total' => round($montoTotal, 2),
                'fecha' => $datos['fecha'],
                'observaciones' => $datos['observaciones'] ?? null,
                'creado_por' => $request->user()?->id,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_reparto');

            $filas = collect($datos['detalles'])->map(function ($d) use ($id, $placas) {
                $idVehiculo = ! empty($d['id_vehiculo']) ? (int) $d['id_vehiculo'] : null;

                return [
                    'id_reparto' => $id,
                    'id_vehiculo' => $idVehiculo,
                    'destino' => $idVehiculo
                        ? (string) $placas->get($idVehiculo)
                        : trim((string) $d['destino']),
                    'monto' => round((float) $d['monto'], 2),
                    'estado_pago' => 'PENDIENTE',
                    'observaciones' => $d['observaciones'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            })->all();

            DB::table('global.reparto_detalles')->insert($filas);
        });

        return redirect()->route('reparticion.index')
            ->with('success', 'Reparto registrado: Bs. ' . number_format($suma, 2) . ' distribuidos.');
    }

    /** Marca o revierte el pago de una cuota. */
    public function pagarDetalle(Request $request, string $id): RedirectResponse
    {
        $detalle = DB::table('global.reparto_detalles')->where('id_detalle', $id)->first();

        if (! $detalle) {
            return redirect()->route('reparticion.index')->with('error', 'Cuota no encontrada.');
        }

        $pagado = strtoupper((string) $detalle->estado_pago) === 'PAGADO';

        DB::table('global.reparto_detalles')->where('id_detalle', $id)->update([
            'estado_pago' => $pagado ? 'PENDIENTE' : 'PAGADO',
            'fecha_pago' => $pagado ? null : now(),
            'pagado_por' => $pagado ? null : $request->user()?->id,
            'updated_at' => now(),
        ]);

        return redirect()->route('reparticion.index')
            ->with('success', $pagado ? 'Cuota marcada como PENDIENTE.' : 'Cuota marcada como PAGADA.');
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        abort_unless($request->user()?->can('eliminar', 'gastos_generales'), 403, 'Sin permisos para eliminar repartos.');

        DB::table('global.repartos')->where('id_reparto', $id)->delete();

        return redirect()->route('reparticion.index')->with('success', 'Reparto eliminado.');
    }
}
