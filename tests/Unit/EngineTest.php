<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Tasks\DieselEngine;
use App\Tasks\Engine;
use App\Tasks\TurbojetEngine;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class EngineTest extends TestCase
{
    public function test_engine_is_abstract_base_class(): void
    {
        $this->assertTrue((new ReflectionClass(Engine::class))->isAbstract());
    }

    public function test_diesel_engine_extends_engine_and_starts_via_parent_helper(): void
    {
        $engine = new DieselEngine('Д-245');

        $this->assertInstanceOf(Engine::class, $engine);
        $this->assertSame('Д-245', $engine->getModel());

        $message = $engine->startEngine();
        $this->assertStringContainsString('Двигун Д-245: перевірка систем завершена.', $message);
        $this->assertStringContainsString('Дизельний двигун запущено', $message);
    }

    public function test_turbojet_engine_extends_diesel_engine_and_calls_parent_start(): void
    {
        $engine = new TurbojetEngine('ТРДД-18');

        $this->assertInstanceOf(DieselEngine::class, $engine);
        $this->assertInstanceOf(Engine::class, $engine);

        $message = $engine->startEngine();
        $this->assertStringContainsString('Дизельний двигун запущено', $message);
        $this->assertStringContainsString('Турбореактивний режим', $message);
    }
}
