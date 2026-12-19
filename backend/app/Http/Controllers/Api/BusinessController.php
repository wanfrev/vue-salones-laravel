<?php

namespace App\Http\Controllers\Api;

use App\Events\EntityChanged;
use App\Http\Resources\BusinessResource;
use App\Models\Business;
use App\Services\BusinessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BusinessController
{
    public function __construct(
        private BusinessService $businessService,
    ) {}

    private function dispatchChange(?string $businessId, string $entity, string $action, ?string $entityId = null): void
    {
        if (!$businessId) return;
        try {
            EntityChanged::dispatch($businessId, $entity, $action, $entityId);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("EntityChanged dispatch failed: {$e->getMessage()}");
        }
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $profileBusinessId = $request->user()?->profile?->business_id;
        $business = $this->businessService->show($id, $profileBusinessId);
        return response()->json(new BusinessResource($business));
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $user = $request->user()?->load('profile');
        $profile = $user?->profile;
        $profileBusinessId = $profile?->business_id;

        // Only business managers may edit their own business settings here.
        // (Plain empleado/cajero profiles have no legitimate reason to hit this endpoint —
        // previously anyone authenticated could self-grant every feature flag on their tenant.)
        if (!in_array($profile?->role, ['admin', 'superadmin', 'encargado'], true)) {
            abort(403, 'No tienes permiso para modificar este negocio.');
        }

        $data = $request->validate([
            'employee_ves_rate' => ['nullable', 'numeric', 'min:0'],
            'ves_exchange_rate' => ['nullable', 'numeric', 'min:0'],
            'product_price1_markup' => ['nullable', 'numeric', 'min:0'],
            'product_price2_markup' => ['nullable', 'numeric', 'min:0'],
            'tax_enabled' => ['sometimes', 'boolean'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'catalog_enabled' => ['sometimes', 'boolean'],
            'catalog_config' => ['nullable', 'array'],
            'catalog_config.welcome_message' => ['nullable', 'string', 'max:300'],
            'catalog_config.whatsapp_phone' => ['nullable', 'string', 'max:40'],
            'catalog_config.instagram_handle' => ['nullable', 'string', 'max:120'],
            'catalog_config.business_hours' => ['nullable', 'string', 'max:160'],
            'catalog_config.brand_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'catalog_config.theme_mode' => ['nullable', 'in:light,dark,auto'],
            'catalog_config.layout_mode' => ['nullable', 'in:grid,list'],
            'catalog_config.allow_pickup' => ['sometimes', 'boolean'],
            'catalog_config.allow_delivery' => ['sometimes', 'boolean'],
            'catalog_config.show_ves_prices' => ['sometimes', 'boolean'],
            'catalog_config.show_stock_count' => ['sometimes', 'boolean'],
            'job_titles' => ['nullable', 'array'],
            'service_categories' => ['nullable', 'array'],
            'terminology' => ['nullable', 'array'],
            'theme_config' => ['nullable', 'array'],
            'features' => ['nullable', 'array'],
        ]);

        // 'features' here is the tenant's own operational-toggle set (Configuracion.vue),
        // e.g. encargados_change_exchange_rate, pos_direct_service_sale. Core module flags
        // (pos, inventario, productos, proveedores, gift_cards, ...) are superadmin-controlled
        // via PUT /admin/businesses/{id} and are not restricted further here — an admin/encargado
        // toggling their own tenant's flags is expected, legitimate behaviour, not the hole
        // being closed (that hole was the total absence of a role check on this endpoint).

        if (!Schema::hasColumn('businesses', 'tax_enabled')) {
            unset($data['tax_enabled']);
        }
        if (!Schema::hasColumn('businesses', 'tax_rate')) {
            unset($data['tax_rate']);
        }
        if (!Schema::hasColumn('businesses', 'catalog_enabled')) {
            unset($data['catalog_enabled']);
        }
        if (!Schema::hasColumn('businesses', 'catalog_config')) {
            unset($data['catalog_config']);
        } elseif (isset($data['catalog_config']) && is_array($data['catalog_config'])) {
            // Preservar rutas internas de logo/banner subidos desde el endpoint dedicado.
            $existing = Business::find($id);
            $prevCfg = is_array($existing?->catalog_config) ? $existing->catalog_config : [];
            $preserved = array_intersect_key($prevCfg, array_flip([
                'logo_path', 'logo_updated_at', 'banner_path', 'banner_updated_at',
            ]));
            $data['catalog_config'] = array_merge($preserved, $data['catalog_config']);
        }

        $business = $this->businessService->update($id, $data, $profileBusinessId);
        $this->dispatchChange($profileBusinessId, 'business', 'updated', $id);
        return response()->json(new BusinessResource($business));
    }

    public function uploadCatalogMedia(Request $request, string $id, string $type): JsonResponse
    {
        if (!in_array($type, ['logo', 'banner'], true)) {
            abort(404);
        }

        $profile = $request->user()?->load('profile')?->profile;
        if (!in_array($profile?->role, ['admin', 'superadmin', 'encargado'], true)) {
            abort(403, 'No tienes permiso para modificar este negocio.');
        }

        $business = $this->businessService->show($id, $profile?->business_id);
        if (!Schema::hasColumn('businesses', 'catalog_config')) {
            return response()->json(['message' => 'Actualización de base de datos pendiente para catálogo.'], 422);
        }

        $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,heic,heif', 'max:5120'],
        ]);

        $file = $request->file('image');
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'jpg');
        $path = $file->storeAs("business-catalog/{$business->id}", "{$type}-" . Str::random(8) . ".{$ext}", 'local');

        $cfg = is_array($business->catalog_config) ? $business->catalog_config : [];
        $pathKey = "{$type}_path";
        $verKey = "{$type}_updated_at";
        $oldPath = $cfg[$pathKey] ?? null;

        $cfg[$pathKey] = $path;
        $cfg[$verKey] = time();

        $business->update(['catalog_config' => $cfg]);

        if ($oldPath && $oldPath !== $path) {
            Storage::disk('local')->delete($oldPath);
        }

        $this->dispatchChange($profile?->business_id, 'business', 'updated', $id);
        return response()->json(new BusinessResource($business->fresh()));
    }

    public function deleteCatalogMedia(Request $request, string $id, string $type): JsonResponse
    {
        if (!in_array($type, ['logo', 'banner'], true)) {
            abort(404);
        }

        $profile = $request->user()?->load('profile')?->profile;
        if (!in_array($profile?->role, ['admin', 'superadmin', 'encargado'], true)) {
            abort(403, 'No tienes permiso para modificar este negocio.');
        }

        $business = $this->businessService->show($id, $profile?->business_id);
        if (!Schema::hasColumn('businesses', 'catalog_config')) {
            return response()->json(new BusinessResource($business));
        }

        $cfg = is_array($business->catalog_config) ? $business->catalog_config : [];
        $pathKey = "{$type}_path";
        $verKey = "{$type}_updated_at";

        if (!empty($cfg[$pathKey])) {
            Storage::disk('local')->delete($cfg[$pathKey]);
        }
        unset($cfg[$pathKey], $cfg[$verKey]);

        $business->update(['catalog_config' => $cfg]);
        $this->dispatchChange($profile?->business_id, 'business', 'updated', $id);
        return response()->json(new BusinessResource($business->fresh()));
    }
}
