<?php

declare(strict_types=1);

namespace App\Services\Documentos;

/**
 * Construye la estadistica mensual por unidad a partir de los datos planos
 * de DatosDocumentos y las formulas de CalculadoraDocumentos.
 *
 * Reglas aplicadas:
 *  - El ingreso de cada unidad/mes sale de los viajes reales (no 60/40).
 *  - Tipo de cambio del mes = ingresos Bs / ingresos USD del mes (o 1).
 *  - Gastos USD = gastos Bs / tipo de cambio del mes, redondeado a 2.
 *  - Diferencia = ingresos - gastos en cada moneda.
 *  - Los gastos de la unidad se reparten entre sus rutas en proporcion a
 *    su ingreso, para poder dibujar ingresos y gastos por ruta.
 */
final class EstadisticasDocumentos
{
    /**
     * @param array<string,mixed> $datos Salida de DatosDocumentos::obtener()
     */
    public function __construct(private readonly array $datos)
    {
    }

    /**
     * @return array<string,mixed>
     */
    public function construir(): array
    {
        $anio = (int) ($this->datos['anio'] ?? (int) date('Y'));
        $tcReferencia = (float) ($this->datos['tipo_cambio_referencia'] ?? 1.0);
        if ($tcReferencia <= 0.0) {
            $tcReferencia = 1.0;
        }

        $unidades = $this->unidadesBase();
        $viajes = $this->normalizarViajes($unidades, $tcReferencia);
        $this->completarUnidades($unidades, $viajes, $tcReferencia);

        $gastosPorUnidadMes = $this->gastosPorUnidadMes($unidades);
        $gastosDetalleMesUnidad = $this->gastosDetalleMesUnidad($unidades);
        $viajesMesUnidad = [];
        $ingresosMesBs = array_fill(1, 12, 0.0);
        $ingresosMesUsd = array_fill(1, 12, 0.0);
        $ingresosBancoMes = [];

        foreach ($viajes as $viaje) {
            $mes = $viaje['mes'];
            $id = $viaje['unidad_id'];
            $viajesMesUnidad[$mes][$id][] = $viaje;
            $ingresosMesBs[$mes] += $viaje['monto_bs'];
            $ingresosMesUsd[$mes] += $viaje['monto_usd'];

            $bancoId = (int) ($viaje['banco_id'] ?? 0);
            if ($bancoId > 0) {
                $ingresosBancoMes[$bancoId][$mes]['cantidad'] = ($ingresosBancoMes[$bancoId][$mes]['cantidad'] ?? 0) + 1;
                $ingresosBancoMes[$bancoId][$mes]['bs'] = ($ingresosBancoMes[$bancoId][$mes]['bs'] ?? 0.0) + $viaje['monto_bs'];
                $ingresosBancoMes[$bancoId][$mes]['usd'] = ($ingresosBancoMes[$bancoId][$mes]['usd'] ?? 0.0) + $viaje['monto_usd'];
            }
        }

        $meses = [];
        $totalAnual = [
            'ingresos_bs' => 0.0,
            'gastos_bs' => 0.0,
            'diferencia_bs' => 0.0,
            'ingresos_usd' => 0.0,
            'gastos_usd' => 0.0,
            'diferencia_usd' => 0.0,
            'toneladas' => 0.0,
        ];

        for ($mes = 1; $mes <= 12; $mes++) {
            $tipoCambioMes = CalculadoraDocumentos::tipoCambio(
                $ingresosMesBs[$mes],
                $ingresosMesUsd[$mes]
            );

            $activas = [];
            $sumIngresosBs = 0.0;
            $sumIngresosUsd = 0.0;
            $sumGastosBs = 0.0;
            $sumGastosUsd = 0.0;
            $sumToneladas = 0.0;

            foreach ($unidades as $id => $unidad) {
                $viajesUnidad = $viajesMesUnidad[$mes][$id] ?? [];
                $ingresosBs = array_sum(array_column($viajesUnidad, 'monto_bs'));
                $ingresosUsd = array_sum(array_column($viajesUnidad, 'monto_usd'));
                $toneladasUnidad = array_sum(array_column($viajesUnidad, 'toneladas'));
                $gastosBs = (float) ($gastosPorUnidadMes[$id][$mes] ?? 0.0);

                if ($ingresosBs == 0.0 && $ingresosUsd == 0.0 && $gastosBs == 0.0) {
                    continue;
                }

                $gastosUsd = CalculadoraDocumentos::gastosEnDolares($gastosBs, $tipoCambioMes);

                $rutas = CalculadoraDocumentos::repartirViajesPorRuta(
                    $viajesUnidad,
                    (float) $unidad['precio_tonelada']
                );
                $rutas = CalculadoraDocumentos::repartirGastosPorRuta(
                    $rutas,
                    $gastosBs,
                    $gastosUsd,
                    $tipoCambioMes
                );

                $rutasLista = [];
                foreach ($rutas as $ruta) {
                    $rutasLista[] = [
                        'ruta' => $ruta['ruta'],
                        'viajes' => (int) $ruta['viajes'],
                        'toneladas' => round((float) $ruta['toneladas'], 2),
                        'monto_bs' => round((float) $ruta['monto_bs'], 2),
                        'monto_usd' => round((float) $ruta['monto_usd'], 2),
                        'gastos_bs' => round((float) ($ruta['gastos_bs'] ?? 0.0), 2),
                        'gastos_usd' => round((float) ($ruta['gastos_usd'] ?? 0.0), 2),
                        'tipo_cambio' => round(
                            ((float) $ruta['tipo_cambio']) > 0.0
                                ? (float) $ruta['tipo_cambio']
                                : $tipoCambioMes,
                            4
                        ),
                    ];
                }

                $gastosLista = $gastosDetalleMesUnidad[$id][$mes] ?? [];
                foreach ($gastosLista as &$gastoDetalle) {
                    $gastoDetalle['monto_usd'] = CalculadoraDocumentos::gastosEnDolares(
                        (float) ($gastoDetalle['monto_bs'] ?? 0.0),
                        $tipoCambioMes
                    );
                }
                unset($gastoDetalle);

                $activas[] = [
                    'id' => $id,
                    'placa' => $unidad['placa'],
                    'ruta_principal' => $unidad['ruta_principal'],
                    'precio_tonelada' => $unidad['precio_tonelada'],
                    'toneladas' => round($toneladasUnidad, 2),
                    'ingresos_bs' => round($ingresosBs, 2),
                    'gastos_bs' => round($gastosBs, 2),
                    'diferencia_bs' => CalculadoraDocumentos::diferencia($ingresosBs, $gastosBs),
                    'ingresos_usd' => round($ingresosUsd, 2),
                    'gastos_usd' => $gastosUsd,
                    'diferencia_usd' => CalculadoraDocumentos::diferencia($ingresosUsd, $gastosUsd),
                    'tipo_cambio' => $tipoCambioMes,
                    'rutas' => $rutasLista,
                    'viajes' => $this->detalleViajes($viajesUnidad),
                    'gastos' => $gastosLista,
                ];

                $sumIngresosBs += $ingresosBs;
                $sumIngresosUsd += $ingresosUsd;
                $sumGastosBs += $gastosBs;
                $sumGastosUsd += $gastosUsd;
                $sumToneladas += $toneladasUnidad;
            }

            usort($activas, static fn (array $a, array $b): int => strcmp($a['placa'], $b['placa']));

            $viajesMes = [];
            $gastosMes = [];
            foreach ($activas as $activa) {
                foreach ($activa['viajes'] as $viaje) {
                    $viaje['placa'] = $activa['placa'];
                    $viajesMes[] = $viaje;
                }
                foreach ($activa['gastos'] as $gasto) {
                    $gasto['placa'] = $activa['placa'];
                    $gastosMes[] = $gasto;
                }
            }
            usort($viajesMes, static fn (array $a, array $b): int => strcmp($a['fecha'], $b['fecha']));
            usort($gastosMes, static fn (array $a, array $b): int => strcmp($a['fecha'], $b['fecha']));

            $filaMes = [
                'mes' => $mes,
                'nombre' => CalculadoraDocumentos::MESES[$mes - 1],
                'toneladas' => round($sumToneladas, 2),
                'ingresos_bs' => round($sumIngresosBs, 2),
                'gastos_bs' => round($sumGastosBs, 2),
                'diferencia_bs' => CalculadoraDocumentos::diferencia($sumIngresosBs, $sumGastosBs),
                'ingresos_usd' => round($sumIngresosUsd, 2),
                'gastos_usd' => round($sumGastosUsd, 2),
                'diferencia_usd' => CalculadoraDocumentos::diferencia($sumIngresosUsd, $sumGastosUsd),
                'tipo_cambio' => $tipoCambioMes,
                'total_unidades' => count($activas),
                'unidades' => $activas,
                'viajes' => $viajesMes,
                'gastos' => $gastosMes,
            ];

            $meses[] = $filaMes;

            foreach (['ingresos_bs', 'gastos_bs', 'diferencia_bs', 'ingresos_usd', 'gastos_usd', 'diferencia_usd', 'toneladas'] as $campo) {
                $totalAnual[$campo] += (float) $filaMes[$campo];
            }
        }

        foreach ($totalAnual as $campo => $valor) {
            $totalAnual[$campo] = round((float) $valor, 2);
        }

        $totales = [
            'unidades' => count($unidades),
            'toneladas' => $totalAnual['toneladas'],
            'ingresos_bs' => $totalAnual['ingresos_bs'],
            'ingresos_usd' => $totalAnual['ingresos_usd'],
            'gastos_bs' => $totalAnual['gastos_bs'],
            'gastos_usd' => $totalAnual['gastos_usd'],
            'diferencia_bs' => $totalAnual['diferencia_bs'],
            'diferencia_usd' => $totalAnual['diferencia_usd'],
        ];

        $unidadesLista = [];
        foreach ($unidades as $unidad) {
            $unidadesLista[] = [
                'id' => $unidad['id'],
                'placa' => $unidad['placa'],
                'ruta_principal' => $unidad['ruta_principal'],
                'precio_tonelada' => $unidad['precio_tonelada'],
                'rutas' => $unidad['rutas'],
            ];
        }

        return [
            'anio' => $anio,
            'totales' => $totales,
            'total_anual' => $totalAnual,
            'meses' => $meses,
            'unidades' => $unidadesLista,
            'panel' => $this->panel($tcReferencia, $ingresosBancoMes),
            'generado_en' => now()->toDateTimeString(),
        ];
    }

