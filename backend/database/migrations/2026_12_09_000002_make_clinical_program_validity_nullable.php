<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinical_programs', function (Blueprint $table) {
            $table->unsignedSmallInteger('validity_days')->nullable()->default(null)->change();
        });

        // Los programas existentes tampoco tienen fecha fija de vencimiento.
        DB::table('clinical_programs')->update(['validity_days' => null]);

        Schema::table('clinical_program_enrollments', function (Blueprint $table) {
            $table->date('expires_on')->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        DB::table('clinical_programs')->whereNull('validity_days')->update(['validity_days' => 30]);

        Schema::table('clinical_programs', function (Blueprint $table) {
            $table->unsignedSmallInteger('validity_days')->default(30)->nullable(false)->change();
        });

        DB::table('clinical_program_enrollments')->whereNull('expires_on')->update(['expires_on' => DB::raw('starts_on')]);

        Schema::table('clinical_program_enrollments', function (Blueprint $table) {
            $table->date('expires_on')->nullable(false)->change();
        });
    }
};
