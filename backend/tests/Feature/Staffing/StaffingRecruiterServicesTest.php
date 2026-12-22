<?php

namespace Tests\Feature\Staffing;

use App\Services\Staffing\LeadService;
use App\Services\Staffing\StaffingRecruiterCommissionCalculator;
use App\Services\Staffing\StaffingRecruiterCommissionService;
use App\Services\Staffing\StaffingRecruitmentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class StaffingRecruiterServicesTest extends TestCase
{
    private string $bizId;
    private string $otherBizId;
    private string $recruiterA;
    private string $recruiterB;
    private string $vendedora;
    private string $worker1;
    private string $worker2;
    private string $companyA;
    private string $companyB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildStaffingSchema();

        $this->bizId = Str::uuid()->toString();
        $this->otherBizId = Str::uuid()->toString();
        $this->recruiterA = Str::uuid()->toString();
        $this->recruiterB = Str::uuid()->toString();
        $this->vendedora = Str::uuid()->toString();
        $this->worker1 = Str::uuid()->toString();
        $this->worker2 = Str::uuid()->toString();
        $this->companyA = Str::uuid()->toString();
        $this->companyB = Str::uuid()->toString();

        DB::table('staffing_companies')->insert([
            ['id' => $this->companyA, 'business_id' => $this->bizId, 'name' => 'DYKE INDUSTRIES'],
            ['id' => $this->companyB, 'business_id' => $this->bizId, 'name' => 'HILTON'],
        ]);

        DB::table('profiles')->insert([
            [
                'id' => $this->recruiterA,
                'business_id' => $this->bizId,
                'full_name' => 'Ana Reclutadora',
                'role' => 'empleado',
                'email' => 'ana@agency.com',
                'phone' => '555-0101',
                'active' => true,
                'is_recruiter' => true,
                'recruiter_commission_type' => 'flat_per_hour',
                'recruiter_commission_value' => 1.50,
                'recruiter_commission_basis' => null,
            ],
            [
                'id' => $this->recruiterB,
                'business_id' => $this->bizId,
                'full_name' => 'Carlos Reclutador',
                'role' => 'empleado',
                'email' => 'carlos@agency.com',
                'phone' => '555-0102',
                'active' => true,
                'is_recruiter' => true,
                'recruiter_commission_type' => 'percentage',
                'recruiter_commission_value' => 5.0,
                'recruiter_commission_basis' => 'gross',
            ],
            [
                'id' => $this->vendedora,
                'business_id' => $this->bizId,
                'full_name' => 'Sofia Vendedora',
                'role' => 'empleado',
                'email' => 'sofia@agency.com',
                'phone' => '555-0103',
                'active' => true,
                'is_recruiter' => false,
                'recruiter_commission_type' => null,
                'recruiter_commission_value' => null,
                'recruiter_commission_basis' => null,
            ],
            [
                'id' => $this->worker1,
                'business_id' => $this->bizId,
                'full_name' => 'Juan Perez',
                'role' => 'empleado',
                'email' => 'staffing-1@no-login.internal',
                'phone' => '555-0201',
                'active' => true,
                'is_recruiter' => false,
                'recruiter_commission_type' => null,
                'recruiter_commission_value' => null,
                'recruiter_commission_basis' => null,
            ],
            [
                'id' => $this->worker2,
                'business_id' => $this->bizId,
                'full_name' => 'Maria Lopez',
                'role' => 'empleado',
                'email' => 'staffing-2@no-login.internal',
                'phone' => '555-0202',
                'active' => true,
                'is_recruiter' => false,
                'recruiter_commission_type' => null,
                'recruiter_commission_value' => null,
                'recruiter_commission_basis' => null,
            ],
        ]);

        DB::table('staffing_company_employees')->insert([
            [
                'id' => Str::uuid()->toString(),
                'business_id' => $this->bizId,
                'company_id' => $this->companyA,
                'employee_id' => $this->worker1,
                'role' => 'Helper',
                'active' => true,
            ],
            [
                'id' => Str::uuid()->toString(),
                'business_id' => $this->bizId,
                'company_id' => $this->companyB,
                'employee_id' => $this->worker2,
                'role' => 'Welder',
                'active' => true,
            ],
        ]);
    }

    private function buildStaffingSchema(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::create('profiles', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id')->nullable();
            $t->string('full_name');
            $t->string('role')->default('empleado');
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('leads', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('owner_id');
            $t->string('company_name');
            $t->timestamps();
        });

        Schema::create('staffing_companies', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->string('name');
        });

        Schema::create('staffing_projects', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('company_id');
            $t->string('name');
        });

        Schema::create('staffing_company_employees', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('company_id');
            $t->uuid('project_id')->nullable();
            $t->uuid('employee_id');
            $t->string('role')->nullable();
            $t->string('shift')->nullable();
            $t->boolean('active')->default(true);
        });

        Schema::create('staffing_timesheets', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('company_id');
            $t->uuid('project_id')->nullable();
            $t->date('week_start');
            $t->date('week_end');
            $t->string('status')->default('draft');
        });

        Schema::create('staffing_timesheet_entries', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('timesheet_id');
            $t->uuid('employee_id');
            $t->string('role')->nullable();
            $t->string('shift')->nullable();
            $t->decimal('regular_hours', 8, 2)->default(0);
            $t->decimal('overtime_hours', 8, 2)->default(0);
            $t->decimal('total_hours', 8, 2)->default(0);
            $t->decimal('gross', 12, 2)->default(0);
            $t->decimal('payout', 12, 2)->default(0);
            $t->decimal('invoice_total', 12, 2)->default(0);
            $t->decimal('margin', 12, 2)->default(0);
        });

        foreach ([
            '2026_12_18_000000_add_recruiter_fields_to_profiles_table.php',
            '2026_12_18_000001_create_staffing_recruitments_table.php',
            '2026_12_18_000002_create_staffing_recruiter_payouts_table.php',
        ] as $migration) {
            (require database_path("migrations/{$migration}"))->up();
        }
    }

    public function test_recruiter_privacy_and_candidate_linking_flow(): void
    {
        $svc = new StaffingRecruitmentService();

        // Recruiter A registers a pending candidate before they are linked to a worker.
        $pending = $svc->store([
            'candidate_name' => 'Juan Perez (nuevo)',
            'candidate_phone' => '555-9999',
            'recruited_at' => '2026-12-01',
            // Attempted commission override by non-admin must be ignored.
            'commission_type' => 'flat_per_hour',
            'commission_value' => 99.0,
            'recruiter_id' => $this->recruiterB,
        ], $this->bizId, $this->recruiterA, isAdmin: false);

        $this->assertSame($this->recruiterA, $pending['recruiterId']);
        $this->assertSame('pending', $pending['status']);
        $this->assertNull($pending['commissionType']);
        $this->assertFalse($pending['isCommissionOverride']);

        // Recruiter B cannot see Recruiter A's recruitments.
        $this->assertCount(0, $svc->list($this->bizId, $this->recruiterB, isAdmin: false));
        $this->assertCount(1, $svc->list($this->bizId, $this->recruiterA, isAdmin: false));
        $this->assertCount(1, $svc->list($this->bizId, 'admin-id', isAdmin: true));

        // Linking worker1 promotes pending -> active automatically.
        $linked = $svc->update($pending['id'], ['employee_id' => $this->worker1], $this->bizId, $this->recruiterA, isAdmin: false);
        $this->assertSame('active', $linked['status']);
        $this->assertSame($this->worker1, $linked['employeeId']);
        $this->assertSame('Juan Perez', $linked['candidateName']);

        // Duplicate active claim on worker1 by Recruiter B is blocked.
        $this->expectException(RuntimeException::class);
        $svc->store([
            'employee_id' => $this->worker1,
            'recruited_at' => '2026-12-05',
        ], $this->bizId, $this->recruiterB, isAdmin: false);
    }

    public function test_recruiter_cannot_edit_another_recruiters_row(): void
    {
        $svc = new StaffingRecruitmentService();
        $row = $svc->store(['employee_id' => $this->worker1, 'recruited_at' => '2026-12-01'], $this->bizId, $this->recruiterA, isAdmin: false);

        $this->expectException(NotFoundHttpException::class);
        $svc->update($row['id'], ['notes' => 'hijack'], $this->bizId, $this->recruiterB, isAdmin: false);
    }

    public function test_recruiter_can_delete_or_unlink_own_active_recruitment_and_cannot_delete_others(): void
    {
        $svc = new StaffingRecruitmentService();
        $row = $svc->store(['employee_id' => $this->worker1, 'recruited_at' => '2026-12-15'], $this->bizId, $this->recruiterA, isAdmin: false);
        $this->assertSame('active', $row['status']);

        // Recruiter A can unlink a mistakenly picked worker back to a pending candidate.
        $unlinked = $svc->update($row['id'], [
            'employee_id' => null,
            'candidate_name' => 'Laura Garcia (nueva)',
            'candidate_phone' => '555-7777',
        ], $this->bizId, $this->recruiterA, isAdmin: false);
        $this->assertSame('pending', $unlinked['status']);
        $this->assertNull($unlinked['employeeId']);
        $this->assertSame('Laura Garcia (nueva)', $unlinked['candidateName']);

        // Re-link to worker1, then swap directly to worker2 -> candidateName syncs cleanly.
        $svc->update($row['id'], ['employee_id' => $this->worker1], $this->bizId, $this->recruiterA, isAdmin: false);
        $swapped = $svc->update($row['id'], ['employee_id' => $this->worker2], $this->bizId, $this->recruiterA, isAdmin: false);
        $this->assertSame('active', $swapped['status']);
        $this->assertSame($this->worker2, $swapped['employeeId']);
        $this->assertSame('Maria Lopez', $swapped['candidateName']);

        // Recruiter B STILL cannot delete Recruiter A's row.
        try {
            $svc->destroy($row['id'], $this->bizId, $this->recruiterB, isAdmin: false);
            $this->fail('Expected NotFoundHttpException when another recruiter tries to delete.');
        } catch (NotFoundHttpException) {
            // expected
        }

        // Recruiter A CAN delete their own active recruitment directly, freeing the worker.
        $svc->destroy($row['id'], $this->bizId, $this->recruiterA, isAdmin: false);
        $this->assertCount(0, $svc->list($this->bizId, $this->recruiterA, isAdmin: false));
    }

    public function test_worker_picker_orders_active_workers_first_and_exposes_phone(): void
    {
        $inactiveWorker = Str::uuid()->toString();
        DB::table('profiles')->insert([
            'id' => $inactiveWorker,
            'business_id' => $this->bizId,
            'full_name' => 'Aaa Inactiva',
            'role' => 'empleado',
            'email' => 'staffing-inactive@no-login.internal',
            'phone' => '555-0000',
            'active' => false,
            'is_recruiter' => false,
        ]);

        $svc = new StaffingRecruitmentService();
        $workers = $svc->workerPicker($this->bizId, $this->recruiterA, isAdmin: false);

        // Even though 'Aaa Inactiva' sorts alphabetically first, active workers must come first.
        $this->assertCount(3, $workers);
        $this->assertTrue($workers[0]['active']);
        $this->assertTrue($workers[1]['active']);
        $this->assertFalse($workers[2]['active']);
        $this->assertSame('Aaa Inactiva', $workers[2]['name']);
        $this->assertSame('555-0000', $workers[2]['phone']);
    }

    public function test_vendedora_roster_excludes_pure_recruiters(): void
    {
        $leadSvc = new LeadService();
        $roster = $leadSvc->vendedoraRoster($this->bizId);

        $ids = array_column($roster, 'id');
        $this->assertContains($this->vendedora, $ids);
        $this->assertNotContains($this->recruiterA, $ids);
        $this->assertNotContains($this->recruiterB, $ids);
    }

    public function test_weekly_commissions_aggregate_hours_respect_dates_and_track_payouts(): void
    {
        $recSvc = new StaffingRecruitmentService();
        $commSvc = new StaffingRecruiterCommissionService(new StaffingRecruiterCommissionCalculator());

        // Ana ($1.50/hr flat) recruited Juan on Dec 1.
        $recSvc->store([
            'recruiter_id' => $this->recruiterA,
            'employee_id' => $this->worker1,
            'recruited_at' => '2026-12-01',
        ], $this->bizId, 'admin-id', isAdmin: true);

        // Carlos (5% of gross) recruited Maria on Dec 10 (after week 2026-12-06..12-12 started, still within week!).
        $recSvc->store([
            'recruiter_id' => $this->recruiterB,
            'employee_id' => $this->worker2,
            'recruited_at' => '2026-12-10',
        ], $this->bizId, 'admin-id', isAdmin: true);

        // Week 2026-12-06 .. 2026-12-12: Juan works 40h at DYKE (approved) + 10h at HILTON (draft); Maria works 40h ($800 gross, approved).
        $tsApprovedA = Str::uuid()->toString();
        $tsDraftB = Str::uuid()->toString();
        $tsApprovedB = Str::uuid()->toString();

        DB::table('staffing_timesheets')->insert([
            ['id' => $tsApprovedA, 'business_id' => $this->bizId, 'company_id' => $this->companyA, 'week_start' => '2026-12-06', 'week_end' => '2026-12-12', 'status' => 'approved'],
            ['id' => $tsDraftB, 'business_id' => $this->bizId, 'company_id' => $this->companyB, 'week_start' => '2026-12-06', 'week_end' => '2026-12-12', 'status' => 'draft'],
            ['id' => $tsApprovedB, 'business_id' => $this->bizId, 'company_id' => $this->companyB, 'week_start' => '2026-11-29', 'week_end' => '2026-12-05', 'status' => 'approved'],
        ]);

        DB::table('staffing_timesheet_entries')->insert([
            [
                'id' => Str::uuid()->toString(),
                'business_id' => $this->bizId,
                'timesheet_id' => $tsApprovedA,
                'employee_id' => $this->worker1,
                'role' => 'Helper',
                'regular_hours' => 40,
                'overtime_hours' => 0,
                'total_hours' => 40,
                'gross' => 600,
                'payout' => 550,
                'invoice_total' => 920,
                'margin' => 280,
            ],
            [
                'id' => Str::uuid()->toString(),
                'business_id' => $this->bizId,
                'timesheet_id' => $tsDraftB,
                'employee_id' => $this->worker1,
                'role' => 'Helper',
                'regular_hours' => 10,
                'overtime_hours' => 0,
                'total_hours' => 10,
                'gross' => 150,
                'payout' => 140,
                'invoice_total' => 230,
                'margin' => 70,
            ],
            [
                'id' => Str::uuid()->toString(),
                'business_id' => $this->bizId,
                'timesheet_id' => $tsApprovedA,
                'employee_id' => $this->worker2,
                'role' => 'Welder',
                'regular_hours' => 40,
                'overtime_hours' => 0,
                'total_hours' => 40,
                'gross' => 800,
                'payout' => 740,
                'invoice_total' => 1200,
                'margin' => 360,
            ],
            // Previous week entry for Maria (2026-11-29..12-05) BEFORE her recruited_at (2026-12-10) -> must NOT earn commission!
            [
                'id' => Str::uuid()->toString(),
                'business_id' => $this->bizId,
                'timesheet_id' => $tsApprovedB,
                'employee_id' => $this->worker2,
                'role' => 'Welder',
                'regular_hours' => 40,
                'overtime_hours' => 0,
                'total_hours' => 40,
                'gross' => 800,
                'payout' => 740,
                'invoice_total' => 1200,
                'margin' => 360,
            ],
        ]);

        // Including drafts: Ana = (40 + 10) * $1.50 = $75.00; Carlos = 5% * $800 = $40.00; Total = $115.00.
        $allSummary = $commSvc->weeklySummary($this->bizId, '2026-12-06', includeDrafts: true);
        $this->assertTrue($allSummary['hasDraftEntries']);
        $this->assertSame(90.0, $allSummary['totals']['totalHours']);
        $this->assertSame(115.0, $allSummary['totals']['totalCommission']);

        // Approved/paid only: Ana = 40 * $1.50 = $60.00; Carlos = $40.00; Total = $100.00.
        $approvedSummary = $commSvc->weeklySummary($this->bizId, '2026-12-06', includeDrafts: false);
        $this->assertFalse($approvedSummary['hasDraftEntries']);
        $this->assertSame(80.0, $approvedSummary['totals']['totalHours']);
        $this->assertSame(100.0, $approvedSummary['totals']['totalCommission']);

        // Previous week (2026-11-29..12-05): Maria was not recruited yet -> Carlos earns $0.00.
        $prevWeek = $commSvc->weeklySummary($this->bizId, '2026-11-29', recruiterId: $this->recruiterB);
        $this->assertSame(0.0, $prevWeek['totals']['totalCommission']);

        // Recruiter self-service view redacts baseAmount (no agency bill/margin/gross leak).
        $selfView = $commSvc->weeklySummaryForRecruiter($this->bizId, $this->recruiterB, '2026-12-06');
        $this->assertCount(1, $selfView['recruiters']);
        $this->assertNull($selfView['recruiters'][0]['lines'][0]['baseAmount']);
        $this->assertSame(40.0, $selfView['recruiters'][0]['lines'][0]['commission']);

        // Mark Ana paid for 2026-12-06 (approved only -> $60.00).
        $payout = $commSvc->markPaid($this->bizId, $this->recruiterA, '2026-12-06', 'admin-user-id', 'Zelle', includeDrafts: false);
        $this->assertSame(60.0, $payout['totalCommission']);
        $this->assertSame(40.0, $payout['totalHours']);

        $afterPaid = $commSvc->weeklySummary($this->bizId, '2026-12-06', includeDrafts: false);
        $this->assertSame(60.0, $afterPaid['totals']['paidCommission']);
        $this->assertSame(40.0, $afterPaid['totals']['pendingCommission']);

        // Undo payout restores pending balance.
        $commSvc->undoPayout($this->bizId, $payout['id']);
        $afterUndo = $commSvc->weeklySummary($this->bizId, '2026-12-06', includeDrafts: false);
        $this->assertSame(0.0, $afterUndo['totals']['paidCommission']);
        $this->assertSame(100.0, $afterUndo['totals']['pendingCommission']);
    }
}
