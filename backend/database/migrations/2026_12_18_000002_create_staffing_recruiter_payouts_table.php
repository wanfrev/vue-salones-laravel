<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staffing_recruiter_payouts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('business_id');
            $table->uuid('recruiter_id');
            $table->date('week_start');
            $table->date('week_end');
            $table->decimal('total_hours', 10, 2)->default(0);
            $table->decimal('total_commission', 12, 2)->default(0);
            $table->unsignedInteger('employees_count')->default(0);
            $table->timestamp('paid_at');
            $table->uuid('paid_by')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['business_id', 'recruiter_id', 'week_start'], 'staffing_recruiter_payouts_unique_week');
            $table->index(['business_id', 'week_start'], 'staffing_recruiter_payouts_biz_week_idx');

            $table->foreign('business_id')->references('id')->on('businesses')->cascadeOnDelete();
            $table->foreign('recruiter_id')->references('id')->on('profiles')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staffing_recruiter_payouts');
    }
};
