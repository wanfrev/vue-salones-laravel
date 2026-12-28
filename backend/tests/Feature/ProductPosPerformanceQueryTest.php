<?php

namespace Tests\Feature;

use App\Services\InventoryService;
use App\Services\PosService;
use App\Services\ProductService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProductPosPerformanceQueryTest extends TestCase
{
    private const BIZ = 'biz-1';
    private const OTHER_BIZ = 'biz-2';

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropAllTables();
        Schema::create('product_categories', function ($t) {
            $t->string('id')->primary();
            $t->string('business_id');
            $t->string('branch_id')->nullable();
            $t->string('name');
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('products', function ($t) {
            $t->string('id')->primary();
            $t->string('business_id');
            $t->string('branch_id')->nullable();
            $t->string('category_id')->nullable();
            $t->string('name');
            $t->text('description')->nullable();
            $t->string('sku')->nullable();
            $t->string('barcode')->nullable();
            $t->string('unit')->default('unit');
            $t->decimal('unit_cost', 12, 2)->default(0);
            $t->decimal('unit_price', 12, 2)->default(0);
            $t->decimal('unit_price_2', 12, 2)->nullable();
            $t->decimal('reorder_point', 12, 2)->default(0);
            $t->boolean('active')->default(true);
            $t->boolean('is_sellable')->default(true);
            $t->boolean('tax_exempt')->default(false);
            $t->boolean('show_in_public_catalog')->default(false);
            $t->string('image_path')->nullable();
            $t->text('metadata')->nullable();
            $t->timestamps();
        });
        Schema::create('product_variants', function ($t) {
            $t->string('id')->primary();
            $t->string('product_id');
            $t->string('branch_id')->nullable();
            $t->string('name');
            $t->string('sku')->nullable();
            $t->string('barcode')->nullable();
            $t->decimal('unit_cost', 12, 2)->default(0);
            $t->decimal('unit_price', 12, 2)->default(0);
            $t->text('metadata')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('inventory_stock', function ($t) {
            $t->string('id')->primary();
            $t->string('business_id');
            $t->string('branch_id')->nullable();
            $t->string('location_id')->default('loc-1');
            $t->string('product_id');
            $t->string('variant_id')->nullable();
            $t->decimal('quantity', 12, 2)->default(0);
            $t->decimal('reserved_qty', 12, 2)->default(0);
            $t->timestamps();
        });

        DB::table('product_categories')->insert([
            ['id' => 'cat-1', 'business_id' => self::BIZ, 'branch_id' => 'br-a', 'name' => 'Ropa'],
        ]);
        DB::table('products')->insert([
            ['id' => 'p-1', 'business_id' => self::BIZ, 'branch_id' => 'br-a', 'category_id' => 'cat-1', 'name' => 'Camisa', 'active' => true, 'is_sellable' => true, 'unit_cost' => 10, 'unit_price' => 25],
            ['id' => 'p-2', 'business_id' => self::BIZ, 'branch_id' => null, 'category_id' => null, 'name' => 'Global', 'active' => true, 'is_sellable' => true, 'unit_cost' => 5, 'unit_price' => 12],
            ['id' => 'p-inactive', 'business_id' => self::BIZ, 'branch_id' => 'br-a', 'category_id' => 'cat-1', 'name' => 'Inactivo', 'active' => false, 'is_sellable' => true, 'unit_cost' => 5, 'unit_price' => 10],
            ['id' => 'p-nosell', 'business_id' => self::BIZ, 'branch_id' => 'br-a', 'category_id' => 'cat-1', 'name' => 'Insumo', 'active' => true, 'is_sellable' => false, 'unit_cost' => 5, 'unit_price' => 10],
            ['id' => 'p-br-b', 'business_id' => self::BIZ, 'branch_id' => 'br-b', 'category_id' => 'cat-1', 'name' => 'Solo B', 'active' => true, 'is_sellable' => true, 'unit_cost' => 5, 'unit_price' => 10],
            ['id' => 'p-other', 'business_id' => self::OTHER_BIZ, 'branch_id' => 'br-a', 'category_id' => null, 'name' => 'Otro Negocio', 'active' => true, 'is_sellable' => true, 'unit_cost' => 5, 'unit_price' => 10],
        ]);
        DB::table('product_variants')->insert([
            ['id' => 'v-1', 'product_id' => 'p-1', 'branch_id' => 'br-a', 'name' => 'Talla M', 'sku' => 'CAM-M', 'barcode' => '111', 'unit_cost' => 10, 'unit_price' => 25, 'active' => true],
            ['id' => 'v-2', 'product_id' => 'p-1', 'branch_id' => 'br-a', 'name' => 'Talla L', 'sku' => 'CAM-L', 'barcode' => '222', 'unit_cost' => 10, 'unit_price' => 26, 'active' => true],
            ['id' => 'v-off', 'product_id' => 'p-1', 'branch_id' => 'br-a', 'name' => 'Inactiva', 'sku' => 'CAM-X', 'barcode' => '333', 'unit_cost' => 10, 'unit_price' => 26, 'active' => false],
        ]);
        DB::table('inventory_stock')->insert([
            ['id' => 's-1', 'business_id' => self::BIZ, 'branch_id' => 'br-a', 'product_id' => 'p-1', 'variant_id' => 'v-1', 'quantity' => 10, 'reserved_qty' => 2],
            ['id' => 's-2', 'business_id' => self::BIZ, 'branch_id' => 'br-a', 'product_id' => 'p-1', 'variant_id' => 'v-2', 'quantity' => 4, 'reserved_qty' => 1],
            ['id' => 's-3', 'business_id' => self::BIZ, 'branch_id' => null, 'product_id' => 'p-2', 'variant_id' => null, 'quantity' => 7, 'reserved_qty' => 0],
            ['id' => 's-br-b', 'business_id' => self::BIZ, 'branch_id' => 'br-b', 'product_id' => 'p-1', 'variant_id' => 'v-1', 'quantity' => 99, 'reserved_qty' => 0],
        ]);
    }

    public function test_product_service_list_includes_aggregated_stock_and_category(): void
    {
        $products = (new ProductService())->list(self::BIZ, 'br-a')->keyBy('id');

        $this->assertTrue($products->has('p-1'));
        $this->assertTrue($products->has('p-2'));
        $this->assertTrue($products->has('p-inactive'));
        $this->assertFalse($products->has('p-br-b'));
        $this->assertFalse($products->has('p-other'));

        $this->assertSame('Ropa', $products['p-1']->category->name);
        $this->assertSame(14.0, (float) $products['p-1']->stock_total);
        $this->assertSame(7.0, (float) $products['p-2']->stock_total);
        $this->assertSame(0.0, (float) $products['p-inactive']->stock_total);
    }

    public function test_pos_service_get_saleable_products_aggregates_product_and_variant_availability(): void
    {
        $service = new PosService(app(InventoryService::class));
        $products = $service->getSaleableProducts(self::BIZ, 'br-a')->keyBy('id');

        $this->assertEqualsCanonicalizing(['p-1', 'p-2'], $products->keys()->all());
        $this->assertSame(11.0, (float) $products['p-1']->available_qty);
        $this->assertSame(7.0, (float) $products['p-2']->available_qty);

        $variants = collect($products['p-1']->variants)->keyBy('id');
        $this->assertEqualsCanonicalizing(['v-1', 'v-2'], $variants->keys()->all());
        $this->assertSame(8.0, (float) $variants['v-1']->available_qty);
        $this->assertSame(3.0, (float) $variants['v-2']->available_qty);
    }
}
