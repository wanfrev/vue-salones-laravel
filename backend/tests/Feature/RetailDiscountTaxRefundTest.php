<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\RefundController;
use App\Models\Business;
use App\Models\InventoryLocation;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\Refund;
use App\Models\Transaction;
use App\Services\DailyReportPosSummaryService;
use App\Services\FinancialSummaryService;
use App\Services\InventoryService;
use App\Services\PosService;
use App\Services\RefundService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class RetailDiscountTaxRefundTest extends TestCase
{
    private const BIZ_TIENDA = '11111111-1111-4111-8111-111111111111';
    private const BIZ_SALON = '22222222-2222-4222-8222-222222222222';
    private const USER_ID = '33333333-3333-4333-8333-333333333333';
    private const LOC_ID = '44444444-4444-4444-8444-444444444444';
    private const PROD_A = '55555555-5555-4555-8555-555555555551';
    private const PROD_B = '55555555-5555-4555-8555-555555555552';

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropAllTables();

        Schema::create('businesses', function ($t) {
            $t->uuid('id')->primary();
            $t->string('name');
            $t->string('slug')->nullable();
            $t->string('timezone')->default('UTC');
            $t->string('currency')->default('USD');
            $t->decimal('ves_exchange_rate', 12, 2)->default(50);
            $t->decimal('employee_ves_rate', 12, 2)->nullable();
            $t->string('niche_type')->default('tienda');
            $t->json('features')->nullable();
            $t->boolean('tax_enabled')->default(false);
            $t->decimal('tax_rate', 5, 2)->default(0);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('profiles', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id')->nullable();
            $t->string('full_name')->nullable();
            $t->string('role')->default('admin');
            $t->string('pay_type')->default('percentage');
        });

        Schema::create('clients', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('branch_id')->nullable();
            $t->string('full_name')->nullable();
            $t->string('phone')->nullable();
            $t->timestamps();
        });

        Schema::create('products', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('branch_id')->nullable();
            $t->uuid('category_id')->nullable();
            $t->string('name');
            $t->decimal('unit_cost', 12, 2)->default(0);
            $t->decimal('unit_price', 12, 2)->default(0);
            $t->decimal('unit_price_2', 12, 2)->nullable();
            $t->boolean('tax_exempt')->default(false);
            $t->boolean('active')->default(true);
            $t->boolean('is_sellable')->default(true);
            $t->json('metadata')->nullable();
            $t->timestamps();
        });

        Schema::create('product_variants', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('product_id');
            $t->string('name');
            $t->decimal('unit_cost', 12, 2)->default(0);
            $t->decimal('unit_price', 12, 2)->default(0);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('inventory_locations', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('branch_id')->nullable();
            $t->string('name');
            $t->boolean('is_default')->default(true);
            $t->boolean('active')->default(true);
            $t->json('metadata')->nullable();
            $t->timestamps();
        });

        Schema::create('inventory_stock', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('branch_id')->nullable();
            $t->uuid('location_id');
            $t->uuid('product_id');
            $t->uuid('variant_id')->nullable();
            $t->decimal('quantity', 12, 3)->default(0);
            $t->decimal('reserved_qty', 12, 3)->default(0);
            $t->timestamp('updated_at')->nullable();
        });

        Schema::create('inventory_movements', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('branch_id')->nullable();
            $t->uuid('location_id')->nullable();
            $t->uuid('product_id');
            $t->uuid('variant_id')->nullable();
            $t->string('movement_type');
            $t->decimal('quantity', 12, 3);
            $t->decimal('unit_cost', 12, 2)->default(0);
            $t->string('reference_type')->nullable();
            $t->uuid('reference_id')->nullable();
            $t->string('notes')->nullable();
            $t->uuid('created_by')->nullable();
            $t->decimal('exchange_rate_used', 12, 4)->default(1);
            $t->uuid('client_id')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('transactions', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('branch_id')->nullable();
            $t->uuid('appointment_id')->nullable();
            $t->uuid('employee_id')->nullable();
            $t->decimal('total_amount', 12, 2)->default(0);
            $t->decimal('local_amount', 12, 2)->default(0);
            $t->decimal('employee_amount', 12, 2)->default(0);
            $t->decimal('assistant_amount', 12, 2)->default(0);
            $t->decimal('local_percentage', 6, 2)->default(100);
            $t->decimal('employee_percentage', 6, 2)->default(0);
            $t->decimal('assistant_percentage', 6, 2)->default(0);
            $t->string('method');
            $t->decimal('exchange_rate_used', 12, 4)->default(1);
            $t->json('payments_breakdown')->nullable();
            $t->string('receipt_code')->nullable();
            $t->uuid('created_by')->nullable();
            $t->string('notes')->nullable();
            $t->decimal('tip_amount', 12, 2)->default(0);
            $t->string('tip_currency')->nullable();
            $t->decimal('subtotal_amount', 12, 2)->nullable();
            $t->string('discount_type', 20)->nullable();
            $t->decimal('discount_value', 12, 2)->default(0);
            $t->decimal('discount_amount', 12, 2)->default(0);
            $t->decimal('tax_rate', 5, 2)->default(0);
            $t->decimal('tax_amount', 12, 2)->default(0);
            $t->timestamp('paid_at')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('appointments', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('client_id')->nullable();
        });

        Schema::create('expenses', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('branch_id')->nullable();
            $t->decimal('amount', 12, 2)->default(0);
            $t->date('expense_date')->nullable();
        });

        Schema::create('employee_payments', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('branch_id')->nullable();
            $t->uuid('employee_id')->nullable();
            $t->decimal('amount', 12, 2)->default(0);
            $t->string('type')->default('payment');
            $t->date('payment_date')->nullable();
        });

        Schema::create('supplier_payments', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('branch_id')->nullable();
            $t->decimal('amount', 12, 2)->default(0);
            $t->date('payment_date')->nullable();
        });

        Schema::create('gift_card_payments', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('branch_id')->nullable();
            $t->json('payments_breakdown')->nullable();
            $t->decimal('exchange_rate', 12, 4)->default(1);
            $t->timestamp('paid_at')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('daily_reports', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('branch_id')->nullable();
            $t->uuid('user_id')->nullable();
            $t->date('date');
            $t->decimal('exchange_rate', 12, 4)->default(1);
            $t->decimal('z_report_bs', 12, 2)->default(0);
            $t->decimal('z_report_usd', 12, 2)->default(0);
            $t->decimal('pos_bs', 12, 2)->default(0);
            $t->decimal('pago_movil_bs', 12, 2)->default(0);
            $t->decimal('cash_bs', 12, 2)->default(0);
            $t->decimal('transfer_bs', 12, 2)->default(0);
            $t->decimal('cash_usd', 12, 2)->default(0);
            $t->decimal('zelle_usd', 12, 2)->default(0);
            $t->decimal('binance_usd', 12, 2)->default(0);
            $t->decimal('cashea_usd', 12, 2)->default(0);
            $t->decimal('card_usd', 12, 2)->default(0);
            $t->decimal('gift_card_usd', 12, 2)->default(0);
            $t->decimal('other_usd', 12, 2)->default(0);
            $t->decimal('other_bs', 12, 2)->default(0);
            $t->decimal('credit_bs', 12, 2)->default(0);
            $t->decimal('credit_usd', 12, 2)->default(0);
            $t->decimal('total_bs', 12, 2)->default(0);
            $t->decimal('total_usd', 12, 2)->default(0);
            $t->json('credits_detail')->nullable();
            $t->timestamps();
        });

        Schema::create('credits', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('branch_id')->nullable();
            $t->uuid('client_id')->nullable();
            $t->string('client_name')->nullable();
            $t->string('client_phone')->nullable();
            $t->uuid('transaction_id')->nullable();
            $t->decimal('amount', 12, 2)->default(0);
            $t->string('currency', 10)->default('USD');
            $t->string('status', 20)->default('pending');
            $t->uuid('created_by')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
        });

        (require database_path('migrations/2026_12_13_000004_create_refunds_table.php'))->up();
        (require database_path('migrations/2026_12_13_000005_create_refund_items_table.php'))->up();

        Business::create([
            'id' => self::BIZ_TIENDA,
            'name' => 'Tienda Demo',
            'niche_type' => 'tienda',
            'tax_enabled' => true,
            'tax_rate' => 16.0,
            'ves_exchange_rate' => 50.0,
        ]);

        Business::create([
            'id' => self::BIZ_SALON,
            'name' => 'Salon Demo',
            'niche_type' => 'salon',
            'tax_enabled' => true,
            'tax_rate' => 16.0,
            'ves_exchange_rate' => 50.0,
        ]);

        DB::table('profiles')->insert([
            'id' => self::USER_ID,
            'business_id' => self::BIZ_TIENDA,
            'full_name' => 'Admin Tienda',
            'role' => 'admin',
        ]);

        InventoryLocation::create([
            'id' => self::LOC_ID,
            'business_id' => self::BIZ_TIENDA,
            'name' => 'Principal',
            'is_default' => true,
            'active' => true,
        ]);

        Product::create([
            'id' => self::PROD_A,
            'business_id' => self::BIZ_TIENDA,
            'name' => 'Camisa',
            'unit_cost' => 20.0,
            'unit_price' => 50.0,
            'tax_exempt' => false,
            'active' => true,
            'is_sellable' => true,
        ]);

        Product::create([
            'id' => self::PROD_B,
            'business_id' => self::BIZ_TIENDA,
            'name' => 'Agua',
            'unit_cost' => 10.0,
            'unit_price' => 50.0,
            'tax_exempt' => true,
            'active' => true,
            'is_sellable' => true,
        ]);

        foreach ([self::PROD_A, self::PROD_B] as $pid) {
            InventoryStock::create([
                'id' => Str::uuid()->toString(),
                'business_id' => self::BIZ_TIENDA,
                'location_id' => self::LOC_ID,
                'product_id' => $pid,
                'quantity' => 10,
                'reserved_qty' => 0,
            ]);
        }
    }

    public function test_non_tienda_niche_cannot_apply_iva_in_direct_sale(): void
    {
        $pos = app(PosService::class);
        InventoryLocation::create([
            'id' => Str::uuid()->toString(),
            'business_id' => self::BIZ_SALON,
            'name' => 'Principal',
            'is_default' => true,
            'active' => true,
        ]);
        $prod = Product::create([
            'id' => Str::uuid()->toString(),
            'business_id' => self::BIZ_SALON,
            'name' => 'Shampoo',
            'unit_cost' => 5,
            'unit_price' => 20,
            'active' => true,
            'is_sellable' => true,
        ]);
        InventoryStock::create([
            'id' => Str::uuid()->toString(),
            'business_id' => self::BIZ_SALON,
            'location_id' => InventoryLocation::where('business_id', self::BIZ_SALON)->value('id'),
            'product_id' => $prod->id,
            'quantity' => 5,
            'reserved_qty' => 0,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('El impuesto (IVA) no está habilitado');

        $pos->processDirectSale(
            totalAmount: 23.20,
            method: 'cash',
            products: [['product_id' => $prod->id, 'quantity' => 1, 'unit_cost' => 5, 'name' => 'Shampoo']],
            notes: null,
            exchangeRate: 50,
            paymentsBreakdown: [],
            clientId: null,
            clientNameInput: null,
            clientPhoneInput: null,
            businessId: self::BIZ_SALON,
            branchId: null,
            createdBy: self::USER_ID,
            subtotalAmount: 20.00,
            discountType: null,
            discountValue: 0,
            discountAmount: 0,
            taxRate: 16.0,
            taxAmount: 3.20,
        );
    }

    public function test_direct_sale_persists_discount_and_tax_and_rejects_mismatched_total(): void
    {
        $pos = app(PosService::class);

        // 1x PROD_A ($50, taxable) + 1x PROD_B ($50, exempt) = subtotal $100
        // 10% discount = $10 -> taxable net = $50 - $5 = $45 -> 16% IVA = $7.20 -> total = $97.20
        $txId = $pos->processDirectSale(
            totalAmount: 97.20,
            method: 'cash',
            products: [
                ['product_id' => self::PROD_A, 'quantity' => 1, 'unit_cost' => 20, 'name' => 'Camisa'],
                ['product_id' => self::PROD_B, 'quantity' => 1, 'unit_cost' => 10, 'name' => 'Agua'],
            ],
            notes: null,
            exchangeRate: 50,
            paymentsBreakdown: [['method' => 'cash', 'currency' => 'USD', 'inputAmount' => 97.20, 'amount' => 97.20]],
            clientId: null,
            clientNameInput: null,
            clientPhoneInput: null,
            businessId: self::BIZ_TIENDA,
            branchId: null,
            createdBy: self::USER_ID,
            subtotalAmount: 100.00,
            discountType: 'percent',
            discountValue: 10.0,
            discountAmount: 10.00,
            taxRate: 16.0,
            taxAmount: 7.20,
        );

        $tx = Transaction::findOrFail($txId);
        $this->assertEquals(100.00, $tx->subtotal_amount);
        $this->assertSame('percent', $tx->discount_type);
        $this->assertEquals(10.00, $tx->discount_amount);
        $this->assertEquals(16.00, $tx->tax_rate);
        $this->assertEquals(7.20, $tx->tax_amount);
        $this->assertEquals(97.20, $tx->total_amount);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('El total no coincide');

        $pos->processDirectSale(
            totalAmount: 80.00,
            method: 'cash',
            products: [['product_id' => self::PROD_A, 'quantity' => 1, 'unit_cost' => 20, 'name' => 'Camisa']],
            notes: null,
            exchangeRate: 50,
            paymentsBreakdown: [],
            clientId: null,
            clientNameInput: null,
            clientPhoneInput: null,
            businessId: self::BIZ_TIENDA,
            branchId: null,
            createdBy: self::USER_ID,
            subtotalAmount: 50.00,
            discountType: null,
            discountValue: 0,
            discountAmount: 0,
            taxRate: 16.0,
            taxAmount: 8.00,
        );
    }

    public function test_partial_refund_restocks_selected_items_and_updates_daily_report_and_kpis(): void
    {
        $pos = app(PosService::class);
        $refundService = app(RefundService::class);

        // 2x PROD_A ($100 subtotal), 10% discount ($10), 16% IVA ($14.40) => total $104.40
        $txId = $pos->processDirectSale(
            totalAmount: 104.40,
            method: 'cash',
            products: [['product_id' => self::PROD_A, 'quantity' => 2, 'unit_cost' => 20, 'name' => 'Camisa']],
            notes: null,
            exchangeRate: 50,
            paymentsBreakdown: [['method' => 'cash', 'currency' => 'USD', 'inputAmount' => 104.40, 'amount' => 104.40]],
            clientId: null,
            clientNameInput: null,
            clientPhoneInput: null,
            businessId: self::BIZ_TIENDA,
            branchId: null,
            createdBy: self::USER_ID,
            subtotalAmount: 100.00,
            discountType: 'percent',
            discountValue: 10.0,
            discountAmount: 10.00,
            taxRate: 16.0,
            taxAmount: 14.40,
        );

        $this->assertEquals(8.0, (float) InventoryStock::where('product_id', self::PROD_A)->value('quantity'));

        // Devolver 1 unidad con reingreso a stock (la mitad de la factura: subtotal $50, desc -$5, IVA +$7.20 => $52.20)
        $refund1 = $refundService->create(self::BIZ_TIENDA, $txId, [
            'items' => [['product_id' => self::PROD_A, 'variant_id' => null, 'quantity' => 1, 'restock' => true]],
            'refund_method' => 'cash',
            'currency' => 'USD',
            'reason' => 'Talla incorrecta',
        ], self::USER_ID);

        $this->assertEquals(50.00, $refund1->subtotal_refunded);
        $this->assertEquals(5.00, $refund1->discount_reversed);
        $this->assertEquals(7.20, $refund1->tax_reversed);
        $this->assertEquals(52.20, $refund1->total_refunded);
        $this->assertEquals(9.0, (float) InventoryStock::where('product_id', self::PROD_A)->value('quantity'));

        // Devolver la 2.a unidad SIN reingreso a stock (producto dañado), reembolsado en Zelle
        $refund2 = $refundService->create(self::BIZ_TIENDA, $txId, [
            'items' => [['product_id' => self::PROD_A, 'variant_id' => null, 'quantity' => 1, 'restock' => false]],
            'refund_method' => 'zelle',
            'currency' => 'USD',
            'reason' => 'Dañado',
        ], self::USER_ID);

        $this->assertEquals(52.20, $refund2->total_refunded);
        $this->assertEquals(9.0, (float) InventoryStock::where('product_id', self::PROD_A)->value('quantity'));

        // Daily report summary subtracts each refund from its chosen refund_method
        $today = now('UTC')->toDateString();
        $summary = app(DailyReportPosSummaryService::class)->summarize(self::BIZ_TIENDA, $today);
        $this->assertEquals(52.20, $summary['fields']['cash_usd']); // 104.40 - 52.20
        $this->assertEquals(-52.20, $summary['fields']['zelle_usd']);
        $this->assertEquals(104.40, $summary['meta']['refunds_total']);

        // KPIs subtract refunds and restocked COGS ($20 from refund1 only)
        $kpis = app(FinancialSummaryService::class)->getKPIs(self::BIZ_TIENDA, $today . ' 00:00:00', $today . ' 23:59:59');
        $this->assertEquals(0.00, $kpis['total_income']); // 104.40 - 104.40
        $this->assertEquals(20.00, $kpis['total_cogs']);  // 40 sold - 20 restocked
        $this->assertEquals(104.40, $kpis['total_refunds']);
        $this->assertEquals(10.00, $kpis['total_discounts']);
        $this->assertEquals(14.40, $kpis['total_tax_collected']);

        // Attempt to refund again exceeds remaining qty (0)
        $this->expectException(RuntimeException::class);
        $refundService->create(self::BIZ_TIENDA, $txId, [
            'items' => [['product_id' => self::PROD_A, 'variant_id' => null, 'quantity' => 1, 'restock' => true]],
            'refund_method' => 'cash',
            'currency' => 'USD',
        ], self::USER_ID);
    }

    public function test_refund_rejects_unpaid_credit_transaction(): void
    {
        $pos = app(PosService::class);
        $refundService = app(RefundService::class);

        $txId = $pos->processDirectSale(
            totalAmount: 50.00,
            method: 'credito',
            products: [['product_id' => self::PROD_A, 'quantity' => 1, 'unit_cost' => 20, 'name' => 'Camisa']],
            notes: null,
            exchangeRate: 50,
            paymentsBreakdown: [],
            clientId: null,
            clientNameInput: 'Cliente Crédito',
            clientPhoneInput: '04141234567',
            businessId: self::BIZ_TIENDA,
            branchId: null,
            createdBy: self::USER_ID,
        );

        $this->expectException(RuntimeException::class);
        $refundService->create(self::BIZ_TIENDA, $txId, [
            'items' => [['product_id' => self::PROD_A, 'variant_id' => null, 'quantity' => 1, 'restock' => true]],
            'refund_method' => 'cash',
            'currency' => 'USD',
        ], self::USER_ID);
    }
}
