<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * GASTOS GENERALES: fecha limite de pago.
 *
 * El formulario ya pedia "FECHA POSIBLE PAGO" pero la tabla no tenia la
 * columna y el request la descartaba, asi que un gasto a CREDITO no podia
 * mostrar cuando vence su pago. Sin esto el listado no puede marcar el
 * pago como PENDIENTE (debito) ni avisar de vencimientos.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('global.gastos_generales')
            || Schema::hasColumn('global.gastos_generales', 'fecha_limite_pago')) {
            return;
        }

        DB::statement('ALTER TABLE global.gastos_generales ADD COLUMN fecha_limite_pago date NULL');
        DB::statement(
            "COMMENT ON COLUMN global.gastos_generales.fecha_limite_pago IS
             'Fecha en la que vence el pago de un gasto a CREDITO (debito pendiente)'"
        );
    }

    public function down(): void
    {
        if (Schema::hasTable('global.gastos_generales')
            && Schema::hasColumn('global.gastos_generales', 'fecha_limite_pago')) {
            DB::statement('ALTER TABLE global.gastos_generales DROP COLUMN fecha_limite_pago');
        }
    }
};
