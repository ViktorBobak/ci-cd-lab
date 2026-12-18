<?php

declare(strict_types=1);

namespace App\Services;

use Exception;

class EntityService
{
    /**
     * Обчислює суму ПДВ, нараховану на вартість партії товару
     * (операція Product::calculateVat із діаграми класів).
     */
    public function calculateVat(float $price, int $quantity, float $vatRate = 20.0): float
    {
        if ($price < 0 || $quantity < 0 || $vatRate < 0) {
            throw new Exception('Неприпустимі від’ємні значення для розрахунку ПДВ!');
        }

        return round($price * $quantity * $vatRate / 100, 2);
    }

    /**
     * Застосовує знижку до ціни (операція Product::getFinalPrice).
     */
    public function applyDiscount(float $price, float $discount): float
    {
        if ($price < 0) {
            throw new Exception('Неприпустиме значення ціни!');
        }

        if ($discount < 0 || $discount > 100) {
            throw new Exception('Неприпустиме значення знижки!');
        }

        return round($price - ($price * ($discount / 100)), 2);
    }
}
