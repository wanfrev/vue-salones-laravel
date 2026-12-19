<?php

namespace App\Http\Controllers\Api;

use App\Models\Business;
use App\Models\Product;
use App\Services\CatalogOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class PublicCatalogController
{
    public function __construct(
        private CatalogOrderService $catalogOrders,
    ) {}

    public function show(Request $request, string $slug): JsonResponse
    {
        try {
            $branchId = $request->query('branch_id');
            return response()->json(
                $this->catalogOrders->getPublicCatalog($slug, is_string($branchId) ? $branchId : null)
            );
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }
    }

    public function storeOrder(Request $request, string $slug): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => 'nullable|uuid',
            'customer_name' => 'required|string|max:200',
            'customer_phone' => 'required|string|max:50',
            'delivery_type' => 'required|in:pickup,delivery',
            'delivery_address' => 'nullable|string|max:500',
            'payment_method_hint' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1|max:100',
            'items.*.product_id' => 'required|uuid',
            'items.*.variant_id' => 'nullable|uuid',
            'items.*.quantity' => 'required|numeric|min:1|max:999',
        ]);

        try {
            $order = $this->catalogOrders->createPublicOrder($slug, $data);
            return response()->json($order, 201);
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Sirve la imagen pública de un producto directamente desde el disco local de Laravel.
     * Evita depender de `php artisan storage:link` o reglas Nginx adicionales en el VPS.
     */
    public function productImage(string $id): StreamedResponse|JsonResponse
    {
        $product = Product::find($id);
        if (!$product || empty($product->image_path) || !Storage::disk('local')->exists($product->image_path)) {
            return response()->json(['message' => 'Imagen no encontrada.'], 404);
        }

        $mime = Storage::disk('local')->mimeType($product->image_path) ?: 'image/jpeg';

        return Storage::disk('local')->response($product->image_path, null, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }

    /**
     * Sirve el logo o portada (banner) público de una tienda desde disco local.
     */
    public function catalogMedia(string $slug, string $type): StreamedResponse|JsonResponse
    {
        if (!in_array($type, ['logo', 'banner'], true)) {
            return response()->json(['message' => 'Recurso no encontrado.'], 404);
        }

        $business = Business::where('slug', $slug)->where('active', true)->first();
        $cfg = is_array($business?->catalog_config) ? $business->catalog_config : [];
        $path = $cfg["{$type}_path"] ?? null;

        if (!$business || empty($path) || !Storage::disk('local')->exists($path)) {
            return response()->json(['message' => 'Imagen no encontrada.'], 404);
        }

        $mime = Storage::disk('local')->mimeType($path) ?: 'image/jpeg';

        return Storage::disk('local')->response($path, null, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }
}
