<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\InventoryLocation;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Refund;
use App\Models\Transaction;
use App\Services\DailyReportPosSummaryService;
use App\Services\ExchangeService;
use App\Services\FinancialSummaryService;
use App\Services\PosService;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class RetailExchangeTest extends TestCase
{
    private const BIZ_TIENDA = '11111111-1111-4111-8111-111111111111';
    private const USER_ID = '22222222-2222-4222-8222-222222222222';
    private const LOC_ID = '33333333-3333-4333-8333-333333333333';
    private const PROD_SHIRT = '44444444-4444-4444-8444-444444444441';
    private const VAR_M = '55555555-5555-4555-8555-555555555551';
    private const VAR_L = '55555555-5555-4555-8555-555555555552';
    private const PROD_JACKET = '44444444-4444-4444-8444-444444444442';
    private const PROD_CAP = '44444444-4444-4444-8444-444444444443';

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

        Schema::create('users', function ($t) {
            $t->uuid('id')->primary();
            $t->string('name')->nullable();
        });

        Schema::create('clients', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->string('full_name')->nullable();
        });

        Schema::create('appointments', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('client_id')->nullable();
            $t->uuid('employee_id')->nullable();
        });

        Schema::create('products', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('branch_id')->nullable();
            $t->string('name');
            $t->decimal('unit_cost', 12, 2)->default(0);
            $t->decimal('unit_price', 12, 2)->default(0);
            $t->boolean('tax_exempt')->default(false);
            $t->boolean('active')->default(true);
            $t->boolean('is_sellable')->default(true);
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
            $t->decimal('subtotal_amount', 12, 2)->nullable();
            $t->string('discount_type', 20)->nullable();
            $t->decimal('discount_value', 12, 2)->default(0);
            $t->decimal('discount_amount', 12, 2)->default(0);
            $t->decimal('tax_rate', 5, 2)->default(0);
            $t->decimal('tax_amount', 12, 2)->default(0);
            $t->timestamp('paid_at')->nullable();
            $t->timestamp('created_at')->nullable();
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

        Schema::create('refunds', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('branch_id')->nullable();
            $t->uuid('transaction_id');
            $t->string('reason', 500)->nullable();
            $t->string('refund_method', 50);
            $t->string('currency', 10)->default('USD');
            $t->decimal('exchange_rate_used', 12, 4)->default(1);
            $t->decimal('subtotal_refunded', 12, 2)->default(0);
            $t->decimal('discount_reversed', 12, 2)->default(0);
            $t->decimal('tax_reversed', 12, 2)->default(0);
            $t->decimal('total_refunded', 12, 2)->default(0);
            $t->uuid('created_by')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('refund_items', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('refund_id');
            $t->uuid('product_id');
            $t->uuid('variant_id')->nullable();
            $t->decimal('quantity', 10, 3);
            $t->decimal('unit_price', 12, 2);
            $t->decimal('unit_cost', 12, 2)->default(0);
            $t->boolean('restock')->default(true);
            $t->decimal('line_amount', 12, 2);
        });

        Schema::create('exchanges', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('branch_id')->nullable();
            $t->uuid('original_transaction_id');
            $t->uuid('difference_transaction_id')->nullable();
            $t->uuid('difference_refund_id')->nullable();
            $t->string('direction', 20)->default('even');
            $t->decimal('returned_subtotal', 12, 2)->default(0);
            $t->decimal('returned_discount_reversed', 12, 2)->default(0);
            $t->decimal('returned_tax_reversed', 12, 2)->default(0);
            $t->decimal('returned_total', 12, 2)->default(0);
            $t->decimal('new_subtotal', 12, 2)->default(0);
            $t->decimal('new_tax_rate', 5, 2)->default(0);
            $t->decimal('new_tax_amount', 12, 2)->default(0);
            $t->decimal('new_total', 12, 2)->default(0);
            $t->decimal('difference_amount', 12, 2)->default(0);
            $t->string('payment_method', 50)->nullable();
            $t->string('currency', 10)->default('USD');
            $t->decimal('exchange_rate_used', 12, 4)->default(1);
            $t->string('reason', 500)->nullable();
            $t->uuid('created_by')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('exchange_items', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('exchange_id');
            $t->string('direction', 12);
            $t->uuid('product_id');
            $t->uuid('variant_id')->nullable();
            $t->decimal('quantity', 10, 3);
            $t->decimal('unit_price', 12, 2);
            $t->decimal('unit_cost', 12, 2)->default(0);
            $t->boolean('restock')->default(true);
            $t->decimal('line_amount', 12, 2);
        });

        Business::create([
            'id' => self::BIZ_TIENDA,
            'name' => 'Boutique Test',
            'niche_type' => 'tienda',
            'tax_enabled' => false,
            'tax_rate' => 0,
            'ves_exchange_rate' => 50,
            'active' => true,
        ]);

        InventoryLocation::create([
            'id' => self::LOC_ID,
            'business_id' => self::BIZ_TIENDA,
            'name' => 'Principal',
            'is_default' => true,
            'active' => true,
        ]);

        Product::create(['id' => self::PROD_SHIRT, 'business_id' => self::BIZ_TIENDA, 'name' => 'Camisa', 'unit_cost' => 10, 'unit_price' => 25, 'active' => true, 'is_sellable' => true]);
        ProductVariant::create(['id' => self::VAR_M, 'product_id' => self::PROD_SHIRT, 'name' => 'Talla M', 'unit_cost' => 10, 'unit_price' => 25, 'active' => true]);
        ProductVariant::create(['id' => self::VAR_L, 'product_id' => self::PROD_SHIRT, 'name' => 'Talla L', 'unit_cost' => 10, 'unit_price' => 25, 'active' => true]);

        Product::create(['id' => self::PROD_JACKET, 'business_id' => self::BIZ_TIENDA, 'name' => 'Chaqueta', 'unit_cost' => 18, 'unit_price' => 40, 'active' => true, 'is_sellable' => true]);
        Product::create(['id' => self::PROD_CAP, 'business_id' => self::BIZ_TIENDA, 'name' => 'Gorra', 'unit_cost' => 4, 'unit_price' => 15, 'active' => true, 'is_sellable' => true]);

        InventoryStock::create(['id' => '66666666-6666-4666-8666-666666666661', 'business_id' => self::BIZ_TIENDA, 'location_id' => self::LOC_ID, 'product_id' => self::PROD_SHIRT, 'variant_id' => self::VAR_M, 'quantity' => 5, 'reserved_qty' => 0]);
        InventoryStock::create(['id' => '66666666-6666-4666-8666-666666666662', 'business_id' => self::BIZ_TIENDA, 'location_id' => self::LOC_ID, 'product_id' => self::PROD_SHIRT, 'variant_id' => self::VAR_L, 'quantity' => 3, 'reserved_qty' => 0]);
        InventoryStock::create(['id' => '66666666-6666-4666-8666-666666666663', 'business_id' => self::BIZ_TIENDA, 'location_id' => self::LOC_ID, 'product_id' => self::PROD_JACKET, 'variant_id' => null, 'quantity' => 2, 'reserved_qty' => 0]);
        InventoryStock::create(['id' => '66666666-6666-4666-8666-666666666664', 'business_id' => self::BIZ_TIENDA, 'location_id' => self::LOC_ID, 'product_id' => self::PROD_CAP, 'variant_id' => null, 'quantity' => 4, 'reserved_qty' => 0]);
    }

    private function sellShirtM(): string
    {
        return app(PosService::class)->processDirectSale(
            totalAmount: 25.00,
            method: 'cash',
            products: [['product_id' => self::PROD_SHIRT, 'variant_id' => self::VAR_M, 'quantity' => 1, 'unit_cost' => 10, 'name' => 'Camisa (M)']],
            notes: null,
            exchangeRate: 50,
            paymentsBreakdown: [['method' => 'cash', 'currency' => 'USD', 'inputAmount' => 25.00, 'amount' => 25.00]],
            clientId: null,
            clientNameInput: 'Cliente Demo',
            clientPhoneInput: null,
            businessId: self::BIZ_TIENDA,
            branchId: null,
            createdBy: self::USER_ID,
            subtotalAmount: 25.00,
        );
    }

    public function test_even_size_exchange_swaps_stock_without_extra_payment_or_polluting_product_sales(): void
    {
        $txId = $this->sellShirtM();
        $ex = app(ExchangeService::class)->create(self::BIZ_TIENDA, $txId, [
            'returned_items' => [['product_id' => self::PROD_SHIRT, 'variant_id' => self::VAR_M, 'quantity' => 1, 'restock' => true]],
            'new_items' => [['product_id' => self::PROD_SHIRT, 'variant_id' => self::VAR_L, 'quantity' => 1]],
            'reason' => 'Cambio talla M por L',
        ], self::USER_ID);

        $this->assertSame('even', $ex->direction);
        $this->assertEquals(0.0, $ex->difference_amount);
        $this->assertNull($ex->difference_transaction_id);
        $this->assertNull($ex->difference_refund_id);
        $this->assertEquals(5.0, (float) InventoryStock::where('variant_id', self::VAR_M)->value('quantity'));
        $this->assertEquals(2.0, (float) InventoryStock::where('variant_id', self::VAR_L)->value('quantity'));
        $this->assertSame(1, Transaction::count());
        $this->assertSame(0, Refund::count());

        $today = now('UTC')->toDateString();
        $kpis = app(FinancialSummaryService::class)->getKPIs(self::BIZ_TIENDA, "{$today} 00:00:00", "{$today} 23:59:59");
        $this->assertEquals(25.00, $kpis['total_income']);
        $this->assertEquals(10.00, $kpis['total_cogs']);

        $sales = app(FinancialSummaryService::class)->getProductSales(self::BIZ_TIENDA, "{$today} 00:00:00", "{$today} 23:59:59");
        $this->assertCount(1, $sales);
    }

    public function test_upgrade_exchange_creates_difference_transaction_and_updates_daily_report_and_kpis(): void
    {
        $txId = $this->sellShirtM();
        $ex = app(ExchangeService::class)->create(self::BIZ_TIENDA, $txId, [
            'returned_items' => [['product_id' => self::PROD_SHIRT, 'variant_id' => self::VAR_M, 'quantity' => 1, 'restock' => true]],
            'new_items' => [['product_id' => self::PROD_JACKET, 'variant_id' => null, 'quantity' => 1]],
            'payment_method' => 'zelle',
            'currency' => 'USD',
        ], self::USER_ID);

        $this->assertSame('customer_pays', $ex->direction);
        $this->assertEquals(15.00, $ex->difference_amount);
        $this->assertNotNull($ex->difference_transaction_id);

        $today = now('UTC')->toDateString();
        $summary = app(DailyReportPosSummaryService::class)->summarize(self::BIZ_TIENDA, $today);
        $this->assertEquals(25.00, $summary['fields']['cash_usd']);
        $this->assertEquals(15.00, $summary['fields']['zelle_usd']);

        $kpis = app(FinancialSummaryService::class)->getKPIs(self::BIZ_TIENDA, "{$today} 00:00:00", "{$today} 23:59:59");
        $this->assertEquals(40.00, $kpis['total_income']);
        $this->assertEquals(18.00, $kpis['total_cogs']);
    }

    public function test_downgrade_exchange_creates_difference_refund_and_prevents_double_exchange(): void
    {
        $txId = $this->sellShirtM();
        $service = app(ExchangeService::class);
        $ex = $service->create(self::BIZ_TIENDA, $txId, [
            'returned_items' => [['product_id' => self::PROD_SHIRT, 'variant_id' => self::VAR_M, 'quantity' => 1, 'restock' => true]],
            'new_items' => [['product_id' => self::PROD_CAP, 'variant_id' => null, 'quantity' => 1]],
            'payment_method' => 'cash',
            'currency' => 'USD',
        ], self::USER_ID);

        $this->assertSame('store_refunds', $ex->direction);
        $this->assertEquals(10.00, $ex->difference_amount);
        $this->assertNotNull($ex->difference_refund_id);

        $today = now('UTC')->toDateString();
        $summary = app(DailyReportPosSummaryService::class)->summarize(self::BIZ_TIENDA, $today);
        $this->assertEquals(15.00, $summary['fields']['cash_usd']);

        $kpis = app(FinancialSummaryService::class)->getKPIs(self::BIZ_TIENDA, "{$today} 00:00:00", "{$today} 23:59:59");
        $this->assertEquals(15.00, $kpis['total_income']);
        $this->assertEquals(4.00, $kpis['total_cogs']);

        $this->expectException(RuntimeException::class);
        $service->create(self::BIZ_TIENDA, $txId, [
            'returned_items' => [['product_id' => self::PROD_SHIRT, 'variant_id' => self::VAR_M, 'quantity' => 1, 'restock' => true]],
            'new_items' => [['product_id' => self::PROD_CAP, 'variant_id' => null, 'quantity' => 1]],
        ], self::USER_ID);
    }

    public function test_exchange_rolls_back_when_new_item_lacks_stock(): void
    {
        $txId = $this->sellShirtM();
        InventoryStock::where('product_id', self::PROD_JACKET)->update(['quantity' => 0]);

        try {
            app(ExchangeService::class)->create(self::BIZ_TIENDA, $txId, [
                'returned_items' => [['product_id' => self::PROD_SHIRT, 'variant_id' => self::VAR_M, 'quantity' => 1, 'restock' => true]],
                'new_items' => [['product_id' => self::PROD_JACKET, 'variant_id' => null, 'quantity' => 1]],
                'payment_method' => 'cash',
                'currency' => 'USD',
            ], self::USER_ID);
            $this->fail('Debió fallar por falta de stock');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Stock insuficiente', $e->getMessage());
        }

        // La unidad devuelta NO debe haberse reingresado ni debe quedar exchange creado
        $this->assertEquals(4.0, (float) InventoryStock::where('variant_id', self::VAR_M)->value('quantity'));
        $this->assertSame(0, \App\Models\Exchange::count());
    }
}
