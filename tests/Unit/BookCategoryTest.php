<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Tasks\Book;
use App\Tasks\Category;
use PHPUnit\Framework\TestCase;

class BookCategoryTest extends TestCase
{
    public function test_book_stores_authors_and_publication_year(): void
    {
        $book = new Book(101, 'PHP 8: об’єкти, патерни, практика', ['Іван Петренко', 'Олена Коваль'], 2024);

        $this->assertSame(101, $book->getId());
        $this->assertSame('PHP 8: об’єкти, патерни, практика', $book->getTitle());
        $this->assertSame(['Іван Петренко', 'Олена Коваль'], $book->getAuthors());
        $this->assertSame('Іван Петренко, Олена Коваль', $book->getAuthorsAsString());
        $this->assertSame(2024, $book->getPubYear());
    }

    public function test_category_adds_searches_and_removes_books(): void
    {
        $category = new Category(1, 'Програмування');
        $phpBook = new Book(101, 'PHP 8: об’єкти, патерни, практика', ['Іван Петренко'], 2024);
        $laravelBook = new Book(102, 'Laravel у дії', ['Андрій Мельник'], 2023);
        $cleanCodeBook = new Book(103, 'Чистий код', ['Роберт Мартін'], 2008);

        $category->addBook($phpBook);
        $category->addBook($laravelBook);
        $category->addBook($cleanCodeBook);

        $this->assertCount(3, $category->getBooks());
        $this->assertSame(1, $category->getCategoryId());
        $this->assertSame('Програмування', $category->getName());

        $this->assertSame([$phpBook], $category->searchBooks('php'));
        $this->assertSame([$laravelBook], $category->searchBooks('Мельник'));
        $this->assertSame([], $category->searchBooks('невідома назва'));
        $this->assertCount(3, $category->searchBooks(''));

        $this->assertTrue($category->removeBook(103));
        $this->assertFalse($category->removeBook(103));
        $this->assertCount(2, $category->getBooks());
        $this->assertSame([$phpBook, $laravelBook], $category->getBooks());
    }
}
