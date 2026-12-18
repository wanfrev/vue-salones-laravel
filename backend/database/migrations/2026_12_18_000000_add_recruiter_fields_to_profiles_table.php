<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('profiles', 'is_recruiter')) {
                $table->boolean('is_recruiter')->default(false);
            }
            if (!Schema::hasColumn('profiles', 'recruiter_commission_type')) {
                $table->string('recruiter_commission_type', 20)->nullable();
            }
            if (!Schema::hasColumn('profiles', 'recruiter_commission_value')) {
                $table->decimal('recruiter_commission_value', 10, 4)->nullable();
            }
            if (!Schema::hasColumn('profiles', 'recruiter_commission_basis')) {
                $table->string('recruiter_commission_basis', 20)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $columns = array_filter(
                ['is_recruiter', 'recruiter_commission_type', 'recruiter_commission_value', 'recruiter_commission_basis'],
                fn (string $col) => Schema::hasColumn('profiles', $col),
            );
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
