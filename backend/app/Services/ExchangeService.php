<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Exchange;
use App\Models\ExchangeItem;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Refund;
use App\Models\Transaction;
use App\Support\NicheRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ExchangeService
{
    public function __construct(
        private RefundService $refundService,
        private InventoryService $inventoryService,
    ) {}

    public function listForTransaction(string $businessId, string $transactionId): array
    {
        $base = $this->refundService->listForTransaction($businessId, $transactionId);
        $business = Business::find($businessId);

        $taxActive = $business
            && NicheRegistry::hasCapability($business->niche_type, 'commerce.tax')
            && (bool) ($business->tax_enabled ?? false)
            && (float) ($business->tax_rate ?? 0) > 0;

        $exchanges = [];
        if (Schema::hasTable('exchanges')) {
            $exchanges = Exchange::with(['items.product:id,name', 'items.variant:id,name', 'creator:id,full_name'])
                ->where('business_id', $businessId)
                ->where('original_transaction_id', $transactionId)
                ->orderByDesc('created_at')
                ->get();
        }

        return [
            'transaction' => $base['transaction'],
            'items' => $base['items'],
            'refunds' => $base['refunds'],
            'exchanges' => $exchanges,
            'tax_config' => [
                'tax_enabled' => $taxActive,
                'tax_rate' => $taxActive ? (float) $business->tax_rate : 0.0,
            ],
        ];
    }

    public function create(string $businessId, string $transactionId, array $data, string $createdBy): Exchange
    {
        $business = Business::find($businessId);
        if (!$business || !NicheRegistry::hasRetailModule($business->niche_type, $business->features)) {
            throw new RuntimeException('Los cambios de mercancía solo están habilitados para el módulo de tienda.');
        }

        if (!Schema::hasTable('exchanges') || !Schema::hasTable('exchange_items')) {
            throw new RuntimeException('Actualización de base de datos pendiente para cambios de mercancía.');
        }

        return DB::transaction(function () use ($business, $businessId, $transactionId, $data, $createdBy) {
            $tx = Transaction::where('business_id', $businessId)
                ->where('id', $transactionId)
                ->lockForUpdate()
                ->first();

            if (!$tx || $tx->appointment_id !== null) {
                throw new NotFoundHttpException('Factura de venta directa no encontrada.');
            }
            if (in_array($tx->method, ['credito', 'cortesia'], true)) {
                throw new RuntimeException('No se puede cambiar una factura a crédito pendiente o cortesía.');
            }

            $soldLines = $this->refundService->soldLinesFor($businessId, $tx);
            if (empty($soldLines)) {
                throw new RuntimeException('Esta factura no tiene líneas de producto disponibles para cambiar.');
            }

            $alreadyReturnedByKey = $this->refundService->refundedQtyByKey($businessId, $tx->id);
            $returnedRequested = $this->resolveReturnedItems($data['returned_items'] ?? [], $soldLines, $alreadyReturnedByKey);
            if (empty($returnedRequested)) {
                throw new RuntimeException('Debes indicar al menos un producto a devolver con cantidad mayor a 0.');
            }

            $newRequested = $this->resolveNewItems($businessId, $data['new_items'] ?? []);
            if (empty($newRequested)) {
                throw new RuntimeException('Debes seleccionar al menos un producto nuevo para el cambio.');
            }

            // 1. Totales proporcionales de lo devuelto (misma fórmula que RefundService)
            $returnedSubtotal = 0.0;
            foreach ($returnedRequested as $entry) {
                $returnedSubtotal += $entry['quantity'] * $entry['sold']['unit_price'];
            }
            $returnedSubtotal = round($returnedSubtotal, 2);

            $soldSubtotal = round(array_sum(array_map(fn ($l) => $l['quantity_sold'] * $l['unit_price'], $soldLines)), 2);
            $origSubtotal = ($tx->subtotal_amount !== null && (float) $tx->subtotal_amount > 0)
                ? (float) $tx->subtotal_amount
                : $soldSubtotal;

            $ratio = $origSubtotal > 0.0001 ? min(1.0, $returnedSubtotal / $origSubtotal) : 0.0;
            $discountReversed = round((float) ($tx->discount_amount ?? 0) * $ratio, 2);
            $taxReversed = round((float) ($tx->tax_amount ?? 0) * $ratio, 2);
            $returnedTotal = round(max(0.0, $returnedSubtotal - $discountReversed + $taxReversed), 2);

            // 2. Totales de lo nuevo (precio catálogo/variante + IVA vigente de la tienda)
            $taxActive = NicheRegistry::hasCapability($business->niche_type, 'commerce.tax')
                && (bool) ($business->tax_enabled ?? false)
                && (float) ($business->tax_rate ?? 0) > 0;
            $newTaxRate = $taxActive ? round((float) $business->tax_rate, 2) : 0.0;

            $newSubtotal = 0.0;
            $newTaxableSubtotal = 0.0;
            foreach ($newRequested as $entry) {
                $line = round($entry['quantity'] * $entry['unit_price'], 2);
                $newSubtotal += $line;
                if (!$entry['tax_exempt']) {
                    $newTaxableSubtotal += $line;
                }
            }
            $newSubtotal = round($newSubtotal, 2);
            $newTaxAmount = $taxActive ? round($newTaxableSubtotal * ($newTaxRate / 100), 2) : 0.0;
            $newTotal = round($newSubtotal + $newTaxAmount, 2);

            // 3. Diferencia
            $rawDiff = round($newTotal - $returnedTotal, 2);
            if (abs($rawDiff) < 0.01) {
                $direction = 'even';
                $differenceAmount = 0.0;
            } elseif ($rawDiff > 0) {
                $direction = 'customer_pays';
                $differenceAmount = $rawDiff;
            } else {
                $direction = 'store_refunds';
                $differenceAmount = abs($rawDiff);
            }

            $paymentMethod = !empty($data['payment_method']) ? (string) $data['payment_method'] : null;
            if ($direction !== 'even' && !$paymentMethod) {
                throw new RuntimeException('Debes seleccionar el método de pago o reembolso para la diferencia.');
            }

            $currency = strtoupper((string) ($data['currency'] ?? 'USD')) === 'VES' ? 'VES' : 'USD';
            $rate = (float) ($data['exchange_rate_used'] ?? ($tx->exchange_rate_used ?: 1));
            if ($rate <= 0) {
                $rate = 1.0;
            }
            $reason = !empty($data['reason']) ? trim((string) $data['reason']) : null;
            $labelCode = $tx->receipt_code ? " ({$tx->receipt_code})" : '';

            $exchangeId = Str::uuid()->toString();
            $defaultLocation = $this->inventoryService->getDefaultLocation($businessId, $tx->branch_id);

            // 4. Crear Exchange primero para referenciar su ID en movimientos, transacción y reembolso
            $exchange = Exchange::create([
                'id' => $exchangeId,
                'business_id' => $businessId,
                'branch_id' => $tx->branch_id,
                'original_transaction_id' => $tx->id,
                'direction' => $direction,
                'returned_subtotal' => $returnedSubtotal,
                'returned_discount_reversed' => $discountReversed,
                'returned_tax_reversed' => $taxReversed,
                'returned_total' => $returnedTotal,
                'new_subtotal' => $newSubtotal,
                'new_tax_rate' => $newTaxRate,
                'new_tax_amount' => $newTaxAmount,
                'new_total' => $newTotal,
                'difference_amount' => $differenceAmount,
                'payment_method' => $direction === 'even' ? null : $paymentMethod,
                'currency' => $currency,
                'exchange_rate_used' => $rate,
                'reason' => $reason,
                'created_by' => $createdBy,
                'created_at' => now(),
            ]);

            // 5. Registrar ítems devueltos y reingresar stock si restock = true
            foreach ($returnedRequested as $entry) {
                $sold = $entry['sold'];
                $qty = $entry['quantity'];
                $lineAmount = round($qty * $sold['unit_price'], 2);

                ExchangeItem::create([
                    'id' => Str::uuid()->toString(),
                    'exchange_id' => $exchange->id,
                    'direction' => 'returned',
                    'product_id' => $sold['product_id'],
                    'variant_id' => $sold['variant_id'],
                    'quantity' => $qty,
                    'unit_price' => round($sold['unit_price'], 2),
                    'unit_cost' => round($sold['unit_cost'], 2),
                    'restock' => $entry['restock'],
                    'line_amount' => $lineAmount,
                ]);

                if ($entry['restock']) {
                    $this->inventoryService->adjust([
                        'product_id' => $sold['product_id'],
                        'variant_id' => $sold['variant_id'],
                        'location_id' => $sold['location_id'] ?? $defaultLocation,
                        'quantity' => $qty,
                        'unit_cost' => $sold['unit_cost'],
                        'branch_id' => $tx->branch_id,
                        'movement_type' => 'exchange_in',
                        'reference_type' => 'exchange',
                        'reference_id' => $exchange->id,
                        'exchange_rate_used' => $rate,
                        'notes' => "Cambio — entrada{$labelCode}" . ($reason ? " · {$reason}" : ''),
                    ], $businessId, $createdBy);
                }
            }

            // 6. Registrar ítems nuevos y descontar stock disponible (con soporte multi-ubicación)
            foreach ($newRequested as $entry) {
                $qty = $entry['quantity'];
                $lineAmount = round($qty * $entry['unit_price'], 2);

                ExchangeItem::create([
                    'id' => Str::uuid()->toString(),
                    'exchange_id' => $exchange->id,
                    'direction' => 'new',
                    'product_id' => $entry['product_id'],
                    'variant_id' => $entry['variant_id'],
                    'quantity' => $qty,
                    'unit_price' => round($entry['unit_price'], 2),
                    'unit_cost' => round($entry['unit_cost'], 2),
                    'restock' => true,
                    'line_amount' => $lineAmount,
                ]);

                $this->deductExchangeOutStock(
                    $businessId,
                    $tx->branch_id,
                    $defaultLocation,
                    $entry['product_id'],
                    $entry['variant_id'],
                    $qty,
                    $entry['unit_cost'],
                    $entry['label'],
                    $exchange->id,
                    $rate,
                    $createdBy,
                    "Cambio — salida{$labelCode}" . ($reason ? " · {$reason}" : ''),
                );
            }

            // 7. Contabilizar diferencia en Transaction (cobro) o Refund (reembolso sin refund_items)
            if ($direction === 'customer_pays') {
                $inputAmount = $currency === 'VES' ? round($differenceAmount * $rate, 2) : $differenceAmount;
                $breakdown = [[
                    'method' => $paymentMethod,
                    'currency' => $currency,
                    'inputAmount' => $inputAmount,
                    'amount' => $differenceAmount,
                ]];

                $txPayload = [
                    'id' => Str::uuid()->toString(),
                    'business_id' => $businessId,
                    'branch_id' => $tx->branch_id,
                    'appointment_id' => null,
                    'total_amount' => $differenceAmount,
                    'local_amount' => $differenceAmount,
                    'employee_amount' => 0,
                    'assistant_amount' => 0,
                    'local_percentage' => 100,
                    'employee_percentage' => 0,
                    'assistant_percentage' => 0,
                    'method' => $paymentMethod,
                    'exchange_rate_used' => $rate,
                    'payments_breakdown' => $breakdown,
                    'receipt_code' => $tx->receipt_code ? "{$tx->receipt_code}-C" : null,
                    'created_by' => $createdBy,
                    'notes' => "Diferencia por cambio{$labelCode}" . ($reason ? " · {$reason}" : ''),
                    'tip_amount' => 0,
                    'paid_at' => now(),
                ];

                if (Schema::hasColumn('transactions', 'subtotal_amount')) {
                    $txPayload['subtotal_amount'] = $differenceAmount;
                    $txPayload['discount_type'] = null;
                    $txPayload['discount_value'] = 0;
                    $txPayload['discount_amount'] = 0;
                    $txPayload['tax_rate'] = $newTaxRate;
                    $txPayload['tax_amount'] = max(0.0, round($newTaxAmount - $taxReversed, 2));
                }

                $diffTx = Transaction::create($txPayload);
                $exchange->update(['difference_transaction_id' => $diffTx->id]);
            } elseif ($direction === 'store_refunds') {
                $diffRefund = Refund::create([
                    'id' => Str::uuid()->toString(),
                    'business_id' => $businessId,
                    'branch_id' => $tx->branch_id,
                    'transaction_id' => $tx->id,
                    'reason' => "Diferencia a favor del cliente por cambio{$labelCode}" . ($reason ? " · {$reason}" : ''),
                    'refund_method' => $paymentMethod,
                    'currency' => $currency,
                    'exchange_rate_used' => $rate,
                    'subtotal_refunded' => $differenceAmount,
                    'discount_reversed' => 0,
                    'tax_reversed' => 0,
                    'total_refunded' => $differenceAmount,
                    'created_by' => $createdBy,
                    'created_at' => now(),
                ]);
                $exchange->update(['difference_refund_id' => $diffRefund->id]);
            }

            return $exchange->fresh(['items.product:id,name', 'items.variant:id,name', 'creator:id,full_name']);
        });
    }

    private function resolveReturnedItems(array $rawItems, array $soldLines, array $alreadyReturnedByKey): array
    {
        $requested = [];

        foreach ($rawItems as $raw) {
            $pid = (string) $raw['product_id'];
            $vid = !empty($raw['variant_id']) ? (string) $raw['variant_id'] : null;
            $key = $this->refundService->lineKey($pid, $vid);

            if (!isset($soldLines[$key])) {
                throw new RuntimeException('Uno de los productos a devolver no pertenece a esta factura.');
            }

            $qty = round((float) $raw['quantity'], 3);
            if ($qty <= 0) {
                continue;
            }

            $sold = $soldLines[$key];
            $already = (float) ($alreadyReturnedByKey[$key] ?? 0);
            $available = round($sold['quantity_sold'] - $already, 3);

            if ($qty > $available + 0.0001) {
                throw new RuntimeException("No puedes cambiar más de {$available} unidad(es) de {$sold['product_name']}.");
            }

            if (isset($requested[$key])) {
                $requested[$key]['quantity'] = round($requested[$key]['quantity'] + $qty, 3);
                if ($requested[$key]['quantity'] > $available + 0.0001) {
                    throw new RuntimeException("La cantidad total a devolver de {$sold['product_name']} supera lo disponible ({$available}).");
                }
                $requested[$key]['restock'] = $requested[$key]['restock'] || (bool) ($raw['restock'] ?? true);
            } else {
                $requested[$key] = [
                    'sold' => $sold,
                    'quantity' => $qty,
                    'restock' => (bool) ($raw['restock'] ?? true),
                ];
            }
        }

        return $requested;
    }

    private function resolveNewItems(string $businessId, array $rawItems): array
    {
        $grouped = [];
        foreach ($rawItems as $raw) {
            $pid = (string) $raw['product_id'];
            $vid = !empty($raw['variant_id']) ? (string) $raw['variant_id'] : null;
            $qty = round((float) $raw['quantity'], 3);
            if ($qty <= 0) {
                continue;
            }
            $key = $this->refundService->lineKey($pid, $vid);
            if (!isset($grouped[$key])) {
                $grouped[$key] = ['product_id' => $pid, 'variant_id' => $vid, 'quantity' => 0.0];
            }
            $grouped[$key]['quantity'] = round($grouped[$key]['quantity'] + $qty, 3);
        }

        if (empty($grouped)) {
            return [];
        }

        $productIds = array_values(array_unique(array_column($grouped, 'product_id')));
        $variantIds = array_values(array_unique(array_filter(array_column($grouped, 'variant_id'))));

        $products = Product::where('business_id', $businessId)
            ->whereIn('id', $productIds)
            ->where('active', true)
            ->where('is_sellable', true)
            ->get()
            ->keyBy('id');

        $variants = empty($variantIds)
            ? collect()
            : ProductVariant::whereIn('id', $variantIds)
                ->whereIn('product_id', $productIds)
                ->where('active', true)
                ->get()
                ->keyBy('id');

        $resolved = [];
        foreach ($grouped as $entry) {
            $product = $products->get($entry['product_id']);
            if (!$product) {
                throw new RuntimeException('Uno de los productos nuevos no existe o no está activo para la venta.');
            }

            $variant = null;
            if ($entry['variant_id']) {
                $variant = $variants->get($entry['variant_id']);
                if (!$variant || $variant->product_id !== $product->id) {
                    throw new RuntimeException("La variante seleccionada de \"{$product->name}\" no es válida o está inactiva.");
                }
            }

            $unitPrice = (float) ($variant ? $variant->unit_price : $product->unit_price);
            $unitCost = (float) ($variant ? $variant->unit_cost : $product->unit_cost);
            $label = $variant ? "{$product->name} ({$variant->name})" : $product->name;

            $resolved[] = [
                'product_id' => $product->id,
                'variant_id' => $variant?->id,
                'quantity' => $entry['quantity'],
                'unit_price' => $unitPrice,
                'unit_cost' => $unitCost,
                'tax_exempt' => (bool) ($product->tax_exempt ?? false),
                'label' => $label,
            ];
        }

        return $resolved;
    }

    private function deductExchangeOutStock(
        string $businessId,
        ?string $branchId,
        string $defaultLocation,
        string $productId,
        ?string $variantId,
        float $quantity,
        float $unitCost,
        string $label,
        string $exchangeId,
        float $rate,
        string $createdBy,
        string $notes,
    ): void {
        $stockQuery = InventoryStock::where('business_id', $businessId)
            ->where('product_id', $productId)
            ->when($variantId, fn ($q) => $q->where('variant_id', $variantId), fn ($q) => $q->whereNull('variant_id'));

        if ($branchId) {
            $stockQuery->where(function ($q) use ($branchId) {
                $q->whereNull('branch_id')->orWhere('branch_id', $branchId);
            });
            $stockQuery->orderByRaw('CASE WHEN branch_id = ? THEN 0 ELSE 1 END', [$branchId]);
        }

        $stocks = $stockQuery
            ->orderByRaw('CASE WHEN location_id = ? THEN 0 ELSE 1 END', [$defaultLocation])
            ->orderByDesc('quantity')
            ->lockForUpdate()
            ->get();

        $totalAvailable = (float) $stocks->sum(fn ($s) => max(0.0, (float) $s->quantity - (float) $s->reserved_qty));
        if ($stocks->isEmpty() || $totalAvailable + 0.0001 < $quantity) {
            throw new RuntimeException("Stock insuficiente para entregar \"{$label}\". Disponible: " . (int) floor($totalAvailable));
        }

        $remaining = $quantity;
        foreach ($stocks as $stock) {
            if ($remaining <= 0) {
                break;
            }
            $rowAvail = max(0.0, (float) $stock->quantity - (float) $stock->reserved_qty);
            if ($rowAvail <= 0) {
                continue;
            }
            $take = min($rowAvail, $remaining);
            $this->inventoryService->adjust([
                'product_id' => $productId,
                'variant_id' => $variantId,
                'location_id' => $stock->location_id,
                'quantity' => -$take,
                'unit_cost' => $unitCost,
                'branch_id' => $stock->branch_id ?? $branchId,
                'movement_type' => 'exchange_out',
                'reference_type' => 'exchange',
                'reference_id' => $exchangeId,
                'exchange_rate_used' => $rate,
                'notes' => $notes,
            ], $businessId, $createdBy);
            $remaining = round($remaining - $take, 4);
        }
    }
}
