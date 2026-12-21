<?php

declare(strict_types=1);

namespace App\Services\Documentos;

use Illuminate\Support\Facades\DB;

/**
 * UNICA capa que consulta la base de datos para el dashboard DOCUMENTOS.
 *
 * Devuelve arreglos planos (unidades, viajes, gastos y datos del panel).
 * Si manana los datos vienen de una API o de otra tabla, se reemplaza esta
 * clase y el resto del dashboard (calculos, vista y graficas) no cambia.
 */
final class DatosDocumentos
{
    /**
     * @return array{
     *     anio:int,
     *     vehiculos:list<array<string,mixed>>,
     *     tramos:list<array<string,mixed>>,
     *     ingresos:list<array<string,mixed>>,
     *     gastos:list<array<string,mixed>>,
     *     bancos:list<array<string,mixed>>,
     *     cuentas_por_pagar:array{cantidad:int,monto_bs:float},
     *     fletes_por_facturar:array{cantidad:int,monto_bs:float,monto_usd:float},
     *     tipo_cambio_referencia:float
     * }
     */
    public function obtener(int $anio): array
    {
        $desde = sprintf('%04d-01-01', $anio);
        $hasta = sprintf('%04d-12-31', $anio);

        return [
            'anio' => $anio,
            'vehiculos' => $this->vehiculos(),
            'tramos' => $this->tramos(),
            'ingresos' => $this->ingresos($desde, $hasta),
            'gastos' => $this->gastos($desde, $hasta),
            'bancos' => $this->bancos(),
            'cuentas_por_pagar' => $this->cuentasPorPagar(),
            'fletes_por_facturar' => $this->fletesPorFacturar(),
            'tipo_cambio_referencia' => $this->tipoCambioReferencia(),
        ];
    }

    /** @return list<array<string,mixed>> */
    private function vehiculos(): array
    {
        return DB::table('global.vehiculos')
            ->where('estado', '!=', 3)
            ->orderBy('placa_vehiculo')
            ->get(['id_vehiculo', 'placa_vehiculo', 'tramo_actual', 'estado'])
            ->map(static fn ($fila): array => (array) $fila)
            ->all();
    }

    /** @return list<array<string,mixed>> */
    private function tramos(): array
    {
        return DB::table('global.tramos')
            ->get(['id_tramo', 'origen', 'destino', 'precio_dolar_tonelada'])
            ->map(static fn ($fila): array => (array) $fila)
            ->all();
    }

    /** @return list<array<string,mixed>> */
    private function ingresos(string $desde, string $hasta): array
    {
        return DB::table('global.ingresos as i')
            ->join('global.vehiculos as v', 'v.id_vehiculo', '=', 'i.id_vehiculo')
            ->leftJoin('global.tramos as t', 't.id_tramo', '=', 'i.id_tramo')
            ->leftJoin('global.personal as p', 'p.id_personal', '=', 'i.id_personal')
            ->leftJoin('global.personal as vp', 'vp.id_personal', '=', 'v.id_personal')
            ->whereBetween('i.fecha_ingreso', [$desde, $hasta])
            ->where(static function ($query): void {
                $query->whereNull('i.estado_factura')
                    ->orWhere('i.estado_factura', '!=', 'ANULADA');
            })
            ->orderBy('i.fecha_ingreso')
            ->orderBy('i.id_ingreso')
            ->get([
                'i.id_ingreso',
                'i.id_vehiculo',
                'i.id_banco',
                'v.placa_vehiculo as placa',
                'vp.nombres as vehiculo_nombres',
                'vp.apellidos as vehiculo_apellidos',
                'i.id_tramo',
                't.origen as tramo_origen',
                't.destino as tramo_destino',
                't.precio_dolar_tonelada',
                'i.origen',
                'i.destino',
                'i.nro_documento',
                'i.toneladas',
                'i.monto',
                'i.monto_usd',
                'i.tipo_cambio',
                'i.fecha_ingreso',
                'i.estado_factura',
                'i.numero_factura',
                'p.nombres as personal_nombres',
                'p.apellidos as personal_apellidos',
            ])
            ->map(static fn ($fila): array => (array) $fila)
            ->all();
    }

    /** @return list<array<string,mixed>> */
    private function gastos(string $desde, string $hasta): array
    {
        return DB::table('global.gastos as g')
            ->leftJoin('global.proveedores as pr', 'pr.id_proveedor', '=', 'g.id_proveedor')
            ->whereBetween('g.fecha_gasto', [$desde, $hasta])
            ->orderBy('g.fecha_gasto')
            ->orderBy('g.id_gasto')
            ->get([
                'g.id_gasto',
                'g.id_vehiculo',
                'g.tipo_gasto',
                'g.concepto',
                'g.nro_documento',
                'g.ruta',
                'pr.nombre_proveedor as proveedor',
                'g.monto',
                'g.fecha_gasto',
            ])
            ->map(static fn ($fila): array => (array) $fila)
            ->all();
    }

    /** @return list<array<string,mixed>> */
    private function bancos(): array
    {
        return DB::table('global.bancos')
            ->where('estado', 'ACTIVO')
            ->orderBy('nombre_banco')
            ->get(['id_banco', 'nombre_banco', 'tipo_cuenta', 'moneda', 'saldo_actual'])
            ->map(static fn ($fila): array => (array) $fila)
            ->all();
    }

    /** @return array{cantidad:int,monto_bs:float} */
    private function cuentasPorPagar(): array
    {
        $fila = DB::table('global.gastos_generales')
            ->where('estado', 'ACTIVO')
            ->where('condicion_pago', 'CREDITO')
            ->selectRaw('COUNT(*) as cantidad, COALESCE(SUM(monto), 0) as monto_bs')
            ->first();

        return [
            'cantidad' => (int) ($fila->cantidad ?? 0),
            'monto_bs' => (float) ($fila->monto_bs ?? 0.0),
        ];
    }

    /** @return array{cantidad:int,monto_bs:float,monto_usd:float} */
    private function fletesPorFacturar(): array
    {
        $fila = DB::table('global.ingresos')
            ->where('estado_factura', 'PENDIENTE')
            ->selectRaw(
                'COUNT(*) as cantidad,
                 COALESCE(SUM(monto), 0) as monto_bs,
                 COALESCE(SUM(COALESCE(monto_usd, CASE WHEN tipo_cambio > 0 THEN monto / tipo_cambio ELSE 0 END)), 0) as monto_usd'
            )
            ->first();

        return [
            'cantidad' => (int) ($fila->cantidad ?? 0),
            'monto_bs' => (float) ($fila->monto_bs ?? 0.0),
            'monto_usd' => round((float) ($fila->monto_usd ?? 0.0), 2),
        ];
    }

    private function tipoCambioReferencia(): float
    {
        $valor = DB::table('global.ingresos')
            ->whereNotNull('tipo_cambio')
            ->where('tipo_cambio', '>', 0)
            ->orderByDesc('fecha_ingreso')
            ->orderByDesc('id_ingreso')
            ->value('tipo_cambio');

        return $valor !== null ? (float) $valor : 1.0;
    }
}
