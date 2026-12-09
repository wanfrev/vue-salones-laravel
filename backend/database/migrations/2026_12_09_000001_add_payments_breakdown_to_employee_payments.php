<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('employee_payments', 'payments_breakdown')) {
            Schema::table('employee_payments', function (Blueprint $table) {
                $table->json('payments_breakdown')->nullable()->after('payment_method');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('employee_payments', 'payments_breakdown')) {
            Schema::table('employee_payments', function (Blueprint $table) {
                $table->dropColumn('payments_breakdown');
            });
        }
    }
};