    /**
     * @return array<int, array<string,mixed>>
     */
    private function unidadesBase(): array
    {
        $unidades = [];

        foreach ($this->datos['vehiculos'] ?? [] as $vehiculo) {
            $id = (int) $vehiculo['id_vehiculo'];
            $unidades[$id] = [
                'id' => $id,
                'placa' => (string) $vehiculo['placa_vehiculo'],
                'ruta_principal' => trim((string) ($vehiculo['tramo_actual'] ?? '')) ?: 'Sin ruta',
                'precio_tonelada' => 0.0,
                'rutas' => [],
                'tramo_actual' => trim((string) ($vehiculo['tramo_actual'] ?? '')),
            ];
        }

        return $unidades;
    }

    /**
     * Normaliza cada ingreso como un viaje real con ruta, monto Bs/USD y TC.
     *
     * @param array<int, array<string,mixed>> $unidades
     * @return list<array<string,mixed>>
     */
    private function normalizarViajes(array $unidades, float $tcReferencia): array
    {
        $viajes = [];

        foreach ($this->datos['ingresos'] ?? [] as $ingreso) {
            $id = (int) $ingreso['id_vehiculo'];
            if (!isset($unidades[$id])) {
                continue;
            }

            $fecha = (string) ($ingreso['fecha_ingreso'] ?? '');
            $mes = (int) date('n', strtotime($fecha));
            if ($mes < 1 || $mes > 12) {
                continue;
            }

            $origen = trim((string) ($ingreso['tramo_origen'] ?? ''));
            if ($origen === '') {
                $origen = trim((string) ($ingreso['origen'] ?? ''));
            }
            $destino = trim((string) ($ingreso['tramo_destino'] ?? ''));
            if ($destino === '') {
                $destino = trim((string) ($ingreso['destino'] ?? ''));
            }

            if ($origen !== '' && $destino !== '') {
                $ruta = $origen . ' → ' . $destino;
            } elseif ($origen !== '') {
                $ruta = $origen;
            } elseif ($destino !== '') {
                $ruta = $destino;
            } else {
                $ruta = 'RUTA NO ESPECIFICADA';
            }

            $montoBs = (float) ($ingreso['monto'] ?? 0.0);
            $tipoCambio = (float) ($ingreso['tipo_cambio'] ?? 0.0);
            $montoUsdCrudo = $ingreso['monto_usd'] ?? null;

            if ($montoUsdCrudo !== null && $montoUsdCrudo !== '') {
                $montoUsd = (float) $montoUsdCrudo;
                if ($tipoCambio <= 0.0 && $montoUsd > 0.0) {
                    $tipoCambio = $montoBs / $montoUsd;
                }
            } else {
                $montoUsd = $tipoCambio > 0.0 ? round($montoBs / $tipoCambio, 2) : 0.0;
            }

            if ($tipoCambio <= 0.0) {
                $tipoCambio = $tcReferencia;
            }

            $conductor = trim(
                (string) ($ingreso['personal_nombres'] ?? '') . ' ' .
                (string) ($ingreso['personal_apellidos'] ?? '')
            );
            if ($conductor === '') {
                $conductor = trim(
                    (string) ($ingreso['vehiculo_nombres'] ?? '') . ' ' .
                    (string) ($ingreso['vehiculo_apellidos'] ?? '')
                );
            }
            if ($conductor === '') {
                $conductor = 'Sin conductor';
            }

            $viajes[] = [
                'id_ingreso' => (int) ($ingreso['id_ingreso'] ?? 0),
                'unidad_id' => $id,
                'banco_id' => (int) ($ingreso['id_banco'] ?? 0),
                'mes' => $mes,
                'nro_documento' => (string) ($ingreso['nro_documento'] ?? ''),
                'ruta' => $ruta,
                'toneladas' => (float) ($ingreso['toneladas'] ?? 0.0),
                'monto_bs' => round($montoBs, 2),
                'monto_usd' => round($montoUsd, 2),
                'tipo_cambio' => $tipoCambio,
                'precio_dolar_tonelada' => (float) ($ingreso['precio_dolar_tonelada'] ?? 0.0),
                'fecha' => $fecha,
                'conductor' => $conductor,
                'estado_factura' => (string) ($ingreso['estado_factura'] ?? ''),
                'numero_factura' => (string) ($ingreso['numero_factura'] ?? ''),
            ];
        }

        return $viajes;
    }

