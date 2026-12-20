<?php

declare(strict_types=1);

namespace App\Tasks;

class DieselEngine extends Engine
{
    public function startEngine(): string
    {
        return parent::prepareSystems().' Дизельний двигун запущено: прогрів свічок розжарювання та подача палива.';
    }
}
