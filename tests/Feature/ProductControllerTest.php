<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductControllerTest extends TestCase
{
    use RefreshDatabase;

    private const MANAGER_TOKEN = 'test-manager-token';

    protected function setUp(): void
    {
        parent::setUp();

        config(['products.manager_token' => self::MANAGER_TOKEN]);
    }

    /**
     * @return array<string, int|float|string>
     */
    private function validPayload(int $categoryId, array $overrides = []): array
    {
        return array_merge([
            'category_id' => $categoryId,
            'sku' => 'SKU-TEST-001',
            'barcode' => '4820009990012',
            'name' => 'Чай чорний «Цейлон» 100 г',
            'price' => 54.90,
            'stock_quantity' => 24,
        ], $overrides);
    }

    public function test_index_returns_products_catalog_with_relations(): void
    {
        $category = Category::factory()->create(['name' => 'Напої']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Кава мелена «Арабіка»',
            'is_active' => true,
        ]);
        $supplier = Supplier::factory()->create(['name' => 'ТОВ «Кава Світ»']);
        $product->suppliers()->attach($supplier->id, [
            'supply_price' => 210.00,
            'lead_time_days' => 3,
            'is_primary' => true,
        ]);

        $response = $this->getJson('/products');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $product->id)
            ->assertJsonPath('data.0.sku', $product->sku)
            ->assertJsonPath('data.0.category.name', 'Напої')
            ->assertJsonPath('data.0.suppliers.0.name', 'ТОВ «Кава Світ»');
    }

    public function test_show_returns_product_with_relations_by_numeric_id(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);
        $supplier = Supplier::factory()->create();
        $product->suppliers()->attach($supplier->id, [
            'supply_price' => $product->cost_price,
            'lead_time_days' => 2,
            'is_primary' => true,
        ]);

        $response = $this->getJson('/products/'.$product->id);

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.category.id', $category->id)
            ->assertJsonPath('data.suppliers.0.id', $supplier->id);
    }

    public function test_show_returns_404_not_found_for_missing_product(): void
    {
        $response = $this->getJson('/products/999');

        $response->assertNotFound()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('message', 'Товар із зазначеним ідентифікатором не знайдено.');
    }

    public function test_show_does_not_match_non_numeric_identifier(): void
    {
        $this->getJson('/products/not-a-number')->assertNotFound();
    }

    public function test_store_creates_product_and_applies_default_values(): void
    {
        $category = Category::factory()->create();

        $response = $this->withHeaders([
            'X-Manager-Token' => self::MANAGER_TOKEN,
        ])->postJson('/products', $this->validPayload($category->id));

        $response->assertCreated()
            ->assertHeader('X-Security-Policy', 'Enforced')
            ->assertJsonPath('status', 'created')
            ->assertJsonPath('data.sku', 'SKU-TEST-001')
            ->assertJsonPath('data.price', 54.9)
            ->assertJsonPath('data.cost_price', 43.92)
            ->assertJsonPath('data.vat_rate', 20)
            ->assertJsonPath('data.stock_quantity', 24)
            ->assertJsonPath('data.min_stock', 5)
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.category.id', $category->id);

        $this->assertDatabaseHas('products', [
            'sku' => 'SKU-TEST-001',
            'category_id' => $category->id,
        ]);
    }

    public function test_store_accepts_optional_attributes_and_syncs_suppliers(): void
    {
        $category = Category::factory()->create();
        $suppliers = Supplier::factory()->count(2)->create();

        $response = $this->withHeaders([
            'X-Manager-Token' => self::MANAGER_TOKEN,
        ])->postJson('/products', $this->validPayload($category->id, [
            'cost_price' => 40.25,
            'vat_rate' => 7.0,
            'min_stock' => 12,
            'is_active' => false,
            'suppliers' => $suppliers->pluck('id')->all(),
        ]));

        $response->assertCreated()
            ->assertJsonPath('data.cost_price', 40.25)
            ->assertJsonPath('data.vat_rate', 7)
            ->assertJsonPath('data.min_stock', 12)
            ->assertJsonPath('data.is_active', false)
            ->assertJsonCount(2, 'data.suppliers');

        $productId = $response->json('data.id');
        foreach ($suppliers as $supplier) {
            $this->assertDatabaseHas('product_supplier', [
                'product_id' => $productId,
                'supplier_id' => $supplier->id,
            ]);
        }
    }

    public function test_store_validates_required_fields(): void
    {
        $response = $this->withHeaders([
            'X-Manager-Token' => self::MANAGER_TOKEN,
        ])->postJson('/products', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'category_id',
                'sku',
                'barcode',
                'name',
                'price',
                'stock_quantity',
            ]);
    }

    public function test_store_rejects_duplicate_sku_and_barcode(): void
    {
        $category = Category::factory()->create();
        $existing = Product::factory()->create(['category_id' => $category->id]);

        $response = $this->withHeaders([
            'X-Manager-Token' => self::MANAGER_TOKEN,
        ])->postJson('/products', $this->validPayload($category->id, [
            'sku' => $existing->sku,
            'barcode' => $existing->barcode,
        ]));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['sku', 'barcode']);
    }

    public function test_store_rejects_invalid_barcode_and_foreign_keys(): void
    {
        $category = Category::factory()->create();

        $response = $this->withHeaders([
            'X-Manager-Token' => self::MANAGER_TOKEN,
        ])->postJson('/products', $this->validPayload($category->id, [
            'category_id' => 99999,
            'barcode' => 'ABC-123',
        ]));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id', 'barcode']);
    }

    public function test_update_syncs_suppliers_and_replaces_old_links(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);
        [$oldSupplier, $newSupplier] = Supplier::factory()->count(2)->create()->all();
        $product->suppliers()->attach($oldSupplier->id, [
            'supply_price' => 10,
            'lead_time_days' => 1,
            'is_primary' => true,
        ]);

        $response = $this->withHeaders([
            'X-Manager-Token' => self::MANAGER_TOKEN,
        ])->putJson('/products/'.$product->id, [
            'price' => 99.90,
            'suppliers' => [$newSupplier->id],
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'updated')
            ->assertJsonPath('data.price', 99.9)
            ->assertJsonPath('data.suppliers.0.id', $newSupplier->id);

        $this->assertDatabaseMissing('product_supplier', [
            'product_id' => $product->id,
            'supplier_id' => $oldSupplier->id,
        ]);
        $this->assertDatabaseHas('product_supplier', [
            'product_id' => $product->id,
            'supplier_id' => $newSupplier->id,
        ]);
    }

    public function test_health_endpoint_returns_ok_status(): void
    {
        $this->getJson('/health')
            ->assertOk()
            ->assertJsonPath('status', 'OK')
            ->assertJsonStructure(['status', 'service', 'timestamp']);
    }

    public function test_system_info_endpoint_returns_environment_details(): void
    {
        $this->getJson('/system-info')
            ->assertOk()
            ->assertJsonPath('laravel_version', app()->version())
            ->assertJsonPath('php_version', PHP_VERSION)
            ->assertJsonPath('products_prefix', 'products')
            ->assertJsonPath('protected_write_middleware', 'product.access');
    }
}
