<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\DataProcessor;
use PHPUnit\Framework\TestCase;

class DataProcessorTest extends TestCase
{
    public function test_insert_zero_after_positive(): void
    {
        $processor = new DataProcessor;

        $this->assertSame(
            [-3, 5, 0, 0, 7, 0, -2],
            $processor->insertZeroAfterPositive([-3, 5, 0, 7, -2])
        );
    }

    public function test_insert_zero_keeps_array_without_positive_values(): void
    {
        $processor = new DataProcessor;

        $this->assertSame([-3, 0, -1], $processor->insertZeroAfterPositive([-3, 0, -1]));
    }

    public function test_insert_zero_handles_empty_array(): void
    {
        $processor = new DataProcessor;

        $this->assertSame([], $processor->insertZeroAfterPositive([]));
    }

    public function test_get_last_three_words(): void
    {
        $processor = new DataProcessor;

        $this->assertSame(
            ['хліб', 'та', 'молоко'],
            $processor->getLastThreeWords('Сьогодні у супермаркеті діє акція на свіжий хліб та молоко')
        );
    }

    public function test_get_last_three_words_returns_all_for_short_sentence(): void
    {
        $processor = new DataProcessor;

        $this->assertSame(['свіжий', 'хліб'], $processor->getLastThreeWords('  свіжий   хліб  '));
    }

    public function test_sort_digits_before_letters(): void
    {
        $processor = new DataProcessor;

        $this->assertSame('20268SaleLaravelPHP', $processor->sortDigitsBeforeLetters('Sale2026Laravel8PHP'));
    }

    public function test_sort_digits_before_letters_ignores_separators_and_supports_cyrillic(): void
    {
        $processor = new DataProcessor;

        $this->assertSame('20267ХлібКошик', $processor->sortDigitsBeforeLetters('Хліб 2026, Кошик-7!'));
    }
}
