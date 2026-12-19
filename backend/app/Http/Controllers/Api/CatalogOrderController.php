<?php

namespace App\Http\Controllers\Api;

use App\Services\CatalogOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class CatalogOrderController
{
    public function __construct(
        private CatalogOrderService $catalogOrders,
    ) {}

    private function resolveBusinessId(Request $request): ?string
    {
        return $request->user()?->profile?->business_id;
    }

    public function index(Request $request): JsonResponse
    {
        $businessId = $this->resolveBusinessId($request);
        if (!$businessId) {
            return response()->json([]);
        }

        $branchId = $request->query('branch_id');
        $status = $request->query('status');
        $search = $request->query('search');

        return response()->json(
            $this->catalogOrders->list(
                $businessId,
                is_string($branchId) && $branchId !== '' ? $branchId : null,
                is_string($status) && $status !== '' ? $status : null,
                is_string($search) && $search !== '' ? $search : null,
            )
        );
    }

    public function pendingCount(Request $request): JsonResponse
    {
        $businessId = $this->resolveBusinessId($request);
        if (!$businessId) {
            return response()->json(['count' => 0]);
        }

        $branchId = $request->query('branch_id');

        return response()->json([
            'count' => $this->catalogOrders->pendingCount(
                $businessId,
                is_string($branchId) && $branchId !== '' ? $branchId : null,
            ),
        ]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $businessId = $this->resolveBusinessId($request);
        if (!$businessId) {
            return response()->json(['message' => 'Sin negocio asignado.'], 403);
        }

        return response()->json(
            $this->catalogOrders->findForBusiness($id, $businessId)
        );
    }

    public function confirm(Request $request, string $id): JsonResponse
    {
        $businessId = $this->resolveBusinessId($request);
        if (!$businessId) {
            return response()->json(['message' => 'Sin negocio asignado.'], 403);
        }

        try {
            $order = $this->catalogOrders->confirm($id, $businessId, $request->user()->id);
            return response()->json($order);
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function markReady(Request $request, string $id): JsonResponse
    {
        $businessId = $this->resolveBusinessId($request);
        if (!$businessId) {
            return response()->json(['message' => 'Sin negocio asignado.'], 403);
        }

        try {
            $order = $this->catalogOrders->markReady($id, $businessId, $request->user()->id);
            return response()->json($order);
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function cancel(Request $request, string $id): JsonResponse
    {
        $businessId = $this->resolveBusinessId($request);
        if (!$businessId) {
            return response()->json(['message' => 'Sin negocio asignado.'], 403);
        }

        $data = $request->validate([
            'reason' => 'nullable|string|max:300',
        ]);

        try {
            $order = $this->catalogOrders->cancel($id, $businessId, $data['reason'] ?? null);
            return response()->json($order);
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