    /**
     * Determina ruta principal, rutas recorridas y precio Bs/tonelada de
     * cada unidad a partir de sus viajes reales.
     *
     * @param array<int, array<string,mixed>> $unidades
     * @param list<array<string,mixed>> $viajes
     */
    private function completarUnidades(array &$unidades, array $viajes, float $tcReferencia): void
    {
        $porUnidad = [];
        foreach ($viajes as $viaje) {
            $porUnidad[$viaje['unidad_id']][] = $viaje;
        }

        foreach ($unidades as $id => &$unidad) {
            $viajesUnidad = $porUnidad[$id] ?? [];

            if ($viajesUnidad === []) {
                $unidad['rutas'] = $unidad['tramo_actual'] !== '' ? [$unidad['tramo_actual']] : [];
                unset($unidad['tramo_actual']);

                continue;
            }

            $frecuencia = [];
            $precioUsdPorRuta = [];
            foreach ($viajesUnidad as $viaje) {
                $ruta = $viaje['ruta'];
                $frecuencia[$ruta] = ($frecuencia[$ruta] ?? 0) + 1;
                if ($viaje['precio_dolar_tonelada'] > 0.0) {
                    $precioUsdPorRuta[$ruta] = $viaje['precio_dolar_tonelada'];
                }
            }

            arsort($frecuencia);
            $rutaPrincipal = (string) array_key_first($frecuencia);
            $unidad['ruta_principal'] = $rutaPrincipal;
            $unidad['rutas'] = array_keys($frecuencia);

            $ultimoViaje = $viajesUnidad[count($viajesUnidad) - 1];
            $tcUnidad = $ultimoViaje['tipo_cambio'] > 0.0
                ? (float) $ultimoViaje['tipo_cambio']
                : $tcReferencia;

            $precioUsd = (float) ($precioUsdPorRuta[$rutaPrincipal] ?? 0.0);
            if ($precioUsd > 0.0) {
                $unidad['precio_tonelada'] = round($precioUsd * $tcUnidad, 2);
            } else {
                $toneladas = array_sum(array_column($viajesUnidad, 'toneladas'));
                $montoBs = array_sum(array_column($viajesUnidad, 'monto_bs'));
                $unidad['precio_tonelada'] = $toneladas > 0.0 ? round($montoBs / $toneladas, 2) : 0.0;
            }

            unset($unidad['tramo_actual']);
        }
        unset($unidad);
    }

