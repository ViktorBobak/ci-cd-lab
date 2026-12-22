<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\LoyaltyCard;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Receipt;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseRelationsTest extends TestCase
{
    use RefreshDatabase;

    private const MANAGER_TOKEN = 'test-manager-token';

    protected function setUp(): void
    {
        parent::setUp();

        config(['products.manager_token' => self::MANAGER_TOKEN]);
    }

    public function test_one_to_one_relations_work_in_both_directions(): void
    {
        $user = User::factory()->create(['role' => 'cashier']);
        $employee = Employee::factory()->for($user)->create();

        $customer = Customer::factory()->create();
        $card = LoyaltyCard::factory()->for($customer)->create();

        $sale = Sale::factory()->for($employee)->for($customer)->create();
        $receipt = Receipt::factory()->for($sale)->create();

        $this->assertSame($employee->id, $user->employee->id);
        $this->assertSame($user->id, $employee->user->id);
        $this->assertSame($card->id, $customer->loyaltyCard->id);
        $this->assertSame($customer->id, $card->customer->id);
        $this->assertSame($receipt->id, $sale->receipt->id);
        $this->assertSame($sale->id, $receipt->sale->id);
    }

    public function test_one_to_many_relations_and_cascade_delete(): void
    {
        $category = Category::factory()->create();
        $products = Product::factory()->count(2)->create(['category_id' => $category->id]);

        $this->assertCount(2, $category->products);
        $this->assertSame($category->id, $products->first()->category->id);

        $sale = Sale::factory()->create();
        $items = SaleItem::factory()->count(2)->for($sale)->create();
        $payments = Payment::factory()->count(2)->for($sale)->create();
        $receipt = Receipt::factory()->for($sale)->create();

        $this->assertCount(2, $sale->items);
        $this->assertCount(2, $sale->payments);
        $this->assertSame($sale->id, $items->first()->sale->id);
        $this->assertSame($payments->first()->id, $sale->payments->first()->id);
        $this->assertSame($receipt->id, $sale->receipt->id);

        $itemIds = $items->pluck('id')->all();
        $paymentIds = $payments->pluck('id')->all();
        $sale->delete();

        $this->assertDatabaseMissing('sale_items', ['id' => $itemIds[0]]);
        $this->assertDatabaseMissing('sale_items', ['id' => $itemIds[1]]);
        $this->assertDatabaseMissing('payments', ['id' => $paymentIds[0]]);
        $this->assertDatabaseMissing('receipts', ['id' => $receipt->id]);
    }

    public function test_many_to_many_product_supplier_attach_sync_detach(): void
    {
        $product = Product::factory()->create();
        $suppliers = Supplier::factory()->count(3)->create();

        $this->assertCount(0, $product->suppliers);

        $product->suppliers()->attach([
            $suppliers[0]->id => ['supply_price' => 10.00, 'lead_time_days' => 1, 'is_primary' => true],
            $suppliers[1]->id => ['supply_price' => 11.00, 'lead_time_days' => 2, 'is_primary' => false],
        ]);
        $this->assertCount(2, $product->fresh()->suppliers);
        $this->assertCount(1, $suppliers[0]->fresh()->products);
        $this->assertSame($suppliers[0]->id, $suppliers[0]->fresh()->products->first()->id);

        $product->suppliers()->sync([
            $suppliers[1]->id => ['supply_price' => 12.00, 'lead_time_days' => 3, 'is_primary' => true],
            $suppliers[2]->id => ['supply_price' => 13.00, 'lead_time_days' => 4, 'is_primary' => false],
        ]);

        $fresh = $product->fresh()->suppliers;
        $this->assertCount(2, $fresh);
        $this->assertFalse($fresh->contains($suppliers[0]->id));
        $this->assertTrue($fresh->contains($suppliers[1]->id));
        $this->assertTrue($fresh->contains($suppliers[2]->id));

        $product->suppliers()->detach($suppliers[1]->id);
        $this->assertCount(1, $product->fresh()->suppliers);
    }

    public function test_many_to_many_create_related_model_and_sync_bare_ids(): void
    {
        $product = Product::factory()->create();
        $existingSupplier = Supplier::factory()->create();

        $createdSupplier = $product->suppliers()->create([
            'name' => 'ТОВ «Новинка Трейд»',
            'contact_person' => 'Олег Іваненко',
            'phone' => '+380441234567',
            'email' => 'newtrade@example.test',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('suppliers', ['id' => $createdSupplier->id, 'name' => 'ТОВ «Новинка Трейд»']);
        $this->assertDatabaseHas('product_supplier', [
            'product_id' => $product->id,
            'supplier_id' => $createdSupplier->id,
        ]);

        $product->suppliers()->sync([$existingSupplier->id]);
        $this->assertSame([$existingSupplier->id], $product->fresh()->suppliers->pluck('id')->all());
    }

    public function test_active_record_new_save_assigns_primary_key(): void
    {
        $category = new Category([
            'name' => 'Фреш-продукти',
            'slug' => 'fresh-produkty',
            'tax_rate' => 7.0,
        ]);

        $this->assertNull($category->id);

        $category->save();

        $this->assertNotNull($category->id);
        $this->assertDatabaseHas('categories', ['slug' => 'fresh-produkty']);
    }

    public function test_can_create_sale_via_api_with_items_payment_and_receipt(): void
    {
        $employee = Employee::factory()->create();
        $customer = Customer::factory()->create();
        LoyaltyCard::factory()->for($customer)->create(['discount_percent' => 5.0]);
        $product = Product::factory()->create([
            'price' => 100.00,
            'vat_rate' => 20.0,
            'stock_quantity' => 10,
            'is_active' => true,
        ]);

        $payload = [
            'employee_id' => $employee->id,
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 3],
            ],
            'payment_method' => 'cash',
            'tendered' => 400.00,
        ];

        $response = $this->withHeaders(['X-Manager-Token' => self::MANAGER_TOKEN])
            ->postJson('/sales', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'created')
            ->assertJsonPath('data.subtotal', 300)
            ->assertJsonPath('data.discount_total', 15)
            ->assertJsonPath('data.total', 285)
            ->assertJsonPath('data.items.0.quantity', 3)
            ->assertJsonPath('data.items.0.product.id', $product->id)
            ->assertJsonPath('data.payments.0.method', 'cash')
            ->assertJsonPath('data.payments.0.change_amount', 115)
            ->assertJsonPath('data.receipt.total', 285)
            ->assertJsonPath('data.receipt.print_status', 'printed');

        $saleId = $response->json('data.id');
        $this->assertDatabaseHas('sales', ['id' => $saleId, 'total' => 285]);
        $this->assertDatabaseHas('sale_items', ['sale_id' => $saleId, 'product_id' => $product->id, 'quantity' => 3]);
        $this->assertDatabaseHas('payments', ['sale_id' => $saleId, 'method' => 'cash', 'status' => 'approved']);
        $this->assertDatabaseHas('receipts', ['sale_id' => $saleId, 'total' => 285]);
        $this->assertSame(7, $product->fresh()->stock_quantity);
    }

    public function test_sale_api_rejects_insufficient_stock(): void
    {
        $employee = Employee::factory()->create();
        $product = Product::factory()->create(['stock_quantity' => 2, 'is_active' => true]);

        $payload = [
            'employee_id' => $employee->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 5],
            ],
            'payment_method' => 'card',
        ];

        $this->withHeaders(['X-Manager-Token' => self::MANAGER_TOKEN])
            ->postJson('/sales', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items']);

        $this->assertDatabaseCount('sales', 0);
        $this->assertSame(2, $product->fresh()->stock_quantity);
    }

    public function test_all_entity_list_endpoints_are_available_after_seeding(): void
    {
        $this->seed();

        foreach ([
            '/categories', '/suppliers', '/products', '/customers', '/sales',
            '/employees', '/loyalty-cards', '/payments', '/receipts',
        ] as $uri) {
            $this->getJson($uri)->assertOk()->assertJsonPath('status', 'success');
        }

        $this->assertDatabaseCount('products', 24);
        $this->assertDatabaseCount('suppliers', 8);
        $this->assertDatabaseCount('categories', 5);
        $this->assertDatabaseCount('sales', 12);
    }
}
