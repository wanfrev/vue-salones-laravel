<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('exchanges')) {
            Schema::create('exchanges', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('business_id')->index();
                $table->uuid('branch_id')->nullable();
                $table->uuid('original_transaction_id')->index();
                $table->uuid('difference_transaction_id')->nullable();
                $table->uuid('difference_refund_id')->nullable();

                // 'even' | 'customer_pays' | 'store_refunds'
                $table->string('direction', 20)->default('even');

                $table->decimal('returned_subtotal', 12, 2)->default(0);
                $table->decimal('returned_discount_reversed', 12, 2)->default(0);
                $table->decimal('returned_tax_reversed', 12, 2)->default(0);
                $table->decimal('returned_total', 12, 2)->default(0);

                $table->decimal('new_subtotal', 12, 2)->default(0);
                $table->decimal('new_tax_rate', 5, 2)->default(0);
                $table->decimal('new_tax_amount', 12, 2)->default(0);
                $table->decimal('new_total', 12, 2)->default(0);

                $table->decimal('difference_amount', 12, 2)->default(0);
                $table->string('payment_method', 50)->nullable();
                $table->string('currency', 10)->default('USD');
                $table->decimal('exchange_rate_used', 12, 4)->default(1);
                $table->string('reason', 500)->nullable();
                $table->uuid('created_by')->nullable();
                $table->timestamp('created_at')->nullable();

                $table->index(['business_id', 'original_transaction_id'], 'exchanges_biz_tx_idx');
                $table->index(['business_id', 'branch_id', 'created_at'], 'exchanges_biz_branch_created_idx');
                $table->foreign('original_transaction_id')->references('id')->on('transactions')->onDelete('cascade');
                $table->foreign('difference_transaction_id')->references('id')->on('transactions')->nullOnDelete();
                $table->foreign('difference_refund_id')->references('id')->on('refunds')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('exchange_items')) {
            Schema::create('exchange_items', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('exchange_id')->index();
                // 'returned' | 'new'
                $table->string('direction', 12);
                $table->uuid('product_id')->index();
                $table->uuid('variant_id')->nullable();
                $table->decimal('quantity', 10, 3);
                $table->decimal('unit_price', 12, 2);
                $table->decimal('unit_cost', 12, 2)->default(0);
                $table->boolean('restock')->default(true);
                $table->decimal('line_amount', 12, 2);

                $table->index(['exchange_id', 'direction'], 'exchange_items_exchange_dir_idx');
                $table->foreign('exchange_id')->references('id')->on('exchanges')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_items');
        Schema::dropIfExists('exchanges');
    }
};
