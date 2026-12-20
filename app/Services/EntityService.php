<?php

declare(strict_types=1);

namespace App\Services;

use App\Interfaces\LoggerInterface;
use Exception;

class EntityService
{
    public function __construct(private LoggerInterface $logger) {}

    /**
     * Обчислює суму ПДВ, нараховану на вартість партії товару
     * (операція Product::calculateVat із діаграми класів).
     */
    public function calculateVat(float $price, int $quantity, float $vatRate = 20.0): float
    {
        if ($price < 0 || $quantity < 0 || $vatRate < 0) {
            $this->logger->log('Помилка розрахунку ПДВ: від’ємні значення ціни, кількості або ставки.');

            throw new Exception('Неприпустимі від’ємні значення для розрахунку ПДВ!');
        }

        $vatAmount = round($price * $quantity * $vatRate / 100, 2);
        $this->logger->log(sprintf(
            'Розраховано ПДВ: %.2f грн (ціна %.2f грн × %d шт. × %.1f %%).',
            $vatAmount,
            $price,
            $quantity,
            $vatRate,
        ));

        return $vatAmount;
    }

    /**
     * Застосовує знижку до ціни (операція Product::getFinalPrice).
     */
    public function applyDiscount(float $price, float $discount): float
    {
        if ($price < 0) {
            $this->logger->log('Помилка застосування знижки: від’ємна ціна товару.');

            throw new Exception('Неприпустиме значення ціни!');
        }

        if ($discount < 0 || $discount > 100) {
            $this->logger->log(sprintf(
                'Помилка застосування знижки: %.1f %% виходить за межі 0–100 %%.',
                $discount,
            ));

            throw new Exception('Неприпустиме значення знижки!');
        }

        $finalPrice = round($price - ($price * ($discount / 100)), 2);
        $this->logger->log(sprintf(
            'Застосовано знижку %.1f %%: ціна %.2f грн → %.2f грн.',
            $discount,
            $price,
            $finalPrice,
        ));

        return $finalPrice;
    }
}