    /**
     * @param array<int, array<string,mixed>> $unidades
     * @return array<int, array<int, float>>
     */
    private function gastosPorUnidadMes(array $unidades): array
    {
        $gastos = [];

        foreach ($this->datos['gastos'] ?? [] as $gasto) {
            $id = (int) $gasto['id_vehiculo'];
            if (!isset($unidades[$id])) {
                continue;
            }

            $mes = (int) date('n', strtotime((string) ($gasto['fecha_gasto'] ?? '')));
            if ($mes < 1 || $mes > 12) {
                continue;
            }

            $gastos[$id][$mes] = ($gastos[$id][$mes] ?? 0.0) + (float) ($gasto['monto'] ?? 0.0);
        }

        return $gastos;
    }

    /**
     * @param list<array<string,mixed>> $viajes
     * @return list<array<string,mixed>>
     */
    private function detalleViajes(array $viajes): array
    {
        return array_map(static fn (array $viaje): array => [
            'id' => (int) ($viaje['id_ingreso'] ?? 0),
            'nro_documento' => (string) ($viaje['nro_documento'] ?? ''),
            'fecha' => (string) ($viaje['fecha'] ?? ''),
            'ruta' => (string) ($viaje['ruta'] ?? ''),
            'toneladas' => round((float) ($viaje['toneladas'] ?? 0.0), 2),
            'ingreso_bs' => round((float) ($viaje['monto_bs'] ?? 0.0), 2),
            'ingreso_usd' => round((float) ($viaje['monto_usd'] ?? 0.0), 2),
            'conductor' => (string) ($viaje['conductor'] ?? 'Sin conductor'),
            'estado_factura' => (string) ($viaje['estado_factura'] ?? ''),
            'numero_factura' => (string) ($viaje['numero_factura'] ?? ''),
        ], $viajes);
    }

