<?php

declare(strict_types=1);

namespace App\Tasks;

class TurbojetEngine extends DieselEngine
{
    public function startEngine(): string
    {
        return parent::startEngine().' Турбореактивний режим: розкрутка компресора до 18 000 об/хв, вихід на злітну тягу.';
    }
}
