<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Credit;
use App\Models\DailyReport;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Transaction;
use App\Models\Client;
use App\Support\NicheRegistry;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use RuntimeException;
use Illuminate\Support\Facades\DB;

class PosService
{
    /** Mensaje cuando se intenta cobrar una cita que ya está cobrada (el POS lo reconoce por este texto). */
    public const ALREADY_CHARGED = 'Esta cita ya está cobrada por completo. Actualiza la pantalla y revisa Finanzas antes de volver a cobrar.';

    public function __construct(
        private InventoryService $inventoryService,
    ) {}

    /**
     * Appointments pending payment: confirmed/completed but not fully paid.
     * Separated into "realizadas" (past) and "pendientes" (future).
     */
    public function getPendingAppointments(string $businessId, ?string $branchId = null): Collection
    {
        $serviceRelations = ['service.linkedProduct'];
        if (\Illuminate\Support\Facades\Schema::hasTable('service_products')) {
            $serviceRelations[] = 'service.linkedProducts.product';
        }

        $query = Appointment::with(array_merge([
            'client',
            'employeeProfile',
            'assistantProfile',
            'transactions',
        ], $serviceRelations))
            ->where('business_id', $businessId)
            ->whereIn('status', ['confirmed', 'completed', 'pending'])
            ->where('payment_status', '!=', 'paid')
            ->orderBy('start_time');

        if ($branchId) {
            $query->where(function ($q) use ($branchId) {
                $q->whereNull('branch_id')->orWhere('branch_id', $branchId);
            });
        }

        $pending = $query->get();

        // Auto-sanación: si una cita llegó aquí con payment_status != 'paid' pero ya tiene cobros
        // que cubren su precio (o un cobro por cortesía/Cashea), marcarla como pagada y sacarla de pendientes
        // para que nunca quede atascada en un bucle entre POS ("pendiente") y Recibo ("pagada").
        $stalePaidIds = [];
        $pending = $pending->filter(function (Appointment $appt) use (&$stalePaidIds) {
            $txs = $appt->transactions ?? collect();
            if ($txs->isEmpty()) {
                return true;
            }
            $effectivePrice = (float) ($appt->price_override ?? $appt->service?->price ?? 0);
            $paidSoFar = (float) $txs->sum('total_amount');
            $hasFullMethod = $txs->contains(fn ($tx) => in_array($tx->method, ['cortesia', 'cashea'], true));
            if ($hasFullMethod || ($paidSoFar > 0 && $paidSoFar >= $effectivePrice - 0.005)) {
                $stalePaidIds[] = $appt->id;
                return false;
            }
            return true;
        })->values();

        if (!empty($stalePaidIds)) {
            Appointment::where('business_id', $businessId)
                ->whereIn('id', $stalePaidIds)
                ->update(['payment_status' => 'paid', 'updated_at' => now()]);
        }

        // Consultorio con programas de sesiones: las citas de cada programa salen juntas como un solo cobro.
        // El resto de los nichos no tiene la capability y sigue exactamente igual.
        $nicheType = \App\Models\Business::find($businessId)?->niche_type;
        if (NicheRegistry::hasCapability($nicheType, 'clinical.programs')) {
            $pending = app(\App\Services\Clinical\EnrollmentService::class)->groupPendingForPos($pending, $businessId, $branchId);
        }

        return $pending;
    }

    /**
     * Products that can be sold at POS (active, sellable, with stock).
     */
    public function getSaleableProducts(string $businessId, ?string $branchId = null): Collection
    {
        $products = Product::with('category:id,name')
            ->where('business_id', $businessId)
            ->where('active', true)
            ->where('is_sellable', true)
            ->orderBy('name');

        if ($branchId) {
            $products->where(function ($q) use ($branchId) {
                $q->whereNull('branch_id')->orWhere('branch_id', $branchId);
            });
        }

        $products = $products->get();

        if ($products->isEmpty()) {
            return collect();
        }

        // Una sola consulta agregada por (product_id, variant_id) sin whereIn masivo.
        $stockQuery = DB::table('inventory_stock')
            ->select(
                'product_id',
                'variant_id',
                DB::raw('COALESCE(SUM(quantity), 0) as total_qty'),
                DB::raw('COALESCE(SUM(reserved_qty), 0) as total_reserved'),
            )
            ->where('business_id', $businessId)
            ->groupBy('product_id', 'variant_id');

        if ($branchId) {
            $stockQuery->where(function ($q) use ($branchId) {
                $q->whereNull('branch_id')->orWhere('branch_id', $branchId);
            });
        }

        $productStockTotals = [];
        $variantStockTotals = [];
        foreach ($stockQuery->get() as $row) {
            $qty = (float) $row->total_qty;
            $reserved = (float) $row->total_reserved;
            if (!isset($productStockTotals[$row->product_id])) {
                $productStockTotals[$row->product_id] = ['qty' => 0.0, 'reserved' => 0.0];
            }
            $productStockTotals[$row->product_id]['qty'] += $qty;
            $productStockTotals[$row->product_id]['reserved'] += $reserved;

            if ($row->variant_id !== null) {
                $variantStockTotals[$row->variant_id] = ['qty' => $qty, 'reserved' => $reserved];
            }
        }

        // JOIN directo a products en vez de whereIn masivo + sin cargar attributeValues.attribute (no usado en POS).
        $variantsQuery = ProductVariant::query()
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->where('products.business_id', $businessId)
            ->where('products.active', true)
            ->where('products.is_sellable', true)
            ->where('product_variants.active', true)
            ->select([
                'product_variants.id',
                'product_variants.product_id',
                'product_variants.branch_id',
                'product_variants.name',
                'product_variants.sku',
                'product_variants.barcode',
                'product_variants.unit_cost',
                'product_variants.unit_price',
                'product_variants.active',
            ]);

        if ($branchId) {
            $variantsQuery->where(function ($q) use ($branchId) {
                $q->whereNull('products.branch_id')->orWhere('products.branch_id', $branchId);
            });
        }

        $variants = $variantsQuery->get()->groupBy('product_id');

        return $products->map(function (Product $product) use ($productStockTotals, $variantStockTotals, $variants) {
            $stock = $productStockTotals[$product->id] ?? null;
            $product->available_qty = $stock ? max(0, $stock['qty'] - $stock['reserved']) : 0;

            $product->variants = ($variants->get($product->id) ?? collect())->map(function (ProductVariant $variant) use ($variantStockTotals) {
                $vStock = $variantStockTotals[$variant->id] ?? null;
                $variant->available_qty = $vStock ? max(0, $vStock['qty'] - $vStock['reserved']) : 0;
                return $variant;
            })->values();

            return $product;
        });
    }

