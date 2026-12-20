<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Tasks\Worker;
use PHPUnit\Framework\TestCase;

class WorkerTest extends TestCase
{
    public function test_calculate_salary_uses_base_rate_and_piecework_bonus(): void
    {
        $worker = new Worker(8000.0, 120, 15.5);

        $this->assertEqualsWithDelta(8093.0, $worker->calculateSalary(), 0.0001);
        $this->assertEqualsWithDelta(8000.0, $worker->getBaseRate(), 0.0001);
        $this->assertSame(120, $worker->getProductCount());
        $this->assertEqualsWithDelta(15.5, $worker->getProductPrice(), 0.0001);
    }

    public function test_calculate_salary_rounds_result_to_kopecks(): void
    {
        $worker = new Worker(1000.0, 3, 10.55);

        $this->assertEqualsWithDelta(1001.58, $worker->calculateSalary(), 0.0001);
    }
}
