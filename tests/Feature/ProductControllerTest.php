<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class ProductControllerTest extends TestCase
{
    private const MANAGER_TOKEN = 'test-manager-token';

    protected function setUp(): void
    {
        parent::setUp();

        config(['products.manager_token' => self::MANAGER_TOKEN]);
    }

    /**
     * @return array<string, int|float|string>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'sku' => 'SKU-TEST-001',
            'barcode' => '4820009990012',
            'name' => 'Чай чорний «Цейлон» 100 г',
            'price' => 54.90,
            'stock_quantity' => 24,
        ], $overrides);
    }

    public function test_index_returns_products_catalog_with_200_ok(): void
    {
        $response = $this->getJson('/products');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('meta.total', 4)
            ->assertJsonCount(4, 'data')
            ->assertJsonStructure([
                'status',
                'meta' => ['total'],
                'data' => [
                    '*' => [
                        'id',
                        'sku',
                        'barcode',
                        'name',
                        'price',
                        'cost_price',
                        'vat_rate',
                        'stock_quantity',
                        'min_stock',
                        'is_active',
                    ],
                ],
            ]);
    }

    public function test_show_returns_product_by_numeric_id_with_200_ok(): void
    {
        $response = $this->getJson('/products/1');

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.id', 1)
            ->assertJsonPath('data.sku', 'SKU-1001')
            ->assertJsonPath('data.price', 42.9);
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
        $response = $this->withHeaders([
            'X-Manager-Token' => self::MANAGER_TOKEN,
        ])->postJson('/products', $this->validPayload());

        $response->assertCreated()
            ->assertHeader('X-Security-Policy', 'Enforced')
            ->assertJsonPath('status', 'created')
            ->assertJsonPath('data.id', 5)
            ->assertJsonPath('data.sku', 'SKU-TEST-001')
            ->assertJsonPath('data.price', 54.9)
            ->assertJsonPath('data.cost_price', 43.92)
            ->assertJsonPath('data.vat_rate', 20)
            ->assertJsonPath('data.stock_quantity', 24)
            ->assertJsonPath('data.min_stock', 5)
            ->assertJsonPath('data.is_active', true);
    }

    public function test_store_accepts_optional_product_attributes(): void
    {
        $response = $this->withHeaders([
            'X-Manager-Token' => self::MANAGER_TOKEN,
        ])->postJson('/products', $this->validPayload([
            'cost_price' => 40.25,
            'vat_rate' => 7.0,
            'min_stock' => 12,
            'is_active' => false,
        ]));

        $response->assertCreated()
            ->assertJsonPath('data.cost_price', 40.25)
            ->assertJsonPath('data.vat_rate', 7)
            ->assertJsonPath('data.min_stock', 12)
            ->assertJsonPath('data.is_active', false);
    }

    public function test_store_validates_required_fields(): void
    {
        $response = $this->withHeaders([
            'X-Manager-Token' => self::MANAGER_TOKEN,
        ])->postJson('/products', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'sku',
                'barcode',
                'name',
                'price',
                'stock_quantity',
            ]);
    }

    public function test_store_rejects_duplicate_sku(): void
    {
        $response = $this->withHeaders([
            'X-Manager-Token' => self::MANAGER_TOKEN,
        ])->postJson('/products', $this->validPayload([
            'sku' => 'SKU-1001',
        ]));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['sku']);
    }

    public function test_store_rejects_barcode_with_invalid_format(): void
    {
        $response = $this->withHeaders([
            'X-Manager-Token' => self::MANAGER_TOKEN,
        ])->postJson('/products', $this->validPayload([
            'barcode' => 'ABC-123',
        ]));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['barcode']);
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
