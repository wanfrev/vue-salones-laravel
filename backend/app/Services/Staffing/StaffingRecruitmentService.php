<?php

namespace App\Services\Staffing;

use App\Models\Profile;
use App\Models\StaffingCompany;
use App\Models\StaffingCompanyEmployee;
use App\Models\StaffingRecruitment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Manages which recruiter recruited which staffing worker (or pending candidate).
 *
 * Mirrors LeadService's privacy guarantee: a plain 'empleado' (recruiter) only ever sees and
 * edits their own recruitment rows, enforced server-side. Only admin/encargado can inspect
 * everyone's recruits, reassign ownership, or configure/override commission rates.
 */
class StaffingRecruitmentService
{
    /**
     * @return list<array<string, mixed>>
     */
    public function list(string $businessId, string $viewerId, bool $isAdmin, ?string $recruiterId = null): array
    {
        $query = StaffingRecruitment::query()
            ->with([
                'recruiter:id,full_name,recruiter_commission_type,recruiter_commission_value,recruiter_commission_basis',
                'employee:id,full_name,phone,active',
                'company:id,name',
            ])
            ->where('business_id', $businessId)
            ->orderByDesc('recruited_at')
            ->orderByDesc('created_at');

        if (!$isAdmin) {
            $query->where('recruiter_id', $viewerId);
        } elseif ($recruiterId) {
            $query->where('recruiter_id', $recruiterId);
        }

        $rows = $query->get();
        if ($rows->isEmpty()) {
            return [];
        }

        // Single batch lookup for active company assignments of linked employees — zero N+1.
        $employeeIds = $rows->pluck('employee_id')->filter()->unique()->values();
        $assignmentsByEmployee = $employeeIds->isNotEmpty()
            ? StaffingCompanyEmployee::with('company:id,name')
                ->where('business_id', $businessId)
                ->whereIn('employee_id', $employeeIds)
                ->where('active', true)
                ->get()
                ->groupBy('employee_id')
            : collect();

        return $rows->map(fn (StaffingRecruitment $r) => $this->serialize($r, $assignmentsByEmployee))->all();
    }

    /**
     * Admin-only sidebar roster for CRM -> Reclutadores: every recruiter profile (or anyone who
     * already owns recruitment records) with their commission config and recruitment counts in
     * one aggregated query.
     *
     * @return list<array<string, mixed>>
     */
    public function recruiterRoster(string $businessId): array
    {
        $hasFlag = Schema::hasColumn('profiles', 'is_recruiter');

        $recruiters = Profile::query()
            ->where('business_id', $businessId)
            ->whereIn('role', ['empleado', 'encargado'])
            ->where(function ($q) use ($businessId, $hasFlag) {
                if ($hasFlag) {
                    $q->where('is_recruiter', true);
                }
                $q->orWhereIn('id', StaffingRecruitment::where('business_id', $businessId)->select('recruiter_id'));
            })
            ->orderBy('full_name')
            ->get([
                'id', 'full_name', 'phone', 'email', 'active',
                'is_recruiter', 'recruiter_commission_type', 'recruiter_commission_value', 'recruiter_commission_basis',
            ]);

        if ($recruiters->isEmpty()) {
            return [];
        }

        $counts = StaffingRecruitment::where('business_id', $businessId)
            ->whereIn('recruiter_id', $recruiters->pluck('id'))
            ->select(
                'recruiter_id',
                DB::raw('COUNT(*) as total_count'),
                DB::raw("SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_count"),
                DB::raw("SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count"),
            )
            ->groupBy('recruiter_id')
            ->get()
            ->keyBy('recruiter_id');

        return $recruiters->map(function (Profile $p) use ($counts) {
            $c = $counts->get($p->id);
            return [
                'id' => $p->id,
                'name' => $p->full_name,
                'phone' => $p->phone,
                'email' => $p->email,
                'active' => (bool) $p->active,
                'commissionType' => $p->recruiter_commission_type,
                'commissionValue' => $p->recruiter_commission_value !== null ? (float) $p->recruiter_commission_value : null,
                'commissionBasis' => $p->recruiter_commission_basis,
                'recruitmentCount' => (int) ($c->total_count ?? 0),
                'activeCount' => (int) ($c->active_count ?? 0),
                'pendingCount' => (int) ($c->pending_count ?? 0),
            ];
        })->all();
    }

