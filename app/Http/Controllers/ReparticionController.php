<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * REPARTICION DE GASTOS.
 *
 * Permite ver a donde se dirigen los gastos que se separan en cuotas o
 * destinos. El gasto vinculado NO se modifica: su monto total se sigue
 * contabilizando una vez; el reparto es una asignacion informativa.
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

        $detalles = DB::table('global.reparto_detalles')
            ->whereIn('id_reparto', $repartos->pluck('id_reparto'))
            ->orderBy('id_detalle')
            ->get()
            ->groupBy('id_reparto');

        return view('reparticion.index', compact('gastos', 'repartos', 'detalles'));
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
            'detalles' => ['required', 'array', 'min:2'],
            'detalles.*.destino' => ['required', 'string', 'max:255'],
            'detalles.*.monto' => ['required', 'numeric', 'min:0.01'],
            'detalles.*.observaciones' => ['nullable', 'string', 'max:500'],
        ], [
            'detalles.required' => 'Agregue al menos dos destinos o cuotas para repartir el gasto.',
            'detalles.min' => 'El reparto debe tener al menos dos destinos o cuotas.',
            'detalles.*.destino.required' => 'Cada cuota necesita un destino o concepto.',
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

        DB::transaction(function () use ($datos, $request, $gasto, $concepto, $montoTotal, $suma): void {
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

            $filas = collect($datos['detalles'])->map(fn ($d) => [
                'id_reparto' => $id,
                'destino' => trim((string) $d['destino']),
                'monto' => round((float) $d['monto'], 2),
                'observaciones' => $d['observaciones'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ])->all();

            DB::table('global.reparto_detalles')->insert($filas);
        });

        return redirect()->route('reparticion.index')
            ->with('success', 'Reparto registrado: Bs. ' . number_format($suma, 2) . ' distribuidos.');
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        abort_unless($request->user()?->can('eliminar', 'gastos_generales'), 403, 'Sin permisos para eliminar repartos.');

        DB::table('global.repartos')->where('id_reparto', $id)->delete();

        return redirect()->route('reparticion.index')->with('success', 'Reparto eliminado.');
    }
}
