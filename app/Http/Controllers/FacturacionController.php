<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\EstadoFactura;
use App\Enums\EstadoVehiculo;
use App\Http\Requests\Facturacion\StoreFleteRequest;
use App\Services\AuditoriaService;
use App\Services\ConfiguracionService;
use App\Services\DocumentoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/**
 * FACTURACION: registro de fletes y su agrupacion en facturas.
 *
 * CAMBIOS RESPECTO A LA VERSION ANTERIOR
 * --------------------------------------
 *  1. Numeracion atomica de la serie I_ (antes: leer el ultimo y sumar 1).
 *  2. `numero_factura` SOLO puede existir si hay fecha de factura: antes se
 *     permitia un numero con fecha NULL, lo que rompia el agrupamiento.
 *  3. El estado arranca siempre en PENDIENTE. Antes `create()` no fijaba
 *     estado y la columna	default 'EMITIDA' producia un estado huerfano
 *     que el listado de pendientes nunca mostraba.
 *  4. El borrado fisico se sustituye por anulacion, coherente con los
 *     reportes que ya excluian el estado ANULADA del balance.
 */
class FacturacionController extends Controller
{
    public function __construct(
        private readonly DocumentoService $documentos,
        private readonly AuditoriaService $auditoria,
        private readonly ConfiguracionService $config,
    ) {}

    public function index(): View
    {
        // El valor aparece en el modal de alta de flete (solo lectura) como
        // información del cambio con el que se van a registrar.
        return view('facturacion.index', [
            'tipoCambioVigente' => $this->config->tipoCambioParaFecha(),
            'fuenteTipoCambio' => $this->config->fuenteTipoCambio(),
        ]);
    }

    public function create(): View
    {
        return view('facturacion.form', $this->datosDeFormulario(['ingreso' => null]));
    }

    public function edit(string $id): View|RedirectResponse
    {
        $ingreso = DB::table('global.ingresos')->where('id_ingreso', $id)->first();

        if (!$ingreso) {
            return redirect()->route('facturacion.index')->with('error', 'Registro no encontrado.');
        }

        return view('facturacion.form', $this->datosDeFormulario(['ingreso' => $ingreso]));
    }

