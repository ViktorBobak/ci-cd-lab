<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Database;
use PHPUnit\Framework\TestCase;

class DatabaseTest extends TestCase
{
    public function test_database_returns_single_instance_and_prints_connection_message(): void
    {
        $this->expectOutputString('Підключення до БД створено'.PHP_EOL);

        $first = Database::getInstance();
        $second = Database::getInstance();

        $this->assertSame($first, $second);
        $this->assertSame('sqlite:storage/supermarket.sqlite', $first->getDsn());
    }
}
