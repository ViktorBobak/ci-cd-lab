<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\AbstractEntity;
use App\Models\Legacy\Product;
use App\Models\Legacy\User;
use InvalidArgumentException;

final class EntityFactory
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function createEntity(string $type, array $data): AbstractEntity
    {
        $createdAt = (string) ($data['createdAt'] ?? date('Y-m-d H:i:s'));

        return match (strtolower($type)) {
            'product' => new Product(
                id: (string) ($data['id'] ?? ''),
                createdAt: $createdAt,
                sku: (string) ($data['sku'] ?? 'SKU-'.($data['id'] ?? '0')),
                barcode: (string) ($data['barcode'] ?? '4820000000000'),
                name: (string) ($data['name'] ?? 'Без назви'),
                price: (float) ($data['price'] ?? 0.0),
                costPrice: (float) ($data['costPrice'] ?? 0.0),
                vatRate: (float) ($data['vatRate'] ?? 20.0),
                stockQuantity: (int) ($data['stockQuantity'] ?? 0),
                minStock: (int) ($data['minStock'] ?? 5),
                isActive: (bool) ($data['isActive'] ?? true),
            ),
            'user' => new User(
                id: (string) ($data['id'] ?? ''),
                createdAt: $createdAt,
                name: (string) ($data['name'] ?? 'Без імені'),
                email: (string) ($data['email'] ?? 'user@example.com'),
                role: (string) ($data['role'] ?? 'customer'),
            ),
            default => throw new InvalidArgumentException("Невідомий тип сутності: {$type}"),
        };
    }
}