    /**
     * @param array<int, array<string,mixed>> $unidades
     * @return array<int, array<int, list<array<string,mixed>>>>
     */
    private function gastosDetalleMesUnidad(array $unidades): array
    {
        $detalle = [];

        foreach ($this->datos['gastos'] ?? [] as $gasto) {
            $id = (int) ($gasto['id_vehiculo'] ?? 0);
            if (!isset($unidades[$id])) {
                continue;
            }

            $fecha = (string) ($gasto['fecha_gasto'] ?? '');
            $mes = (int) date('n', strtotime($fecha));
            if ($mes < 1 || $mes > 12) {
                continue;
            }

            $detalle[$id][$mes][] = [
                'id' => (int) ($gasto['id_gasto'] ?? 0),
                'nro_documento' => (string) ($gasto['nro_documento'] ?? ''),
                'fecha' => $fecha,
                'tipo_gasto' => (string) ($gasto['tipo_gasto'] ?? ''),
                'concepto' => (string) ($gasto['concepto'] ?? ''),
                'ruta' => (string) ($gasto['ruta'] ?? ''),
                'proveedor' => (string) ($gasto['proveedor'] ?? ''),
                'monto_bs' => round((float) ($gasto['monto'] ?? 0.0), 2),
            ];
        }

        return $detalle;
    }

