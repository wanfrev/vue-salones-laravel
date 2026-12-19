<?php

namespace App\Http\Controllers\Api;

use App\Events\EntityChanged;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController
{
    public function __construct(
        private ProductService $productService,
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
            $this->productService->list($businessId, $request->branch_id)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $businessId = $this->resolveBusinessId($request);
        if (!$businessId) return response()->json(['error' => ['message' => 'Sin negocio asignado.']], 403);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'sku' => 'nullable|string|max:100',
            'barcode' => 'nullable|string|max:100',
            'unit' => 'nullable|string|max:50',
            'unit_cost' => 'nullable|numeric|min:0',
            'unit_price' => 'nullable|numeric|min:0',
            'unit_price_2' => 'nullable|numeric|min:0',
            'reorder_point' => 'nullable|numeric|min:0',
            'active' => 'boolean',
            'is_sellable' => 'boolean',
            'tax_exempt' => 'boolean',
            'show_in_public_catalog' => 'boolean',
            'category_id' => 'nullable|uuid',
            'branch_id' => 'nullable|uuid',
            'metadata' => 'nullable|array',
        ]);

        $product = $this->productService->store($data, $businessId);
        EntityChanged::safe($businessId, 'product', 'created', $product->id);
        return response()->json($product, 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $businessId = $this->resolveBusinessId($request);
        if (!$businessId) return response()->json(['error' => ['message' => 'Sin negocio asignado.']], 403);

        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'sku' => 'nullable|string|max:100',
            'barcode' => 'nullable|string|max:100',
            'unit' => 'nullable|string|max:50',
            'unit_cost' => 'nullable|numeric|min:0',
            'unit_price' => 'nullable|numeric|min:0',
            'unit_price_2' => 'nullable|numeric|min:0',
            'reorder_point' => 'nullable|numeric|min:0',
            'active' => 'boolean',
            'is_sellable' => 'boolean',
            'tax_exempt' => 'boolean',
            'show_in_public_catalog' => 'boolean',
            'category_id' => 'nullable|uuid',
            'branch_id' => 'nullable|uuid',
            'metadata' => 'nullable|array',
        ]);

        $product = $this->productService->update($id, $data, $businessId);
        EntityChanged::safe($businessId, 'product', 'updated', $id);
        return response()->json($product);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $businessId = $this->resolveBusinessId($request);
        if (!$businessId) return response()->json(['error' => ['message' => 'Sin negocio asignado.']], 403);

        $this->productService->destroy($id, $businessId);
        EntityChanged::safe($businessId, 'product', 'deleted', $id);
        return response()->json(null, 204);
    }

    public function uploadImage(Request $request, string $id): JsonResponse
    {
        $businessId = $this->resolveBusinessId($request);
        if (!$businessId) return response()->json(['error' => ['message' => 'Sin negocio asignado.']], 403);

        $request->validate([
            'image' => 'required|file|mimes:jpg,jpeg,png,webp,heic,heif|max:5120',
        ]);

        $product = $this->productService->uploadImage($id, $businessId, $request->file('image'));
        EntityChanged::safe($businessId, 'product', 'updated', $id);
        return response()->json($product);
    }

    public function deleteImage(Request $request, string $id): JsonResponse
    {
        $businessId = $this->resolveBusinessId($request);
        if (!$businessId) return response()->json(['error' => ['message' => 'Sin negocio asignado.']], 403);

        $product = $this->productService->deleteImage($id, $businessId);
        EntityChanged::safe($businessId, 'product', 'updated', $id);
        return response()->json($product);
    }

    public function bulkCatalogVisibility(Request $request): JsonResponse
    {
        $businessId = $this->resolveBusinessId($request);
        if (!$businessId) return response()->json(['error' => ['message' => 'Sin negocio asignado.']], 403);

        $data = $request->validate([
            'product_ids' => 'required|array|min:1|max:500',
            'product_ids.*' => 'uuid',
            'show_in_public_catalog' => 'required|boolean',
        ]);

        $updated = $this->productService->bulkSetCatalogVisibility(
            $businessId,
            $data['product_ids'],
            (bool) $data['show_in_public_catalog'],
        );
        EntityChanged::safe($businessId, 'product', 'updated', null);

        return response()->json(['updated' => $updated]);
    }
}
