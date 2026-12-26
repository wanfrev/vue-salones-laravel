<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * ALTER TYPE ... ADD VALUE en PostgreSQL no puede correr dentro de una transacción en
     * versiones/contextos donde luego se referencia el valor nuevo en la misma migración.
     */
    public $withinTransaction = false;

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // Agrega los tipos de movimiento usados por ExchangeService, FinancialSummaryService e
        // InventoryMovementHistoryService para todos los nichos (sin esto, /api/finanzas/summary
        // lanza SQLSTATE[22P02] invalid input value for enum inventory_movement_type: "exchange_out").
        DB::statement("
            DO $$
            BEGIN
                IF EXISTS (SELECT 1 FROM pg_type WHERE typname = 'inventory_movement_type') THEN
                    ALTER TYPE inventory_movement_type ADD VALUE IF NOT EXISTS 'exchange_in';
                    ALTER TYPE inventory_movement_type ADD VALUE IF NOT EXISTS 'exchange_out';
                END IF;
            END $$;
        ");
    }

    public function down(): void
    {
        // PostgreSQL no soporta eliminar valores individuales de un ENUM sin recrear el tipo.
    }
};
