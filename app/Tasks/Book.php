<?php

declare(strict_types=1);

namespace App\Tasks;

final class Book
{
    /**
     * @param  array<int, string>  $authors
     */
    public function __construct(
        private int $id,
        private string $title,
        private array $authors,
        private int $pubYear,
    ) {}

    public function getId(): int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * @return array<int, string>
     */
    public function getAuthors(): array
    {
        return $this->authors;
    }

    public function getAuthorsAsString(): string
    {
        return implode(', ', $this->authors);
    }

    public function getPubYear(): int
    {
        return $this->pubYear;
    }
}
