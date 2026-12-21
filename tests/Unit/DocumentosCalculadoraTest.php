<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Documentos\CalculadoraDocumentos;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Reglas contables del dashboard DOCUMENTOS.
 */
class DocumentosCalculadoraTest extends TestCase
{
    #[Test]
    public function tipo_de_cambio_es_ingresos_bs_entre_ingresos_usd(): void
    {
        $this->assertSame(10.0, CalculadoraDocumentos::tipoCambio(1000.0, 100.0));
        $this->assertEqualsWithDelta(6.96, CalculadoraDocumentos::tipoCambio(696.0, 100.0), 0.0001);
    }

    #[Test]
    public function tipo_de_cambio_usa_uno_si_no_hay_ingresos_en_dolares(): void
    {
        $this->assertSame(1.0, CalculadoraDocumentos::tipoCambio(1500.0, 0.0));
        $this->assertSame(1.0, CalculadoraDocumentos::tipoCambio(0.0, 0.0));
    }

    #[Test]
    public function gastos_en_dolares_se_convierten_con_el_tipo_de_cambio_y_se_redondean(): void
    {
        $this->assertSame(33.33, CalculadoraDocumentos::gastosEnDolares(100.0, 3.0));
        $this->assertSame(120.0, CalculadoraDocumentos::gastosEnDolares(1440.0, 12.0));
        $this->assertSame(100.0, CalculadoraDocumentos::gastosEnDolares(100.0, 0.0));
    }

    #[Test]
    public function diferencia_es_ingresos_menos_gastos_en_cada_moneda(): void
    {
        $this->assertSame(60.0, CalculadoraDocumentos::diferencia(100.0, 40.0));
        $this->assertSame(-60.0, CalculadoraDocumentos::diferencia(40.0, 100.0));
        $this->assertSame(0.0, CalculadoraDocumentos::diferencia(50.0, 50.0));
    }

    #[Test]
    public function toneladas_son_monto_bs_entre_precio_por_tonelada_de_la_unidad(): void
    {
        $this->assertSame(12.5, CalculadoraDocumentos::toneladas(1250.0, 100.0));
        $this->assertSame(0.0, CalculadoraDocumentos::toneladas(1250.0, 0.0));
    }

    #[Test]
    public function reparte_los_viajes_reales_por_su_ruta_y_no_en_60_40(): void
    {
        $viajes = [
            ['ruta' => 'Pailon → Santa Cruz', 'monto_bs' => 600.0, 'monto_usd' => 60.0],
            ['ruta' => 'Pailon → Santa Cruz', 'monto_bs' => 400.0, 'monto_usd' => 40.0],
            ['ruta' => 'Tunas → Santa Cruz', 'monto_bs' => 500.0, 'monto_usd' => 50.0],
        ];

        $rutas = CalculadoraDocumentos::repartirViajesPorRuta($viajes, 100.0);

        $this->assertArrayHasKey('Pailon → Santa Cruz', $rutas);
        $this->assertArrayHasKey('Tunas → Santa Cruz', $rutas);
        $this->assertSame(2, $rutas['Pailon → Santa Cruz']['viajes']);
        $this->assertSame(1000.0, $rutas['Pailon → Santa Cruz']['monto_bs']);
        $this->assertSame(100.0, $rutas['Pailon → Santa Cruz']['monto_usd']);
        $this->assertSame(10.0, $rutas['Pailon → Santa Cruz']['toneladas']);
        $this->assertSame(1, $rutas['Tunas → Santa Cruz']['viajes']);
        $this->assertSame(500.0, $rutas['Tunas → Santa Cruz']['monto_bs']);
        $this->assertSame(5.0, $rutas['Tunas → Santa Cruz']['toneladas']);
    }

    #[Test]
    public function una_sola_ruta_no_se_reparte_entre_una_segunda_ruta_inventada(): void
    {
        $viajes = [
            ['ruta' => 'Pailon → Santa Cruz', 'monto_bs' => 1000.0, 'monto_usd' => 100.0],
        ];

        $rutas = CalculadoraDocumentos::repartirViajesPorRuta($viajes, 100.0);

        $this->assertCount(1, $rutas);
        $this->assertSame(1000.0, $rutas['Pailon → Santa Cruz']['monto_bs']);
    }

    #[Test]
    public function los_gastos_de_la_unidad_se_reparten_entre_rutas_por_su_ingreso(): void
    {
        $rutas = [
            'Pailon → Santa Cruz' => ['ruta' => 'Pailon → Santa Cruz', 'monto_bs' => 600.0],
            'Tunas → Santa Cruz' => ['ruta' => 'Tunas → Santa Cruz', 'monto_bs' => 400.0],
        ];

        $repartidas = CalculadoraDocumentos::repartirGastosPorRuta($rutas, 100.0, 10.0, 10.0);

        $this->assertSame(60.0, $repartidas['Pailon → Santa Cruz']['gastos_bs']);
        $this->assertSame(40.0, $repartidas['Tunas → Santa Cruz']['gastos_bs']);
        $this->assertSame(6.0, $repartidas['Pailon → Santa Cruz']['gastos_usd']);
        $this->assertSame(4.0, $repartidas['Tunas → Santa Cruz']['gastos_usd']);
        $this->assertSame(
            100.0,
            $repartidas['Pailon → Santa Cruz']['gastos_bs'] + $repartidas['Tunas → Santa Cruz']['gastos_bs']
        );
    }
}
