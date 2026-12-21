<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class ProductAccessTest extends TestCase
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
    private function validPayload(): array
    {
        return [
            'sku' => 'SKU-TEST-001',
            'barcode' => '4820009990012',
            'name' => 'Чай чорний «Цейлон» 100 г',
            'price' => 54.90,
            'stock_quantity' => 24,
        ];
    }

    /**
     * Тест блокування: POST-запит без заголовка X-Manager-Token
     * відхиляється middleware зі статусом 403 Forbidden.
     */
    public function test_request_without_manager_token_is_blocked_by_middleware(): void
    {
        $response = $this->postJson('/products', $this->validPayload());

        $response->assertStatus(403)
            ->assertHeaderMissing('X-Security-Policy')
            ->assertJson([
                'status' => 'access_denied',
            ]);
    }

    /**
     * Тест блокування: POST-запит із хибним токеном менеджера
     * також не пропускається до контролера.
     */
    public function test_request_with_invalid_manager_token_is_blocked_by_middleware(): void
    {
        $response = $this->withHeaders([
            'X-Manager-Token' => 'wrong-terminal-token',
        ])->postJson('/products', $this->validPayload());

        $response->assertStatus(403)
            ->assertJson([
                'status' => 'access_denied',
            ]);
    }

    /**
     * Тест успіху: запит із валідним X-Manager-Token проходить до контролера
     * (201 Created) та збагачується службовим заголовком пост-обробки.
     */
    public function test_request_with_valid_manager_token_passes_middleware(): void
    {
        $response = $this->withHeaders([
            'X-Manager-Token' => self::MANAGER_TOKEN,
        ])->postJson('/products', $this->validPayload());

        $response->assertStatus(201)
            ->assertHeader('X-Security-Policy', 'Enforced')
            ->assertJsonPath('status', 'created')
            ->assertJsonPath('data.sku', 'SKU-TEST-001')
            ->assertJsonPath('data.name', 'Чай чорний «Цейлон» 100 г');
    }
}
