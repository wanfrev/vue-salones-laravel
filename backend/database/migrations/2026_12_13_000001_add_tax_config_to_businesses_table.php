<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            if (!Schema::hasColumn('businesses', 'tax_enabled')) {
                $table->boolean('tax_enabled')->default(false);
            }
            if (!Schema::hasColumn('businesses', 'tax_rate')) {
                $table->decimal('tax_rate', 5, 2)->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            if (Schema::hasColumn('businesses', 'tax_enabled')) {
                $table->dropColumn('tax_enabled');
            }
            if (Schema::hasColumn('businesses', 'tax_rate')) {
                $table->dropColumn('tax_rate');
            }
        });
    }
};
