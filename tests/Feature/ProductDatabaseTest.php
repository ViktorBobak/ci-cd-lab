<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductDatabaseTest extends TestCase
{
    use RefreshDatabase;

    private const MANAGER_TOKEN = 'test-manager-token';

    protected function setUp(): void
    {
        parent::setUp();

        config(['products.manager_token' => self::MANAGER_TOKEN]);
    }

    public function test_can_fetch_products_with_relations(): void
    {
        $category = Category::factory()->create(['name' => 'Смартфони']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'iPhone 15',
            'is_active' => true,
        ]);
        $supplier = Supplier::factory()->create(['name' => 'ТОВ «Мобайл Імпорт»']);
        $product->suppliers()->attach($supplier->id, [
            'supply_price' => 32000.00,
            'lead_time_days' => 4,
            'is_primary' => true,
        ]);

        $response = $this->getJson('/products');

        $response->assertStatus(200)
            ->assertJsonFragment(['name' => 'iPhone 15'])
            ->assertJsonFragment(['name' => 'Смартфони'])
            ->assertJsonFragment(['name' => 'ТОВ «Мобайл Імпорт»'])
            ->assertJsonPath('data.0.category.id', $category->id)
            ->assertJsonPath('data.0.suppliers.0.id', $supplier->id);
    }

    public function test_can_create_product_with_category_and_suppliers_in_database(): void
    {
        $category = Category::factory()->create(['name' => 'Аудіотехніка']);
        $suppliers = Supplier::factory()->count(2)->create();

        $payload = [
            'category_id' => $category->id,
            'sku' => 'AUDIO-0099',
            'barcode' => '4820001234999',
            'name' => 'Бездротові навушники',
            'price' => 3200.50,
            'stock_quantity' => 15,
            'is_active' => true,
            'suppliers' => $suppliers->pluck('id')->all(),
        ];

        $response = $this->withHeaders(['X-Manager-Token' => self::MANAGER_TOKEN])
            ->postJson('/products', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'created')
            ->assertJsonPath('data.category.name', 'Аудіотехніка')
            ->assertJsonCount(2, 'data.suppliers')
            ->assertJsonPath('data.suppliers.0.pivot.is_primary', 1);

        $this->assertDatabaseHas('products', [
            'sku' => 'AUDIO-0099',
            'name' => 'Бездротові навушники',
            'category_id' => $category->id,
        ]);

        $productId = $response->json('data.id');
        foreach ($suppliers as $supplier) {
            $this->assertDatabaseHas('product_supplier', [
                'product_id' => $productId,
                'supplier_id' => $supplier->id,
            ]);
        }
    }

    public function test_eager_loading_prevents_n_plus_one_queries(): void
    {
        $category = Category::factory()->create();
        $supplier = Supplier::factory()->create();

        Product::factory()->count(10)->create(['category_id' => $category->id, 'is_active' => true])
            ->each(fn (Product $product) => $product->suppliers()->attach($supplier->id, [
                'supply_price' => $product->cost_price,
                'lead_time_days' => 2,
                'is_primary' => true,
            ]));

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->getJson('/products?per_page=10');

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $response->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('data.0.category.id', $category->id)
            ->assertJsonPath('data.0.suppliers.0.id', $supplier->id);

        // 4 запити: count(*), products, categories WHERE id IN, suppliers JOIN product_supplier.
        $this->assertLessThanOrEqual(5, count($queries));
    }

    public function test_deleting_category_cascades_products_and_pivot_rows(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);
        $supplier = Supplier::factory()->create();
        $product->suppliers()->attach($supplier->id, [
            'supply_price' => 10,
            'lead_time_days' => 1,
            'is_primary' => true,
        ]);

        $category->delete();

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseMissing('product_supplier', [
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
        ]);
    }

    public function test_store_rejects_nonexistent_category_and_supplier(): void
    {
        $payload = [
            'category_id' => 99999,
            'sku' => 'BAD-001',
            'barcode' => '4820001234888',
            'name' => 'Некоректний товар',
            'price' => 10,
            'stock_quantity' => 1,
            'suppliers' => [88888],
        ];

        $this->withHeaders(['X-Manager-Token' => self::MANAGER_TOKEN])
            ->postJson('/products', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id', 'suppliers.0']);
    }
}