    /**
     * Narrow worker picker for both recruiters and admins: exposes ONLY id/name/phone/active/companies
     * and whether the worker is already claimed — never SSN, bank details, or pay/bill rates.
     *
     * @return list<array<string, mixed>>
     */
    public function workerPicker(string $businessId, string $viewerId, bool $isAdmin): array
    {
        $hasFlag = Schema::hasColumn('profiles', 'is_recruiter');

        $workersQuery = Profile::query()
            ->where('business_id', $businessId)
            ->where('role', 'empleado')
            ->orderBy('full_name');

        if ($hasFlag) {
            $workersQuery->where('is_recruiter', false);
        }

        // Only actual staffing workers (assigned to a client company OR created via staffing no-login flow),
        // excluding pure sales reps (vendedoras) who have no company assignments.
        $workersQuery->where(function ($q) {
            $q->whereHas('staffingCompanyEmployees')
                ->orWhere('email', 'like', '%@no-login.internal');
        });

        $workers = $workersQuery->get(['id', 'full_name', 'phone', 'active']);
        if ($workers->isEmpty()) {
            return [];
        }

        $workerIds = $workers->pluck('id');

        $assignments = StaffingCompanyEmployee::with('company:id,name')
            ->where('business_id', $businessId)
            ->whereIn('employee_id', $workerIds)
            ->where('active', true)
            ->get()
            ->groupBy('employee_id');

        $activeClaims = StaffingRecruitment::where('business_id', $businessId)
            ->whereNotNull('employee_id')
            ->where('status', StaffingRecruitment::STATUS_ACTIVE)
            ->get(['employee_id', 'recruiter_id'])
            ->keyBy('employee_id');

        return $workers->map(function (Profile $w) use ($assignments, $activeClaims, $viewerId, $isAdmin) {
            $claim = $activeClaims->get($w->id);
            $companies = ($assignments->get($w->id) ?? collect())
                ->map(fn (StaffingCompanyEmployee $a) => $a->company?->name)
                ->filter()
                ->unique()
                ->values()
                ->all();

            return [
                'id' => $w->id,
                'name' => $w->full_name,
                'phone' => $w->phone,
                'active' => (bool) $w->active,
                'companies' => $companies,
                'alreadyClaimed' => $claim !== null,
                'claimedByMe' => $claim !== null && $claim->recruiter_id === $viewerId,
                'claimedByRecruiterId' => $isAdmin && $claim ? $claim->recruiter_id : null,
            ];
        })->all();
    }

