<?php

namespace App\Http\Controllers\Api\Staffing;

use App\Events\EntityChanged;
use App\Models\StaffingRecruitment;
use App\Services\Staffing\StaffingRecruiterCommissionService;
use App\Services\Staffing\StaffingRecruitmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Staffing CRM — Recruiters & recruited workers.
 *
 * Mirrors LeadController's access pattern: no `admin-panel` middleware on the route group
 * because a logged-in recruiter (`role = empleado`) must reach these endpoints to register
 * the employees they recruited and view their own weekly commissions. Privacy (a recruiter
 * only sees/edits their own rows; admin-only endpoints return [] for non-admins) is strictly
 * enforced here and in StaffingRecruitmentService.
 */
class StaffingRecruitmentController
{
    public function __construct(
        private StaffingRecruitmentService $recruitments,
        private StaffingRecruiterCommissionService $commissions,
    ) {}

    private function isAdmin(?object $profile): bool
    {
        return $profile && in_array($profile->role, ['admin', 'superadmin', 'encargado'], true);
    }

    public function index(Request $request): JsonResponse
    {
        $p = $request->user()?->load('profile')?->profile;
        if (!$p || !$p->business_id) {
            return response()->json([]);
        }

        $isAdmin = $this->isAdmin($p);
        $recruiterId = $isAdmin ? $request->query('recruiter_id') : null;

        return response()->json(
            $this->recruitments->list($p->business_id, $p->id, $isAdmin, $recruiterId ?: null)
        );
    }

    /** Admin-only sidebar roster — same in-controller gate as LeadController::vendedoras(). */
    public function recruiters(Request $request): JsonResponse
    {
        $p = $request->user()?->load('profile')?->profile;
        if (!$p || !$p->business_id || !$this->isAdmin($p)) {
            return response()->json([]);
        }

        return response()->json($this->recruitments->recruiterRoster($p->business_id));
    }

    /** Narrow worker picker (id/name/phone/companies only) for linking a recruited employee. */
    public function workers(Request $request): JsonResponse
    {
        $p = $request->user()?->load('profile')?->profile;
        if (!$p || !$p->business_id) {
            return response()->json([]);
        }

        return response()->json(
            $this->recruitments->workerPicker($p->business_id, $p->id, $this->isAdmin($p))
        );
    }

    /** Narrow company picker (id/name only) for optional placement context. */
    public function companies(Request $request): JsonResponse
    {
        $p = $request->user()?->load('profile')?->profile;
        if (!$p || !$p->business_id) {
            return response()->json([]);
        }

        return response()->json($this->recruitments->companies($p->business_id));
    }

    /** Recruiter self-service weekly commission view (redacted — never exposes client bill/margin). */
    public function myCommissions(Request $request): JsonResponse
    {
        $p = $request->user()?->load('profile')?->profile;
        if (!$p || !$p->business_id) {
            return response()->json(['error' => ['message' => 'Sin negocio asignado.']], 403);
        }

        if ($request->query('include_drafts') !== null) {
            $request->merge(['include_drafts' => filter_var($request->query('include_drafts'), FILTER_VALIDATE_BOOL)]);
        }

        $data = $request->validate([
            'week_start' => 'required|date',
            'include_drafts' => 'nullable|boolean',
        ]);

        return response()->json(
            $this->commissions->weeklySummaryForRecruiter(
                $p->business_id,
                $p->id,
                $data['week_start'],
                (bool) ($data['include_drafts'] ?? true),
            )
        );
    }

    public function store(Request $request): JsonResponse
    {
        $p = $request->user()?->load('profile')?->profile;
        if (!$p || !$p->business_id) {
            return response()->json(['error' => ['message' => 'Sin negocio asignado.']], 403);
        }

        $data = $request->validate($this->rules());

        try {
            $created = $this->recruitments->store($data, $p->business_id, $p->id, $this->isAdmin($p));
        } catch (RuntimeException $e) {
            return response()->json(['error' => ['message' => $e->getMessage()]], 422);
        }

        EntityChanged::safe($p->business_id, 'staffing_recruitment', 'created', $created['id']);

        return response()->json($created, 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $p = $request->user()?->load('profile')?->profile;
        if (!$p || !$p->business_id) {
            return response()->json(['error' => ['message' => 'Sin negocio asignado.']], 403);
        }

        $data = $request->validate($this->rules(forUpdate: true));

        try {
            $updated = $this->recruitments->update($id, $data, $p->business_id, $p->id, $this->isAdmin($p));
        } catch (RuntimeException $e) {
            return response()->json(['error' => ['message' => $e->getMessage()]], 422);
        }

        EntityChanged::safe($p->business_id, 'staffing_recruitment', 'updated', $id);

        return response()->json($updated);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $p = $request->user()?->load('profile')?->profile;
        if (!$p || !$p->business_id) {
            return response()->json(['error' => ['message' => 'Sin negocio asignado.']], 403);
        }

        try {
            $this->recruitments->destroy($id, $p->business_id, $p->id, $this->isAdmin($p));
        } catch (RuntimeException $e) {
            return response()->json(['error' => ['message' => $e->getMessage()]], 422);
        }

        EntityChanged::safe($p->business_id, 'staffing_recruitment', 'deleted', $id);

        return response()->json(null, 204);
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(bool $forUpdate = false): array
    {
        return [
            'recruiter_id' => 'nullable|uuid',
            'employee_id' => 'nullable|uuid',
            'company_id' => 'nullable|uuid',
            'candidate_name' => ($forUpdate ? 'sometimes|nullable' : 'nullable') . '|string|max:255',
            'candidate_phone' => 'nullable|string|max:50',
            'recruited_at' => 'nullable|date',
            'ended_at' => 'nullable|date',
            'status' => 'nullable|in:' . implode(',', StaffingRecruitment::STATUSES),
            'commission_type' => 'nullable|in:' . implode(',', StaffingRecruitment::COMMISSION_TYPES),
            'commission_value' => 'nullable|numeric|min:0|max:10000',
            'commission_basis' => 'nullable|in:' . implode(',', StaffingRecruitment::COMMISSION_BASES),
            'notes' => 'nullable|string|max:2000',
        ];
    }
}
