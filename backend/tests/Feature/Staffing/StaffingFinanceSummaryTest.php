<?php

namespace Tests\Feature\Staffing;

use App\Services\Staffing\StaffingReportService;
use App\Services\SuperadminService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class StaffingFinanceSummaryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropAllTables();

        Schema::create('businesses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->string('niche_type')->nullable();
            $table->json('terminology')->nullable();
            $table->string('timezone')->nullable();
            $table->string('currency')->nullable();
            $table->decimal('ves_exchange_rate', 15, 4)->nullable();
            $table->json('features')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->uuid('owner_group_id')->nullable();
            $table->timestamps();
        });

        Schema::create('profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('business_id')->nullable();
            $table->string('full_name')->nullable();
            $table->string('role')->default('admin');
            $table->string('email')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('superadmin_audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('actor_id')->nullable();
            $table->string('action');
            $table->uuid('business_id')->nullable();
            $table->uuid('target_profile_id')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('staffing_companies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('business_id');
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('staffing_timesheets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('business_id');
            $table->uuid('company_id');
            $table->date('week_start');
            $table->string('status')->default('approved');
            $table->timestamps();
        });

        Schema::create('staffing_timesheet_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('timesheet_id');
            $table->uuid('employee_id');
            $table->decimal('employer_cost', 15, 2)->default(0);
            $table->decimal('margin', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('staffing_invoices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('business_id');
            $table->uuid('company_id');
            $table->uuid('timesheet_id');
            $table->string('invoice_number');
            $table->date('issue_date');
            $table->string('status')->default('sent');
            $table->decimal('total', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('staffing_company_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('business_id');
            $table->uuid('company_id');
            $table->uuid('invoice_id')->nullable();
            $table->decimal('amount', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('staffing_weekly_expenses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('business_id');
            $table->uuid('company_id');
            $table->date('week_start');
            $table->decimal('amount', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function test_staffing_feature_locks_turn_off_unused_commerce_modules(): void
    {
        $locks = config('niches.niches.staffing.feature_locks');

        $this->assertSame([
            'pos' => false,
            'inventario' => false,
            'productos' => false,
            'proveedores' => false,
        ], $locks);
    }

    public function test_superadmin_store_respects_niche_feature_defaults(): void
    {
        $actorId = Str::uuid()->toString();
        DB::table('users')->insert([
            'id' => $actorId,
            'name' => 'Super',
            'email' => 'super@test.com',
            'password' => bcrypt('secret123'),
        ]);
        DB::table('profiles')->insert([
            'id' => $actorId,
            'full_name' => 'Super Admin',
            'role' => 'superadmin',
            'email' => 'super@test.com',
            'active' => true,
        ]);

        $service = app(SuperadminService::class);

        $staffing = $service->store([
            'name' => 'Delta Test',
            'nicheType' => 'staffing',
            'ownerEmail' => 'delta@test.com',
            'ownerPassword' => 'secret123',
        ], $actorId);

        $staffingFeatures = DB::table('businesses')->where('id', $staffing['businessId'])->value('features');
        $this->assertSame([
            'pos' => false,
            'inventario' => false,
            'productos' => false,
            'proveedores' => false,
            'multi_branch' => false,
        ], json_decode($staffingFeatures, true));

        $salon = $service->store([
            'name' => 'Salon Test',
            'nicheType' => 'salon',
            'ownerEmail' => 'salon@test.com',
            'ownerPassword' => 'secret123',
        ], $actorId);

        $salonFeatures = DB::table('businesses')->where('id', $salon['businessId'])->value('features');
        $this->assertSame([
            'pos' => true,
            'inventario' => true,
            'productos' => true,
            'proveedores' => true,
            'multi_branch' => false,
        ], json_decode($salonFeatures, true));

        $psico = $service->store([
            'name' => 'Psico Test',
            'nicheType' => 'psicologia',
            'ownerEmail' => 'psico@test.com',
            'ownerPassword' => 'secret123',
        ], $actorId);

        $psicoFeatures = DB::table('businesses')->where('id', $psico['businessId'])->value('features');
        $this->assertSame([
            'pos' => true,
            'inventario' => false,
            'productos' => true,
            'proveedores' => false,
            'multi_branch' => false,
        ], json_decode($psicoFeatures, true));
    }

    public function test_finance_summary_returns_breakdowns_for_paid_partial_invoices_payroll_and_weekly_expenses(): void
    {
        $bizId = Str::uuid()->toString();
        $otherBizId = Str::uuid()->toString();
        $companyA = Str::uuid()->toString();
        $companyB = Str::uuid()->toString();
        $ts1 = Str::uuid()->toString();
        $ts2 = Str::uuid()->toString();
        $invPaid = Str::uuid()->toString();
        $invPartial = Str::uuid()->toString();
        $invSent = Str::uuid()->toString();
        $exp1 = Str::uuid()->toString();
        $emp1 = Str::uuid()->toString();
        $emp2 = Str::uuid()->toString();

        DB::table('staffing_companies')->insert([
            ['id' => $companyA, 'business_id' => $bizId, 'name' => 'Alpha Corp'],
            ['id' => $companyB, 'business_id' => $otherBizId, 'name' => 'Other Corp'],
        ]);

        DB::table('staffing_timesheets')->insert([
            ['id' => $ts1, 'business_id' => $bizId, 'company_id' => $companyA, 'week_start' => '2026-12-07', 'status' => 'approved'],
            ['id' => $ts2, 'business_id' => $otherBizId, 'company_id' => $companyB, 'week_start' => '2026-12-07', 'status' => 'approved'],
        ]);

        DB::table('staffing_timesheet_entries')->insert([
            ['id' => Str::uuid()->toString(), 'timesheet_id' => $ts1, 'employee_id' => $emp1, 'employer_cost' => 500.00, 'margin' => 120.00],
            ['id' => Str::uuid()->toString(), 'timesheet_id' => $ts1, 'employee_id' => $emp2, 'employer_cost' => 300.00, 'margin' => 80.00],
            ['id' => Str::uuid()->toString(), 'timesheet_id' => $ts2, 'employee_id' => $emp1, 'employer_cost' => 999.00, 'margin' => 99.00],
        ]);

        DB::table('staffing_invoices')->insert([
            ['id' => $invPaid, 'business_id' => $bizId, 'company_id' => $companyA, 'timesheet_id' => $ts1, 'invoice_number' => 'INV-101', 'issue_date' => '2026-12-10', 'status' => 'paid', 'total' => 1000.00],
            ['id' => $invPartial, 'business_id' => $bizId, 'company_id' => $companyA, 'timesheet_id' => Str::uuid()->toString(), 'invoice_number' => 'INV-102', 'issue_date' => '2026-12-12', 'status' => 'partial', 'total' => 600.00],
            ['id' => $invSent, 'business_id' => $bizId, 'company_id' => $companyA, 'timesheet_id' => Str::uuid()->toString(), 'invoice_number' => 'INV-103', 'issue_date' => '2026-12-14', 'status' => 'sent', 'total' => 400.00],
            ['id' => Str::uuid()->toString(), 'business_id' => $otherBizId, 'company_id' => $companyB, 'timesheet_id' => $ts2, 'invoice_number' => 'INV-999', 'issue_date' => '2026-12-10', 'status' => 'paid', 'total' => 5000.00],
        ]);

        DB::table('staffing_company_payments')->insert([
            ['id' => Str::uuid()->toString(), 'business_id' => $bizId, 'company_id' => $companyA, 'invoice_id' => $invPartial, 'amount' => 250.00],
        ]);

        DB::table('staffing_weekly_expenses')->insert([
            ['id' => $exp1, 'business_id' => $bizId, 'company_id' => $companyA, 'week_start' => '2026-12-07', 'amount' => 75.50, 'notes' => 'Transporte'],
            ['id' => Str::uuid()->toString(), 'business_id' => $otherBizId, 'company_id' => $companyB, 'week_start' => '2026-12-07', 'amount' => 500.00, 'notes' => 'Ajeno'],
        ]);

        $summary = app(StaffingReportService::class)->financeSummaryForPeriod($bizId, '2026-12-01', '2026-12-31');

        $this->assertEquals(1250.00, $summary['invoiceTotal']);
        $this->assertEquals(800.00, $summary['employerCost']);
        $this->assertEquals(75.50, $summary['otherExpenses']);
        $this->assertEquals(200.00, $summary['margin']);

        $this->assertCount(2, $summary['paidInvoices']);
        $this->assertSame('INV-102', $summary['paidInvoices'][0]['invoiceNumber']);
        $this->assertEquals(250.00, $summary['paidInvoices'][0]['collectedAmount']);
        $this->assertEquals(600.00, $summary['paidInvoices'][0]['total']);
        $this->assertSame('partial', $summary['paidInvoices'][0]['status']);
        $this->assertSame('INV-101', $summary['paidInvoices'][1]['invoiceNumber']);
        $this->assertEquals(1000.00, $summary['paidInvoices'][1]['collectedAmount']);
        $this->assertSame('paid', $summary['paidInvoices'][1]['status']);

        $this->assertCount(1, $summary['payrollWeeks']);
        $this->assertSame('Alpha Corp', $summary['payrollWeeks'][0]['companyName']);
        $this->assertSame(2, $summary['payrollWeeks'][0]['workerCount']);
        $this->assertEquals(800.00, $summary['payrollWeeks'][0]['employerCost']);

        $this->assertCount(1, $summary['weeklyExpenses']);
        $this->assertSame('Alpha Corp', $summary['weeklyExpenses'][0]['companyName']);
        $this->assertEquals(75.50, $summary['weeklyExpenses'][0]['amount']);
        $this->assertSame('Transporte', $summary['weeklyExpenses'][0]['notes']);
    }
}
