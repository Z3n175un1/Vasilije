<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * FORMA DE PAGO DEL LOTE FACTURADO.
 *
 * Al facturar se elige si el ingreso se cobra en EFECTIVO (caja) o por un
 * BANCO. `tipo_pago` ya existia; falta la cuenta bancaria elegida para
 * poder mostrarla en la factura impresa y en el detalle de la factura.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('global.ingresos')
            || Schema::hasColumn('global.ingresos', 'id_banco')) {
            return;
        }

        DB::statement(
            'ALTER TABLE global.ingresos
             ADD COLUMN id_banco integer NULL
             REFERENCES global.bancos (id_banco) ON DELETE SET NULL'
        );

        DB::statement(
            "COMMENT ON COLUMN global.ingresos.id_banco IS
             'Cuenta bancaria donde se cobro el flete cuando tipo_pago = BANCO'"
        );
    }

    public function down(): void
    {
        if (Schema::hasTable('global.ingresos')
            && Schema::hasColumn('global.ingresos', 'id_banco')) {
            DB::statement('ALTER TABLE global.ingresos DROP COLUMN id_banco');
        }
    }
};
