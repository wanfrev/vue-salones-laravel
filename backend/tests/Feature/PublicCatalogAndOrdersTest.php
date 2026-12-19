<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\CatalogOrder;
use App\Models\InventoryLocation;
use App\Models\InventoryStock;
use App\Models\Notification;
use App\Models\Product;
use App\Models\Profile;
use App\Services\CatalogOrderService;
use App\Services\PosService;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class PublicCatalogAndOrdersTest extends TestCase
{
    private const BIZ_TIENDA = 'aaaaaaaa-1111-4111-8111-111111111111';
    private const BIZ_SALON = 'bbbbbbbb-2222-4222-8222-222222222222';
    private const ADMIN_ID = 'cccccccc-3333-4333-8333-333333333333';
    private const LOC_ID = 'dddddddd-4444-4444-8444-444444444444';
    private const PROD_VISIBLE = 'eeeeeeee-5555-4555-8555-555555555551';
    private const PROD_HIDDEN = 'eeeeeeee-5555-4555-8555-555555555552';

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropAllTables();

        Schema::create('businesses', function ($t) {
            $t->uuid('id')->primary();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('phone')->nullable();
            $t->string('address')->nullable();
            $t->string('timezone')->default('UTC');
            $t->string('currency')->default('USD');
            $t->decimal('ves_exchange_rate', 12, 2)->default(50);
            $t->string('niche_type')->default('tienda');
            $t->json('features')->nullable();
            $t->json('theme_config')->nullable();
            $t->boolean('multi_branch_enabled')->default(false);
            $t->boolean('tax_enabled')->default(true);
            $t->decimal('tax_rate', 5, 2)->default(16);
            $t->boolean('catalog_enabled')->default(true);
            $t->json('catalog_config')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('branches', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->string('name');
            $t->string('address')->nullable();
            $t->string('phone')->nullable();
            $t->decimal('ves_exchange_rate', 12, 2)->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('profiles', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id')->nullable();
            $t->uuid('branch_id')->nullable();
            $t->string('full_name')->nullable();
            $t->string('role')->default('admin');
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('clients', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('branch_id')->nullable();
            $t->string('full_name')->nullable();
            $t->string('phone')->nullable();
            $t->timestamps();
        });

        Schema::create('product_categories', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->string('name');
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('products', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('branch_id')->nullable();
            $t->uuid('category_id')->nullable();
            $t->string('name');
            $t->text('description')->nullable();
            $t->string('unit')->default('unidad');
            $t->decimal('unit_cost', 12, 2)->default(0);
            $t->decimal('unit_price', 12, 2)->default(0);
            $t->decimal('unit_price_2', 12, 2)->nullable();
            $t->boolean('tax_exempt')->default(false);
            $t->boolean('show_in_public_catalog')->default(false);
            $t->string('image_path')->nullable();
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

        Schema::create('notifications', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('branch_id')->nullable();
            $t->uuid('profile_id');
            $t->string('type');
            $t->string('title');
            $t->text('message')->nullable();
            $t->uuid('appointment_id')->nullable();
            $t->string('client_name')->nullable();
            $t->string('client_phone')->nullable();
            $t->string('service_name')->nullable();
            $t->string('appointment_time')->nullable();
            $t->json('metadata')->nullable();
            $t->boolean('is_read')->default(false);
            $t->timestamp('read_at')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('catalog_orders', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('branch_id')->nullable();
            $t->string('order_code', 32);
            $t->string('status', 24)->default('pending');
            $t->boolean('stock_reserved')->default(false);
            $t->string('customer_name', 200);
            $t->string('customer_phone', 50);
            $t->string('delivery_type', 20)->default('pickup');
            $t->string('delivery_address', 500)->nullable();
            $t->string('payment_method_hint', 50)->nullable();
            $t->text('notes')->nullable();
            $t->decimal('subtotal_amount', 12, 2)->default(0);
            $t->decimal('tax_rate', 5, 2)->default(0);
            $t->decimal('tax_amount', 12, 2)->default(0);
            $t->decimal('total_amount', 12, 2)->default(0);
            $t->decimal('exchange_rate_used', 12, 4)->default(1);
            $t->uuid('transaction_id')->nullable();
            $t->uuid('client_id')->nullable();
            $t->uuid('confirmed_by')->nullable();
            $t->timestamp('confirmed_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->string('cancel_reason', 300)->nullable();
            $t->timestamps();
        });

        Schema::create('catalog_order_items', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('order_id');
            $t->uuid('product_id');
            $t->uuid('variant_id')->nullable();
            $t->string('product_name', 255);
            $t->string('variant_name', 255)->nullable();
            $t->decimal('quantity', 10, 3);
            $t->decimal('unit_price', 12, 2);
            $t->decimal('unit_cost', 12, 2)->default(0);
            $t->boolean('tax_exempt')->default(false);
            $t->decimal('line_subtotal', 12, 2);
        });

        Business::create([
            'id' => self::BIZ_TIENDA,
            'name' => 'Mi Tienda',
            'slug' => 'mi-tienda',
            'niche_type' => 'tienda',
            'tax_enabled' => true,
            'tax_rate' => 16,
            'catalog_enabled' => true,
            'ves_exchange_rate' => 50,
            'active' => true,
        ]);

        Business::create([
            'id' => self::BIZ_SALON,
            'name' => 'Salon X',
            'slug' => 'salon-x',
            'niche_type' => 'salon',
            'catalog_enabled' => true,
            'active' => true,
        ]);

        Profile::create([
            'id' => self::ADMIN_ID,
            'business_id' => self::BIZ_TIENDA,
            'full_name' => 'Dueño Tienda',
            'role' => 'admin',
            'active' => true,
        ]);

        InventoryLocation::create([
            'id' => self::LOC_ID,
            'business_id' => self::BIZ_TIENDA,
            'name' => 'Principal',
            'is_default' => true,
            'active' => true,
        ]);

        Product::create([
            'id' => self::PROD_VISIBLE,
            'business_id' => self::BIZ_TIENDA,
            'name' => 'Camisa Lino',
            'unit' => 'unidad',
            'unit_cost' => 12,
            'unit_price' => 25,
            'tax_exempt' => false,
            'show_in_public_catalog' => true,
            'active' => true,
            'is_sellable' => true,
        ]);

        Product::create([
            'id' => self::PROD_HIDDEN,
            'business_id' => self::BIZ_TIENDA,
            'name' => 'Producto Interno',
            'unit' => 'unidad',
            'unit_cost' => 5,
            'unit_price' => 10,
            'show_in_public_catalog' => false,
            'active' => true,
            'is_sellable' => true,
        ]);

        InventoryStock::create([
            'id' => 'ffffffff-6666-4666-8666-666666666661',
            'business_id' => self::BIZ_TIENDA,
            'location_id' => self::LOC_ID,
            'product_id' => self::PROD_VISIBLE,
            'quantity' => 5,
            'reserved_qty' => 0,
        ]);
    }

    public function test_non_tienda_business_cannot_expose_public_catalog(): void
    {
        $service = app(CatalogOrderService::class);
        $this->expectException(NotFoundHttpException::class);
        $service->getPublicCatalog('salon-x');
    }

    public function test_public_catalog_only_lists_visible_products(): void
    {
        $service = app(CatalogOrderService::class);
        $catalog = $service->getPublicCatalog('mi-tienda');

        $this->assertCount(1, $catalog['products']);
        $this->assertSame(self::PROD_VISIBLE, $catalog['products'][0]['id']);
        $this->assertTrue($catalog['products'][0]['in_stock']);
    }

    public function test_public_catalog_exposes_brand_urls_without_internal_paths(): void
    {
        $biz = Business::findOrFail(self::BIZ_TIENDA);
        $biz->update([
            'catalog_config' => [
                'brand_color' => '#9a4d34',
                'theme_mode' => 'dark',
                'layout_mode' => 'list',
                'instagram_handle' => '@mi_tienda',
                'business_hours' => 'Lun-Sáb 9am-7pm',
                'logo_path' => 'business-catalog/test/logo.png',
                'logo_updated_at' => 1700000001,
                'banner_path' => 'business-catalog/test/banner.jpg',
                'banner_updated_at' => 1700000002,
            ],
        ]);

        $catalog = app(CatalogOrderService::class)->getPublicCatalog('mi-tienda');

        $this->assertSame('/public/catalog/mi-tienda/media/logo?v=1700000001', $catalog['business']['logo_url']);
        $this->assertSame('/public/catalog/mi-tienda/media/banner?v=1700000002', $catalog['business']['banner_url']);
        $this->assertSame('#9a4d34', $catalog['business']['catalog_config']['brand_color']);
        $this->assertSame('list', $catalog['business']['catalog_config']['layout_mode']);
        $this->assertArrayNotHasKey('logo_path', $catalog['business']['catalog_config']);
        $this->assertArrayNotHasKey('banner_path', $catalog['business']['catalog_config']);
    }

    public function test_order_lifecycle_reserves_on_confirm_releases_on_cancel_and_completes_on_pos(): void
    {
        $orders = app(CatalogOrderService::class);
        $pos = app(PosService::class);

        // 1. Cliente envía pedido: NO bloquea stock todavía, genera PED-0001 y notifica al admin
        $order1 = $orders->createPublicOrder('mi-tienda', [
            'customer_name' => 'Carlos Ruiz',
            'customer_phone' => '04141112233',
            'delivery_type' => 'pickup',
            'items' => [
                ['product_id' => self::PROD_VISIBLE, 'variant_id' => null, 'quantity' => 2],
            ],
        ]);

        $this->assertSame('PED-0001', $order1->order_code);
        $this->assertSame('pending', $order1->status);
        $this->assertFalse($order1->stock_reserved);
        $this->assertEquals(50.00, $order1->subtotal_amount);
        $this->assertEquals(8.00, $order1->tax_amount);
        $this->assertEquals(58.00, $order1->total_amount);
        $this->assertEquals(0.0, (float) InventoryStock::where('product_id', self::PROD_VISIBLE)->value('reserved_qty'));
        $this->assertSame(1, Notification::where('business_id', self::BIZ_TIENDA)->where('type', 'new_catalog_order')->count());

        // 2. Confirmar / apartar stock reserva 2 unidades
        $confirmed = $orders->confirm($order1->id, self::BIZ_TIENDA, self::ADMIN_ID);
        $this->assertSame('confirmed', $confirmed->status);
        $this->assertTrue($confirmed->stock_reserved);
        $this->assertEquals(2.0, (float) InventoryStock::where('product_id', self::PROD_VISIBLE)->value('reserved_qty'));

        // 3. Cancelar un pedido confirmado libera el stock reservado
        $cancelled = $orders->cancel($order1->id, self::BIZ_TIENDA, 'Cliente desistió');
        $this->assertSame('cancelled', $cancelled->status);
        $this->assertFalse($cancelled->stock_reserved);
        $this->assertEquals(0.0, (float) InventoryStock::where('product_id', self::PROD_VISIBLE)->value('reserved_qty'));

        // 4. Segundo pedido confirmado y cobrado en POS: libera reserva, descuenta stock real y marca completed
        $order2 = $orders->createPublicOrder('mi-tienda', [
            'customer_name' => 'Laura Gómez',
            'customer_phone' => '04129998877',
            'delivery_type' => 'delivery',
            'delivery_address' => 'Centro',
            'items' => [
                ['product_id' => self::PROD_VISIBLE, 'variant_id' => null, 'quantity' => 3],
            ],
        ]);
        $this->assertSame('PED-0002', $order2->order_code);
        $orders->confirm($order2->id, self::BIZ_TIENDA, self::ADMIN_ID);
        $this->assertEquals(3.0, (float) InventoryStock::where('product_id', self::PROD_VISIBLE)->value('reserved_qty'));

        $txId = $pos->processDirectSale(
            totalAmount: 87.00,
            method: 'cash',
            products: [['product_id' => self::PROD_VISIBLE, 'quantity' => 3, 'unit_cost' => 12, 'name' => 'Camisa Lino']],
            notes: 'Pedido PED-0002',
            exchangeRate: 50,
            paymentsBreakdown: [['method' => 'cash', 'currency' => 'USD', 'inputAmount' => 87.00, 'amount' => 87.00]],
            clientId: null,
            clientNameInput: 'Laura Gómez',
            clientPhoneInput: '04129998877',
            businessId: self::BIZ_TIENDA,
            branchId: null,
            createdBy: self::ADMIN_ID,
            subtotalAmount: 75.00,
            taxRate: 16.0,
            taxAmount: 12.00,
            catalogOrderId: $order2->id,
        );

        $freshOrder = CatalogOrder::find($order2->id);
        $this->assertSame('completed', $freshOrder->status);
        $this->assertFalse($freshOrder->stock_reserved);
        $this->assertSame($txId, $freshOrder->transaction_id);

        $stock = InventoryStock::where('product_id', self::PROD_VISIBLE)->first();
        $this->assertEquals(2.0, (float) $stock->quantity);
        $this->assertEquals(0.0, (float) $stock->reserved_qty);

        // 5. Intentar cobrar de nuevo el mismo pedido lanza error
        $this->expectException(RuntimeException::class);
        $pos->processDirectSale(
            totalAmount: 87.00,
            method: 'cash',
            products: [['product_id' => self::PROD_VISIBLE, 'quantity' => 1, 'unit_cost' => 12, 'name' => 'Camisa Lino']],
            notes: null,
            exchangeRate: 50,
            paymentsBreakdown: [],
            clientId: null,
            clientNameInput: null,
            clientPhoneInput: null,
            businessId: self::BIZ_TIENDA,
            branchId: null,
            createdBy: self::ADMIN_ID,
            catalogOrderId: $order2->id,
        );
    }
}
