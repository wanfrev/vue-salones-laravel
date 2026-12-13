<?php

namespace App\Http\Controllers\Api;

use App\Events\EntityChanged;
use App\Services\RefundService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class RefundController
{
    public function __construct(
        private RefundService $refundService,
    ) {}

    private function resolveBusinessId(Request $request): ?string
    {
        return $request->user()?->profile?->business_id;
    }

    public function index(Request $request, string $id): JsonResponse
    {
        $businessId = $this->resolveBusinessId($request);
        if (!$businessId) {
            return response()->json(['message' => 'Sin negocio asignado.'], 403);
        }

        return response()->json(
            $this->refundService->listForTransaction($businessId, $id)
        );
    }

    public function store(Request $request, string $id): JsonResponse
    {
        $businessId = $this->resolveBusinessId($request);
        if (!$businessId) {
            return response()->json(['message' => 'Sin negocio asignado.'], 403);
        }

        $data = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|uuid',
            'items.*.variant_id' => 'nullable|uuid',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.restock' => 'required|boolean',
            'refund_method' => 'required|string|max:50',
            'currency' => 'required|in:USD,VES',
            'exchange_rate_used' => 'nullable|numeric|min:0',
            'reason' => 'nullable|string|max:500',
        ]);

        try {
            $refund = $this->refundService->create($businessId, $id, $data, $request->user()->id);

            EntityChanged::safe($businessId, 'transaction', 'updated', $id);
            EntityChanged::safe($businessId, 'inventory_movement', 'created', $refund->id);
            EntityChanged::safe($businessId, 'inventory_stock', 'updated', $refund->id);

            return response()->json($refund, 201);
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