    /**
     * Panel derecho: cajas/bancos, cuentas por pagar y fletes por facturar.
     *
     * @return array<string,mixed>
     */
    private function panel(float $tcReferencia, array $ingresosBancoMes = []): array
    {
        $bs = 0.0;
        $usd = 0.0;
        $detalle = [];

        foreach ($this->datos['bancos'] ?? [] as $banco) {
            $moneda = strtoupper(trim((string) ($banco['moneda'] ?? 'BOB')));
            $esUsd = in_array($moneda, ['USD', 'US$', '$US', 'DOLARES', 'DÓLARES'], true);
            $saldo = (float) ($banco['saldo_actual'] ?? 0.0);

            if ($esUsd) {
                $usd += $saldo;
            } else {
                $bs += $saldo;
            }

            $bancoId = (int) ($banco['id_banco'] ?? 0);
            $mesesBanco = [];
            $anteriorBs = 0.0;
            $anteriorUsd = 0.0;
            $totalBs = 0.0;
            $totalUsd = 0.0;
            $totalCantidad = 0;

            for ($mes = 1; $mes <= 12; $mes++) {
                $fila = $ingresosBancoMes[$bancoId][$mes] ?? ['cantidad' => 0, 'bs' => 0.0, 'usd' => 0.0];
                $ingresosBs = round((float) ($fila['bs'] ?? 0.0), 2);
                $ingresosUsd = round((float) ($fila['usd'] ?? 0.0), 2);
                $cantidad = (int) ($fila['cantidad'] ?? 0);

                $mesesBanco[] = [
                    'mes' => $mes,
                    'nombre' => CalculadoraDocumentos::MESES[$mes - 1],
                    'cantidad' => $cantidad,
                    'ingresos_bs' => $ingresosBs,
                    'ingresos_usd' => $ingresosUsd,
                    'diferencia_bs' => round($ingresosBs - $anteriorBs, 2),
                    'diferencia_usd' => round($ingresosUsd - $anteriorUsd, 2),
                ];

                $anteriorBs = $ingresosBs;
                $anteriorUsd = $ingresosUsd;
                $totalBs += $ingresosBs;
                $totalUsd += $ingresosUsd;
                $totalCantidad += $cantidad;
            }

            $detalle[] = [
                'id' => $bancoId,
                'nombre' => (string) ($banco['nombre_banco'] ?? 'Cuenta'),
                'tipo' => (string) ($banco['tipo_cuenta'] ?? ''),
                'moneda' => $esUsd ? 'USD' : 'BOB',
                'saldo' => round($saldo, 2),
                'ingresos_meses' => $mesesBanco,
                'ingresos_totales' => [
                    'cantidad' => $totalCantidad,
                    'bs' => round($totalBs, 2),
                    'usd' => round($totalUsd, 2),
                ],
            ];
        }

        $porPagar = $this->datos['cuentas_por_pagar'] ?? ['cantidad' => 0, 'monto_bs' => 0.0];
        $porFacturar = $this->datos['fletes_por_facturar'] ?? [
            'cantidad' => 0,
            'monto_bs' => 0.0,
            'monto_usd' => 0.0,
        ];

        return [
            'cajas_bancos' => [
                'bs' => round($bs, 2),
                'usd' => round($usd, 2),
                'detalle' => $detalle,
            ],
            'cuentas_por_pagar' => [
                'cantidad' => (int) ($porPagar['cantidad'] ?? 0),
                'bs' => round((float) ($porPagar['monto_bs'] ?? 0.0), 2),
                'usd' => CalculadoraDocumentos::gastosEnDolares(
                    (float) ($porPagar['monto_bs'] ?? 0.0),
                    $tcReferencia
                ),
            ],
            'fletes_por_facturar' => [
                'cantidad' => (int) ($porFacturar['cantidad'] ?? 0),
                'bs' => round((float) ($porFacturar['monto_bs'] ?? 0.0), 2),
                'usd' => round((float) ($porFacturar['monto_usd'] ?? 0.0), 2),
            ],
        ];
    }
}