    /**
     * Process a sale: appointment payment + optional product sales.
     * - Products sold go 100% to business (no employee commission on products).
     * - Tips go 100% to employee.
     * - Service commission is split per employee/local percentages.
     */
    public function processSale(
        string $appointmentId,
        float $serviceAmount,
        string $method,
        array $products,
        ?string $notes,
        ?float $exchangeRate,
        array $paymentsBreakdown,
        ?float $tipAmount,
        string $businessId,
        string $createdBy,
        float $productsAmount = 0,
        ?string $tipCurrency = null,
        ?string $paidDate = null,
        ?array $cashea = null,
    ): string {
        $paidAt = $this->resolvePaidAt($businessId, $paidDate);

        // Descuento por %: baja lo que se cobra, no la comisión (que sale sobre el precio inicial, `$serviceAmount`). Se
        // valida ANTES de lo de Cashea, que reemplaza el desglose y haría desaparecer la línea de descuento.
        \App\Support\SaleDiscount::assertAllowed(
            \App\Support\SaleDiscount::fromBreakdown($paymentsBreakdown), $serviceAmount, $businessId, CasheaService::applies($method, $cashea),
        );

        // Venta con Cashea: se registra por el NETO (monto − % de Cashea), que es lo que le queda al
        // negocio; la comisión del especialista sale sobre él sin cálculo aparte (ver CasheaService).
        $isCashea = CasheaService::applies($method, $cashea);
        if ($isCashea) {
            $gross = $serviceAmount + $productsAmount;
            $paymentsBreakdown = CasheaService::breakdown($gross, $cashea, (float) ($exchangeRate ?: 1));
            $notes = CasheaService::note($gross, $cashea, $notes);
            $productsAmount = CasheaService::net($productsAmount, $cashea);
            $serviceAmount = round(CasheaService::net($gross, $cashea) - $productsAmount, 2);
        }

        $appointment = Appointment::with(['service', 'employeeProfile'])
            ->findOrFail($appointmentId);

        if ($appointment->business_id !== $businessId) {
            throw new RuntimeException('La cita no pertenece a este negocio.');
        }

        $service = $appointment->service;
        $employee = $appointment->employeeProfile;

        $effectivePrice = $appointment->price_override ?? $service->price ?? $serviceAmount;

        $assistantPct = (float) ($appointment->assistant_percentage ?? 0);

        $employeePct = (float) ($appointment->employee_percentage_override
            ?? $employee?->pay_percentage
            ?? (100 - ($service->local_percentage ?? 50)));

        $localPct = 100 - $employeePct - $assistantPct;

        $tip = $tipAmount ?? 0;

        $rate = $exchangeRate ?: 1;

        if ($localPct < 0) {
            $localPct = 0;
        }

        $alreadyPaid = false;

        $txId = DB::transaction(function () use (
            $appointment, $appointmentId, $serviceAmount, $method, $products,
            $notes, $rate, $paymentsBreakdown, $tip, $businessId, $createdBy,
            $employeePct, $localPct, $assistantPct, $effectivePrice, $productsAmount, $service,
            $tipCurrency, $paidAt, $paidDate, $isCashea, &$alreadyPaid
        ) {
            // Una cita ya cobrada por completo no se vuelve a cobrar: dos toques seguidos, dos pantallas o una lista
            // vieja duplicaban el cobro (y con él la comisión y el ingreso). Se bloquea la cita para que dos cobros
            // simultáneos se atiendan uno tras otro y el segundo ya vea el primero.
            Appointment::where('id', $appointmentId)->lockForUpdate()->first(['id']);
            $alreadyCharged = (float) Transaction::where('appointment_id', $appointmentId)->sum('total_amount');
            if ($serviceAmount > 0 && $alreadyCharged > 0 && $alreadyCharged >= (float) $effectivePrice - 0.005) {
                // Si el cobro ya existía pero payment_status quedó desincronizado, sanarlo antes de avisar
                // para que la cita no quede atrapada como pendiente para siempre.
                if ($appointment->payment_status !== 'paid') {
                    $appointment->update(['payment_status' => 'paid']);
                }
                $alreadyPaid = true;
                return '';
            }

            $totalAmount = $serviceAmount + $productsAmount;

            $totalAmount = $serviceAmount + $productsAmount;

            // 1. Employee Amount Calculation
            if ($appointment->employee_amount_override !== null) {
                $employeeAmount = (float) $appointment->employee_amount_override;
            } elseif ($appointment->employee_percentage_override !== null) {
                $employeeAmount = round($serviceAmount * $employeePct / 100, 2);
            } elseif ($service->is_fixed_commission) {
                $employeeAmount = (float) $service->fixed_commission_amount;
            } else {
                $employeeAmount = round($serviceAmount * $employeePct / 100, 2);
            }

            // 2. Assistant Amount Calculation
            if ($appointment->assistant_amount_override !== null) {
                $assistantAmount = (float) $appointment->assistant_amount_override;
            } elseif ($appointment->assistant_percentage !== null && $appointment->assistant_percentage > 0) {
                $assistantAmount = round($serviceAmount * $assistantPct / 100, 2);
            } elseif ($service->is_fixed_commission) {
                $assistantAmount = (float) $service->fixed_commission_assistant_amount;
            } else {
                $assistantAmount = round($serviceAmount * $assistantPct / 100, 2);
            }

            // Una comisión fija (employee_amount_override, assistant_amount_override, o el monto
            // fijo del servicio) no escala con lo que se cobra hoy -- si es mayor que el total,
            // el negocio terminaría "pagando" de más y el % recalculado abajo se dispara sobre
            // 100%, lo cual la constraint de la BD rechaza con un error críptico. Se valida acá
            // con un mensaje claro en vez de dejar que llegue al insert.
            if (($employeeAmount + $assistantAmount) > $totalAmount + 0.01) {
                throw new RuntimeException(
                    "La comisión configurada para esta cita ($" . number_format($employeeAmount + $assistantAmount, 2) .
                    ") supera el monto que se está cobrando ($" . number_format($totalAmount, 2) .
                    "). Corrige el precio o la comisión de la cita antes de cobrar."
                );
            }

            $localAmount = round($totalAmount - $employeeAmount - $assistantAmount, 2);

            $employeePct = $serviceAmount > 0 ? round(($employeeAmount / $serviceAmount) * 100, 2) : 0;
            $assistantPct = $serviceAmount > 0 ? round(($assistantAmount / $serviceAmount) * 100, 2) : 0;
            $localPct = 100 - $employeePct - $assistantPct;
            if ($localPct < 0) $localPct = 0;

            $receiptCode = null;
            $business = \App\Models\Business::find($businessId);
            if ($business && NicheRegistry::hasRetailModule($business->niche_type, $business->features)) {
                $lastTx = Transaction::where('business_id', $businessId)
                    ->whereNotNull('receipt_code')
                    ->orderBy('receipt_code', 'desc')
                    ->lockForUpdate()
                    ->first();
                $lastCode = $lastTx ? $lastTx->receipt_code : null;
                
                if ($lastCode) {
                    $num = (int) substr($lastCode, 1);
                    $receiptCode = 'B' . str_pad($num + 1, 4, '0', STR_PAD_LEFT);
                } else {
                    $receiptCode = 'B0001';
                }
            }

            $tx = Transaction::create([
                'id' => Str::uuid()->toString(),
                'business_id' => $businessId,
                'branch_id' => $appointment->branch_id,
                'appointment_id' => $appointmentId,
                'total_amount' => $totalAmount,
                'local_amount' => $localAmount,
                'employee_amount' => $employeeAmount,
                'assistant_amount' => $assistantAmount,
                'local_percentage' => $localPct,
                'employee_percentage' => $employeePct,
                'assistant_percentage' => $assistantPct,
                'method' => $method,
                'exchange_rate_used' => $rate,
                'payments_breakdown' => $paymentsBreakdown,
                'receipt_code' => $receiptCode,
                'created_by' => $createdBy,
                'notes' => $notes,
                'tip_amount' => $tip,
                'tip_currency' => $tip > 0 ? $tipCurrency : null,
                'paid_at' => $paidAt ?? now(),
            ]);

            $this->deductGiftCardsFromBreakdown($paymentsBreakdown, $businessId);

            if (!empty($products)) {
                $defaultLocation = $this->inventoryService->getDefaultLocation(
                    $businessId,
                    $appointment->branch_id,
                );

                foreach ($products as $product) {
                    $this->validateAndDeductStock(
                        $businessId,
                        $product['product_id'],
                        $product['variant_id'] ?? null,
                        $product['quantity'] ?? 1,
                        $product['name'] ?? $product['product_id'],
                        $appointment->branch_id,
                        $defaultLocation,
                    );

                    $unitCost = (float) ($product['unit_cost'] ?? 0);

                    $this->inventoryService->recordMovement(
                        businessId: $businessId,
                        locationId: $product['location_id'] ?? $defaultLocation,
                        productId: $product['product_id'],
                        variantId: $product['variant_id'] ?? null,
                        movementType: 'sale',
                        quantity: -($product['quantity'] ?? 1),
                        unitCost: $unitCost,
                        referenceType: 'appointment',
                        referenceId: $appointmentId,
                        notes: 'Venta en punto de venta — cita',
                        createdBy: $createdBy,
                        branchId: $appointment->branch_id,
                        exchangeRateUsed: $rate,
                        clientId: $appointment->client_id,
                        createdAt: $paidAt,
                    );
                }
            }

            $hasTable = \Illuminate\Support\Facades\Schema::hasTable('service_products');
            if ($hasTable) {
                $service->loadMissing('linkedProducts');
            }
            $linkedProducts = $hasTable ? $service->linkedProducts : null;

            if ($linkedProducts && $linkedProducts->count() > 0) {
                $defaultLocation = $defaultLocation ?? $this->inventoryService->getDefaultLocation(
                    $businessId,
                    $appointment->branch_id,
                );

                foreach ($linkedProducts as $lp) {
                    [$targetProductId, $targetVariantId, $prod] = $this->resolveBranchProduct(
                        $businessId,
                        $lp->product_id,
                        $lp->variant_id,
                        $appointment->branch_id,
                    );
                    $prodName = $prod ? $prod->name : 'Producto Insumo';
                    $qty = max(0.01, (float) $lp->quantity);

                    $this->validateAndDeductStock(
                        $businessId,
                        $targetProductId,
                        $targetVariantId,
                        $qty,
                        $prodName,
                        $appointment->branch_id,
                        $defaultLocation,
                    );

                    $this->inventoryService->recordMovement(
                        businessId: $businessId,
                        locationId: $defaultLocation,
                        productId: $targetProductId,
                        variantId: $targetVariantId,
                        movementType: 'consumption',
                        quantity: -$qty,
                        unitCost: $prod ? (float) $prod->unit_cost : 0,
                        referenceType: 'appointment',
                        referenceId: $appointmentId,
                        notes: "Consumo automático ({$qty}x) por servicio: {$service->name}",
                        createdBy: $createdBy,
                        branchId: $appointment->branch_id,
                        exchangeRateUsed: $rate,
                        clientId: $appointment->client_id,
                        createdAt: $paidAt,
                    );
                }
            } else if ($service->linked_product_id) {
                $defaultLocation = $defaultLocation ?? $this->inventoryService->getDefaultLocation(
                    $businessId,
                    $appointment->branch_id,
                );

                [$targetProductId, $targetVariantId, $linkedProduct] = $this->resolveBranchProduct(
                    $businessId,
                    $service->linked_product_id,
                    $service->linked_variant_id,
                    $appointment->branch_id,
                );
                $linkedProductName = $linkedProduct ? $linkedProduct->name : 'Producto Insumo';

                $this->validateAndDeductStock(
                    $businessId,
                    $targetProductId,
                    $targetVariantId,
                    1,
                    $linkedProductName,
                    $appointment->branch_id,
                    $defaultLocation,
                );

                $this->inventoryService->recordMovement(
                    businessId: $businessId,
                    locationId: $defaultLocation,
                    productId: $targetProductId,
                    variantId: $targetVariantId,
                    movementType: 'consumption',
                    quantity: -1,
                    unitCost: $linkedProduct ? (float) $linkedProduct->unit_cost : 0,
                    referenceType: 'appointment',
                    referenceId: $appointmentId,
                    notes: "Consumo automático por servicio: {$service->name}",
                    createdBy: $createdBy,
                    branchId: $appointment->branch_id,
                    exchangeRateUsed: $rate,
                    clientId: $appointment->client_id,
                    createdAt: $paidAt,
                );
            }

            $paidSoFar = (float) Transaction::where('appointment_id', $appointmentId)
                ->sum('total_amount');

            // Con Cashea o Cortesía la venta queda pagada por completo aunque el neto/monto sea menor que el precio de lista.
            $isCourtesy = $method === 'cortesia';
            $paymentStatus = match (true) {
                $isCashea || $isCourtesy => 'paid',
                $paidSoFar >= (float) $effectivePrice - 0.005 => 'paid',
                $paidSoFar > 0 => 'partial',
                default => 'unpaid',
            };

            $appointment->update(['payment_status' => $paymentStatus]);

            $clientName = $appointment->client?->full_name
                ?? ($appointment->client?->name)
                ?? 'Cliente Desconocido';
            $this->addCreditToDailyReport(
                $businessId, $appointment->branch_id, $method,
                $paymentsBreakdown, $totalAmount, $rate,
                $clientName, $tx->id,
                $paidAt ? $paidDate : null,
            );
            $this->createCreditRecord(
                $businessId, $appointment->branch_id, $method, $totalAmount,
                $appointment->client_id, $clientName, $appointment->client?->phone,
                $tx->id, $createdBy, $paidAt,
                paymentsBreakdown: $paymentsBreakdown,
            );

            return $tx->id;
        });

        if ($alreadyPaid) {
            throw new RuntimeException(self::ALREADY_CHARGED);
        }

        return $txId;
    }

