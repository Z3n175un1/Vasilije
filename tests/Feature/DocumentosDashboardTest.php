<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Documentos\DatosDocumentos;
use App\Services\Documentos\EstadisticasDocumentos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Dashboard DOCUMENTOS: datos reales, calculos mensuales y navegacion base.
 */
class DocumentosDashboardTest extends TestCase
{
    use RefreshDatabase;

    private int $anio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->anio = (int) now()->year;
    }

    /**
     * @return array{unidadA:int, unidadB:int}
     */
    private function crearEscenario(): array
    {
        $unidadA = $this->vehiculo(['placa_vehiculo' => '2001XOU']);
        $unidadB = $this->vehiculo(['placa_vehiculo' => '2002ABC']);

        $tramoPailon = DB::table('global.tramos')->insertGetId([
            'origen' => 'Pailon',
            'destino' => 'Santa Cruz',
            'precio_dolar_tonelada' => 10,
        ], 'id_tramo');

        $tramoTunas = DB::table('global.tramos')->insertGetId([
            'origen' => 'Tunas',
            'destino' => 'Santa Cruz',
            'precio_dolar_tonelada' => 10,
        ], 'id_tramo');

        $bancoBs = $this->banco(['nombre_banco' => 'Banco Bs', 'moneda' => 'BOB', 'saldo_actual' => 10000]);
        $this->banco(['nombre_banco' => 'Banco Usd', 'moneda' => 'USD', 'saldo_actual' => 500]);

        $this->ingreso($unidadA, $tramoPailon, 'Pailon', 'Santa Cruz', 1, 1000, 100, 10, 10, 'PENDIENTE', $bancoBs);
        $this->ingreso($unidadA, $tramoTunas, 'Tunas', 'Santa Cruz', 1, 500, 50, 10, 5);
        $this->ingreso($unidadB, $tramoPailon, 'Pailon', 'Santa Cruz', 1, 2000, 200, 10, 20);
        $this->ingreso($unidadB, $tramoPailon, 'Pailon', 'Santa Cruz', 2, 1200, 100, 12, 12, 'PENDIENTE', $bancoBs);

        // Un flete anulado no debe entrar en la estadistica.
        $this->ingreso($unidadA, $tramoPailon, 'Pailon', 'Santa Cruz', 1, 9999, 999, 10, 99, 'ANULADA');

        $this->gasto($unidadA, 1, 300);
        $this->gasto($unidadB, 1, 100);
        $this->gasto($unidadB, 2, 120);

        DB::table('global.gastos_generales')->insert([
            [
                'nro_documento' => 'GG-1',
                'categoria' => 'Varios',
                'concepto' => 'Credito uno',
                'monto' => 1000,
                'fecha_gasto' => sprintf('%d-01-10', $this->anio),
                'condicion_pago' => 'CREDITO',
                'estado' => 'ACTIVO',
            ],
            [
                'nro_documento' => 'GG-2',
                'categoria' => 'Varios',
                'concepto' => 'Credito dos',
                'monto' => 500,
                'fecha_gasto' => sprintf('%d-01-11', $this->anio),
                'condicion_pago' => 'CREDITO',
                'estado' => 'ACTIVO',
            ],
            [
                'nro_documento' => 'GG-3',
                'categoria' => 'Varios',
                'concepto' => 'Contado no suma',
                'monto' => 700,
                'fecha_gasto' => sprintf('%d-01-12', $this->anio),
                'condicion_pago' => 'CONTADO',
                'estado' => 'ACTIVO',
            ],
        ]);

        return ['unidadA' => $unidadA, 'unidadB' => $unidadB];
    }

    private function ingreso(
        int $unidadId,
        int $tramoId,
        string $origen,
        string $destino,
        int $mes,
        float $montoBs,
        float $montoUsd,
        float $tipoCambio,
        float $toneladas,
        string $estado = 'PENDIENTE',
        ?int $bancoId = null
    ): void {
        DB::table('global.ingresos')->insert([
            'id_vehiculo' => $unidadId,
            'id_banco' => $bancoId,
            'id_tramo' => $tramoId,
            'concepto' => 'Flete',
            'origen' => $origen,
            'destino' => $destino,
            'toneladas' => $toneladas,
            'monto' => $montoBs,
            'monto_usd' => $montoUsd,
            'tipo_cambio' => $tipoCambio,
            'fecha_ingreso' => sprintf('%d-%02d-15', $this->anio, $mes),
            'estado_factura' => $estado,
        ]);
    }

    private function gasto(int $unidadId, int $mes, float $monto): void
    {
        DB::table('global.gastos')->insert([
            'id_vehiculo' => $unidadId,
            'tipo_gasto' => 'Combustible',
            'concepto' => 'Gasto de prueba',
            'monto' => $monto,
            'fecha_gasto' => sprintf('%d-%02d-20', $this->anio, $mes),
        ]);
    }

    /**
     * @return array<string,mixed>
     */
    private function datosDashboard(): array
    {
        $fuente = new DatosDocumentos();

        return (new EstadisticasDocumentos($fuente->obtener($this->anio)))->construir();
    }

    #[Test]
    public function calcula_totales_y_tipo_de_cambio_mensual_con_viajes_reales(): void
    {
        $this->crearEscenario();
        $datos = $this->datosDashboard();

        $this->assertSame(2, $datos['totales']['unidades']);
        $this->assertSame(4700.0, $datos['totales']['ingresos_bs']);
        $this->assertSame(450.0, $datos['totales']['ingresos_usd']);
        $this->assertSame(520.0, $datos['totales']['gastos_bs']);
        $this->assertSame(50.0, $datos['totales']['gastos_usd']);

        $enero = $datos['meses'][0];
        $febrero = $datos['meses'][1];

        $this->assertSame('Enero', $enero['nombre']);
        $this->assertSame(3500.0, $enero['ingresos_bs']);
        $this->assertSame(350.0, $enero['ingresos_usd']);
        $this->assertSame(10.0, $enero['tipo_cambio']);
        $this->assertSame(400.0, $enero['gastos_bs']);
        $this->assertSame(40.0, $enero['gastos_usd']);
        $this->assertSame(3100.0, $enero['diferencia_bs']);
        $this->assertSame(310.0, $enero['diferencia_usd']);
        $this->assertSame(2, $enero['total_unidades']);

        $this->assertSame(1200.0, $febrero['ingresos_bs']);
        $this->assertSame(100.0, $febrero['ingresos_usd']);
        $this->assertSame(12.0, $febrero['tipo_cambio']);
        $this->assertSame(120.0, $febrero['gastos_bs']);
        // 120 Bs / 12 del mes = 10 USD (no se usa el TC anual 4700/450).
        $this->assertSame(10.0, $febrero['gastos_usd']);
        $this->assertSame(1, $febrero['total_unidades']);
    }

    #[Test]
    public function las_unidades_activas_se_listan_por_placa_con_sus_rutas_y_gastos(): void
    {
        $this->crearEscenario();
        $datos = $this->datosDashboard();

        $enero = $datos['meses'][0];
        $placas = array_column($enero['unidades'], 'placa');
        $this->assertSame(['2001XOU', '2002ABC'], $placas);

        $unidadA = $enero['unidades'][0];
        $this->assertSame('Pailon → Santa Cruz', $unidadA['ruta_principal']);
        $this->assertSame(100.0, $unidadA['precio_tonelada']);
        $this->assertSame(1500.0, $unidadA['ingresos_bs']);
        $this->assertSame(150.0, $unidadA['ingresos_usd']);
        $this->assertSame(300.0, $unidadA['gastos_bs']);
        $this->assertSame(30.0, $unidadA['gastos_usd']);
        $this->assertSame(1200.0, $unidadA['diferencia_bs']);
        $this->assertSame(120.0, $unidadA['diferencia_usd']);

        $this->assertCount(2, $unidadA['rutas']);
        $pailon = collect($unidadA['rutas'])->firstWhere('ruta', 'Pailon → Santa Cruz');
        $tunas = collect($unidadA['rutas'])->firstWhere('ruta', 'Tunas → Santa Cruz');

        $this->assertNotNull($pailon);
        $this->assertSame(1000.0, $pailon['monto_bs']);
        $this->assertSame(100.0, $pailon['monto_usd']);
        $this->assertSame(10.0, $pailon['toneladas']);
        $this->assertSame(200.0, $pailon['gastos_bs']);
        $this->assertSame(20.0, $pailon['gastos_usd']);

        $this->assertNotNull($tunas);
        $this->assertSame(500.0, $tunas['monto_bs']);
        $this->assertSame(5.0, $tunas['toneladas']);
        $this->assertSame(100.0, $tunas['gastos_bs']);
        $this->assertSame(10.0, $tunas['gastos_usd']);

        $febrero = $datos['meses'][1];
        $this->assertSame('2002ABC', $febrero['unidades'][0]['placa']);
        $this->assertSame(10.0, $febrero['unidades'][0]['rutas'][0]['toneladas']);
    }

    #[Test]
    public function agrega_toneladas_y_detalle_de_viajes_y_gastos_por_mes_y_unidad(): void
    {
        $this->crearEscenario();
        $datos = $this->datosDashboard();

        $this->assertSame(47.0, $datos['totales']['toneladas']);

        $enero = $datos['meses'][0];
        $febrero = $datos['meses'][1];
        $this->assertSame(35.0, $enero['toneladas']);
        $this->assertSame(12.0, $febrero['toneladas']);
        $this->assertCount(3, $enero['viajes']);
        $this->assertCount(2, $enero['gastos']);
        $this->assertCount(1, $febrero['viajes']);

        $unidadA = $enero['unidades'][0];
        $this->assertSame(15.0, $unidadA['toneladas']);
        $this->assertCount(2, $unidadA['viajes']);
        $this->assertSame('PENDIENTE', $unidadA['viajes'][0]['estado_factura']);
        $this->assertCount(1, $unidadA['gastos']);
        $this->assertSame(300.0, $unidadA['gastos'][0]['monto_bs']);
        $this->assertSame(30.0, $unidadA['gastos'][0]['monto_usd']);
    }

    #[Test]
    public function el_panel_resume_cajas_bancos_cuentas_por_pagar_y_fletes_pendientes(): void
    {
        $this->crearEscenario();
        $panel = $this->datosDashboard()['panel'];

        $this->assertSame(10000.0, $panel['cajas_bancos']['bs']);
        $this->assertSame(500.0, $panel['cajas_bancos']['usd']);
        $this->assertCount(2, $panel['cajas_bancos']['detalle']);

        $this->assertSame(2, $panel['cuentas_por_pagar']['cantidad']);
        $this->assertSame(1500.0, $panel['cuentas_por_pagar']['bs']);
        $this->assertSame(125.0, $panel['cuentas_por_pagar']['usd']);

        $this->assertSame(4, $panel['fletes_por_facturar']['cantidad']);
        $this->assertSame(4700.0, $panel['fletes_por_facturar']['bs']);
        $this->assertSame(450.0, $panel['fletes_por_facturar']['usd']);

        $banco = collect($panel['cajas_bancos']['detalle'])->firstWhere('nombre', 'Banco Bs');
        $this->assertNotNull($banco);
        $this->assertArrayHasKey('id', $banco);
        $this->assertSame(2, $banco['ingresos_totales']['cantidad']);
        $this->assertSame(2200.0, $banco['ingresos_totales']['bs']);
        $this->assertSame(200.0, $banco['ingresos_totales']['usd']);
        $this->assertCount(12, $banco['ingresos_meses']);

        $enero = $banco['ingresos_meses'][0];
        $this->assertSame(1000.0, $enero['ingresos_bs']);
        $this->assertSame(1000.0, $enero['diferencia_bs']);

        $febrero = $banco['ingresos_meses'][1];
        $this->assertSame(1200.0, $febrero['ingresos_bs']);
        $this->assertSame(200.0, $febrero['diferencia_bs']);
        $this->assertSame(0.0, $febrero['diferencia_usd']);

        $marzo = $banco['ingresos_meses'][2];
        $this->assertSame(0.0, $marzo['ingresos_bs']);
        $this->assertSame(-1200.0, $marzo['diferencia_bs']);
    }

    #[Test]
    public function la_vista_documentos_carga_el_tablero_con_los_datos_reales(): void
    {
        $this->crearEscenario();

        $respuesta = $this->actingAs($this->usuarioConRol('admin'))
            ->get('/documentos')
            ->assertOk();

        $contenido = $respuesta->getContent();

        $this->assertStringContainsString('id="docApp"', $contenido);
        $this->assertStringContainsString('id="doc-datos"', $contenido);
        $this->assertStringContainsString('css/documentos.css', $contenido);
        $this->assertStringContainsString('js/documentos/app.js', $contenido);
        $this->assertStringContainsString('"placa":"2001XOU"', $contenido);
        $this->assertStringContainsString('Estadística de unidades', $contenido);
        $this->assertStringContainsString('data-banco-id="', $contenido);
        $this->assertStringContainsString('id="docBuscar"', $contenido);
        $this->assertStringContainsString('id="docPanel"', $contenido);
        $this->assertStringContainsString('Resumen de tu actividad de los últimos 7 días.', $contenido);
        $this->assertStringContainsString(now()->format('d/m/Y'), $contenido);
        $this->assertStringNotContainsString('doc-sidebar', $contenido);
    }

    #[Test]
    public function un_usuario_de_lectura_tambien_puede_ver_documentos(): void
    {
        $this->actingAs($this->usuarioConRol('lectura'))
            ->get('/documentos')
            ->assertOk();
    }
}
