<?php

declare(strict_types=1);

namespace App\Models\Legacy;

use App\Interfaces\ExportableInterface;
use App\Models\AbstractEntity;
use App\Traits\JsonExportTrait;

final class Product extends AbstractEntity implements ExportableInterface
{
    use JsonExportTrait;

    public function __construct(
        string $id,
        string $createdAt,
        private string $sku,
        private string $barcode,
        private string $name,
        private float $price,
        private float $costPrice,
        private float $vatRate,
        private int $stockQuantity,
        private int $minStock,
        private bool $isActive = true,
    ) {
        parent::__construct($id, $createdAt);
    }

    public function getDetails(): string
    {
        return sprintf(
            'Товар #%s «%s» (SKU %s, штрихкод %s): ціна %.2f грн, собівартість %.2f грн, ПДВ %.1f %%, залишок %d шт. (мін. %d шт.), статус: %s',
            $this->id,
            $this->name,
            $this->sku,
            $this->barcode,
            $this->price,
            $this->costPrice,
            $this->vatRate,
            $this->stockQuantity,
            $this->minStock,
            $this->isActive ? 'активний' : 'неактивний',
        );
    }

    public function getSku(): string
    {
        return $this->sku;
    }

    public function getBarcode(): string
    {
        return $this->barcode;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getPrice(): float
    {
        return $this->price;
    }

    public function getCostPrice(): float
    {
        return $this->costPrice;
    }

    public function getVatRate(): float
    {
        return $this->vatRate;
    }

    public function getStockQuantity(): int
    {
        return $this->stockQuantity;
    }

    public function getMinStock(): int
    {
        return $this->minStock;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }
}