    /**
     * Narrow company list (id + name only) for optional placement context.
     *
     * @return list<array{id: string, name: string}>
     */
    public function companies(string $businessId): array
    {
        return StaffingCompany::query()
            ->where('business_id', $businessId)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (StaffingCompany $c) => ['id' => $c->id, 'name' => $c->name])
            ->all();
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function store(array $data, string $businessId, string $viewerId, bool $isAdmin): array
    {
        $recruiterId = $isAdmin && !empty($data['recruiter_id']) ? (string) $data['recruiter_id'] : $viewerId;
        $recruiter = Profile::where('business_id', $businessId)->find($recruiterId);
        if (!$recruiter) {
            throw new NotFoundHttpException('Reclutador no encontrado.');
        }

        $employee = null;
        if (!empty($data['employee_id'])) {
            $employee = Profile::where('business_id', $businessId)->find($data['employee_id']);
            if (!$employee) {
                throw new NotFoundHttpException('Empleado no encontrado.');
            }
        }

        $companyId = !empty($data['company_id']) ? (string) $data['company_id'] : null;
        if ($companyId && !StaffingCompany::where('business_id', $businessId)->where('id', $companyId)->exists()) {
            throw new NotFoundHttpException('Empresa no encontrada.');
        }

        $candidateName = trim((string) ($data['candidate_name'] ?? ''));
        if ($employee && $candidateName === '') {
            $candidateName = $employee->full_name;
        }
        if ($candidateName === '') {
            throw new RuntimeException('Debes indicar el empleado o el nombre del candidato.');
        }

        $candidatePhone = isset($data['candidate_phone']) && trim((string) $data['candidate_phone']) !== ''
            ? trim((string) $data['candidate_phone'])
            : ($employee?->phone ?: null);

        $status = $employee
            ? ($isAdmin && !empty($data['status']) ? (string) $data['status'] : StaffingRecruitment::STATUS_ACTIVE)
            : StaffingRecruitment::STATUS_PENDING;

        if ($employee && $status === StaffingRecruitment::STATUS_ACTIVE) {
            $this->assertNotAlreadyClaimed($businessId, $employee->id, null);
        }

        $recruitedAt = !empty($data['recruited_at']) ? (string) $data['recruited_at'] : now()->toDateString();
        $endedAt = $status === StaffingRecruitment::STATUS_INACTIVE
            ? (!empty($data['ended_at']) ? (string) $data['ended_at'] : now()->toDateString())
            : null;

        // Only admins can configure per-recruitment commission overrides.
        $commissionType = $isAdmin ? ($data['commission_type'] ?? null) : null;
        $commissionValue = $isAdmin && $commissionType !== null ? ($data['commission_value'] ?? null) : null;
        $commissionBasis = $isAdmin && $commissionType === StaffingRecruitment::COMMISSION_PERCENTAGE
            ? ($data['commission_basis'] ?? StaffingRecruitment::BASIS_GROSS)
            : null;

        $this->assertValidCommission($commissionType, $commissionValue);

        $recruitment = StaffingRecruitment::create([
            'id' => Str::uuid()->toString(),
            'business_id' => $businessId,
            'recruiter_id' => $recruiter->id,
            'employee_id' => $employee?->id,
            'company_id' => $companyId,
            'candidate_name' => $candidateName,
            'candidate_phone' => $candidatePhone,
            'recruited_at' => $recruitedAt,
            'ended_at' => $endedAt,
            'status' => $status,
            'commission_type' => $commissionType,
            'commission_value' => $commissionValue,
            'commission_basis' => $commissionBasis,
            'notes' => isset($data['notes']) ? (trim((string) $data['notes']) ?: null) : null,
        ]);

        return $this->loadAndSerialize($recruitment->id, $businessId);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function update(string $id, array $data, string $businessId, string $viewerId, bool $isAdmin): array
    {
        $recruitment = $this->findForViewer($id, $businessId, $viewerId, $isAdmin);

        $updates = [];

        if ($isAdmin && array_key_exists('recruiter_id', $data) && $data['recruiter_id']) {
            $recruiter = Profile::where('business_id', $businessId)->find($data['recruiter_id']);
            if (!$recruiter) {
                throw new NotFoundHttpException('Reclutador no encontrado.');
            }
            $updates['recruiter_id'] = $recruiter->id;
        }

        $nextEmployeeId = array_key_exists('employee_id', $data)
            ? ($data['employee_id'] ?: null)
            : $recruitment->employee_id;

        $linkedEmployee = null;
        if (array_key_exists('employee_id', $data)) {
            if ($nextEmployeeId !== null) {
                $linkedEmployee = Profile::where('business_id', $businessId)->find($nextEmployeeId);
                if (!$linkedEmployee) {
                    throw new NotFoundHttpException('Empleado no encontrado.');
                }
            }
            $updates['employee_id'] = $nextEmployeeId;
        }

        if (array_key_exists('company_id', $data)) {
            $companyId = $data['company_id'] ?: null;
            if ($companyId && !StaffingCompany::where('business_id', $businessId)->where('id', $companyId)->exists()) {
                throw new NotFoundHttpException('Empresa no encontrada.');
            }
            $updates['company_id'] = $companyId;
        }

        if (array_key_exists('candidate_name', $data)) {
            $name = trim((string) $data['candidate_name']);
            if ($name === '' && $linkedEmployee) {
                $name = $linkedEmployee->full_name;
            }
            if ($name === '') {
                throw new RuntimeException('El nombre del empleado o candidato es obligatorio.');
            }
            $updates['candidate_name'] = $name;
        } elseif ($linkedEmployee && $recruitment->employee_id === null) {
            // Linking a pending candidate to an actual worker syncs their official payroll name.
            $updates['candidate_name'] = $linkedEmployee->full_name;
        }

        if (array_key_exists('candidate_phone', $data)) {
            $updates['candidate_phone'] = trim((string) $data['candidate_phone']) ?: null;
        } elseif ($linkedEmployee && !$recruitment->candidate_phone && $linkedEmployee->phone) {
            $updates['candidate_phone'] = $linkedEmployee->phone;
        }

        if (array_key_exists('recruited_at', $data) && $data['recruited_at']) {
            $updates['recruited_at'] = $data['recruited_at'];
        }

        if (array_key_exists('notes', $data)) {
            $updates['notes'] = trim((string) $data['notes']) ?: null;
        }

        // Determine next status: linking an employee promotes pending -> active automatically;
        // unlinking demotes active -> pending; admins may explicitly set active/inactive/pending.
        $nextStatus = $recruitment->status;
        if ($isAdmin && array_key_exists('status', $data) && $data['status']) {
            $nextStatus = (string) $data['status'];
        } elseif ($nextEmployeeId !== null && $recruitment->status === StaffingRecruitment::STATUS_PENDING) {
            $nextStatus = StaffingRecruitment::STATUS_ACTIVE;
        } elseif ($nextEmployeeId === null && $recruitment->status === StaffingRecruitment::STATUS_ACTIVE) {
            $nextStatus = StaffingRecruitment::STATUS_PENDING;
        }

        if ($nextStatus === StaffingRecruitment::STATUS_ACTIVE && $nextEmployeeId === null) {
            throw new RuntimeException('Vincula primero un empleado de Equipo para activar el reclutamiento.');
        }

        if ($nextStatus === StaffingRecruitment::STATUS_ACTIVE && $nextEmployeeId !== null) {
            $this->assertNotAlreadyClaimed($businessId, $nextEmployeeId, $recruitment->id);
        }

        $updates['status'] = $nextStatus;
        if ($nextStatus === StaffingRecruitment::STATUS_INACTIVE) {
            $updates['ended_at'] = array_key_exists('ended_at', $data) && $data['ended_at']
                ? $data['ended_at']
                : ($recruitment->ended_at?->toDateString() ?? now()->toDateString());
        } else {
            $updates['ended_at'] = null;
        }

        if ($isAdmin) {
            if (array_key_exists('commission_type', $data)) {
                $cType = $data['commission_type'] ?: null;
                $cVal = $cType !== null ? ($data['commission_value'] ?? $recruitment->commission_value) : null;
                $cBasis = $cType === StaffingRecruitment::COMMISSION_PERCENTAGE
                    ? ($data['commission_basis'] ?? $recruitment->commission_basis ?? StaffingRecruitment::BASIS_GROSS)
                    : null;

                $this->assertValidCommission($cType, $cVal);

                $updates['commission_type'] = $cType;
                $updates['commission_value'] = $cVal;
                $updates['commission_basis'] = $cBasis;
            } elseif (array_key_exists('commission_value', $data) || array_key_exists('commission_basis', $data)) {
                $cType = $recruitment->commission_type;
                $cVal = array_key_exists('commission_value', $data) ? $data['commission_value'] : $recruitment->commission_value;
                $cBasis = array_key_exists('commission_basis', $data) ? $data['commission_basis'] : $recruitment->commission_basis;
                $this->assertValidCommission($cType, $cVal);
                $updates['commission_value'] = $cType !== null ? $cVal : null;
                $updates['commission_basis'] = $cType === StaffingRecruitment::COMMISSION_PERCENTAGE ? ($cBasis ?: StaffingRecruitment::BASIS_GROSS) : null;
            }
        }

        $recruitment->update($updates);

        return $this->loadAndSerialize($recruitment->id, $businessId);
    }

    public function destroy(string $id, string $businessId, string $viewerId, bool $isAdmin): void
    {
        $recruitment = $this->findForViewer($id, $businessId, $viewerId, $isAdmin);

        // A recruiter can remove their own pending/unlinked entries; once linked/active, only
        // admin can delete (or deactivate) so payroll history cannot be silently altered.
        if (!$isAdmin && $recruitment->status !== StaffingRecruitment::STATUS_PENDING) {
            throw new RuntimeException('Solo administración puede eliminar un reclutamiento ya vinculado o activo.');
        }

        $recruitment->delete();
    }

    private function findForViewer(string $id, string $businessId, string $viewerId, bool $isAdmin): StaffingRecruitment
    {
        $recruitment = StaffingRecruitment::find($id);
        if (!$recruitment || $recruitment->business_id !== $businessId) {
            throw new NotFoundHttpException('Reclutamiento no encontrado.');
        }
        if (!$isAdmin && $recruitment->recruiter_id !== $viewerId) {
            throw new NotFoundHttpException('Reclutamiento no encontrado.');
        }

        return $recruitment;
    }

    private function assertNotAlreadyClaimed(string $businessId, string $employeeId, ?string $ignoreId): void
    {
        $query = StaffingRecruitment::where('business_id', $businessId)
            ->where('employee_id', $employeeId)
            ->where('status', StaffingRecruitment::STATUS_ACTIVE);

        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        if ($query->exists()) {
            throw new RuntimeException('Este empleado ya está registrado como reclutado activo.');
        }
    }

    private function assertValidCommission(?string $type, mixed $value): void
    {
        if ($type === null) {
            return;
        }
        if ($value === null || !is_numeric($value) || (float) $value < 0) {
            throw new RuntimeException('Indica un valor válido para la comisión.');
        }
        if ($type === StaffingRecruitment::COMMISSION_PERCENTAGE && (float) $value > 100) {
            throw new RuntimeException('El porcentaje de comisión no puede superar 100%.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function loadAndSerialize(string $id, string $businessId): array
    {
        $r = StaffingRecruitment::with([
            'recruiter:id,full_name,recruiter_commission_type,recruiter_commission_value,recruiter_commission_basis',
            'employee:id,full_name,phone,active',
            'company:id,name',
        ])->where('business_id', $businessId)->findOrFail($id);

        $assignments = $r->employee_id
            ? StaffingCompanyEmployee::with('company:id,name')
                ->where('business_id', $businessId)
                ->where('employee_id', $r->employee_id)
                ->where('active', true)
                ->get()
                ->groupBy('employee_id')
            : collect();

        return $this->serialize($r, $assignments);
    }

    /**
     * @param Collection<string, Collection<int, StaffingCompanyEmployee>> $assignmentsByEmployee
     * @return array<string, mixed>
     */
    private function serialize(StaffingRecruitment $r, Collection $assignmentsByEmployee): array
    {
        $assignedCompanies = $r->employee_id
            ? ($assignmentsByEmployee->get($r->employee_id) ?? collect())
                ->map(fn (StaffingCompanyEmployee $a) => $a->company?->name)
                ->filter()
                ->unique()
                ->values()
                ->all()
            : [];

        $hasOverride = $r->commission_type !== null && $r->commission_value !== null;
        $effectiveType = $hasOverride ? $r->commission_type : $r->recruiter?->recruiter_commission_type;
        $effectiveValue = $hasOverride
            ? (float) $r->commission_value
            : ($r->recruiter?->recruiter_commission_value !== null ? (float) $r->recruiter->recruiter_commission_value : null);
        $effectiveBasis = $effectiveType === StaffingRecruitment::COMMISSION_PERCENTAGE
            ? ($hasOverride
                ? ($r->commission_basis ?: ($r->recruiter?->recruiter_commission_basis ?: StaffingRecruitment::BASIS_GROSS))
                : ($r->recruiter?->recruiter_commission_basis ?: StaffingRecruitment::BASIS_GROSS))
            : null;

        return [
            'id' => $r->id,
            'recruiterId' => $r->recruiter_id,
            'recruiterName' => $r->recruiter?->full_name ?? '',
            'employeeId' => $r->employee_id,
            'employeeName' => $r->employee?->full_name,
            'employeeActive' => $r->employee ? (bool) $r->employee->active : null,
            'candidateName' => $r->candidate_name,
            'candidatePhone' => $r->candidate_phone,
            'companyId' => $r->company_id,
            'companyName' => $r->company?->name,
            'assignedCompanies' => $assignedCompanies,
            'recruitedAt' => $r->recruited_at?->toDateString() ?? '',
            'endedAt' => $r->ended_at?->toDateString(),
            'status' => $r->status,
            'commissionType' => $r->commission_type,
            'commissionValue' => $r->commission_value !== null ? (float) $r->commission_value : null,
            'commissionBasis' => $r->commission_basis,
            'effectiveCommissionType' => $effectiveType,
            'effectiveCommissionValue' => $effectiveValue,
            'effectiveCommissionBasis' => $effectiveBasis,
            'isCommissionOverride' => $hasOverride,
            'notes' => $r->notes,
            'createdAt' => $r->created_at?->toIso8601String() ?? '',
        ];
    }
}
