<?php

namespace App\Services\Staffing;

use App\Models\Profile;
use App\Models\StaffingRecruiterPayout;
use App\Models\StaffingRecruitment;
use App\Models\StaffingTimesheet;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Aggregates weekly recruiter commissions directly from persisted staffing_timesheet_entries
 * so Nómina knows exactly how much to pay each recruiter every week.
 *
 * Uses a small fixed set of batch queries regardless of how many recruiters, workers, or
 * client companies exist — never N+1.
 */
class StaffingRecruiterCommissionService
{
    public function __construct(
        private StaffingRecruiterCommissionCalculator $calculator,
    ) {}

    /**
     * Admin Nómina view: weekly commissions for every recruiter (or a filtered subset), with
     * per-employee line breakdown and payout status.
     *
     * @return array<string, mixed>
     */
    public function weeklySummary(
        string $businessId,
        string $weekStart,
        ?string $companyId = null,
        ?string $recruiterId = null,
        bool $includeDrafts = true,
    ): array {
        return $this->buildSummary($businessId, $weekStart, $companyId, $recruiterId, $includeDrafts, redactAgencyFinancials: false);
    }

    /**
     * Recruiter self-service view: strictly scoped to the logged-in recruiter's own recruits,
     * omitting client invoice totals and agency margins so internal pricing never leaks.
     *
     * @return array<string, mixed>
     */
    public function weeklySummaryForRecruiter(
        string $businessId,
        string $recruiterId,
        string $weekStart,
        bool $includeDrafts = true,
    ): array {
        return $this->buildSummary($businessId, $weekStart, null, $recruiterId, $includeDrafts, redactAgencyFinancials: true);
    }

    /**
     * Marks a recruiter's weekly commission as paid, snapshotting the computed totals at the time
     * of payment inside a DB transaction.
     *
     * @return array<string, mixed>
     */
    public function markPaid(
        string $businessId,
        string $recruiterId,
        string $weekStart,
        ?string $paidBy,
        ?string $notes = null,
        bool $includeDrafts = true,
    ): array {
        $recruiter = Profile::where('business_id', $businessId)->find($recruiterId);
        if (!$recruiter) {
            throw new NotFoundHttpException('Reclutador no encontrado.');
        }

        $summary = $this->buildSummary($businessId, $weekStart, null, $recruiterId, $includeDrafts, redactAgencyFinancials: false);
        $recruiterRow = $summary['recruiters'][0] ?? null;

        if (!$recruiterRow || ($recruiterRow['totalCommission'] <= 0 && $recruiterRow['totalHours'] <= 0)) {
            throw new RuntimeException('No hay horas ni comisiones registradas para este reclutador en esa semana.');
        }

        return DB::transaction(function () use ($businessId, $recruiterId, $weekStart, $summary, $recruiterRow, $paidBy, $notes) {
            $existing = StaffingRecruiterPayout::where('business_id', $businessId)
                ->where('recruiter_id', $recruiterId)
                ->whereDate('week_start', $weekStart)
                ->first();

            if ($existing) {
                throw new RuntimeException('La comisión de esta semana ya fue marcada como pagada para este reclutador.');
            }

            $payout = StaffingRecruiterPayout::create([
                'id' => Str::uuid()->toString(),
                'business_id' => $businessId,
                'recruiter_id' => $recruiterId,
                'week_start' => $weekStart,
                'week_end' => $summary['weekEnd'],
                'total_hours' => $recruiterRow['totalHours'],
                'total_commission' => $recruiterRow['totalCommission'],
                'employees_count' => $recruiterRow['employeesWorked'],
                'paid_at' => now(),
                'paid_by' => $paidBy,
                'notes' => $notes ? trim($notes) : null,
            ]);

            return [
                'id' => $payout->id,
                'recruiterId' => $payout->recruiter_id,
                'weekStart' => $payout->week_start->toDateString(),
                'weekEnd' => $payout->week_end->toDateString(),
                'totalHours' => (float) $payout->total_hours,
                'totalCommission' => (float) $payout->total_commission,
                'employeesCount' => (int) $payout->employees_count,
                'paidAt' => $payout->paid_at->toIso8601String(),
                'notes' => $payout->notes,
            ];
        });
    }

