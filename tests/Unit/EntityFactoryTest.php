<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\EntityFactory;
use App\Models\Legacy\Product;
use App\Models\Legacy\User;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class EntityFactoryTest extends TestCase
{
    public function test_create_product_entity_from_array(): void
    {
        $factory = new EntityFactory;

        $entity = $factory->createEntity('product', [
            'id' => '101',
            'createdAt' => '2026-12-18 10:00:00',
            'sku' => 'SKU-101',
            'barcode' => '4820000001017',
            'name' => 'Молоко 2,5% 1 л',
            'price' => 42.90,
            'costPrice' => 32.50,
            'vatRate' => 7.0,
            'stockQuantity' => 28,
            'minStock' => 10,
            'isActive' => true,
        ]);

        $this->assertInstanceOf(Product::class, $entity);
        $this->assertSame('101', $entity->getId());
        $this->assertSame('SKU-101', $entity->getSku());
        $this->assertEqualsWithDelta(42.90, $entity->getPrice(), 0.0001);
        $this->assertSame(28, $entity->getStockQuantity());
        $this->assertSame(10, $entity->getMinStock());
    }

    public function test_create_user_entity_from_array(): void
    {
        $factory = new EntityFactory;

        $entity = $factory->createEntity('USER', [
            'id' => '7',
            'createdAt' => '2026-12-18 10:00:00',
            'name' => 'Олена Коваль',
            'email' => 'olena@example.com',
            'role' => 'cashier',
        ]);

        $this->assertInstanceOf(User::class, $entity);
        $this->assertSame('Олена Коваль', $entity->getName());
        $this->assertSame('olena@example.com', $entity->getEmail());
        $this->assertSame('cashier', $entity->getRole());
    }

    public function test_create_entity_rejects_unknown_type(): void
    {
        $factory = new EntityFactory;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Невідомий тип сутності: category');

        $factory->createEntity('category', []);
    }
}
