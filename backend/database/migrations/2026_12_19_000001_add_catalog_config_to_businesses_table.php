<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            if (!Schema::hasColumn('businesses', 'catalog_enabled')) {
                $table->boolean('catalog_enabled')->default(false);
            }
            if (!Schema::hasColumn('businesses', 'catalog_config')) {
                $table->json('catalog_config')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            if (Schema::hasColumn('businesses', 'catalog_enabled')) {
                $table->dropColumn('catalog_enabled');
            }
            if (Schema::hasColumn('businesses', 'catalog_config')) {
                $table->dropColumn('catalog_config');
            }
        });
    }
};
