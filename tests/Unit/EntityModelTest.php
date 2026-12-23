<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Interfaces\ExportableInterface;
use App\Models\AbstractEntity;
use App\Models\Legacy\Product;
use App\Models\Legacy\User;
use PHPUnit\Framework\TestCase;

class EntityModelTest extends TestCase
{
    public function test_product_is_abstract_entity_and_exportable(): void
    {
        $product = $this->createProduct();

        $this->assertInstanceOf(AbstractEntity::class, $product);
        $this->assertInstanceOf(ExportableInterface::class, $product);
        $this->assertSame('101', $product->getId());
        $this->assertSame('2026-12-18 10:00:00', $product->getCreatedAt());
        $this->assertSame('SKU-101', $product->getSku());
        $this->assertSame('4820000001017', $product->getBarcode());
        $this->assertSame('Молоко 2,5% 1 л', $product->getName());
        $this->assertEqualsWithDelta(42.90, $product->getPrice(), 0.0001);
        $this->assertEqualsWithDelta(32.50, $product->getCostPrice(), 0.0001);
        $this->assertEqualsWithDelta(7.0, $product->getVatRate(), 0.0001);
        $this->assertSame(28, $product->getStockQuantity());
        $this->assertSame(10, $product->getMinStock());
        $this->assertTrue($product->isActive());
    }

    public function test_product_get_details_contains_key_fields(): void
    {
        $details = $this->createProduct()->getDetails();

        $this->assertStringContainsString('Товар #101', $details);
        $this->assertStringContainsString('Молоко 2,5% 1 л', $details);
        $this->assertStringContainsString('42.90 грн', $details);
        $this->assertStringContainsString('активний', $details);
    }

    public function test_product_exports_all_attributes_to_json(): void
    {
        $json = $this->createProduct()->exportToJson();
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('101', $data['id']);
        $this->assertSame('2026-12-18 10:00:00', $data['createdAt']);
        $this->assertSame('SKU-101', $data['sku']);
        $this->assertSame('4820000001017', $data['barcode']);
        $this->assertSame('Молоко 2,5% 1 л', $data['name']);
        $this->assertEqualsWithDelta(42.90, $data['price'], 0.0001);
        $this->assertEqualsWithDelta(32.50, $data['costPrice'], 0.0001);
        $this->assertEqualsWithDelta(7.0, $data['vatRate'], 0.0001);
        $this->assertSame(28, $data['stockQuantity']);
        $this->assertSame(10, $data['minStock']);
        $this->assertTrue($data['isActive']);
        $this->assertStringContainsString('"name": "Молоко 2,5% 1 л"', $json);
    }

    public function test_user_extends_abstract_entity_and_returns_details(): void
    {
        $user = new User('7', '2026-12-18 10:00:00', 'Олена Коваль', 'olena@example.com', 'cashier');

        $this->assertInstanceOf(AbstractEntity::class, $user);
        $this->assertSame('7', $user->getId());
        $this->assertSame('Олена Коваль', $user->getName());
        $this->assertSame('olena@example.com', $user->getEmail());
        $this->assertSame('cashier', $user->getRole());
        $this->assertStringContainsString('Користувач #7 Олена Коваль', $user->getDetails());
        $this->assertStringContainsString('роль: cashier', $user->getDetails());
    }

    private function createProduct(): Product
    {
        return new Product(
            id: '101',
            createdAt: '2026-12-18 10:00:00',
            sku: 'SKU-101',
            barcode: '4820000001017',
            name: 'Молоко 2,5% 1 л',
            price: 42.90,
            costPrice: 32.50,
            vatRate: 7.0,
            stockQuantity: 28,
            minStock: 10,
            isActive: true,
        );
    }
}
