<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staffing_recruitments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('business_id');
            $table->uuid('recruiter_id');
            $table->uuid('employee_id')->nullable();
            $table->uuid('company_id')->nullable();
            $table->string('candidate_name', 255);
            $table->string('candidate_phone', 50)->nullable();
            $table->date('recruited_at');
            $table->date('ended_at')->nullable();
            $table->string('status', 20)->default('active');
            $table->string('commission_type', 20)->nullable();
            $table->decimal('commission_value', 10, 4)->nullable();
            $table->string('commission_basis', 20)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'recruiter_id', 'status'], 'staffing_recruitments_biz_recruiter_status_idx');
            $table->index(['business_id', 'employee_id'], 'staffing_recruitments_biz_employee_idx');

            $table->foreign('business_id')->references('id')->on('businesses')->cascadeOnDelete();
            $table->foreign('recruiter_id')->references('id')->on('profiles')->restrictOnDelete();
            $table->foreign('employee_id')->references('id')->on('profiles')->nullOnDelete();
            $table->foreign('company_id')->references('id')->on('staffing_companies')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staffing_recruitments');
    }
};
