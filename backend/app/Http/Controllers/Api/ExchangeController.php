<?php

namespace App\Http\Controllers\Api;

use App\Events\EntityChanged;
use App\Services\ExchangeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class ExchangeController
{
    public function __construct(
        private ExchangeService $exchangeService,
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
            $this->exchangeService->listForTransaction($businessId, $id)
        );
    }

    public function store(Request $request, string $id): JsonResponse
    {
        $businessId = $this->resolveBusinessId($request);
        if (!$businessId) {
            return response()->json(['message' => 'Sin negocio asignado.'], 403);
        }

        $data = $request->validate([
            'returned_items' => 'required|array|min:1',
            'returned_items.*.product_id' => 'required|uuid',
            'returned_items.*.variant_id' => 'nullable|uuid',
            'returned_items.*.quantity' => 'required|numeric|min:0.01',
            'returned_items.*.restock' => 'required|boolean',
            'new_items' => 'required|array|min:1',
            'new_items.*.product_id' => 'required|uuid',
            'new_items.*.variant_id' => 'nullable|uuid',
            'new_items.*.quantity' => 'required|numeric|min:0.01',
            'payment_method' => 'nullable|string|max:50',
            'currency' => 'nullable|in:USD,VES',
            'exchange_rate_used' => 'nullable|numeric|min:0',
            'reason' => 'nullable|string|max:500',
        ]);

        try {
            $exchange = $this->exchangeService->create($businessId, $id, $data, $request->user()->id);

            EntityChanged::safe($businessId, 'transaction', 'updated', $id);
            if ($exchange->difference_transaction_id) {
                EntityChanged::safe($businessId, 'transaction', 'created', $exchange->difference_transaction_id);
            }
            EntityChanged::safe($businessId, 'inventory_movement', 'created', $exchange->id);
            EntityChanged::safe($businessId, 'inventory_stock', 'updated', $exchange->id);

            return response()->json($exchange, 201);
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
