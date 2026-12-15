<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * REPARTOS A CAMIONES Y VERIFICACION DE PAGO.
 *
 * - `id_vehiculo`: cuando la cuota se asigna a una placa, el reparto entra al
 *   estado de cuenta de esa unidad (Rep. Ingreso). NULL = destino libre.
 * - `estado_pago` / `fecha_pago` / `pagado_por`: permiten marcar la cuota como
 *   PAGADA y dejar rastro de quien la verifico.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('global.reparto_detalles')) {
            return;
        }

        Schema::connection('pgsql')->table('global.reparto_detalles', function (Blueprint $table) {
            if (! Schema::hasColumn('global.reparto_detalles', 'id_vehiculo')) {
                $table->unsignedBigInteger('id_vehiculo')->nullable();
                $table->foreign('id_vehiculo')
                    ->references('id_vehiculo')
                    ->on('global.vehiculos')
                    ->onDelete('set null');
            }

            if (! Schema::hasColumn('global.reparto_detalles', 'estado_pago')) {
                $table->string('estado_pago', 20)->default('PENDIENTE');
            }

            if (! Schema::hasColumn('global.reparto_detalles', 'fecha_pago')) {
                $table->timestamp('fecha_pago')->nullable();
            }

            if (! Schema::hasColumn('global.reparto_detalles', 'pagado_por')) {
                $table->unsignedBigInteger('pagado_por')->nullable();
            }
        });

        DB::statement('CREATE INDEX IF NOT EXISTS reparto_detalles_vehiculo_idx ON global.reparto_detalles (id_vehiculo)');
        DB::statement('CREATE INDEX IF NOT EXISTS reparto_detalles_pago_idx ON global.reparto_detalles (estado_pago)');

        DB::statement(
            "COMMENT ON COLUMN global.reparto_detalles.id_vehiculo IS
             'Unidad (camion) a la que se carga la cuota; NULL si es un destino libre'"
        );
        DB::statement(
            "COMMENT ON COLUMN global.reparto_detalles.estado_pago IS
             'PENDIENTE o PAGADO: veracidad de la cuota'"
        );
    }

    public function down(): void
    {
        if (! Schema::hasTable('global.reparto_detalles')) {
            return;
        }

        Schema::connection('pgsql')->table('global.reparto_detalles', function (Blueprint $table) {
            if (Schema::hasColumn('global.reparto_detalles', 'id_vehiculo')) {
                $table->dropForeign(['id_vehiculo']);
                $table->dropColumn('id_vehiculo');
            }

            foreach (['estado_pago', 'fecha_pago', 'pagado_por'] as $columna) {
                if (Schema::hasColumn('global.reparto_detalles', $columna)) {
                    $table->dropColumn($columna);
                }
            }
        });
    }
};
