<?php

declare(strict_types=1);

namespace App\Tasks;

final class Category
{
    /**
     * @param  array<int, Book>  $books
     */
    public function __construct(
        private int $categoryId,
        private string $name,
        private array $books = [],
    ) {}

    public function addBook(Book $book): void
    {
        $this->books[$book->getId()] = $book;
    }

    public function removeBook(int $id): bool
    {
        if (! isset($this->books[$id])) {
            return false;
        }

        unset($this->books[$id]);

        return true;
    }

    /**
     * @return array<int, Book>
     */
    public function searchBooks(string $query): array
    {
        $needle = mb_strtolower(trim($query));

        if ($needle === '') {
            return array_values($this->books);
        }

        return array_values(array_filter(
            $this->books,
            static function (Book $book) use ($needle): bool {
                $haystack = mb_strtolower($book->getTitle().' '.$book->getAuthorsAsString());

                return mb_strpos($haystack, $needle) !== false;
            },
        ));
    }

    public function getCategoryId(): int
    {
        return $this->categoryId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return array<int, Book>
     */
    public function getBooks(): array
    {
        return array_values($this->books);
    }
}