    public function store(StoreFleteRequest $request): JsonResponse|RedirectResponse
    {
        try {
            $datos = $request->datosNormalizados();

            // Cada flete guarda el tipo de cambio con el que se registro:
            // sin esto el reporte no puede reproducir el monto en USD del
            // dia. Si el formulario no lo manda, manda el vigente (con la
            // fuente HISTORICO se usa el valor oficial de la fecha del
            // flete, sabado/domingo resuelven al viernes).
            $datos['tipo_cambio'] ??= $this->config->tipoCambioParaFecha($datos['fecha_ingreso'] ?? null);

            $datos['nro_documento'] = $this->documentos->siguiente('I');
            $datos['fecha_registro'] = now();

            $id = DB::table('global.ingresos')->insertGetId($datos, 'id_ingreso');

            $this->auditoria->registrar(
                'FLETE_REGISTRADO',
                'facturacion',
                "Flete {$datos['nro_documento']} por Bs. " . number_format((float) $datos['monto'], 2),
                ['id' => $id, 'vehiculo' => $datos['id_vehiculo']]
            );

            $mensaje = sprintf('Flete %s registrado exitosamente', $datos['nro_documento']);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $mensaje,
                    'nro_documento' => $datos['nro_documento'],
                    'id_ingreso' => $id,
                ]);
            }

            return redirect()->route('facturacion.index')->with('success', $mensaje);
        } catch (Throwable $e) {
            report($e);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'No se pudo registrar el flete.'], 500);
            }

            return back()->with('error', 'No se pudo registrar el flete.')->withInput();
        }
    }

    public function update(StoreFleteRequest $request, string $id): RedirectResponse
    {
        if (!$this->puedeEditar($request)) {
            abort(403, 'Su rol no permite modificar fletes.');
        }

        $datos = $request->datosNormalizados();

        // Misma regla que el alta: si el formulario no manda tipo de cambio,
        // se queda el vigente en la fecha del flete (fuente HISTORICO).
        $datos['tipo_cambio'] ??= $this->config->tipoCambioParaFecha($datos['fecha_ingreso'] ?? null);

// Inmutables: identidad del documento y estado de facturacion.
// `id_tramo` NO va aqui: cambiar la ruta de un flete es una correccion
// legitima, y sin esto el select guardaba la nueva pero la base conservaba
// la anterior, con origen y destino descuadrados.
unset($datos['estado_factura'], $datos['nro_documento']);

        DB::table('global.ingresos')->where('id_ingreso', $id)->update($datos);

        $this->auditoria->registrar('FLETE_ACTUALIZADO', 'facturacion', "Flete #{$id} actualizado", ['id' => $id]);

        return redirect()->route('facturacion.index')->with('success', 'Flete actualizado exitosamente');
    }

    /** Anulacion logica: el flete sale del balance pero conserva su historia. */
    public function destroy(Request $request, string $id): JsonResponse|RedirectResponse
    {
        if (!$request->user()?->can('anular', 'facturacion')) {
            abort(403, 'Su rol no permite anular fletes.');
        }

        DB::table('global.ingresos')
            ->where('id_ingreso', $id)
            ->update(['estado_factura' => EstadoFactura::Anulada->value]);

        $this->auditoria->registrar('FLETE_ANULADO', 'facturacion', "Flete #{$id} anulado", ['id' => $id]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Flete anulado']);
        }

        return redirect()->route('facturacion.index')->with('success', 'Flete anulado');
    }

    // ------------------------------------------------------------------
    // API
    // ------------------------------------------------------------------

    /** Facturas emitidas, agrupadas por numero. */
    public function apiList(): JsonResponse
    {
        $data = DB::table('global.ingresos')
            ->select(
                'numero_factura',
                'fecha_factura',
                'cliente_nombre',
                DB::raw('COUNT(*) as cantidad_fletes'),
                DB::raw('SUM(monto) as total_monto'),
                'estado_factura',
                DB::raw('SUM(toneladas) as toneladas'),
                // Tipo de cambio con el que se emitieron los fletes. Si la
                // factura agrupa fletes de dias distintos pueden diferir:
                // la vista muestra "min - max" en ese caso.
                DB::raw('MIN(tipo_cambio) as tipo_cambio_min'),
                DB::raw('MAX(tipo_cambio) as tipo_cambio_max')
            )
            ->whereNotNull('numero_factura')
            ->where('estado_factura', '!=', EstadoFactura::Anulada->value)
            ->groupBy('numero_factura', 'fecha_factura', 'cliente_nombre', 'estado_factura')
            ->orderByDesc('fecha_factura')
            ->get();

        return response()->json(['success' => true, 'data' => $data]);
    }

    /** Fletes aun no facturados, paginados. */
    public function apiPendientes(Request $request): JsonResponse
    {
        $query = DB::table('global.ingresos')
            ->leftJoin('global.vehiculos', 'global.ingresos.id_vehiculo', '=', 'global.vehiculos.id_vehiculo')
            ->leftJoin('global.personal', 'global.ingresos.id_personal', '=', 'global.personal.id_personal')
            ->where('global.ingresos.estado_factura', EstadoFactura::Pendiente->value)
            ->select(
                'global.ingresos.*',
                'global.vehiculos.placa_vehiculo',
                DB::raw("COALESCE(CONCAT(global.personal.nombres, ' ', global.personal.apellidos), '') as conductor")
            );

        if ($request->filled('fecha_inicio')) {
            $query->where('global.ingresos.fecha_ingreso', '>=', $request->date('fecha_inicio'));
        }

        if ($request->filled('fecha_fin')) {
            $query->where('global.ingresos.fecha_ingreso', '<=', $request->date('fecha_fin'));
        }

        if ($request->filled('id_tramo')) {
            $query->where('global.ingresos.id_tramo', $request->integer('id_tramo'));
        }

        $pagina = max(1, $request->integer('page', 1));
        $limite = min(max(1, $request->integer('limit', 50)), 200);
        $total = (clone $query)->count();

        $data = $query->orderByDesc('global.ingresos.fecha_ingreso')
            ->skip(($pagina - 1) * $limite)
            ->take($limite)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $data,
            'pagination' => [
                'total' => $total,
                'page' => $pagina,
                'limit' => $limite,
                'pages' => (int) ceil($total / $limite),
            ],
        ]);
    }

    public function apiFletesByFactura(string $numeroFactura): JsonResponse
    {
        $data = DB::table('global.ingresos')
            ->leftJoin('global.vehiculos', 'global.ingresos.id_vehiculo', '=', 'global.vehiculos.id_vehiculo')
            ->leftJoin('global.personal', 'global.ingresos.id_personal', '=', 'global.personal.id_personal')
            ->where('global.ingresos.numero_factura', $numeroFactura)
            ->select(
                'global.ingresos.*',
                'global.vehiculos.placa_vehiculo',
                DB::raw("COALESCE(CONCAT(global.personal.nombres, ' ', global.personal.apellidos), '') as conductor_asignado")
            )
            ->get();

        return response()->json(['success' => true, 'data' => $data]);
    }

    /** Agrupa varios fletes en una misma factura. */
    public function apiBatchFacturar(Request $request): JsonResponse
    {
        if (!$request->user()?->can('crear', 'facturacion')) {
            return response()->json(['success' => false, 'message' => 'Sin permisos para facturar.'], 403);
        }

        $validado = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            // Sin el prefijo `global.`: Laravel parsea `exists:global.ingresos` como
// conexion "global" + tabla "ingresos" y falla con "Database connection
// [global] not configured". El esquema ya viene resuelto por el
// `search_path=global` de config/database.php.
'ids.*' => ['integer', 'exists:ingresos,id_ingreso'],
            'numero_factura' => ['required', 'string', 'max:50'],
            'fecha_factura' => ['required', 'date'],
            'cliente_nombre' => ['required', 'string', 'max:200'],
            // Forma de cobro del lote: caja (efectivo) o una cuenta bancaria.
            'tipo_pago' => ['nullable', 'string', 'in:EFECTIVO,BANCO'],
            'id_banco' => [
                'nullable',
                'integer',
                Rule::exists('bancos', 'id_banco'),
                'required_if:tipo_pago,BANCO',
            ],
        ]);

        $ids = array_map('intval', $validado['ids']);
        $tipoPago = $validado['tipo_pago'] ?? 'EFECTIVO';
        $idBanco = $tipoPago === 'BANCO' ? ($validado['id_banco'] ?? null) : null;

        // Solo se facturan fletes que siguen PENDIENTE: evita facturar dos
        // veces por una doble pulsacion o un reintento de red.
        $afectados = DB::table('global.ingresos')
            ->whereIn('id_ingreso', $ids)
            ->where('estado_factura', EstadoFactura::Pendiente->value)
            ->update([
                'numero_factura' => $validado['numero_factura'],
                'fecha_factura' => $validado['fecha_factura'],
                'cliente_nombre' => $validado['cliente_nombre'],
                'estado_factura' => EstadoFactura::Facturada->value,
                'tipo_pago' => $tipoPago,
                'id_banco' => $idBanco,
            ]);

        $this->auditoria->registrar('LOTE_FACTURADO', 'facturacion', "Factura {$validado['numero_factura']}", [
            'fletes' => $afectados,
            'factura' => $validado['numero_factura'],
        ]);

        return response()->json([
            'success' => true,
            'message' => "{$afectados} flete(s) facturados exitosamente",
            'facturados' => $afectados,
        ]);
    }

    /** Marca una factura como cobrada (o la devuelve a facturada). */
    public function apiToggleCobrado(Request $request): JsonResponse
    {
        $validado = $request->validate([
            'numero_factura' => ['required', 'string', 'max:50'],
            'estado' => ['required', 'string', 'in:' . EstadoFactura::Cobrada->value . ',' . EstadoFactura::Facturada->value],
        ]);

        $afectados = DB::table('global.ingresos')
            ->where('numero_factura', $validado['numero_factura'])
            ->update(['estado_factura' => $validado['estado']]);

        $this->auditoria->registrar(
            'FACTURA_ESTADO_CAMBIADO',
            'facturacion',
            "Factura {$validado['numero_factura']} -> {$validado['estado']}",
            ['factura' => $validado['numero_factura'], 'estado' => $validado['estado']]
        );

        return response()->json(['success' => true, 'message' => 'Estado actualizado', 'afectados' => $afectados]);
    }

    public function apiAll(Request $request): JsonResponse
    {
        $query = DB::table('global.ingresos')
            ->leftJoin('global.vehiculos', 'global.ingresos.id_vehiculo', '=', 'global.vehiculos.id_vehiculo')
            ->leftJoin('global.personal', 'global.ingresos.id_personal', '=', 'global.personal.id_personal')
            ->select(
                'global.ingresos.*',
                'global.vehiculos.placa_vehiculo',
                DB::raw("COALESCE(CONCAT(global.personal.nombres, ' ', global.personal.apellidos), '') as conductor_nombre")
            );

        if ($request->filled('estado')) {
            $query->where('global.ingresos.estado_factura', $request->string('estado')->value());
        }

        if ($request->filled('fecha_inicio')) {
            $query->where('global.ingresos.fecha_ingreso', '>=', $request->date('fecha_inicio'));
        }

        if ($request->filled('fecha_fin')) {
            $query->where('global.ingresos.fecha_ingreso', '<=', $request->date('fecha_fin'));
        }

        if ($request->filled('id_tramo')) {
            $query->where('global.ingresos.id_tramo', $request->integer('id_tramo'));
        }

        // Paginacion: el mas reciente primero, 25 por pagina por defecto.
        $pagina = max(1, $request->integer('page', 1));
        $limite = min(max(1, $request->integer('limit', 25)), 100);
        $total = (clone $query)->count();

        $data = $query
            ->orderByDesc('global.ingresos.fecha_ingreso')
            ->orderByDesc('global.ingresos.id_ingreso')
            ->skip(($pagina - 1) * $limite)
            ->take($limite)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $data,
            'pagination' => [
                'total' => $total,
                'page' => $pagina,
                'limit' => $limite,
                'pages' => (int) ceil($total / $limite),
            ],
        ]);
    }

    /**
     * Factura imprimible: los montos y el tipo de cambio con los que se
     * emitio el lote, mas el detalle de cada flete.
     */
    public function imprimirFactura(string $numero): View
    {
        $fletes = DB::table('global.ingresos as i')
            ->leftJoin('global.vehiculos as v', 'i.id_vehiculo', '=', 'v.id_vehiculo')
            ->leftJoin('global.personal as p', 'i.id_personal', '=', 'p.id_personal')
            ->leftJoin('global.tramos as t', 'i.id_tramo', '=', 't.id_tramo')
            ->leftJoin('global.bancos as b', 'i.id_banco', '=', 'b.id_banco')
            ->where('i.numero_factura', $numero)
            ->where('i.estado_factura', '!=', EstadoFactura::Anulada->value)
            ->orderBy('i.fecha_ingreso')
            ->orderBy('i.id_ingreso')
            ->select(
                'i.*',
                'v.placa_vehiculo',
                'b.nombre_banco',
                DB::raw("COALESCE(CONCAT(p.nombres, ' ', p.apellidos), '') as conductor_asignado"),
                DB::raw('COALESCE(t.origen, i.origen, \'\') as origen_real'),
                DB::raw('COALESCE(t.destino, i.destino, \'\') as destino_real')
            )
            ->get();

        if ($fletes->isEmpty()) {
            abort(404, 'Factura no encontrada.');
        }

        $totalBs = round((float) $fletes->sum('monto'), 2);

        // Los fletes viejos pueden no tener monto_usd: se reconstruye con su
        // tipo de cambio para que el total en dolares no quede en cero.
        $totalUsd = round((float) $fletes->sum(function ($f): float {
            if ($f->monto_usd !== null) {
                return (float) $f->monto_usd;
            }

            $tc = (float) ($f->tipo_cambio ?? 0);

            return $tc > 0 ? (float) $f->monto / $tc : 0.0;
        }), 2);

        $toneladas = round((float) $fletes->sum('toneladas'), 2);

        $tiposCambio = $fletes
            ->pluck('tipo_cambio')
            ->filter(fn ($tc) => $tc !== null && (float) $tc > 0)
            ->map(fn ($tc) => (float) $tc)
            ->values();

        $banco = $fletes->firstWhere('nombre_banco', '!=', null)?->nombre_banco;

        $factura = [
            'numero_factura' => $numero,
            'fecha_factura' => $fletes->first()->fecha_factura,
            'cliente_nombre' => $fletes->first()->cliente_nombre,
            'cantidad_fletes' => $fletes->count(),
            'total_bs' => $totalBs,
            'total_usd' => $totalUsd,
            'toneladas' => $toneladas,
            'precio_ton_usd' => $toneladas > 0 ? round($totalUsd / $toneladas, 2) : 0,
            'precio_ton_bs' => $toneladas > 0 ? round($totalBs / $toneladas, 2) : 0,
            'tipo_cambio_min' => $tiposCambio->min(),
            'tipo_cambio_max' => $tiposCambio->max(),
            'forma_pago' => $banco ? 'BANCO: ' . $banco : 'EFECTIVO (CAJA)',
            'estado_factura' => $fletes->first()->estado_factura,
        ];

        return view('facturacion.imprimir-factura', [
            'factura' => $factura,
            'fletes' => $fletes,
        ]);
    }

    public function apiShow(string $id): JsonResponse
    {
        $ingreso = DB::table('global.ingresos')
            ->leftJoin('global.vehiculos', 'global.ingresos.id_vehiculo', '=', 'global.vehiculos.id_vehiculo')
            ->leftJoin('global.personal', 'global.ingresos.id_personal', '=', 'global.personal.id_personal')
            ->select(
                'global.ingresos.*',
                'global.vehiculos.placa_vehiculo',
                DB::raw("COALESCE(CONCAT(global.personal.nombres, ' ', global.personal.apellidos), '') as conductor_nombre")
            )
            ->where('global.ingresos.id_ingreso', $id)
            ->first();

        return response()->json(['success' => true, 'data' => $ingreso]);
    }

    // ------------------------------------------------------------------
    // Internos
    // ------------------------------------------------------------------

    private function puedeEditar(Request $request): bool
    {
        return (bool) $request->user()?->can('editar', 'facturacion');
    }

    /** @return array<string, mixed> */
    private function datosDeFormulario(array $extra = []): array
    {
        return $extra + [
            'vehiculos' => DB::table('global.vehiculos')
                ->whereIn('estado', [
                    EstadoVehiculo::Activo->value,
                    EstadoVehiculo::Taller->value,
                ])
                ->orderByRaw("LPAD(REGEXP_REPLACE(placa_vehiculo, '[^0-9]', '', 'g'), 10, '0')")
                ->get(),
            'personal' => DB::table('global.personal')
                ->where('estado', 1)
                ->select('global.personal.*', DB::raw("CONCAT(nombres, ' ', apellidos) as nombre_completo"))
                ->orderBy('nombres')
                ->get(),
            'tramos' => DB::table('global.tramos')->orderBy('origen')->get(),
            'config' => DB::table('global.configuracion')->pluck('valor', 'llave'),
            'tipo_cambio_vigente' => $this->config->tipoCambioParaFecha(),
            'fuente_tipo_cambio' => $this->config->fuenteTipoCambio(),
        ];
    }
}
