<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('catalog_orders')) {
            Schema::create('catalog_orders', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('business_id')->index();
                $table->uuid('branch_id')->nullable();
                $table->string('order_code', 32);
                $table->string('status', 24)->default('pending');
                $table->boolean('stock_reserved')->default(false);

                $table->string('customer_name', 200);
                $table->string('customer_phone', 50);
                $table->string('delivery_type', 20)->default('pickup');
                $table->string('delivery_address', 500)->nullable();
                $table->string('payment_method_hint', 50)->nullable();
                $table->text('notes')->nullable();

                $table->decimal('subtotal_amount', 12, 2)->default(0);
                $table->decimal('tax_rate', 5, 2)->default(0);
                $table->decimal('tax_amount', 12, 2)->default(0);
                $table->decimal('total_amount', 12, 2)->default(0);
                $table->decimal('exchange_rate_used', 12, 4)->default(1);

                $table->uuid('transaction_id')->nullable();
                $table->uuid('client_id')->nullable();
                $table->uuid('confirmed_by')->nullable();
                $table->timestamp('confirmed_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->string('cancel_reason', 300)->nullable();
                $table->timestamps();

                $table->unique(['business_id', 'order_code'], 'catalog_orders_biz_code_unique');
                $table->index(['business_id', 'branch_id', 'status', 'created_at'], 'catalog_orders_biz_branch_status_idx');
                $table->foreign('transaction_id')->references('id')->on('transactions')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('catalog_order_items')) {
            Schema::create('catalog_order_items', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('order_id')->index();
                $table->uuid('product_id')->index();
                $table->uuid('variant_id')->nullable();
                $table->string('product_name', 255);
                $table->string('variant_name', 255)->nullable();
                $table->decimal('quantity', 10, 3);
                $table->decimal('unit_price', 12, 2);
                $table->decimal('unit_cost', 12, 2)->default(0);
                $table->boolean('tax_exempt')->default(false);
                $table->decimal('line_subtotal', 12, 2);

                $table->foreign('order_id')->references('id')->on('catalog_orders')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_order_items');
        Schema::dropIfExists('catalog_orders');
    }
};
