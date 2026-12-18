<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\EntityService;
use Exception;
use PHPUnit\Framework\TestCase;

class EntityServiceTest extends TestCase
{
    public function test_calculate_vat(): void
    {
        $service = new EntityService;

        $this->assertEqualsWithDelta(9.01, $service->calculateVat(42.90, 3, 7.0), 0.0001);
    }

    public function test_calculate_vat_uses_default_rate(): void
    {
        $service = new EntityService;

        $this->assertEqualsWithDelta(40.00, $service->calculateVat(100.0, 2), 0.0001);
    }

    public function test_calculate_vat_rejects_negative_values(): void
    {
        $service = new EntityService;

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Неприпустимі від’ємні значення для розрахунку ПДВ!');

        $service->calculateVat(-10.0, 2);
    }

    public function test_apply_discount(): void
    {
        $service = new EntityService;

        $this->assertEqualsWithDelta(220.99, $service->applyDiscount(259.99, 15.0), 0.0001);
    }

    public function test_apply_discount_allows_boundary_values(): void
    {
        $service = new EntityService;

        $this->assertEqualsWithDelta(100.0, $service->applyDiscount(100.0, 0.0), 0.0001);
        $this->assertEqualsWithDelta(0.0, $service->applyDiscount(100.0, 100.0), 0.0001);
    }

    public function test_apply_discount_rejects_discount_above_100(): void
    {
        $service = new EntityService;

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Неприпустиме значення знижки!');

        $service->applyDiscount(259.99, 150.0);
    }

    public function test_apply_discount_rejects_negative_discount(): void
    {
        $service = new EntityService;

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Неприпустиме значення знижки!');

        $service->applyDiscount(100.0, -5.0);
    }

    public function test_apply_discount_rejects_negative_price(): void
    {
        $service = new EntityService;

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Неприпустиме значення ціни!');

        $service->applyDiscount(-1.0, 10.0);
    }
}
