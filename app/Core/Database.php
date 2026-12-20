<?php

declare(strict_types=1);

namespace App\Core;

use Exception;

final class Database
{
    private static ?self $instance = null;

    private function __construct(
        private readonly string $dsn = 'sqlite:storage/supermarket.sqlite',
    ) {}

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self;
            echo 'Підключення до БД створено'.PHP_EOL;
        }

        return self::$instance;
    }

    public function getDsn(): string
    {
        return $this->dsn;
    }

    private function __clone(): void
    {
        throw new Exception('Клонування Singleton заборонено!');
    }
}