    public function undoPayout(string $businessId, string $payoutId): void
    {
        $payout = StaffingRecruiterPayout::where('business_id', $businessId)->find($payoutId);
        if (!$payout) {
            throw new NotFoundHttpException('Pago de comisión no encontrado.');
        }

        $payout->delete();
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSummary(
        string $businessId,
        string $weekStart,
        ?string $companyId,
        ?string $recruiterId,
        bool $includeDrafts,
        bool $redactAgencyFinancials,
    ): array {
        $startDate = new DateTimeImmutable($weekStart);
        $weekEnd = $startDate->modify('+6 days')->format('Y-m-d');

        $hasFlag = Schema::hasColumn('profiles', 'is_recruiter');

        // 1. Load recruiters (either the single requested one or all recruiters for the business).
        $recruitersQuery = Profile::query()
            ->where('business_id', $businessId)
            ->orderBy('full_name');

        if ($recruiterId) {
            $recruitersQuery->where('id', $recruiterId);
        } else {
            $recruitersQuery->whereIn('role', ['empleado', 'encargado'])
                ->where(function ($q) use ($businessId, $hasFlag) {
                    if ($hasFlag) {
                        $q->where('is_recruiter', true);
                    }
                    $q->orWhereIn('id', StaffingRecruitment::where('business_id', $businessId)->select('recruiter_id'));
                });
        }

        $recruiters = $recruitersQuery->get([
            'id', 'full_name', 'phone', 'email', 'active',
            'recruiter_commission_type', 'recruiter_commission_value', 'recruiter_commission_basis',
        ]);

        if ($recruiters->isEmpty()) {
            return [
                'weekStart' => $weekStart,
                'weekEnd' => $weekEnd,
                'includeDrafts' => $includeDrafts,
                'hasDraftEntries' => false,
                'totals' => [
                    'recruitersWithCommission' => 0,
                    'employeesWorked' => 0,
                    'totalHours' => 0.0,
                    'totalCommission' => 0.0,
                    'paidCommission' => 0.0,
                    'pendingCommission' => 0.0,
                ],
                'recruiters' => [],
            ];
        }

        $recruiterIds = $recruiters->pluck('id')->all();

        // 2. Load recruitments active during this week (recruited_at <= week_end and (ended_at is null or ended_at >= week_start)).
        $recruitments = StaffingRecruitment::query()
            ->where('business_id', $businessId)
            ->whereIn('recruiter_id', $recruiterIds)
            ->whereNotNull('employee_id')
            ->where('status', '!=', StaffingRecruitment::STATUS_PENDING)
            ->whereDate('recruited_at', '<=', $weekEnd)
            ->where(function ($q) use ($weekStart) {
                $q->whereNull('ended_at')
                    ->orWhereDate('ended_at', '>=', $weekStart);
            })
            ->get();

        // Map employee_id -> recruitment (if somehow multiple historical rows existed, prefer active then newest).
        $recruitmentByEmployee = [];
        $linkedCountByRecruiter = [];
        foreach ($recruitments->sortByDesc('recruited_at') as $rec) {
            $linkedCountByRecruiter[$rec->recruiter_id] = ($linkedCountByRecruiter[$rec->recruiter_id] ?? 0) + 1;
            $existing = $recruitmentByEmployee[$rec->employee_id] ?? null;
            if (!$existing || ($existing->status !== StaffingRecruitment::STATUS_ACTIVE && $rec->status === StaffingRecruitment::STATUS_ACTIVE)) {
                $recruitmentByEmployee[$rec->employee_id] = $rec;
            }
        }

        $employeeIds = array_keys($recruitmentByEmployee);

        // 3. Load timesheet entries for those recruited employees in this week (one SQL query).
        $statuses = $includeDrafts
            ? [StaffingTimesheet::STATUS_DRAFT, StaffingTimesheet::STATUS_APPROVED, StaffingTimesheet::STATUS_PAID]
            : [StaffingTimesheet::STATUS_APPROVED, StaffingTimesheet::STATUS_PAID];

        $entries = $employeeIds !== []
            ? DB::table('staffing_timesheet_entries as ste')
                ->join('staffing_timesheets as st', 'st.id', '=', 'ste.timesheet_id')
                ->join('staffing_companies as sc', 'sc.id', '=', 'st.company_id')
                ->leftJoin('staffing_projects as sp', 'sp.id', '=', 'st.project_id')
                ->join('profiles as emp', 'emp.id', '=', 'ste.employee_id')
                ->where('st.business_id', $businessId)
                ->whereDate('st.week_start', $weekStart)
                ->whereIn('st.status', $statuses)
                ->whereIn('ste.employee_id', $employeeIds)
                ->where('ste.total_hours', '>', 0)
                ->when($companyId, fn ($q) => $q->where('st.company_id', $companyId))
                ->orderBy('emp.full_name')
                ->orderBy('sc.name')
                ->select(
                    'ste.id as entry_id',
                    'ste.employee_id',
                    'emp.full_name as employee_name',
                    'st.id as timesheet_id',
                    'st.status as timesheet_status',
                    'st.company_id',
                    'sc.name as company_name',
                    'sp.name as project_name',
                    'ste.role',
                    'ste.shift',
                    'ste.regular_hours',
                    'ste.overtime_hours',
                    'ste.total_hours',
                    'ste.gross',
                    'ste.payout',
                    'ste.invoice_total',
                    'ste.margin',
                )
                ->get()
            : collect();

        // 4. Load any persisted payouts for this week in one SQL query.
        $payoutsByRecruiter = StaffingRecruiterPayout::where('business_id', $businessId)
            ->whereDate('week_start', $weekStart)
            ->whereIn('recruiter_id', $recruiterIds)
            ->get()
            ->keyBy('recruiter_id');

        // 5. Group entries by recruiter & calculate line commissions using pure calculator.
        $recruitersById = $recruiters->keyBy('id');
        $linesByRecruiter = [];
        $hasDraftEntries = false;

        foreach ($entries as $entry) {
            $rec = $recruitmentByEmployee[$entry->employee_id] ?? null;
            if (!$rec) {
                continue;
            }
            $recruiter = $recruitersById->get($rec->recruiter_id);
            if (!$recruiter) {
                continue;
            }

            if ($entry->timesheet_status === StaffingTimesheet::STATUS_DRAFT) {
                $hasDraftEntries = true;
            }

            $calc = $this->calculator->calculateLine(
                totalHours: (float) $entry->total_hours,
                gross: (float) $entry->gross,
                invoiceTotal: (float) $entry->invoice_total,
                margin: (float) $entry->margin,
                payout: (float) $entry->payout,
                defaultType: $recruiter->recruiter_commission_type,
                defaultValue: $recruiter->recruiter_commission_value !== null ? (float) $recruiter->recruiter_commission_value : null,
                defaultBasis: $recruiter->recruiter_commission_basis,
                overrideType: $rec->commission_type,
                overrideValue: $rec->commission_value !== null ? (float) $rec->commission_value : null,
                overrideBasis: $rec->commission_basis,
            );

            $line = [
                'entryId' => $entry->entry_id,
                'recruitmentId' => $rec->id,
                'employeeId' => $entry->employee_id,
                'employeeName' => $entry->employee_name,
                'companyId' => $entry->company_id,
                'companyName' => $entry->company_name,
                'projectName' => $entry->project_name,
                'role' => $entry->role,
                'shift' => $entry->shift,
                'timesheetStatus' => $entry->timesheet_status,
                'regularHours' => round((float) $entry->regular_hours, 2),
                'overtimeHours' => round((float) $entry->overtime_hours, 2),
                'totalHours' => round((float) $entry->total_hours, 2),
                'commissionType' => $calc['commissionType'],
                'commissionValue' => $calc['commissionValue'],
                'commissionBasis' => $calc['commissionBasis'],
                'isOverride' => $calc['isOverride'],
                'baseAmount' => $redactAgencyFinancials ? null : $calc['baseAmount'],
                'commission' => $calc['commission'],
            ];

            $linesByRecruiter[$recruiter->id][] = $line;
        }

        $totalHoursAll = 0.0;
        $totalCommissionAll = 0.0;
        $paidCommissionAll = 0.0;
        $pendingCommissionAll = 0.0;
        $recruitersWithCommission = 0;
        $distinctEmployeesAll = [];

        $recruiterRows = $recruiters->map(function (Profile $recruiter) use (
            $linesByRecruiter,
            $linkedCountByRecruiter,
            $payoutsByRecruiter,
            &$totalHoursAll,
            &$totalCommissionAll,
            &$paidCommissionAll,
            &$pendingCommissionAll,
            &$recruitersWithCommission,
            &$distinctEmployeesAll,
        ) {
            $lines = $linesByRecruiter[$recruiter->id] ?? [];
            $hours = round(array_sum(array_column($lines, 'totalHours')), 2);
            $commission = round(array_sum(array_column($lines, 'commission')), 2);
            $empIds = array_values(array_unique(array_column($lines, 'employeeId')));
            $hasDraft = false;
            foreach ($lines as $l) {
                $distinctEmployeesAll[$l['employeeId']] = true;
                if ($l['timesheetStatus'] === StaffingTimesheet::STATUS_DRAFT) {
                    $hasDraft = true;
                }
            }

            $payout = $payoutsByRecruiter->get($recruiter->id);

            $totalHoursAll += $hours;
            $totalCommissionAll += $commission;
            if ($commission > 0 || $hours > 0) {
                $recruitersWithCommission++;
            }
            if ($payout) {
                $paidCommissionAll += (float) $payout->total_commission;
            } else {
                $pendingCommissionAll += $commission;
            }

            return [
                'recruiterId' => $recruiter->id,
                'recruiterName' => $recruiter->full_name,
                'phone' => $recruiter->phone,
                'email' => $recruiter->email,
                'active' => (bool) $recruiter->active,
                'commissionType' => $recruiter->recruiter_commission_type,
                'commissionValue' => $recruiter->recruiter_commission_value !== null ? (float) $recruiter->recruiter_commission_value : null,
                'commissionBasis' => $recruiter->recruiter_commission_basis,
                'linkedRecruitsCount' => (int) ($linkedCountByRecruiter[$recruiter->id] ?? 0),
                'employeesWorked' => count($empIds),
                'totalHours' => $hours,
                'totalCommission' => $commission,
                'hasDraftLines' => $hasDraft,
                'payout' => $payout ? [
                    'id' => $payout->id,
                    'totalHours' => (float) $payout->total_hours,
                    'totalCommission' => (float) $payout->total_commission,
                    'employeesCount' => (int) $payout->employees_count,
                    'paidAt' => $payout->paid_at->toIso8601String(),
                    'notes' => $payout->notes,
                ] : null,
                'lines' => $lines,
            ];
        })->all();

        return [
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'includeDrafts' => $includeDrafts,
            'hasDraftEntries' => $hasDraftEntries,
            'totals' => [
                'recruitersWithCommission' => $recruitersWithCommission,
                'employeesWorked' => count($distinctEmployeesAll),
                'totalHours' => round($totalHoursAll, 2),
                'totalCommission' => round($totalCommissionAll, 2),
                'paidCommission' => round($paidCommissionAll, 2),
                'pendingCommission' => round($pendingCommissionAll, 2),
            ],
            'recruiters' => $recruiterRows,
        ];
    }
}
