<?php

declare(strict_types=1);

namespace App\Tasks;

final class Worker
{
    public function __construct(
        private readonly float $baseRate,
        private readonly int $productCount,
        private readonly float $productPrice,
    ) {}

    public function calculateSalary(): float
    {
        return round($this->baseRate + ($this->productCount * 0.05 * $this->productPrice), 2);
    }

    public function getBaseRate(): float
    {
        return $this->baseRate;
    }

    public function getProductCount(): int
    {
        return $this->productCount;
    }

    public function getProductPrice(): float
    {
        return $this->productPrice;
    }
}
