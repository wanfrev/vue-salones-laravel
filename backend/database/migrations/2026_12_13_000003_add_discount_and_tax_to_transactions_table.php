<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('transactions', 'subtotal_amount')) {
                $table->decimal('subtotal_amount', 12, 2)->nullable();
            }
            if (!Schema::hasColumn('transactions', 'discount_type')) {
                $table->string('discount_type', 20)->nullable();
            }
            if (!Schema::hasColumn('transactions', 'discount_value')) {
                $table->decimal('discount_value', 12, 2)->default(0);
            }
            if (!Schema::hasColumn('transactions', 'discount_amount')) {
                $table->decimal('discount_amount', 12, 2)->default(0);
            }
            if (!Schema::hasColumn('transactions', 'tax_rate')) {
                $table->decimal('tax_rate', 5, 2)->default(0);
            }
            if (!Schema::hasColumn('transactions', 'tax_amount')) {
                $table->decimal('tax_amount', 12, 2)->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            foreach (['subtotal_amount', 'discount_type', 'discount_value', 'discount_amount', 'tax_rate', 'tax_amount'] as $col) {
                if (Schema::hasColumn('transactions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
