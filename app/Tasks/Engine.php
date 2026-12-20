<?php

declare(strict_types=1);

namespace App\Tasks;

abstract class Engine
{
    public function __construct(protected readonly string $model) {}

    abstract public function startEngine(): string;

    public function getModel(): string
    {
        return $this->model;
    }

    protected function prepareSystems(): string
    {
        return sprintf('Двигун %s: перевірка систем завершена.', $this->model);
    }
}
