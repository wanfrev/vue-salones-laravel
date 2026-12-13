<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('refunds')) {
            Schema::create('refunds', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('business_id')->index();
                $table->uuid('branch_id')->nullable();
                $table->uuid('transaction_id')->index();
                $table->string('reason', 500)->nullable();
                $table->string('refund_method', 50);
                $table->string('currency', 10)->default('USD');
                $table->decimal('exchange_rate_used', 12, 4)->default(1);
                $table->decimal('subtotal_refunded', 12, 2)->default(0);
                $table->decimal('discount_reversed', 12, 2)->default(0);
                $table->decimal('tax_reversed', 12, 2)->default(0);
                $table->decimal('total_refunded', 12, 2)->default(0);
                $table->uuid('created_by')->nullable();
                $table->timestamp('created_at')->nullable();

                $table->index(['business_id', 'branch_id', 'created_at'], 'refunds_biz_branch_created_idx');
                $table->index(['business_id', 'transaction_id'], 'refunds_biz_tx_idx');
                $table->foreign('transaction_id')->references('id')->on('transactions')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
    }
};
