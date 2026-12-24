<?php

namespace App\Services;

use App\Models\Business;
use App\Models\InventoryMovement;
use App\Models\Refund;
use App\Models\RefundItem;
use App\Models\Transaction;
use App\Support\NicheRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class RefundService
{
    public function __construct(
        private InventoryService $inventoryService,
    ) {}

    public function listForTransaction(string $businessId, string $transactionId): array
    {
        $tx = Transaction::where('business_id', $businessId)->find($transactionId);
        if (!$tx || $tx->appointment_id !== null) {
            throw new NotFoundHttpException('Factura de venta directa no encontrada.');
        }

        $soldLines = $this->soldLinesFor($businessId, $tx);
        $refundedByKey = $this->refundedQtyByKey($businessId, $tx->id);

        $items = array_map(function ($line) use ($refundedByKey) {
            $already = (float) ($refundedByKey[$line['key']] ?? 0);
            $available = max(0.0, round($line['quantity_sold'] - $already, 3));
            return [
                'product_id' => $line['product_id'],
                'variant_id' => $line['variant_id'],
                'product_name' => $line['product_name'],
                'variant_name' => $line['variant_name'],
                'quantity_sold' => $line['quantity_sold'],
                'quantity_refunded' => $already,
                'quantity_available' => $available,
                'unit_price' => $line['unit_price'],
                'unit_cost' => $line['unit_cost'],
            ];
        }, array_values($soldLines));

        $priorRefunds = [];
        $alreadyRefundedAmount = 0.0;
        if (Schema::hasTable('refunds')) {
            $priorRefunds = Refund::with(['items.product:id,name', 'items.variant:id,name', 'creator:id,full_name'])
                ->where('business_id', $businessId)
                ->where('transaction_id', $tx->id)
                ->orderByDesc('created_at')
                ->get();
            $alreadyRefundedAmount = round((float) $priorRefunds->sum('total_refunded'), 2);
        }

        $origSubtotal = ($tx->subtotal_amount !== null && (float) $tx->subtotal_amount > 0)
            ? (float) $tx->subtotal_amount
            : round(array_sum(array_map(fn ($l) => $l['quantity_sold'] * $l['unit_price'], $soldLines)), 2);

        return [
            'transaction' => [
                'id' => $tx->id,
                'receipt_code' => $tx->receipt_code,
                'total_amount' => (float) $tx->total_amount,
                'subtotal_amount' => $origSubtotal,
                'discount_amount' => (float) ($tx->discount_amount ?? 0),
                'tax_amount' => (float) ($tx->tax_amount ?? 0),
                'tax_rate' => (float) ($tx->tax_rate ?? 0),
                'method' => $tx->method,
                'exchange_rate_used' => (float) ($tx->exchange_rate_used ?: 1),
                'paid_at' => $tx->paid_at,
                'already_refunded_amount' => $alreadyRefundedAmount,
            ],
            'items' => $items,
            'refunds' => $priorRefunds,
        ];
    }

    public function create(string $businessId, string $transactionId, array $data, string $createdBy): Refund
    {
        $business = Business::find($businessId);
        if (!$business || !NicheRegistry::hasRetailModule($business->niche_type, $business->features)) {
            throw new RuntimeException('Las devoluciones de factura solo están habilitadas para el módulo de tienda.');
        }

        return DB::transaction(function () use ($businessId, $transactionId, $data, $createdBy) {
            $tx = Transaction::where('business_id', $businessId)
                ->where('id', $transactionId)
                ->lockForUpdate()
                ->first();

            if (!$tx || $tx->appointment_id !== null) {
                throw new NotFoundHttpException('Factura de venta directa no encontrada.');
            }
            if (in_array($tx->method, ['credito', 'cortesia'], true)) {
                throw new RuntimeException('No se puede devolver una factura a crédito pendiente o cortesía.');
            }

            $soldLines = $this->soldLinesFor($businessId, $tx);
            if (empty($soldLines)) {
                throw new RuntimeException('Esta venta no tiene líneas de producto disponibles para devolver.');
            }

            $refundedByKey = $this->refundedQtyByKey($businessId, $tx->id);
            $requested = [];

            foreach ($data['items'] as $rawItem) {
                $pid = (string) $rawItem['product_id'];
                $vid = !empty($rawItem['variant_id']) ? (string) $rawItem['variant_id'] : null;
                $key = $this->lineKey($pid, $vid);

                if (!isset($soldLines[$key])) {
                    throw new RuntimeException('Uno de los productos seleccionados no pertenece a esta factura.');
                }

                $qty = round((float) $rawItem['quantity'], 3);
                if ($qty <= 0) {
                    continue;
                }

                $sold = $soldLines[$key];
                $already = (float) ($refundedByKey[$key] ?? 0);
                $available = round($sold['quantity_sold'] - $already, 3);

                if ($qty > $available + 0.0001) {
                    throw new RuntimeException("No puedes devolver más de {$available} unidad(es) de {$sold['product_name']}.");
                }

                if (isset($requested[$key])) {
                    $requested[$key]['quantity'] = round($requested[$key]['quantity'] + $qty, 3);
                    if ($requested[$key]['quantity'] > $available + 0.0001) {
                        throw new RuntimeException("La cantidad total a devolver de {$sold['product_name']} supera lo disponible ({$available}).");
                    }
                    $requested[$key]['restock'] = $requested[$key]['restock'] || (bool) ($rawItem['restock'] ?? true);
                } else {
                    $requested[$key] = [
                        'sold' => $sold,
                        'quantity' => $qty,
                        'restock' => (bool) ($rawItem['restock'] ?? true),
                    ];
                }
            }

            if (empty($requested)) {
                throw new RuntimeException('Debes indicar al menos una cantidad mayor a 0 para devolver.');
            }

            $subtotalRefunded = 0.0;
            foreach ($requested as $entry) {
                $subtotalRefunded += $entry['quantity'] * $entry['sold']['unit_price'];
            }
            $subtotalRefunded = round($subtotalRefunded, 2);

            $soldSubtotal = round(array_sum(array_map(fn ($l) => $l['quantity_sold'] * $l['unit_price'], $soldLines)), 2);
            $origSubtotal = ($tx->subtotal_amount !== null && (float) $tx->subtotal_amount > 0)
                ? (float) $tx->subtotal_amount
                : $soldSubtotal;

            $ratio = $origSubtotal > 0.0001 ? min(1.0, $subtotalRefunded / $origSubtotal) : 0.0;
            $discountReversed = round((float) ($tx->discount_amount ?? 0) * $ratio, 2);
            $taxReversed = round((float) ($tx->tax_amount ?? 0) * $ratio, 2);
            $totalRefunded = round(max(0.0, $subtotalRefunded - $discountReversed + $taxReversed), 2);

            $priorRefundedTotal = (float) Refund::where('business_id', $businessId)
                ->where('transaction_id', $tx->id)
                ->sum('total_refunded');
            $remainingAmount = round(max(0.0, (float) $tx->total_amount - $priorRefundedTotal), 2);
            if ($totalRefunded > $remainingAmount) {
                $totalRefunded = $remainingAmount;
            }

            $currency = strtoupper((string) ($data['currency'] ?? 'USD')) === 'VES' ? 'VES' : 'USD';
            $rate = (float) ($data['exchange_rate_used'] ?? ($tx->exchange_rate_used ?: 1));
            if ($rate <= 0) {
                $rate = 1.0;
            }

            $refund = Refund::create([
                'id' => Str::uuid()->toString(),
                'business_id' => $businessId,
                'branch_id' => $tx->branch_id,
                'transaction_id' => $tx->id,
                'reason' => !empty($data['reason']) ? trim((string) $data['reason']) : null,
                'refund_method' => (string) $data['refund_method'],
                'currency' => $currency,
                'exchange_rate_used' => $rate,
                'subtotal_refunded' => $subtotalRefunded,
                'discount_reversed' => $discountReversed,
                'tax_reversed' => $taxReversed,
                'total_refunded' => $totalRefunded,
                'created_by' => $createdBy,
                'created_at' => now(),
            ]);

            foreach ($requested as $entry) {
                $sold = $entry['sold'];
                $qty = $entry['quantity'];
                $lineAmount = round($qty * $sold['unit_price'], 2);

                RefundItem::create([
                    'id' => Str::uuid()->toString(),
                    'refund_id' => $refund->id,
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
                        'location_id' => $sold['location_id'],
                        'quantity' => $qty,
                        'unit_cost' => $sold['unit_cost'],
                        'branch_id' => $tx->branch_id,
                        'movement_type' => 'return',
                        'reference_type' => 'refund',
                        'reference_id' => $refund->id,
                        'exchange_rate_used' => $rate,
                        'notes' => 'Devolución de factura' . ($tx->receipt_code ? " ({$tx->receipt_code})" : ''),
                    ], $businessId, $createdBy);
                }
            }

            return $refund->fresh(['items.product:id,name', 'items.variant:id,name', 'creator:id,full_name']);
        });
    }

    /**
     * @return array<string, array{key:string, product_id:string, variant_id:?string, location_id:?string, product_name:string, variant_name:?string, quantity_sold:float, unit_price:float, unit_cost:float}>
     */
    public function soldLinesFor(string $businessId, Transaction $tx): array
    {
        $rows = InventoryMovement::query()
            ->leftJoin('products', 'inventory_movements.product_id', '=', 'products.id')
            ->leftJoin('product_variants', 'inventory_movements.variant_id', '=', 'product_variants.id')
            ->where('inventory_movements.business_id', $businessId)
            ->where('inventory_movements.reference_type', 'direct')
            ->where('inventory_movements.reference_id', $tx->id)
            ->where('inventory_movements.movement_type', 'sale')
            ->select(
                'inventory_movements.product_id',
                'inventory_movements.variant_id',
                'inventory_movements.location_id',
                'inventory_movements.quantity',
                'inventory_movements.unit_cost',
                'products.name as product_name',
                'products.unit_price as product_unit_price',
                'products.unit_cost as product_unit_cost',
                'product_variants.name as variant_name',
                'product_variants.unit_price as variant_unit_price',
                'product_variants.unit_cost as variant_unit_cost',
            )
            ->get();

        $grouped = [];
        $naturalSum = 0.0;

        foreach ($rows as $row) {
            $qty = abs((float) $row->quantity);
            if ($qty <= 0) {
                continue;
            }
            $catalogPrice = (float) ($row->variant_unit_price ?? $row->product_unit_price ?? $row->unit_cost ?? 0);
            $unitCost = (float) (($row->unit_cost > 0 ? $row->unit_cost : null) ?? ($row->variant_unit_cost > 0 ? $row->variant_unit_cost : null) ?? $row->product_unit_cost ?? 0);
            $naturalSum += $qty * $catalogPrice;

            $key = $this->lineKey((string) $row->product_id, $row->variant_id ? (string) $row->variant_id : null);
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'key' => $key,
                    'product_id' => (string) $row->product_id,
                    'variant_id' => $row->variant_id ? (string) $row->variant_id : null,
                    'location_id' => $row->location_id ? (string) $row->location_id : null,
                    'product_name' => $row->product_name ?? 'Producto',
                    'variant_name' => $row->variant_name ?: null,
                    'quantity_sold' => 0.0,
                    'catalog_price' => $catalogPrice,
                    'unit_price' => $catalogPrice,
                    'unit_cost' => $unitCost,
                ];
            }
            $grouped[$key]['quantity_sold'] = round($grouped[$key]['quantity_sold'] + $qty, 3);
        }

        $targetSubtotal = ($tx->subtotal_amount !== null && (float) $tx->subtotal_amount > 0)
            ? (float) $tx->subtotal_amount
            : (float) $tx->total_amount;

        $scale = ($naturalSum > 0.0001 && $targetSubtotal > 0) ? ($targetSubtotal / $naturalSum) : 1.0;

        foreach ($grouped as &$line) {
            $line['unit_price'] = round($line['catalog_price'] * $scale, 2);
            unset($line['catalog_price']);
        }
        unset($line);

        return $grouped;
    }

    /**
     * Suma unidades ya devueltas (en devoluciones o en cambios previos) por línea de producto/variante.
     *
     * @return array<string, float>
     */
    public function refundedQtyByKey(string $businessId, string $transactionId): array
    {
        $out = [];

        if (Schema::hasTable('refunds') && Schema::hasTable('refund_items')) {
            $rows = DB::table('refund_items')
                ->join('refunds', 'refund_items.refund_id', '=', 'refunds.id')
                ->where('refunds.business_id', $businessId)
                ->where('refunds.transaction_id', $transactionId)
                ->select('refund_items.product_id', 'refund_items.variant_id', DB::raw('SUM(refund_items.quantity) as qty'))
                ->groupBy('refund_items.product_id', 'refund_items.variant_id')
                ->get();

            foreach ($rows as $row) {
                $key = $this->lineKey((string) $row->product_id, $row->variant_id ? (string) $row->variant_id : null);
                $out[$key] = round(($out[$key] ?? 0.0) + (float) $row->qty, 3);
            }
        }

        if (Schema::hasTable('exchanges') && Schema::hasTable('exchange_items')) {
            $exRows = DB::table('exchange_items')
                ->join('exchanges', 'exchange_items.exchange_id', '=', 'exchanges.id')
                ->where('exchanges.business_id', $businessId)
                ->where('exchanges.original_transaction_id', $transactionId)
                ->where('exchange_items.direction', 'returned')
                ->select('exchange_items.product_id', 'exchange_items.variant_id', DB::raw('SUM(exchange_items.quantity) as qty'))
                ->groupBy('exchange_items.product_id', 'exchange_items.variant_id')
                ->get();

            foreach ($exRows as $row) {
                $key = $this->lineKey((string) $row->product_id, $row->variant_id ? (string) $row->variant_id : null);
                $out[$key] = round(($out[$key] ?? 0.0) + (float) $row->qty, 3);
            }
        }

        return $out;
    }

    public function lineKey(string $productId, ?string $variantId): string
    {
        return $productId . ':' . ($variantId ?? '');
    }
}
