<?php

namespace App\Services;

use App\Events\EntityChanged;
use App\Models\Branch;
use App\Models\Business;
use App\Models\CatalogOrder;
use App\Models\CatalogOrderItem;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\Profile;
use App\Support\NicheRegistry;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CatalogOrderService
{
    public function __construct(
        private InventoryService $inventoryService,
        private NotificationService $notificationService,
    ) {}

    public function defaultCatalogConfig(): array
    {
        return [
            'welcome_message' => null,
            'whatsapp_phone' => null,
            'instagram_handle' => null,
            'business_hours' => null,
            'brand_color' => '#18181b',
            'theme_mode' => 'light',
            'layout_mode' => 'grid',
            'allow_pickup' => true,
            'allow_delivery' => true,
            'show_ves_prices' => true,
            'show_stock_count' => false,
        ];
    }

    public function resolvedCatalogConfig(Business $business): array
    {
        $stored = is_array($business->catalog_config) ? $business->catalog_config : [];
        $merged = array_merge($this->defaultCatalogConfig(), $stored);
        // No exponer rutas internas del servidor en respuestas públicas.
        unset($merged['logo_path'], $merged['logo_updated_at'], $merged['banner_path'], $merged['banner_updated_at']);
        return $merged;
    }

    public function findEnabledBusinessBySlug(string $slug): Business
    {
        $business = Business::where('slug', $slug)->where('active', true)->first();
        if (!$business) {
            throw new NotFoundHttpException('Tienda no encontrada.');
        }

        if (!NicheRegistry::hasCapability($business->niche_type, 'commerce.catalog')) {
            throw new NotFoundHttpException('Catálogo público no disponible para este negocio.');
        }

        if (!($business->catalog_enabled ?? false)) {
            throw new RuntimeException('El catálogo público está desactivado temporalmente.');
        }

        return $business;
    }

    public function getPublicCatalog(string $slug, ?string $branchId = null): array
    {
        $business = $this->findEnabledBusinessBySlug($slug);
        $config = $this->resolvedCatalogConfig($business);

        $branches = collect();
        $activeBranch = null;
        if ($business->multi_branch_enabled) {
            $branches = Branch::where('business_id', $business->id)
                ->where('active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'address', 'phone', 'ves_exchange_rate']);

            if ($branchId) {
                $activeBranch = $branches->firstWhere('id', $branchId);
            }
            if (!$activeBranch && $branches->isNotEmpty()) {
                $activeBranch = $branches->first();
            }
        }

        $effectiveBranchId = $activeBranch?->id;
        $effectiveRate = (float) (($activeBranch?->ves_exchange_rate ?: 0) > 0
            ? $activeBranch->ves_exchange_rate
            : ($business->ves_exchange_rate ?: 1));

        $productsQuery = Product::query()
            ->where('business_id', $business->id)
            ->where('active', true)
            ->where('is_sellable', true);

        if (Schema::hasColumn('products', 'show_in_public_catalog')) {
            $productsQuery->where('show_in_public_catalog', true);
        }

        if ($effectiveBranchId) {
            $productsQuery->where(function ($q) use ($effectiveBranchId) {
                $q->whereNull('branch_id')->orWhere('branch_id', $effectiveBranchId);
            });
        }

        $products = $productsQuery->orderBy('name')->get();
        $productIds = $products->pluck('id')->all();

        $stockMap = collect();
        $variantStockMap = collect();
        $variantsByProduct = collect();

        if (!empty($productIds)) {
            $stockQuery = DB::table('inventory_stock')
                ->where('business_id', $business->id)
                ->whereIn('product_id', $productIds)
                ->whereNull('variant_id')
                ->selectRaw('product_id, SUM(quantity) as total_qty, SUM(reserved_qty) as total_reserved')
                ->groupBy('product_id');

            if ($effectiveBranchId) {
                $stockQuery->where(function ($q) use ($effectiveBranchId) {
                    $q->whereNull('branch_id')->orWhere('branch_id', $effectiveBranchId);
                });
            }
            $stockMap = $stockQuery->get()->keyBy('product_id');

            $variantStockQuery = DB::table('inventory_stock')
                ->where('business_id', $business->id)
                ->whereIn('product_id', $productIds)
                ->whereNotNull('variant_id')
                ->selectRaw('variant_id, SUM(quantity) as total_qty, SUM(reserved_qty) as total_reserved')
                ->groupBy('variant_id');

            if ($effectiveBranchId) {
                $variantStockQuery->where(function ($q) use ($effectiveBranchId) {
                    $q->whereNull('branch_id')->orWhere('branch_id', $effectiveBranchId);
                });
            }
            $variantStockMap = $variantStockQuery->get()->keyBy('variant_id');

            $variantsByProduct = ProductVariant::whereIn('product_id', $productIds)
                ->where('active', true)
                ->orderBy('name')
                ->get()
                ->groupBy('product_id');
        }

        $categoryIds = $products->pluck('category_id')->filter()->unique()->values()->all();
        $categories = empty($categoryIds)
            ? collect()
            : ProductCategory::where('business_id', $business->id)
                ->whereIn('id', $categoryIds)
                ->where('active', true)
                ->orderBy('name')
                ->get(['id', 'name']);

        $showStockCount = (bool) ($config['show_stock_count'] ?? false);

        $serializedProducts = $products->map(function (Product $p) use ($stockMap, $variantStockMap, $variantsByProduct, $showStockCount) {
            $baseStock = $stockMap->get($p->id);
            $baseAvailable = $baseStock ? max(0, (float) $baseStock->total_qty - (float) $baseStock->total_reserved) : 0.0;

            $variants = ($variantsByProduct->get($p->id) ?? collect())->map(function (ProductVariant $v) use ($variantStockMap, $showStockCount) {
                $vStock = $variantStockMap->get($v->id);
                $vAvail = $vStock ? max(0, (float) $vStock->total_qty - (float) $vStock->total_reserved) : 0.0;
                return [
                    'id' => $v->id,
                    'name' => $v->name,
                    'unit_price' => (float) $v->unit_price,
                    'in_stock' => $vAvail > 0,
                    'max_qty' => (int) floor($vAvail),
                    'available_qty' => $showStockCount ? (int) floor($vAvail) : null,
                ];
            })->values();

            $hasVariants = $variants->isNotEmpty();
            $inStock = $hasVariants
                ? $variants->contains(fn($v) => $v['in_stock'])
                : $baseAvailable > 0;

            return [
                'id' => $p->id,
                'name' => $p->name,
                'description' => $p->description,
                'category_id' => $p->category_id,
                'unit' => $p->unit,
                'unit_price' => (float) $p->unit_price,
                'tax_exempt' => (bool) ($p->tax_exempt ?? false),
                'image_url' => $p->image_url,
                'in_stock' => $inStock,
                'max_qty' => $hasVariants ? 0 : (int) floor($baseAvailable),
                'available_qty' => (!$hasVariants && $showStockCount) ? (int) floor($baseAvailable) : null,
                'variants' => $variants,
            ];
        })->values();

        $taxActive = NicheRegistry::hasCapability($business->niche_type, 'commerce.tax')
            && (bool) ($business->tax_enabled ?? false)
            && (float) ($business->tax_rate ?? 0) > 0;

        return [
            'business' => [
                'id' => $business->id,
                'name' => $business->name,
                'slug' => $business->slug,
                'phone' => $config['whatsapp_phone'] ?: ($activeBranch?->phone ?: $business->phone),
                'address' => $activeBranch?->address ?: $business->address,
                'currency' => $business->currency ?: 'USD',
                'ves_exchange_rate' => $effectiveRate,
                'tax_enabled' => $taxActive,
                'tax_rate' => $taxActive ? (float) $business->tax_rate : 0.0,
                'logo_url' => $business->catalogMediaUrl('logo'),
                'banner_url' => $business->catalogMediaUrl('banner'),
                'theme_config' => $business->theme_config,
                'multi_branch_enabled' => (bool) $business->multi_branch_enabled,
                'catalog_config' => $config,
            ],
            'branches' => $branches->map(fn($b) => [
                'id' => $b->id,
                'name' => $b->name,
                'address' => $b->address,
                'phone' => $b->phone,
            ])->values(),
            'active_branch_id' => $effectiveBranchId,
            'categories' => $categories,
            'products' => $serializedProducts,
        ];
    }

    public function createPublicOrder(string $slug, array $data): CatalogOrder
    {
        $business = $this->findEnabledBusinessBySlug($slug);
        $config = $this->resolvedCatalogConfig($business);

        $deliveryType = ($data['delivery_type'] ?? 'pickup') === 'delivery' ? 'delivery' : 'pickup';
        if ($deliveryType === 'pickup' && !($config['allow_pickup'] ?? true)) {
            throw new RuntimeException('El retiro en tienda no está habilitado.');
        }
        if ($deliveryType === 'delivery' && !($config['allow_delivery'] ?? true)) {
            throw new RuntimeException('El envío a domicilio no está habilitado.');
        }
        if ($deliveryType === 'delivery' && empty(trim((string) ($data['delivery_address'] ?? '')))) {
            throw new RuntimeException('Por favor indica la dirección de entrega.');
        }

        $branchId = !empty($data['branch_id']) ? (string) $data['branch_id'] : null;
        $activeBranch = null;
        if ($business->multi_branch_enabled) {
            if ($branchId) {
                $activeBranch = Branch::where('business_id', $business->id)
                    ->where('id', $branchId)
                    ->where('active', true)
                    ->first();
                if (!$activeBranch) {
                    throw new RuntimeException('La sucursal seleccionada no es válida.');
                }
            } else {
                $activeBranch = Branch::where('business_id', $business->id)
                    ->where('active', true)
                    ->orderBy('name')
                    ->first();
                $branchId = $activeBranch?->id;
            }
        } else {
            $branchId = null;
        }

        $rawItems = $data['items'] ?? [];
        if (empty($rawItems)) {
            throw new RuntimeException('El carrito está vacío.');
        }

        // Agrupar cantidades si el cliente envió la misma línea repetida
        $grouped = [];
        foreach ($rawItems as $raw) {
            $pid = (string) $raw['product_id'];
            $vid = !empty($raw['variant_id']) ? (string) $raw['variant_id'] : null;
            $qty = round((float) $raw['quantity'], 3);
            if ($qty <= 0) {
                continue;
            }
            $key = $pid . ':' . ($vid ?? '');
            if (!isset($grouped[$key])) {
                $grouped[$key] = ['product_id' => $pid, 'variant_id' => $vid, 'quantity' => 0.0];
            }
            $grouped[$key]['quantity'] = round($grouped[$key]['quantity'] + $qty, 3);
        }

        if (empty($grouped)) {
            throw new RuntimeException('Debes agregar al menos un producto con cantidad mayor a 0.');
        }

        $order = DB::transaction(function () use ($business, $activeBranch, $branchId, $grouped, $data, $deliveryType) {
            // Serializar la generación de códigos PED-XXXX por negocio
            Business::where('id', $business->id)->lockForUpdate()->first(['id']);

            $productIds = array_values(array_unique(array_column($grouped, 'product_id')));
            $variantIds = array_values(array_unique(array_filter(array_column($grouped, 'variant_id'))));

            $productsQuery = Product::where('business_id', $business->id)
                ->whereIn('id', $productIds)
                ->where('active', true)
                ->where('is_sellable', true);
            if (Schema::hasColumn('products', 'show_in_public_catalog')) {
                $productsQuery->where('show_in_public_catalog', true);
            }
            $products = $productsQuery->get()->keyBy('id');

            $variants = empty($variantIds)
                ? collect()
                : ProductVariant::whereIn('id', $variantIds)
                    ->whereIn('product_id', $productIds)
                    ->where('active', true)
                    ->get()
                    ->keyBy('id');

            $resolvedLines = [];
            $subtotal = 0.0;
            $taxableSubtotal = 0.0;

            foreach ($grouped as $entry) {
                $product = $products->get($entry['product_id']);
                if (!$product) {
                    throw new RuntimeException('Uno de los productos ya no está disponible en el catálogo.');
                }

                $variant = null;
                if ($entry['variant_id']) {
                    $variant = $variants->get($entry['variant_id']);
                    if (!$variant || $variant->product_id !== $product->id) {
                        throw new RuntimeException("La variante seleccionada de \"{$product->name}\" ya no está disponible.");
                    }
                }

                $available = $this->availableQuantity($business->id, $branchId, $product->id, $variant?->id);
                if ($available < $entry['quantity']) {
                    $label = $variant ? "{$product->name} ({$variant->name})" : $product->name;
                    throw new RuntimeException("Stock insuficiente para \"{$label}\". Disponible: " . (int) floor($available));
                }

                $unitPrice = (float) ($variant ? $variant->unit_price : $product->unit_price);
                $unitCost = (float) ($variant ? $variant->unit_cost : $product->unit_cost);
                $lineSubtotal = round($unitPrice * $entry['quantity'], 2);
                $taxExempt = (bool) ($product->tax_exempt ?? false);

                $subtotal += $lineSubtotal;
                if (!$taxExempt) {
                    $taxableSubtotal += $lineSubtotal;
                }

                $resolvedLines[] = [
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'product_name' => $product->name,
                    'variant_name' => $variant?->name,
                    'quantity' => $entry['quantity'],
                    'unit_price' => round($unitPrice, 2),
                    'unit_cost' => round($unitCost, 2),
                    'tax_exempt' => $taxExempt,
                    'line_subtotal' => $lineSubtotal,
                ];
            }

            $subtotal = round($subtotal, 2);
            $taxActive = NicheRegistry::hasCapability($business->niche_type, 'commerce.tax')
                && (bool) ($business->tax_enabled ?? false)
                && (float) ($business->tax_rate ?? 0) > 0;
            $taxRate = $taxActive ? round((float) $business->tax_rate, 2) : 0.0;
            $taxAmount = $taxActive ? round($taxableSubtotal * ($taxRate / 100), 2) : 0.0;
            $totalAmount = round($subtotal + $taxAmount, 2);

            $effectiveRate = (float) (($activeBranch?->ves_exchange_rate ?: 0) > 0
                ? $activeBranch->ves_exchange_rate
                : ($business->ves_exchange_rate ?: 1));

            $orderCode = $this->nextOrderCode($business->id);

            $order = CatalogOrder::create([
                'id' => Str::uuid()->toString(),
                'business_id' => $business->id,
                'branch_id' => $branchId,
                'order_code' => $orderCode,
                'status' => 'pending',
                'stock_reserved' => false,
                'customer_name' => trim((string) $data['customer_name']),
                'customer_phone' => trim((string) $data['customer_phone']),
                'delivery_type' => $deliveryType,
                'delivery_address' => $deliveryType === 'delivery' ? trim((string) ($data['delivery_address'] ?? '')) : null,
                'payment_method_hint' => !empty($data['payment_method_hint']) ? (string) $data['payment_method_hint'] : null,
                'notes' => !empty($data['notes']) ? trim((string) $data['notes']) : null,
                'subtotal_amount' => $subtotal,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'exchange_rate_used' => $effectiveRate,
            ]);

            foreach ($resolvedLines as $line) {
                CatalogOrderItem::create([
                    'id' => Str::uuid()->toString(),
                    'order_id' => $order->id,
                    ...$line,
                ]);
            }

            return $order->fresh(['items', 'branch:id,name']);
        });

        $this->notifyStoreOfNewOrder($business, $order);
        EntityChanged::safe($business->id, 'catalog_order', 'created', $order->id);
        EntityChanged::safe($business->id, 'notification', 'created', $order->id);

        return $order;
    }

    public function list(
        string $businessId,
        ?string $branchId = null,
        ?string $status = null,
        ?string $search = null,
    ): Collection {
        if (!Schema::hasTable('catalog_orders')) {
            return collect();
        }

        $query = CatalogOrder::with(['items', 'branch:id,name', 'confirmer:id,full_name'])
            ->where('business_id', $businessId)
            ->orderByDesc('created_at')
            ->limit(150);

        if ($branchId) {
            $query->where(function ($q) use ($branchId) {
                $q->whereNull('branch_id')->orWhere('branch_id', $branchId);
            });
        }

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($search && trim($search) !== '') {
            $term = '%' . mb_strtolower(trim($search)) . '%';
            $query->where(function ($q) use ($term) {
                $q->whereRaw('LOWER(order_code) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(customer_name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(customer_phone) LIKE ?', [$term]);
            });
        }

        return $query->get();
    }

    public function pendingCount(string $businessId, ?string $branchId = null): int
    {
        if (!Schema::hasTable('catalog_orders')) {
            return 0;
        }

        $query = CatalogOrder::where('business_id', $businessId)
            ->where('status', 'pending');

        if ($branchId) {
            $query->where(function ($q) use ($branchId) {
                $q->whereNull('branch_id')->orWhere('branch_id', $branchId);
            });
        }

        return (int) $query->count();
    }

    public function findForBusiness(string $id, string $businessId): CatalogOrder
    {
        $order = CatalogOrder::with(['items', 'branch:id,name', 'confirmer:id,full_name'])
            ->where('business_id', $businessId)
            ->find($id);

        if (!$order) {
            throw new NotFoundHttpException('Pedido no encontrado.');
        }

        return $order;
    }

    /**
     * Confirmar / apartar pedido: reserva stock en `inventory_stock.reserved_qty`
     * dentro de una transacción atómica.
     */
    public function confirm(string $id, string $businessId, string $actorId): CatalogOrder
    {
        $order = DB::transaction(function () use ($id, $businessId, $actorId) {
            $order = CatalogOrder::with('items')
                ->where('business_id', $businessId)
                ->lockForUpdate()
                ->find($id);

            if (!$order) {
                throw new NotFoundHttpException('Pedido no encontrado.');
            }
            if ($order->status !== 'pending') {
                throw new RuntimeException('Solo se pueden confirmar pedidos pendientes.');
            }

            if (!$order->stock_reserved) {
                $this->reserveStockForOrder($order);
            }

            $order->update([
                'status' => 'confirmed',
                'stock_reserved' => true,
                'confirmed_by' => $actorId,
                'confirmed_at' => now(),
            ]);

            return $order->fresh(['items', 'branch:id,name', 'confirmer:id,full_name']);
        });

        EntityChanged::safe($businessId, 'catalog_order', 'updated', $order->id);
        EntityChanged::safe($businessId, 'inventory_stock', 'updated', $order->id);

        return $order;
    }

    public function markReady(string $id, string $businessId, string $actorId): CatalogOrder
    {
        $order = DB::transaction(function () use ($id, $businessId, $actorId) {
            $order = CatalogOrder::with('items')
                ->where('business_id', $businessId)
                ->lockForUpdate()
                ->find($id);

            if (!$order) {
                throw new NotFoundHttpException('Pedido no encontrado.');
            }
            if (!in_array($order->status, ['pending', 'confirmed'], true)) {
                throw new RuntimeException('Este pedido no puede marcarse como listo.');
            }

            if (!$order->stock_reserved) {
                $this->reserveStockForOrder($order);
            }

            $order->update([
                'status' => 'ready',
                'stock_reserved' => true,
                'confirmed_by' => $order->confirmed_by ?: $actorId,
                'confirmed_at' => $order->confirmed_at ?: now(),
            ]);

            return $order->fresh(['items', 'branch:id,name', 'confirmer:id,full_name']);
        });

        EntityChanged::safe($businessId, 'catalog_order', 'updated', $order->id);
        EntityChanged::safe($businessId, 'inventory_stock', 'updated', $order->id);

        return $order;
    }

    public function cancel(string $id, string $businessId, ?string $reason = null): CatalogOrder
    {
        $wasReserved = false;

        $order = DB::transaction(function () use ($id, $businessId, $reason, &$wasReserved) {
            $order = CatalogOrder::with('items')
                ->where('business_id', $businessId)
                ->lockForUpdate()
                ->find($id);

            if (!$order) {
                throw new NotFoundHttpException('Pedido no encontrado.');
            }
            if ($order->status === 'completed') {
                throw new RuntimeException('Un pedido ya cobrado no puede cancelarse. Usa devolución desde Finanzas.');
            }
            if ($order->status === 'cancelled') {
                return $order->fresh(['items', 'branch:id,name', 'confirmer:id,full_name']);
            }

            if ($order->stock_reserved) {
                $wasReserved = true;
                $this->releaseStockForOrder($order);
            }

            $order->update([
                'status' => 'cancelled',
                'stock_reserved' => false,
                'cancelled_at' => now(),
                'cancel_reason' => $reason ? trim($reason) : null,
            ]);

            return $order->fresh(['items', 'branch:id,name', 'confirmer:id,full_name']);
        });

        EntityChanged::safe($businessId, 'catalog_order', 'updated', $order->id);
        if ($wasReserved) {
            EntityChanged::safe($businessId, 'inventory_stock', 'updated', $order->id);
        }

        return $order;
    }

    /**
     * Libera el stock reservado de un pedido (usado tanto al cancelar como al cobrarlo en POS).
     * Debe ejecutarse dentro de una DB::transaction activa.
     */
    public function releaseStockForOrder(CatalogOrder $order): void
    {
        $order->loadMissing('items');
        $defaultLocation = $this->inventoryService->getDefaultLocation($order->business_id, $order->branch_id);

        foreach ($order->items as $item) {
            $remaining = (float) $item->quantity;
            if ($remaining <= 0) {
                continue;
            }

            $stocks = $this->matchingStockRows(
                $order->business_id,
                $order->branch_id,
                $defaultLocation,
                $item->product_id,
                $item->variant_id,
            );

            foreach ($stocks as $stock) {
                if ($remaining <= 0) {
                    break;
                }
                $reserved = (float) $stock->reserved_qty;
                if ($reserved <= 0) {
                    continue;
                }
                $release = min($reserved, $remaining);
                $stock->reserved_qty = max(0.0, round($reserved - $release, 4));
                $stock->save();
                $remaining = round($remaining - $release, 4);
            }
        }
    }

    private function reserveStockForOrder(CatalogOrder $order): void
    {
        $order->loadMissing('items');
        $defaultLocation = $this->inventoryService->getDefaultLocation($order->business_id, $order->branch_id);

        foreach ($order->items as $item) {
            $needed = (float) $item->quantity;
            if ($needed <= 0) {
                continue;
            }

            $stocks = $this->matchingStockRows(
                $order->business_id,
                $order->branch_id,
                $defaultLocation,
                $item->product_id,
                $item->variant_id,
            );

            $totalAvail = (float) $stocks->sum(fn($s) => max(0.0, (float) $s->quantity - (float) $s->reserved_qty));
            if ($stocks->isEmpty() || $totalAvail + 0.0001 < $needed) {
                $label = $item->variant_name ? "{$item->product_name} ({$item->variant_name})" : $item->product_name;
                throw new RuntimeException("Sin stock disponible para apartar \"{$label}\". Disponible: " . (int) floor($totalAvail));
            }

            $remaining = $needed;
            foreach ($stocks as $stock) {
                if ($remaining <= 0) {
                    break;
                }
                $avail = max(0.0, (float) $stock->quantity - (float) $stock->reserved_qty);
                if ($avail <= 0) {
                    continue;
                }
                $take = min($avail, $remaining);
                $stock->reserved_qty = round((float) $stock->reserved_qty + $take, 4);
                $stock->save();
                $remaining = round($remaining - $take, 4);
            }
        }
    }

    private function matchingStockRows(
        string $businessId,
        ?string $branchId,
        string $defaultLocation,
        string $productId,
        ?string $variantId,
    ): Collection {
        $query = InventoryStock::where('business_id', $businessId)
            ->where('product_id', $productId)
            ->when($variantId, fn($q) => $q->where('variant_id', $variantId), fn($q) => $q->whereNull('variant_id'));

        if ($branchId) {
            $query->where(function ($q) use ($branchId) {
                $q->whereNull('branch_id')->orWhere('branch_id', $branchId);
            });
            $query->orderByRaw('CASE WHEN branch_id = ? THEN 0 ELSE 1 END', [$branchId]);
        }

        return $query
            ->orderByRaw('CASE WHEN location_id = ? THEN 0 ELSE 1 END', [$defaultLocation])
            ->orderByDesc('quantity')
            ->lockForUpdate()
            ->get();
    }

    private function availableQuantity(string $businessId, ?string $branchId, string $productId, ?string $variantId): float
    {
        $query = DB::table('inventory_stock')
            ->where('business_id', $businessId)
            ->where('product_id', $productId)
            ->when($variantId, fn($q) => $q->where('variant_id', $variantId), fn($q) => $q->whereNull('variant_id'));

        if ($branchId) {
            $query->where(function ($q) use ($branchId) {
                $q->whereNull('branch_id')->orWhere('branch_id', $branchId);
            });
        }

        $row = $query->selectRaw('COALESCE(SUM(quantity), 0) as qty, COALESCE(SUM(reserved_qty), 0) as res')->first();
        return max(0.0, (float) ($row->qty ?? 0) - (float) ($row->res ?? 0));
    }

    private function nextOrderCode(string $businessId): string
    {
        $lastCode = CatalogOrder::where('business_id', $businessId)
            ->orderByDesc('created_at')
            ->orderByDesc('order_code')
            ->value('order_code');

        $next = 1;
        if ($lastCode && preg_match('/(\d+)$/', $lastCode, $m)) {
            $next = ((int) $m[1]) + 1;
        } else {
            $next = CatalogOrder::where('business_id', $businessId)->count() + 1;
        }

        while (CatalogOrder::where('business_id', $businessId)->where('order_code', sprintf('PED-%04d', $next))->exists()) {
            $next++;
        }

        return sprintf('PED-%04d', $next);
    }

    private function notifyStoreOfNewOrder(Business $business, CatalogOrder $order): void
    {
        try {
            $recipients = Profile::where('business_id', $business->id)
                ->where('active', true)
                ->where(function ($q) use ($order) {
                    $q->whereIn('role', ['admin', 'superadmin'])
                        ->orWhere(function ($eq) use ($order) {
                            $eq->where('role', 'encargado');
                            if ($order->branch_id) {
                                $eq->where(function ($bq) use ($order) {
                                    $bq->whereNull('branch_id')->orWhere('branch_id', $order->branch_id);
                                });
                            }
                        });
                })
                ->get(['id', 'branch_id']);

            if ($recipients->isEmpty()) {
                return;
            }

            $itemCount = (int) round((float) $order->items->sum('quantity'));
            $deliveryLabel = $order->delivery_type === 'delivery' ? 'Delivery' : 'Retiro en tienda';
            $totalFormatted = number_format((float) $order->total_amount, 2);

            $rows = $recipients->map(fn($p) => [
                'business_id' => $business->id,
                'branch_id' => $order->branch_id ?? $p->branch_id,
                'profile_id' => $p->id,
                'type' => 'new_catalog_order',
                'title' => "Nuevo pedido {$order->order_code}",
                'message' => "{$order->customer_name} · {$itemCount} prod. · \${$totalFormatted} ({$deliveryLabel})",
                'client_name' => $order->customer_name,
                'client_phone' => $order->customer_phone,
                'metadata' => [
                    'order_id' => $order->id,
                    'order_code' => $order->order_code,
                    'total_amount' => (float) $order->total_amount,
                    'delivery_type' => $order->delivery_type,
                ],
            ])->all();

            $this->notificationService->createMany($rows);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("[CatalogOrderService] Falló notificación de pedido {$order->order_code}: {$e->getMessage()}");
        }
    }
}
