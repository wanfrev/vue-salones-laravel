<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // Limpia el JSON legacy de salón que traía la columna por defecto en PostgreSQL
        // ("owner": "Dueno", "client": "Cliente") solo en negocios clínicos (psicología y
        // odontología) que no lo hayan personalizado, para que hereden Pacientes / Psicólogos /
        // Sesiones (u Odontólogos / Consultas) desde el registro de nichos.
        DB::statement("
            UPDATE businesses
            SET terminology = '{}'::jsonb
            WHERE niche_type IN ('psicologia', 'odontologia')
              AND terminology IS NOT NULL
              AND terminology->>'owner' = 'Dueno'
              AND terminology->>'client' = 'Cliente'
        ");
    }

    public function down(): void
    {
        // No se restaura el default legacy de salón.
    }
};
