<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductAccessTest extends TestCase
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

    public function test_request_without_manager_token_is_blocked_by_middleware(): void
    {
        $category = Category::factory()->create();

        $response = $this->postJson('/products', $this->validPayload($category->id));

        $response->assertStatus(403)
            ->assertHeaderMissing('X-Security-Policy')
            ->assertJson(['status' => 'access_denied']);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_request_with_invalid_manager_token_is_blocked_by_middleware(): void
    {
        $category = Category::factory()->create();

        $response = $this->withHeaders([
            'X-Manager-Token' => 'wrong-terminal-token',
        ])->postJson('/products', $this->validPayload($category->id));

        $response->assertStatus(403)
            ->assertJson(['status' => 'access_denied']);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_request_with_valid_manager_token_passes_middleware(): void
    {
        $category = Category::factory()->create();

        $response = $this->withHeaders([
            'X-Manager-Token' => self::MANAGER_TOKEN,
        ])->postJson('/products', $this->validPayload($category->id));

        $response->assertStatus(201)
            ->assertHeader('X-Security-Policy', 'Enforced')
            ->assertJsonPath('status', 'created')
            ->assertJsonPath('data.sku', 'SKU-TEST-001')
            ->assertJsonPath('data.name', 'Чай чорний «Цейлон» 100 г');

        $this->assertDatabaseHas('products', [
            'sku' => 'SKU-TEST-001',
            'category_id' => $category->id,
        ]);
    }
}
