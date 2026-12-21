<?php

declare(strict_types=1);

namespace App\Services\Documentos;

/**
 * Calculos puros del dashboard DOCUMENTOS.
 *
 * No toca la base de datos ni la sesion: recibe numeros y viajes reales y
 * devuelve los importes derivados. Se prueba en tests/Unit para que las
 * reglas contables (tipo de cambio, gastos en USD, diferencias y reparto de
 * viajes por ruta) no dependan de la vista.
 */
final class CalculadoraDocumentos
{
    /** @var list<string> */
    public const MESES = [
        'Enero',
        'Febrero',
        'Marzo',
        'Abril',
        'Mayo',
        'Junio',
        'Julio',
        'Agosto',
        'Septiembre',
        'Octubre',
        'Noviembre',
        'Diciembre',
    ];

    /**
     * Tipo de cambio del mes: ingresos Bs / ingresos USD.
     *
     * Si el mes no tiene ingresos en USD se usa 1 para evitar division
     * entre cero (regla pedida para la vista).
     */
    public static function tipoCambio(float $ingresosBs, float $ingresosUsd): float
    {
        if ($ingresosUsd == 0.0) {
            return 1.0;
        }

        return $ingresosBs / $ingresosUsd;
    }

    /** Gastos en USD = gastos Bs / tipo de cambio del mes, a 2 decimales. */
    public static function gastosEnDolares(float $gastosBs, float $tipoCambio): float
    {
        if ($tipoCambio == 0.0) {
            $tipoCambio = 1.0;
        }

        return round($gastosBs / $tipoCambio, 2);
    }

    /** Diferencia = ingresos - gastos, redondeada a 2 decimales. */
    public static function diferencia(float $ingresos, float $gastos): float
    {
        return round($ingresos - $gastos, 2);
    }

    /**
     * Toneladas de una ruta: monto Bs / precio por tonelada de la unidad.
     */
    public static function toneladas(float $montoBs, float $precioPorTonelada): float
    {
        if ($precioPorTonelada <= 0.0) {
            return 0.0;
        }

        return round($montoBs / $precioPorTonelada, 2);
    }

    /**
     * Agrupa los viajes REALES por la ruta que cada uno recorrio.
     *
     * Reemplaza el reparto de ejemplo 60/40 entre dos rutas: cada registro
     * de ingreso aporta su monto a la ruta real, no una proporcion fija.
     *
     * @param list<array{ruta:string, monto_bs:float, monto_usd:float, toneladas?:float}> $viajes
     * @return array<string, array{ruta:string, viajes:int, toneladas:float, monto_bs:float, monto_usd:float, tipo_cambio:float}>
     */
    public static function repartirViajesPorRuta(array $viajes, float $precioPorTonelada = 0.0): array
    {
        $rutas = [];

        foreach ($viajes as $viaje) {
            $ruta = trim((string) ($viaje['ruta'] ?? ''));
            if ($ruta === '') {
                $ruta = 'RUTA NO ESPECIFICADA';
            }

            if (!isset($rutas[$ruta])) {
                $rutas[$ruta] = [
                    'ruta' => $ruta,
                    'viajes' => 0,
                    'toneladas' => 0.0,
                    'monto_bs' => 0.0,
                    'monto_usd' => 0.0,
                    'tipo_cambio' => 0.0,
                ];
            }

            $montoBs = (float) ($viaje['monto_bs'] ?? 0.0);
            $montoUsd = (float) ($viaje['monto_usd'] ?? 0.0);

            $rutas[$ruta]['viajes']++;
            $rutas[$ruta]['monto_bs'] += $montoBs;
            $rutas[$ruta]['monto_usd'] += $montoUsd;

            if ($precioPorTonelada > 0.0) {
                $rutas[$ruta]['toneladas'] += self::toneladas($montoBs, $precioPorTonelada);
            } else {
                $rutas[$ruta]['toneladas'] += (float) ($viaje['toneladas'] ?? 0.0);
            }
        }

        foreach ($rutas as &$ruta) {
            $ruta['monto_bs'] = round($ruta['monto_bs'], 2);
            $ruta['monto_usd'] = round($ruta['monto_usd'], 2);
            $ruta['toneladas'] = round($ruta['toneladas'], 2);
            $ruta['tipo_cambio'] = $ruta['monto_usd'] > 0.0
                ? $ruta['monto_bs'] / $ruta['monto_usd']
                : 0.0;
        }
        unset($ruta);

        // Las rutas con mas ingreso primero, para que la grafica y la tabla
        // mantengan un orden estable entre recargas.
        uasort($rutas, static fn (array $a, array $b): int => $b['monto_bs'] <=> $a['monto_bs']);

        return $rutas;
    }

    /**
     * Reparte los gastos de la unidad en el mes entre sus rutas, en
     * proporcion al ingreso de cada una. La ultima ruta absorbe el ajuste
     * de redondeo para que la suma coincida con el gasto de la unidad.
     *
     * @param array<string, array<string, mixed>> $rutas
     * @return array<string, array<string, mixed>>
     */
    public static function repartirGastosPorRuta(
        array $rutas,
        float $gastosBs,
        float $gastosUsd,
        float $tipoCambio
    ): array {
        $totalIngresos = 0.0;
        foreach ($rutas as $ruta) {
            $totalIngresos += (float) ($ruta['monto_bs'] ?? 0.0);
        }

        if ($totalIngresos <= 0.0 || $rutas === []) {
            foreach ($rutas as &$ruta) {
                $ruta['gastos_bs'] = 0.0;
                $ruta['gastos_usd'] = 0.0;
            }
            unset($ruta);

            return $rutas;
        }

        $asignadoBs = 0.0;
        $asignadoUsd = 0.0;
        $ultimaClave = array_key_last($rutas);

        foreach ($rutas as $clave => &$ruta) {
            if ($clave === $ultimaClave) {
                $ruta['gastos_bs'] = round($gastosBs - $asignadoBs, 2);
                $ruta['gastos_usd'] = round($gastosUsd - $asignadoUsd, 2);
                continue;
            }

            $participacion = ((float) ($ruta['monto_bs'] ?? 0.0)) / $totalIngresos;
            $ruta['gastos_bs'] = round($gastosBs * $participacion, 2);
            $ruta['gastos_usd'] = round($gastosUsd * $participacion, 2);
            $asignadoBs += $ruta['gastos_bs'];
            $asignadoUsd += $ruta['gastos_usd'];
        }
        unset($ruta);

        return $rutas;
    }
}
