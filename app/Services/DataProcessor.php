<?php

declare(strict_types=1);

namespace App\Services;

class DataProcessor
{
    /**
     * Варіант 3, таблиця 3.2, задача 2.
     * Вставляє 0 після кожного додатного елемента цілочислового масиву.
     *
     * @param  array<int, int>  $numbers
     * @return array<int, int>
     */
    public function insertZeroAfterPositive(array $numbers): array
    {
        $result = [];

        foreach ($numbers as $number) {
            $result[] = $number;

            if ($number > 0) {
                $result[] = 0;
            }
        }

        return $result;
    }

    /**
     * Варіант 3, таблиця 3.3, задача 3.
     * Вибирає та зберігає три останні слова рядка.
     *
     * @return array<int, string>
     */
    public function getLastThreeWords(string $text): array
    {
        $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_slice($words, -3);
    }

    /**
     * Варіант 3, таблиця 3.4, задача 7.
     * Упорядковує символи рядка так, щоб цифри були на початку, а літери — в кінці.
     * Пробіли та розділові знаки не враховуються.
     */
    public function sortDigitsBeforeLetters(string $text): string
    {
        $characters = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $digits = [];
        $letters = [];

        foreach ($characters as $character) {
            if (preg_match('/^\d$/u', $character) === 1) {
                $digits[] = $character;
            } elseif (preg_match('/^\p{L}$/u', $character) === 1) {
                $letters[] = $character;
            }
        }

        return implode('', $digits).implode('', $letters);
    }
}
