<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * MODULO DE REPARTICION.
 *
 * Un gasto (normalmente general, ya registrado) puede separarse en cuotas
 * o destinos. El gasto sigue contabilizado UNA sola vez por su monto total;
 * estas tablas solo guardan como se distribuye para saber "a donde va".
 *
 *  - `repartos`: cabecera (gasto vinculado opcional, concepto, total).
 *  - `reparto_detalles`: cada cuota/destino con su monto.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('global.repartos')) {
            DB::statement('
                CREATE TABLE global.repartos (
                    id_reparto       bigserial PRIMARY KEY,
                    id_gasto_general bigint NULL
                        REFERENCES global.gastos_generales (id_gasto_general) ON DELETE SET NULL,
                    concepto         varchar(255) NOT NULL,
                    monto_total      numeric(14,2) NOT NULL,
                    fecha            date NOT NULL DEFAULT CURRENT_DATE,
                    observaciones    text NULL,
                    creado_por       integer NULL,
                    created_at       timestamp NULL,
                    updated_at       timestamp NULL
                )
            ');

            DB::statement('CREATE INDEX repartos_gasto_idx ON global.repartos (id_gasto_general)');
            DB::statement('CREATE INDEX repartos_fecha_idx ON global.repartos (fecha)');
        }

        if (! Schema::hasTable('global.reparto_detalles')) {
            DB::statement('
                CREATE TABLE global.reparto_detalles (
                    id_detalle    bigserial PRIMARY KEY,
                    id_reparto    bigint NOT NULL
                        REFERENCES global.repartos (id_reparto) ON DELETE CASCADE,
                    destino       varchar(255) NOT NULL,
                    monto         numeric(14,2) NOT NULL,
                    observaciones text NULL,
                    created_at    timestamp NULL,
                    updated_at    timestamp NULL
                )
            ');

            DB::statement('CREATE INDEX reparto_detalles_reparto_idx ON global.reparto_detalles (id_reparto)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('global.reparto_detalles');
        Schema::dropIfExists('global.repartos');
    }
};
