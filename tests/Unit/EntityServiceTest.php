<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Interfaces\LoggerInterface;
use App\Services\EntityService;
use Exception;
use PHPUnit\Framework\TestCase;

class EntityServiceTest extends TestCase
{
    public function test_calculate_vat(): void
    {
        $service = $this->createService();

        $this->assertEqualsWithDelta(9.01, $service->calculateVat(42.90, 3, 7.0), 0.0001);
    }

    public function test_calculate_vat_uses_default_rate(): void
    {
        $service = $this->createService();

        $this->assertEqualsWithDelta(40.00, $service->calculateVat(100.0, 2), 0.0001);
    }

    public function test_calculate_vat_rejects_negative_values(): void
    {
        $service = $this->createService();

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Неприпустимі від’ємні значення для розрахунку ПДВ!');

        $service->calculateVat(-10.0, 2);
    }

    public function test_apply_discount(): void
    {
        $service = $this->createService();

        $this->assertEqualsWithDelta(220.99, $service->applyDiscount(259.99, 15.0), 0.0001);
    }

    public function test_apply_discount_allows_boundary_values(): void
    {
        $service = $this->createService();

        $this->assertEqualsWithDelta(100.0, $service->applyDiscount(100.0, 0.0), 0.0001);
        $this->assertEqualsWithDelta(0.0, $service->applyDiscount(100.0, 100.0), 0.0001);
    }

    public function test_apply_discount_rejects_discount_above_100(): void
    {
        $service = $this->createService();

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Неприпустиме значення знижки!');

        $service->applyDiscount(259.99, 150.0);
    }

    public function test_apply_discount_rejects_negative_discount(): void
    {
        $service = $this->createService();

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Неприпустиме значення знижки!');

        $service->applyDiscount(100.0, -5.0);
    }

    public function test_apply_discount_rejects_negative_price(): void
    {
        $service = $this->createService();

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Неприпустиме значення ціни!');

        $service->applyDiscount(-1.0, 10.0);
    }

    public function test_calculate_vat_logs_result_through_injected_logger(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('log')
            ->with($this->stringContains('Розраховано ПДВ: 9.01 грн'));

        $service = new EntityService($logger);

        $this->assertEqualsWithDelta(9.01, $service->calculateVat(42.90, 3, 7.0), 0.0001);
    }

    public function test_apply_discount_logs_error_before_throw(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('log')
            ->with($this->stringContains('Помилка застосування знижки'));

        $service = new EntityService($logger);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Неприпустиме значення знижки!');

        $service->applyDiscount(259.99, 150.0);
    }

    private function createService(?LoggerInterface $logger = null): EntityService
    {
        return new EntityService($logger ?? $this->createStub(LoggerInterface::class));
    }
}