    /**
     * Direct product sale — no appointment, no employee commission.
     * All revenue goes to the business.
     */
    public function processDirectSale(
        float $totalAmount,
        string $method,
        array $products,
        ?string $notes,
        ?float $exchangeRate,
        array $paymentsBreakdown,
        ?string $clientId,
        ?string $clientNameInput,
        ?string $clientPhoneInput,
        string $businessId,
        ?string $branchId,
        string $createdBy,
        ?string $paidDate = null,
        ?array $cashea = null,
        ?float $subtotalAmount = null,
        ?string $discountType = null,
        float $discountValue = 0,
        float $discountAmount = 0,
        float $taxRate = 0,
        float $taxAmount = 0,
        ?string $catalogOrderId = null,
    ): string {
        if (empty($products)) {
            throw new RuntimeException('La venta directa requiere al menos un producto.');
        }

        // El descuento por % es de los servicios (baja lo cobrado, no la comisión): una venta de productos no lo lleva.
        if (\App\Support\SaleDiscount::fromBreakdown($paymentsBreakdown) !== null) {
            throw new RuntimeException('Los descuentos solo aplican a servicios.');
        }

        $business = \App\Models\Business::find($businessId);
        if ($taxAmount > 0 || $taxRate > 0) {
            if (!$business || !NicheRegistry::hasCapability($business->niche_type, 'commerce.tax') || !($business->tax_enabled ?? false)) {
                throw new RuntimeException('El impuesto (IVA) no está habilitado para este negocio.');
            }
        }

        if ($subtotalAmount !== null && ($discountAmount > 0 || $taxAmount > 0)) {
            if ($discountAmount > $subtotalAmount + 0.01) {
                throw new RuntimeException('El descuento no puede superar el subtotal de la venta.');
            }
            $expected = round($subtotalAmount - $discountAmount + $taxAmount, 2);
            $isCashea = CasheaService::applies($method, $cashea);
            if ($isCashea ? ($totalAmount < $expected - 0.05) : (abs($totalAmount - $expected) > 0.05)) {
                throw new RuntimeException('El total no coincide con subtotal − descuento + impuesto.');
            }
        }

        // Venta con Cashea: entra por el neto (monto − % de Cashea). Ver CasheaService.
        if (CasheaService::applies($method, $cashea)) {
            $paymentsBreakdown = CasheaService::breakdown($totalAmount, $cashea, (float) ($exchangeRate ?: 1));
            $notes = CasheaService::note($totalAmount, $cashea, $notes);
            $totalAmount = CasheaService::net($totalAmount, $cashea);
        }

        // Antes de crear el cliente nuevo de abajo: si la fecha es inválida/futura no debe
        // quedar un cliente huérfano.
        $paidAt = $this->resolvePaidAt($businessId, $paidDate);

        $rate = $exchangeRate ?: 1;

        $clientName = $clientNameInput;
        $resolvedClientPhone = $clientPhoneInput;
        if ($clientId) {
            $client = \App\Models\Client::where('business_id', $businessId)->find($clientId);
            if ($client) {
                if (!$clientName) {
                    $clientName = $client->full_name;
                }
                if (!$resolvedClientPhone) {
                    $resolvedClientPhone = $client->phone;
                }
            }
        }

        if (!$clientId && !empty($clientNameInput) && !empty($clientPhoneInput)) {
            $client = \App\Models\Client::create([
                'id' => \Illuminate\Support\Str::uuid()->toString(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'full_name' => $clientNameInput,
                'phone' => $clientPhoneInput,
            ]);
            $clientId = $client->id;
            $clientName = $client->full_name;
            $resolvedClientPhone = $client->phone;
        }
        
        $clientInfoStr = $clientName ? ($resolvedClientPhone ? "{$clientName} ({$resolvedClientPhone})" : $clientName) : null;

        return DB::transaction(function () use (
            $totalAmount, $method, $products, $notes, $rate,
            $paymentsBreakdown, $clientId, $resolvedClientPhone, $businessId, $branchId, $createdBy, $clientInfoStr, $clientName,
            $paidAt, $paidDate,
            $subtotalAmount, $discountType, $discountValue, $discountAmount, $taxRate, $taxAmount,
            $catalogOrderId
        ) {
            $linkedCatalogOrder = null;
            if ($catalogOrderId && \Illuminate\Support\Facades\Schema::hasTable('catalog_orders')) {
                $linkedCatalogOrder = \App\Models\CatalogOrder::with('items')
                    ->where('business_id', $businessId)
                    ->lockForUpdate()
                    ->find($catalogOrderId);

                if (!$linkedCatalogOrder) {
                    throw new RuntimeException('El pedido del catálogo no fue encontrado.');
                }
                if ($linkedCatalogOrder->status === 'completed') {
                    throw new RuntimeException("El pedido {$linkedCatalogOrder->order_code} ya fue cobrado.");
                }
                if ($linkedCatalogOrder->status === 'cancelled') {
                    throw new RuntimeException("El pedido {$linkedCatalogOrder->order_code} está cancelado.");
                }
                if ($linkedCatalogOrder->stock_reserved) {
                    app(CatalogOrderService::class)->releaseStockForOrder($linkedCatalogOrder);
                }
            }
            $receiptCode = null;
            $business = \App\Models\Business::find($businessId);
            if ($business && NicheRegistry::hasRetailModule($business->niche_type, $business->features)) {
                $lastTx = Transaction::where('business_id', $businessId)
                    ->whereNotNull('receipt_code')
                    ->orderBy('receipt_code', 'desc')
                    ->lockForUpdate()
                    ->first();
                $lastCode = $lastTx ? $lastTx->receipt_code : null;
                
                if ($lastCode) {
                    $num = (int) substr($lastCode, 1);
                    $receiptCode = 'B' . str_pad($num + 1, 4, '0', STR_PAD_LEFT);
                } else {
                    $receiptCode = 'B0001';
                }
            }

            $txPayload = [
                'id' => Str::uuid()->toString(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'appointment_id' => null,
                'total_amount' => $totalAmount,
                'local_amount' => $totalAmount,
                'employee_amount' => 0,
                'assistant_amount' => 0,
                'local_percentage' => 100,
                'employee_percentage' => 0,
                'assistant_percentage' => 0,
                'method' => $method,
                'exchange_rate_used' => $rate,
                'payments_breakdown' => $paymentsBreakdown,
                'receipt_code' => $receiptCode,
                'created_by' => $createdBy,
                'notes' => $notes ?? ($clientInfoStr ? "Venta directa — {$clientInfoStr}" : 'Venta directa'),
                'tip_amount' => 0,
                'paid_at' => $paidAt ?? now(),
            ];
            if (\Illuminate\Support\Facades\Schema::hasColumn('transactions', 'subtotal_amount')) {
                $txPayload['subtotal_amount'] = $subtotalAmount;
                $txPayload['discount_type'] = $discountAmount > 0 ? $discountType : null;
                $txPayload['discount_value'] = $discountAmount > 0 ? round($discountValue, 2) : 0;
                $txPayload['discount_amount'] = round($discountAmount, 2);
                $txPayload['tax_rate'] = $taxRate > 0 ? round($taxRate, 2) : 0;
                $txPayload['tax_amount'] = round($taxAmount, 2);
            }
            $tx = Transaction::create($txPayload);

            $this->deductGiftCardsFromBreakdown($paymentsBreakdown, $businessId);

            $defaultLocation = $this->inventoryService->getDefaultLocation(
                $businessId,
                $branchId,
            );

            foreach ($products as $product) {
                $this->validateAndDeductStock(
                    $businessId,
                    $product['product_id'],
                    $product['variant_id'] ?? null,
                    $product['quantity'] ?? 1,
                    $product['name'] ?? $product['product_id'],
                    $branchId,
                    $defaultLocation,
                );

                $unitCost = (float) ($product['unit_cost'] ?? 0);

                $this->inventoryService->recordMovement(
                    businessId: $businessId,
                    locationId: $product['location_id'] ?? $defaultLocation,
                    productId: $product['product_id'],
                    variantId: $product['variant_id'] ?? null,
                    movementType: 'sale',
                    quantity: -($product['quantity'] ?? 1),
                    unitCost: $unitCost,
                    referenceType: 'direct',
                    referenceId: $tx->id,
                    notes: $clientName
                        ? "Venta directa — {$clientName}"
                        : 'Venta directa — Mostrador',
                    createdBy: $createdBy,
                    branchId: $branchId,
                    exchangeRateUsed: $rate,
                    clientId: $clientId,
                    createdAt: $paidAt,
                );
            }

            $resolvedClientName = $clientName ?: ($clientInfoStr ? str_replace('Venta directa — ', '', $clientInfoStr) : 'Cliente Desconocido');
            $this->addCreditToDailyReport(
                $businessId, $branchId, $method,
                $paymentsBreakdown, $totalAmount, $rate,
                $resolvedClientName,
                $tx->id,
                $paidAt ? $paidDate : null,
            );
            $this->createCreditRecord(
                $businessId, $branchId, $method, $totalAmount,
                $clientId, $resolvedClientName, $resolvedClientPhone,
                $tx->id, $createdBy, $paidAt,
                paymentsBreakdown: $paymentsBreakdown,
            );

            if ($linkedCatalogOrder) {
                $linkedCatalogOrder->update([
                    'status' => 'completed',
                    'stock_reserved' => false,
                    'transaction_id' => $tx->id,
                    'client_id' => $clientId,
                    'completed_at' => now(),
                ]);
            }

            return $tx->id;
        });
    }

    /**
     * A tip given directly to an employee/encargado at POS with no appointment or service
     * attached at all — e.g. tipping the person who did your nails when the salon logs that as
     * a separate service, or tipping maintenance staff. Treated exactly like a service tip for
     * payroll purposes (counts toward the employee's earnings, payable on the next nómina run)
     * — see EmployeeCommissionService::getStandaloneTips. Not revenue: `total_amount` stays 0 so
     * it never inflates billing/financial-summary totals, same as a service tip today (which
     * also isn't included in `total_amount` or the daily cash report).
     */
    public function recordStandaloneTip(
        string $businessId,
        ?string $branchId,
        string $employeeId,
        float $tipAmount,
        ?string $tipCurrency,
        string $method,
        array $paymentsBreakdown,
        ?float $exchangeRate,
        ?string $notes,
        string $createdBy,
        ?string $paidDate = null,
    ): string {
        $rate = $exchangeRate ?: 1;
        $paidAt = $this->resolvePaidAt($businessId, $paidDate);

        return DB::transaction(function () use (
            $businessId, $branchId, $employeeId, $tipAmount, $tipCurrency,
            $method, $paymentsBreakdown, $rate, $notes, $createdBy, $paidAt
        ) {
            $tx = Transaction::create([
                'id' => Str::uuid()->toString(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'appointment_id' => null,
                'employee_id' => $employeeId,
                'total_amount' => 0,
                'local_amount' => 0,
                'employee_amount' => 0,
                'assistant_amount' => 0,
                'local_percentage' => 100,
                'employee_percentage' => 0,
                'assistant_percentage' => 0,
                'method' => $method,
                'exchange_rate_used' => $rate,
                'payments_breakdown' => $paymentsBreakdown,
                'created_by' => $createdBy,
                'notes' => $notes ?? 'Propina directa',
                'tip_amount' => $tipAmount,
                'tip_currency' => $tipCurrency,
                'paid_at' => $paidAt ?? now(),
            ]);

            return $tx->id;
        });
    }

    /**
     * Process a direct service sale (without a pre-created appointment).
     * Automatically creates a completed appointment record and processes the sale atomically.
     */
    public function processDirectServiceSale(
        ?string $serviceId,
        ?string $employeeId,
        ?string $assistantEmployeeId,
        ?string $clientId,
        float $serviceAmount,
        string $method,
        array $products,
        ?string $notes,
        ?float $exchangeRate,
        array $paymentsBreakdown,
        ?float $tipAmount,
        string $businessId,
        ?string $branchId,
        string $createdBy,
        float $productsAmount = 0,
        array $services = [],
        ?string $tipCurrency = null,
        ?string $paidDate = null,
        ?array $cashea = null,
    ): string {
        // Se resuelve acá (y no solo dentro de processSale) porque la cita que se crea abajo
        // también tiene que quedar en esa fecha: las comisiones del empleado se filtran por la
        // fecha de la cita (appointments.start_time), no por la del cobro.
        $paidAt = $this->resolvePaidAt($businessId, $paidDate);

        if (empty($services) && $serviceId && $employeeId) {
            $services = [[
                'service_id' => $serviceId,
                'employee_id' => $employeeId,
                'assistant_employee_id' => $assistantEmployeeId,
                'price' => $serviceAmount,
            ]];
        }

        if (empty($services)) {
            throw new RuntimeException('Debe incluir al menos un servicio para realizar el cobro directo.');
        }

        $source = 'pos_direct';
        try {
            DB::statement("ALTER TYPE appointment_source ADD VALUE IF NOT EXISTS 'pos_direct'");
        } catch (\Throwable $e) {
            $source = 'internal';
        }

        try {
            DB::statement('ALTER TABLE appointments ALTER COLUMN client_id DROP NOT NULL;');
        } catch (\Throwable $e) {
            // Ignore if column already nullable or sqlite
        }

        if (!$clientId) {
            $generalClient = \App\Models\Client::firstOrCreate(
                [
                    'business_id' => $businessId,
                    'full_name' => 'Cliente General',
                ],
                [
                    'phone' => '0000000000',
                    'notes' => 'Cliente genérico para ventas directas sin cliente asignado',
                ]
            );
            $clientId = $generalClient->id;
        }

        return DB::transaction(function () use (
            $services, $clientId, $serviceAmount, $method, $products, $notes,
            $exchangeRate, $paymentsBreakdown, $tipAmount, $businessId, $branchId,
            $createdBy, $productsAmount, $source, $tipCurrency, $paidAt, $paidDate, $cashea
        ) {
            $groupId = count($services) > 1 ? Str::uuid()->toString() : null;
            $createdAppointments = [];
            $totalServicesAmount = 0;

            foreach ($services as $svcItem) {
                $svc = \App\Models\Service::where('business_id', $businessId)->find($svcItem['service_id']);
                $duration = (int) ($svc?->duration_minutes ?? 30);
                if ($duration < 1) $duration = 30;

                $startTime = $paidAt ? $paidAt->copy() : now();
                $endTime = (clone $startTime)->addMinutes($duration);
                $svcPrice = isset($svcItem['price']) ? (float) $svcItem['price'] : (float) ($svc?->price ?? 0);
                $totalServicesAmount += $svcPrice;

                $appointment = Appointment::create([
                    'id' => Str::uuid()->toString(),
                    'business_id' => $businessId,
                    'branch_id' => $branchId,
                    'client_id' => $clientId,
                    'employee_id' => $svcItem['employee_id'],
                    'assistant_employee_id' => $svcItem['assistant_employee_id'] ?? null,
                    'service_id' => $svcItem['service_id'],
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'status' => 'completed',
                    'payment_status' => 'unpaid',
                    'price_override' => $svcPrice,
                    'group_id' => $groupId,
                    'service_notes' => $notes,
                    'internal_notes' => 'Cobro directo en POS',
                    'source' => $source,
                    'created_by' => $createdBy,
                ]);

                $createdAppointments[] = [
                    'appointment' => $appointment,
                    'price' => $svcPrice,
                ];
            }

            if (count($createdAppointments) === 1) {
                $item = $createdAppointments[0];
                return $this->processSale(
                    appointmentId: $item['appointment']->id,
                    serviceAmount: $item['price'],
                    method: $method,
                    products: $products,
                    notes: $notes,
                    exchangeRate: $exchangeRate,
                    paymentsBreakdown: $paymentsBreakdown,
                    tipAmount: $tipAmount,
                    tipCurrency: $tipCurrency,
                    businessId: $businessId,
                    createdBy: $createdBy,
                    productsAmount: $productsAmount,
                    paidDate: $paidDate,
                    cashea: $cashea,
                );
            }

            $lastTxId = null;
            $apptCount = count($createdAppointments);
            $tipsPerAppt = $apptCount > 0 && $tipAmount ? round($tipAmount / $apptCount, 2) : 0;
            $allocatedInput = [];
            $allocatedAmount = [];

            foreach ($createdAppointments as $index => $item) {
                $isFirst = ($index === 0);
                $isLast = ($index === $apptCount - 1);
                $appt = $item['appointment'];
                $price = $item['price'];

                $proportion = $totalServicesAmount > 0 ? ($price / $totalServicesAmount) : (1 / $apptCount);
                
                $itemBreakdown = [];
                if (is_array($paymentsBreakdown)) {
                    foreach ($paymentsBreakdown as $bIdx => $bItem) {
                        $inputAmt = isset($bItem['inputAmount']) ? (float) $bItem['inputAmount'] : (float) ($bItem['amount'] ?? 0);
                        $amt = isset($bItem['amount']) ? (float) $bItem['amount'] : 0;

                        if ($isLast) {
                            $lineInput = round(max(0.0, $inputAmt - ($allocatedInput[$bIdx] ?? 0.0)), 2);
                            $lineAmount = round(max(0.0, $amt - ($allocatedAmount[$bIdx] ?? 0.0)), 2);
                        } else {
                            $lineInput = round($inputAmt * $proportion, 2);
                            $lineAmount = round($amt * $proportion, 2);
                            $allocatedInput[$bIdx] = round(($allocatedInput[$bIdx] ?? 0.0) + $lineInput, 2);
                            $allocatedAmount[$bIdx] = round(($allocatedAmount[$bIdx] ?? 0.0) + $lineAmount, 2);
                        }

                        $itemBreakdown[] = array_merge($bItem, [
                            'inputAmount' => $lineInput,
                            'amount' => $lineAmount,
                        ]);
                    }
                }

                $lastTxId = $this->processSale(
                    appointmentId: $appt->id,
                    serviceAmount: $price,
                    method: $method,
                    products: $isFirst ? $products : [],
                    notes: $notes,
                    exchangeRate: $exchangeRate,
                    paymentsBreakdown: $itemBreakdown,
                    tipAmount: $tipsPerAppt,
                    tipCurrency: $tipCurrency,
                    businessId: $businessId,
                    createdBy: $createdBy,
                    productsAmount: $isFirst ? $productsAmount : 0,
                    paidDate: $paidDate,
                    cashea: $cashea,
                );
            }

            return $lastTxId;
        });
    }

    /**
     * When a shared service links to a product ID created under Branch A, but the appointment is
     * being charged in Branch B (where an equivalent product row with the same name exists for
     * Branch B), resolve to Branch B's product so stock is checked and deducted from the branch
     * actually performing the service.
     *
     * @return array{0: string, 1: ?string, 2: ?Product}
     */
    private function resolveBranchProduct(
        string $businessId,
        string $productId,
        ?string $variantId,
        ?string $branchId,
    ): array {
        $prod = Product::find($productId);
        if (!$prod || !$branchId || !$prod->branch_id || $prod->branch_id === $branchId) {
            return [$productId, $variantId, $prod];
        }

        $normalizedName = mb_strtolower(trim($prod->name));
        $sibling = Product::where('business_id', $businessId)
            ->where(function ($q) use ($branchId) {
                $q->where('branch_id', $branchId)->orWhereNull('branch_id');
            })
            ->whereRaw('LOWER(TRIM(name)) = ?', [$normalizedName])
            ->orderByDesc('active')
            ->orderByRaw('CASE WHEN branch_id = ? THEN 0 ELSE 1 END', [$branchId])
            ->first();

        if ($sibling) {
            return [$sibling->id, null, $sibling];
        }

        return [$productId, $variantId, $prod];
    }

    private function validateAndDeductStock(
        string $businessId,
        string $productId,
        ?string $variantId,
        float|int $quantity,
        string $productName,
        ?string $branchId,
        string $defaultLocation,
    ): void {
        $stockQuery = \App\Models\InventoryStock::where('business_id', $businessId)
            ->where('product_id', $productId)
            ->when($variantId, fn($q) => $q->where('variant_id', $variantId), fn($q) => $q->whereNull('variant_id'));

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

        $totalAvailable = (float) $stocks->sum('quantity');

        if ($stocks->isEmpty() || $totalAvailable < $quantity) {
            throw new RuntimeException("Stock insuficiente para {$productName}. Disponible: {$totalAvailable}");
        }

        $remaining = (float) $quantity;
        foreach ($stocks as $stock) {
            if ($remaining <= 0) {
                break;
            }
            $rowQty = (float) $stock->quantity;
            if ($rowQty <= 0) {
                continue;
            }
            $deduct = min($rowQty, $remaining);
            $stock->quantity = $rowQty - $deduct;
            $stock->save();
            $remaining = round($remaining - $deduct, 4);
        }
    }

    /**
     * Auto-add a credit sale to the daily_reports table so it appears
     * automatically in the daily report without manual entry.
     */
    private function addCreditToDailyReport(
        string $businessId,
        ?string $branchId,
        string $method,
        array $paymentsBreakdown,
        float $totalAmount,
        float $exchangeRate,
        string $clientName,
        string $transactionId,
        ?string $reportDate = null,
    ): void {
        $creditAmount = 0;
        $creditCurrency = 'USD';

        if ($method === 'credito') {
            // Con descuento se debe lo cobrable, no el precio inicial.
            $creditAmount = round($totalAmount - \App\Support\SaleDiscount::portion($paymentsBreakdown), 2);
        } elseif ($method === 'mixed' && !empty($paymentsBreakdown)) {
            foreach ($paymentsBreakdown as $split) {
                if (($split['method'] ?? '') === 'credito') {
                    $creditAmount += (float) ($split['amount'] ?? $split['inputAmount'] ?? 0);
                    $creditCurrency = ($split['currency'] ?? 'USD') === 'VES' ? 'VES' : 'USD';
                }
            }
        }

        if ($creditAmount <= 0) return;

        // Cobro con otra fecha: el crédito va al reporte del día elegido, no al de hoy.
        $today = $reportDate ?? Carbon::now()->toDateString();

        $report = DailyReport::firstOrNew([
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'date' => $today,
        ]);

        if (!$report->exists) {
            $report->user_id = null;
            $report->fill(array_fill_keys([
                'exchange_rate', 'z_report_bs', 'z_report_usd',
                'pos_bs', 'pago_movil_bs', 'cash_bs', 'transfer_bs',
                'cash_usd', 'zelle_usd', 'binance_usd', 'cashea_usd',
                'card_usd', 'gift_card_usd', 'other_usd', 'other_bs',
                'credit_bs', 'credit_usd', 'total_bs', 'total_usd',
            ], 0));
        }

        $creditsDetail = $report->credits_detail ?? [];

        $creditsDetail[] = [
            'name' => $clientName,
            'amount' => $creditAmount,
            'currency' => $creditCurrency === 'VES' ? 'Bs' : 'USD',
            'transaction_id' => $transactionId,
        ];

        if ($creditCurrency === 'VES') {
            $report->credit_bs = (float) ($report->credit_bs ?? 0) + $creditAmount;
            $report->total_bs = (float) ($report->total_bs ?? 0) + $creditAmount;
        } else {
            $report->credit_usd = (float) ($report->credit_usd ?? 0) + $creditAmount;
            $report->total_usd = (float) ($report->total_usd ?? 0) + $creditAmount;
        }

        $report->credits_detail = $creditsDetail;
        $report->save();
    }

    /**
     * Cuánto de la venta quedó a crédito: todo si el método es `credito`, y en un pago mixto solo
     * lo que el desglose marca como `credito` (p. ej. $14 con gift card + $100,99 a crédito).
     *
     * @param  array<int, array<string, mixed>>  $paymentsBreakdown
     */
    public static function creditPortion(string $method, float $totalAmount, array $paymentsBreakdown): float
    {
        if ($method === 'credito') {
            // Con descuento se debe lo cobrable, no el precio inicial.
            return round($totalAmount - \App\Support\SaleDiscount::portion($paymentsBreakdown), 2);
        }
        if ($method !== 'mixed') {
            return 0.0;
        }

        $portion = 0.0;
        foreach ($paymentsBreakdown as $split) {
            if (is_array($split) && ($split['method'] ?? '') === 'credito') {
                $portion += (float) ($split['amount'] ?? $split['inputAmount'] ?? $split['input_amount'] ?? 0);
            }
        }

        return round($portion, 2);
    }

    /**
     * Create a trackable Credit record for the credito part of a sale so it shows up in the
     * "Créditos" section and can later be paid (abonos). Cubre la venta 100% a crédito y también
     * el pago mixto que incluye una parte a crédito; antes esta última no aparecía en Créditos.
     *
     * @param  array<int, array<string, mixed>>  $paymentsBreakdown
     */
    private function createCreditRecord(
        string $businessId,
        ?string $branchId,
        string $method,
        float $totalAmount,
        ?string $clientId,
        string $clientName,
        ?string $clientPhone,
        string $transactionId,
        string $createdBy,
        ?Carbon $createdAt = null,
        array $paymentsBreakdown = [],
    ): void {
        $totalAmount = self::creditPortion($method, $totalAmount, $paymentsBreakdown);
        if ($totalAmount <= 0) {
            return;
        }

        $credit = new Credit([
            'id' => Str::uuid()->toString(),
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'client_id' => $clientId,
            'client_name' => $clientName,
            'client_phone' => $clientPhone,
            'transaction_id' => $transactionId,
            'amount' => $totalAmount,
            'currency' => 'USD',
            'status' => 'pending',
            'created_by' => $createdBy,
        ]);
        // La pestaña Créditos filtra por created_at: con cobro de otra fecha, el crédito tiene
        // que quedar en ese día (created_at no es fillable, por eso se asigna aparte).
        if ($createdAt) {
            $credit->created_at = $createdAt;
        }
        $credit->save();
    }

    /**
     * Descuenta cada línea `gift_card` de `payments_breakdown` de forma atómica y aislada por negocio.
     * Cuando se envía un `gift_card_id` explícito, nunca hace fallback a otra tarjeta del negocio.
     *
     * @param  array<int, array<string, mixed>>|null  $paymentsBreakdown
     */
    private function deductGiftCardsFromBreakdown(?array $paymentsBreakdown, string $businessId): void
    {
        if (!is_array($paymentsBreakdown) || $businessId === '') {
            return;
        }

        foreach ($paymentsBreakdown as $split) {
            if (($split['method'] ?? null) !== 'gift_card') {
                continue;
            }

            $deduct = round((float) ($split['amount'] ?? $split['inputAmount'] ?? 0), 2);
            if ($deduct <= 0) {
                continue;
            }

            $gcId = trim((string) ($split['gift_card_id'] ?? $split['giftCardId'] ?? ''));
            if ($gcId !== '') {
                $gc = \App\Models\GiftCard::where('business_id', $businessId)
                    ->where('id', $gcId)
                    ->lockForUpdate()
                    ->first();
            } else {
                // Fallback heredado únicamente si el payload no incluyó ningún ID de Gift Card.
                $gc = \App\Models\GiftCard::where('business_id', $businessId)
                    ->where('status', 'active')
                    ->where('amount', '>', 0)
                    ->orderByDesc('created_at')
                    ->lockForUpdate()
                    ->first();
            }

            if ($gc && $gc->status === 'active') {
                $gc->amount = round(max(0.0, (float) $gc->amount - $deduct), 2);
                if ($gc->amount <= 0.001) {
                    $gc->amount = 0.0;
                    $gc->status = 'redeemed';
                    $gc->redeemed_at = now();
                }
                $gc->save();
            }
        }
    }

    /** Fecha de cobro elegida por el cajero -> momento UTC (null = hoy). Ver PaymentDate::resolve. */
    private function resolvePaidAt(string $businessId, ?string $paidDate): ?Carbon
    {
        return \App\Support\PaymentDate::resolve($businessId, $paidDate);
    }
}
