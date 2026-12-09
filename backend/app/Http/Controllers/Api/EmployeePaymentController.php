<?php

namespace App\Http\Controllers\Api;

use App\Events\EntityChanged;
use App\Services\EmployeePaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeePaymentController
{
    public function __construct(
        private EmployeePaymentService $paymentService,
    ) {}

    private function resolveBusinessId(Request $request): ?string
    {
        $fromProfile = $request->user()?->profile?->business_id;
        if ($fromProfile) {
            return $fromProfile;
        }
        $raw = $request->query('business_id');
        if ($raw && preg_match('/eq\.(.+)/', $raw, $m)) {
            return $m[1];
        }
        return $raw ?: null;
    }

    public function index(Request $request): JsonResponse
    {
        $businessId = $this->resolveBusinessId($request);
        if (!$businessId) return response()->json([]);

        return response()->json(
            $this->paymentService->list(
                $businessId,
                $request->get('branch_id'),
                $request->get('start_date'),
                $request->get('end_date'),
                $request->get('employee_id'),
            )
        );
    }

    public function store(Request $request): JsonResponse
    {
        $businessId = $this->resolveBusinessId($request);
        if (!$businessId) return response()->json(['message' => 'Sin negocio asignado.'], 403);

        $data = $request->validate([
            'employee_id' => 'required|uuid',
            'amount' => 'required|numeric|min:0',
            'currency' => 'required|in:USD,VES',
            'original_amount' => 'nullable|numeric|min:0',
            'exchange_rate_used' => 'nullable|numeric|min:0',
            'payment_method' => 'required|string|max:50',
            'payments_breakdown' => 'nullable|array',
            'payments_breakdown.*.method' => 'required_with:payments_breakdown|string|max:50',
            'payments_breakdown.*.currency' => 'required_with:payments_breakdown|in:USD,VES',
            'payments_breakdown.*.input_amount' => 'required_with:payments_breakdown|numeric|min:0.01',
            'payments_breakdown.*.amount' => 'required_with:payments_breakdown|numeric|min:0',
            'payments_breakdown.*.exchange_rate_used' => 'nullable|numeric|min:0',
            'type' => 'required|in:payment,consumption',
            'concept' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:500',
            'payment_date' => 'required|date',
            'branch_id' => 'nullable|uuid',
            'product_id' => 'nullable|uuid',
            'quantity' => 'nullable|numeric|min:0.01',
        ]);

        $payment = $this->paymentService->store($data, $businessId, $request->user()->id);
        EntityChanged::safe($businessId, 'employee_payment', 'created', $payment->id);

        if (!empty($data['product_id'])) {
            EntityChanged::safe($businessId, 'inventory', 'updated');
            EntityChanged::safe($businessId, 'product', 'updated', $data['product_id']);
        }

        return response()->json($payment, 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $businessId = $this->resolveBusinessId($request);

        $data = $request->validate([
            'amount' => 'sometimes|numeric|min:0',
            'currency' => 'sometimes|in:USD,VES',
            'original_amount' => 'nullable|numeric|min:0',
            'exchange_rate_used' => 'nullable|numeric|min:0',
            'payment_method' => 'sometimes|string|max:50',
            'payments_breakdown' => 'nullable|array',
            'payments_breakdown.*.method' => 'required_with:payments_breakdown|string|max:50',
            'payments_breakdown.*.currency' => 'required_with:payments_breakdown|in:USD,VES',
            'payments_breakdown.*.input_amount' => 'required_with:payments_breakdown|numeric|min:0.01',
            'payments_breakdown.*.amount' => 'required_with:payments_breakdown|numeric|min:0',
            'payments_breakdown.*.exchange_rate_used' => 'nullable|numeric|min:0',
            'payment_date' => 'sometimes|date',
            'notes' => 'nullable|string|max:500',
        ]);

        $payment = $this->paymentService->update($id, $data, $businessId);
        EntityChanged::safe($businessId, 'employee_payment', 'updated', $id);

        return response()->json($payment);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $businessId = $this->resolveBusinessId($request);
        $this->paymentService->destroy($id, $businessId, $request->user()?->id);
        EntityChanged::safe($businessId, 'employee_payment', 'deleted', $id);
        EntityChanged::safe($businessId, 'inventory', 'updated');

        return response()->json(null, 204);
    }
}
