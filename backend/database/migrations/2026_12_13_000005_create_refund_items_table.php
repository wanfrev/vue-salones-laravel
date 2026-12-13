<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('refund_items')) {
            Schema::create('refund_items', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('refund_id')->index();
                $table->uuid('product_id')->index();
                $table->uuid('variant_id')->nullable();
                $table->decimal('quantity', 10, 3);
                $table->decimal('unit_price', 12, 2);
                $table->decimal('unit_cost', 12, 2)->default(0);
                $table->boolean('restock')->default(true);
                $table->decimal('line_amount', 12, 2);

                $table->foreign('refund_id')->references('id')->on('refunds')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_items');
    }
};
