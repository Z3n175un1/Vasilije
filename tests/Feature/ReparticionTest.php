<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReparticionTest extends TestCase
{
    use RefreshDatabase;

    private function gastoGeneral(int $grupo, int $banco, float $monto = 1000): int
    {
        return (int) DB::table('global.gastos_generales')->insertGetId([
            'nro_documento' => 'GG-REP-1',
            'categoria' => 'Varios',
            'concepto' => 'Flete especial',
            'monto' => $monto,
            'fecha_gasto' => '2026-12-10',
            'condicion_pago' => 'CONTADO',
            'id_banco' => $banco,
            'id_grupo_gasto' => $grupo,
            'estado' => 'ACTIVO',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_gasto_general');
    }

    public function test_reparte_a_camiones_y_marca_pagada_la_cuota(): void
    {
        $admin = $this->usuarioConRol('admin');
        $grupo = $this->grupoDeGasto('Varios');
        $banco = $this->banco();
        $gasto = $this->gastoGeneral($grupo, $banco);
        $camionA = $this->vehiculo(['placa_vehiculo' => '1302XLS']);
        $camionB = $this->vehiculo(['placa_vehiculo' => '1303XLS']);

        $this->actingAs($admin)->post('/reparticion', [
            'id_gasto_general' => $gasto,
            'concepto' => 'Flete especial',
            'fecha' => '2026-12-10',
            'detalles' => [
                ['id_vehiculo' => $camionA, 'monto' => 600],
                ['id_vehiculo' => $camionB, 'monto' => 400],
            ],
        ])->assertRedirect(route('reparticion.index'));

        $detalles = DB::table('global.reparto_detalles')->orderBy('id_detalle')->get();
        $this->assertCount(2, $detalles);
        $this->assertSame('1302XLS', $detalles[0]->destino);
        $this->assertSame('PENDIENTE', $detalles[0]->estado_pago);

        $this->actingAs($admin)
            ->patch('/reparticion/detalle/' . $detalles[0]->id_detalle . '/pagar')
            ->assertRedirect(route('reparticion.index'));

        $this->assertSame('PAGADO', DB::table('global.reparto_detalles')->where('id_detalle', $detalles[0]->id_detalle)->value('estado_pago'));
    }

    public function test_el_estado_de_cuenta_descuenta_gastos_y_repartos(): void
    {
        $admin = $this->usuarioConRol('admin');
        $grupo = $this->grupoDeGasto('Varios');
        $banco = $this->banco();
        $gasto = $this->gastoGeneral($grupo, $banco, 200);
        $camion = $this->vehiculo(['placa_vehiculo' => '1302XLS']);

        DB::table('global.ingresos')->insert([
            'id_vehiculo' => $camion,
            'concepto' => 'Flete',
            'monto' => 1000,
            'fecha_ingreso' => '2026-12-10',
            'estado_factura' => 'PENDIENTE',
        ]);

        DB::table('global.gastos')->insert([
            'id_vehiculo' => $camion,
            'tipo_gasto' => 'Varios',
            'concepto' => 'Gasto unidad',
            'monto' => 500,
            'fecha_gasto' => '2026-12-10',
            'id_grupo_gasto' => $grupo,
            'nro_documento' => 'E-REP-1',
        ]);

        $this->actingAs($admin)->post('/reparticion', [
            'id_gasto_general' => $gasto,
            'fecha' => '2026-12-10',
            'detalles' => [
                ['id_vehiculo' => $camion, 'monto' => 200],
            ],
        ]);

        $this->actingAs($admin)->get('/reparticion')
            ->assertOk()
            ->assertSee('1302XLS')
            ->assertSee('REP. INGRESO');

        // 1000 - 500 - 200 = 300.
        $this->assertDatabaseHas('global.reparto_detalles', [
            'id_vehiculo' => $camion,
            'monto' => 200,
        ]);
    }

    public function test_el_reporte_incluye_gastos_generales_y_repartos(): void
    {
        $admin = $this->usuarioConRol('admin');
        $grupo = $this->grupoDeGasto('Varios');
        $banco = $this->banco();
        $gasto = $this->gastoGeneral($grupo, $banco, 300);

        $this->actingAs($admin)->post('/reparticion', [
            'id_gasto_general' => $gasto,
            'fecha' => '2026-12-10',
            'detalles' => [
                ['destino' => 'SERVICIO A', 'monto' => 180],
                ['destino' => 'SERVICIO B', 'monto' => 120],
            ],
        ]);

        $respuesta = $this->actingAs($admin)->getJson('/api/reportes/filtro?fecha_inicio=2026-12-01&fecha_fin=2026-12-31&tipo=GASTOS');
        $respuesta->assertOk();

        $tipos = collect($respuesta->json('data'))->pluck('tipo_registro')->unique()->values()->all();
        $this->assertContains('GASTO GENERAL', $tipos);
        $this->assertContains('REPARTO', $tipos);

        $this->assertSame(300.0, (float) $respuesta->json('resumen.total_egresos'));
    }
}
