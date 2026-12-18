<?php

namespace App\Http\Controllers\Api\Staffing;

use App\Events\EntityChanged;
use App\Services\Staffing\StaffingRecruiterCommissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Admin-only Nómina endpoints for weekly recruiter commissions and payout tracking.
 */
class StaffingRecruiterCommissionController
{
    public function __construct(
        private StaffingRecruiterCommissionService $commissions,
    ) {}

    public function index(Request $request): JsonResponse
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
            'company_id' => 'nullable|uuid',
            'recruiter_id' => 'nullable|uuid',
            'include_drafts' => 'nullable|boolean',
        ]);

        return response()->json(
            $this->commissions->weeklySummary(
                $p->business_id,
                $data['week_start'],
                $data['company_id'] ?? null,
                $data['recruiter_id'] ?? null,
                (bool) ($data['include_drafts'] ?? true),
            )
        );
    }

    public function markPaid(Request $request): JsonResponse
    {
        $p = $request->user()?->load('profile')?->profile;
        if (!$p || !$p->business_id) {
            return response()->json(['error' => ['message' => 'Sin negocio asignado.']], 403);
        }

        $data = $request->validate([
            'recruiter_id' => 'required|uuid',
            'week_start' => 'required|date',
            'include_drafts' => 'nullable|boolean',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $payout = $this->commissions->markPaid(
                $p->business_id,
                $data['recruiter_id'],
                $data['week_start'],
                $request->user()?->id,
                $data['notes'] ?? null,
                (bool) ($data['include_drafts'] ?? true),
            );
        } catch (RuntimeException $e) {
            return response()->json(['error' => ['message' => $e->getMessage()]], 422);
        }

        EntityChanged::safe($p->business_id, 'staffing_recruiter_payout', 'created', $payout['id']);

        return response()->json($payout, 201);
    }

    public function undoPayout(Request $request, string $id): JsonResponse
    {
        $p = $request->user()?->load('profile')?->profile;
        if (!$p || !$p->business_id) {
            return response()->json(['error' => ['message' => 'Sin negocio asignado.']], 403);
        }

        $this->commissions->undoPayout($p->business_id, $id);
        EntityChanged::safe($p->business_id, 'staffing_recruiter_payout', 'deleted', $id);

        return response()->json(null, 204);
    }
}
