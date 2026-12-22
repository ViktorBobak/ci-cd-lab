<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\EntityFactory;
use App\Models\Legacy\Product;
use App\Models\Legacy\User;
use App\Services\ConsoleLogger;
use App\Services\EntityService;
use App\Services\FileLogger;
use App\Tasks\Book;
use App\Tasks\Category;
use App\Tasks\DieselEngine;
use App\Tasks\TurbojetEngine;
use App\Tasks\Worker;

require_once __DIR__.'/vendor/autoload.php';

// Завдання 1–3: фабрика створює Product і User, Product реалізує ExportableInterface через трейт.
$entityFactory = new EntityFactory;

/** @var Product $product */
$product = $entityFactory->createEntity('product', [
    'id' => '101',
    'createdAt' => '2026-12-18 10:00:00',
    'sku' => 'SKU-101',
    'barcode' => '4820000001017',
    'name' => 'Молоко 2,5% 1 л',
    'price' => 42.90,
    'costPrice' => 32.50,
    'vatRate' => 7.0,
    'stockQuantity' => 28,
    'minStock' => 10,
    'isActive' => true,
]);

/** @var User $user */
$user = $entityFactory->createEntity('user', [
    'id' => '7',
    'createdAt' => '2026-12-18 10:00:00',
    'name' => 'Олена Коваль',
    'email' => 'olena@example.com',
    'role' => 'cashier',
]);

$productJson = $product->exportToJson();

$factoryError = '';
try {
    $entityFactory->createEntity('category', []);
} catch (InvalidArgumentException $exception) {
    $factoryError = $exception->getMessage();
}

// Завдання 3: Singleton — обидва виклики повертають один і той самий екземпляр.
ob_start();
$database = Database::getInstance();
$databaseSecondCall = Database::getInstance();
$databaseOutput = trim((string) ob_get_clean());
$databaseIsSingleton = $database === $databaseSecondCall;
$databaseDsn = $database->getDsn();

// Завдання 4: ConsoleLogger передається в EntityService через конструктор (Dependency Injection).
ob_start();
$consoleLogger = new ConsoleLogger;
$consoleEntityService = new EntityService($consoleLogger);
$vatAmount = $consoleEntityService->calculateVat(42.90, 3, 7.0);
$discountedPrice = $consoleEntityService->applyDiscount(259.99, 15.0);

$discountErrorMessage = '';
$discountFinallyMessage = '';
try {
    $consoleEntityService->applyDiscount(259.99, 150.0);
} catch (Exception $exception) {
    $discountErrorMessage = $exception->getMessage();
} finally {
    $discountFinallyMessage = 'Завершення спроби розрахунку (блок finally).';
}
$consoleLogOutput = trim((string) ob_get_clean());

// Завдання 4: інша реалізація LoggerInterface — FileLogger — підключається без зміни EntityService.
ob_start();
$fileLogger = new FileLogger;
$fileEntityService = new EntityService($fileLogger);
$fileDiscountedPrice = $fileEntityService->applyDiscount(259.99, 15.0);
$fileLogOutput = trim((string) ob_get_clean());

// Завдання 6, варіант 3, табл. 4.2 № 3: класи Book і Category.
$category = new Category(1, 'Програмування');
$phpBook = new Book(101, 'PHP 8: об’єкти, патерни, практика', ['Іван Петренко', 'Олена Коваль'], 2024);
$laravelBook = new Book(102, 'Laravel у дії', ['Андрій Мельник'], 2023);
$cleanCodeBook = new Book(103, 'Чистий код', ['Роберт Мартін'], 2008);

$category->addBook($phpBook);
$category->addBook($laravelBook);
$category->addBook($cleanCodeBook);

$booksBeforeRemoval = $category->getBooks();
$searchQuery = 'PHP';
$searchResults = $category->searchBooks($searchQuery);
$removedBookId = 103;
$removedBookTitle = $cleanCodeBook->getTitle();
$removedBook = $category->removeBook($removedBookId);
$remainingBooks = $category->getBooks();

// Завдання 6, варіант 3, табл. 4.3 № 4: ієрархія Engine → DieselEngine → TurbojetEngine.
$dieselEngine = new DieselEngine('Д-245');
$turbojetEngine = new TurbojetEngine('ТРДД-18');
$dieselMessage = $dieselEngine->startEngine();
$turbojetMessage = $turbojetEngine->startEngine();

// Завдання 6, варіант 3, табл. 4.4 № 3: клас Worker.
$worker = new Worker(8000.0, 120, 15.5);
$workerSalary = $worker->calculateSalary();
$workerBonus = round($worker->getProductCount() * 0.05 * $worker->getProductPrice(), 2);

$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Лабораторна робота №4 · Варіант 3 · ООП в PHP</title>
    <style>
        :root {
            --bg: #eef2f7;
            --card: #ffffff;
            --text: #172033;
            --muted: #5b6779;
            --line: #dbe3ee;
            --blue: #2457d6;
            --blue-soft: #eaf1ff;
            --green: #0f766e;
            --green-soft: #e7f7f3;
            --red: #b42318;
            --red-soft: #fff1f0;
            --amber: #92400e;
            --amber-soft: #fff7e6;
            --ink: #0f172a;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: var(--bg);
            color: var(--text);
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
            font-size: 15px;
            line-height: 1.5;
        }

        code, pre {
            font-family: Consolas, "Courier New", monospace;
        }

        code {
            background: #edf2fb;
            color: #163b8f;
            border-radius: 4px;
            padding: 1px 5px;
            font-size: 0.92em;
        }

        .hero {
            background: linear-gradient(125deg, #102a63 0%, #1f4fbf 55%, #0f766e 100%);
            color: #ffffff;
            padding: 30px 20px 28px;
        }

        .hero-inner, main, footer {
            max-width: 1000px;
            margin: 0 auto;
        }

        .eyebrow {
            margin: 0 0 8px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.13em;
            text-transform: uppercase;
            color: #bfdbfe;
        }

        .hero h1 {
            margin: 0 0 8px;
            font-size: 29px;
            line-height: 1.2;
        }

        .hero p {
            margin: 0;
            color: #dbeafe;
            font-size: 15px;
        }

        .hero code {
            background: rgba(255, 255, 255, 0.15);
            color: #ffffff;
        }

        main {
            padding: 22px 20px 30px;
        }

        .card {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 20px 22px;
            margin-bottom: 20px;
            box-shadow: 0 5px 18px rgba(15, 37, 84, 0.06);
        }

        .card h2 {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin: 0 0 10px;
            font-size: 21px;
            line-height: 1.25;
        }

        .tag {
            display: inline-block;
            background: var(--blue);
            color: #ffffff;
            border-radius: 999px;
            padding: 4px 11px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .tag.green { background: var(--green); }

        .card h3 {
            margin: 0 0 8px;
            font-size: 16px;
        }

        .lead {
            margin: 0 0 14px;
            color: var(--muted);
        }

        .muted {
            margin: 4px 0;
            color: var(--muted);
            font-size: 13.5px;
        }

        .two-col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .three-col {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
        }

        .panel {
            background: #f8fafd;
            border: 1px solid var(--line);
            border-radius: 11px;
            padding: 15px 16px;
            min-width: 0;
        }

        .panel.accent-blue { border-top: 4px solid var(--blue); }
        .panel.accent-green { border-top: 4px solid var(--green); }
        .panel.accent-amber { border-top: 4px solid #d97706; }

        .class-line {
            margin: 0 0 8px;
            color: var(--muted);
            font-size: 13px;
        }

        .details {
            margin: 0;
            padding: 10px 12px;
            background: #ffffff;
            border: 1px solid var(--line);
            border-radius: 8px;
            font-size: 14px;
            line-height: 1.55;
        }

        .result-box {
            background: #f4f8ff;
            border-left: 5px solid var(--blue);
            border-radius: 8px;
            padding: 12px 14px;
            margin-top: 12px;
        }

        .result-box p { margin: 4px 0; }

        .big {
            margin: 4px 0;
            font-size: 22px;
            font-weight: 700;
            color: var(--green);
            line-height: 1.25;
        }

        pre.terminal,
        pre.json,
        pre.message {
            margin: 8px 0 10px;
            padding: 11px 13px;
            border-radius: 8px;
            font-size: 12.5px;
            line-height: 1.55;
            white-space: pre-wrap;
            word-break: break-word;
            overflow-x: auto;
        }

        pre.terminal {
            background: #0f172a;
            color: #e2e8f0;
        }

        pre.json {
            background: #0f172a;
            color: #d7f5e9;
            max-height: 320px;
            overflow-y: auto;
        }

        pre.message {
            background: var(--green-soft);
            color: #0b5f58;
            border: 1px solid #b8e5dc;
            font-weight: 600;
            margin-bottom: 0;
        }

        .status-list {
            list-style: none;
            margin: 8px 0 0;
            padding: 0;
        }

        .status-list li {
            padding: 5px 0;
            border-bottom: 1px dashed #d5deeb;
            font-size: 14px;
        }

        .status-list li:last-child { border-bottom: 0; }

        .ok { color: var(--green); font-weight: 700; }
        .err { color: var(--red); font-weight: 700; }
        .warn { color: var(--amber); font-weight: 700; }

        .error-box {
            background: var(--red-soft);
            border: 1px solid #f4c7c3;
            border-radius: 8px;
            padding: 8px 11px;
            margin: 8px 0 0;
            color: var(--red);
            font-size: 13.5px;
            font-weight: 600;
        }

        .finally-box {
            background: var(--amber-soft);
            border-radius: 8px;
            padding: 7px 11px;
            margin: 8px 0 0;
            color: var(--amber);
            font-size: 13.5px;
        }

        .book-table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0 12px;
            font-size: 13.5px;
        }

        .book-table th,
        .book-table td {
            border: 1px solid var(--line);
            padding: 7px 9px;
            text-align: left;
            vertical-align: top;
        }

        .book-table th {
            background: #edf2fb;
            color: #173a86;
            font-weight: 700;
        }

        .book-table tr.removed td {
            color: var(--muted);
            text-decoration: line-through;
            background: #fafbfd;
        }

        .subtask {
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 15px 16px;
            margin-top: 14px;
            background: #fbfcfe;
        }

        .subtask h3 {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            margin: 0 0 8px;
        }

        .pill {
            display: inline-block;
            background: var(--blue-soft);
            color: #173a86;
            border-radius: 999px;
            padding: 2px 9px;
            font-size: 11.5px;
            font-weight: 700;
        }

        .pill.green { background: var(--green-soft); color: #0b5f58; }
        .pill.amber { background: var(--amber-soft); color: var(--amber); }

        .formula {
            margin: 8px 0 10px;
            padding: 10px 12px;
            background: #eef3fb;
            border-radius: 8px;
            color: #1e3a6e;
            font-weight: 600;
            font-family: Consolas, "Courier New", monospace;
            font-size: 13px;
        }

        footer {
            padding: 0 20px 24px;
            color: var(--muted);
            font-size: 12.5px;
            text-align: center;
        }

        @media (max-width: 820px) {
            .two-col, .three-col { grid-template-columns: 1fr; }
            .hero h1 { font-size: 23px; }
        }
    </style>
</head>
<body>
<header class="hero">
    <div class="hero-inner">
        <p class="eyebrow">Лабораторна робота №4 · Варіант 3 · PHP 8.2</p>
        <h1>ООП в PHP: наслідування, трейти, контракти та патерни</h1>
        <p>
            Система продажу товарів у супермаркеті · головний клас <code>Product</code> ·
            локальний запуск через <code>php -S localhost:8000</code>
        </p>
    </div>
</header>

<main>
    <section id="task1" class="card">
        <h2><span class="tag">Завдання 1</span> Абстрактні класи та наслідування</h2>
        <p class="lead">
            Абстрактний клас <code>App\Models\AbstractEntity</code> оголошує захищені властивості
            <code>$id</code> і <code>$createdAt</code> через Constructor Property Promotion та абстрактний метод
            <code>getDetails(): string</code>. Конкретні класи <code>Product</code> і <code>User</code>
            успадковують його та реалізують власне подання даних.
        </p>
        <div class="two-col">
            <div class="panel accent-blue">
                <p class="class-line"><code>final class Product extends AbstractEntity</code></p>
                <h3>Товар супермаркету · 10 атрибутів UML</h3>
                <p class="details"><?php echo $escape($product->getDetails()); ?></p>
                <p class="muted">
                    SKU: <strong><?php echo $escape($product->getSku()); ?></strong> ·
                    штрихкод: <strong><?php echo $escape($product->getBarcode()); ?></strong> ·
                    мін. залишок: <strong><?php echo $product->getMinStock(); ?> шт.</strong>
                </p>
            </div>
            <div class="panel accent-green">
                <p class="class-line"><code>final class User extends AbstractEntity</code></p>
                <h3>Користувач системи</h3>
                <p class="details"><?php echo $escape($user->getDetails()); ?></p>
                <p class="muted">
                    Email: <strong><?php echo $escape($user->getEmail()); ?></strong> ·
                    роль: <strong><?php echo $escape($user->getRole()); ?></strong>
                </p>
            </div>
        </div>
    </section>

    <section id="task2" class="card">
        <h2><span class="tag">Завдання 2</span> Інтерфейс та трейт: експорт у JSON</h2>
        <p class="lead">
            <code>Product</code> реалізує контракт <code>App\Interfaces\ExportableInterface</code>
            (<code>exportToJson(): string</code>) і підключає горизонтальну поведінку
            <code>App\Traits\JsonExportTrait</code> через <code>use</code>.
            Трейт збирає <code>get_object_vars($this)</code> і повертає JSON із підтримкою Unicode.
        </p>
        <pre class="json"><?php echo $escape($productJson); ?></pre>
        <p class="muted">
            Об’єкт <code>Product #101</code> експортовано через <code>exportToJson()</code>;
            у JSON присутні поля <code>id</code>, <code>createdAt</code>, <code>sku</code>,
            <code>barcode</code>, <code>name</code>, <code>price</code>, <code>costPrice</code>,
            <code>vatRate</code>, <code>stockQuantity</code>, <code>minStock</code>, <code>isActive</code>.
        </p>
    </section>

    <section id="task3" class="card">
        <h2><span class="tag">Завдання 3</span> Патерни Singleton і Factory</h2>
        <p class="lead">
            <code>App\Core\Database</code> гарантує єдиний екземпляр підключення (приватні конструктор і
            <code>__clone()</code>, статичний <code>getInstance()</code>), а <code>App\Core\EntityFactory</code>
            централізує створення об’єктів через конструкцію <code>match</code>.
        </p>
        <div class="two-col">
            <div class="panel accent-blue">
                <h3>Singleton · <code>Database::getInstance()</code></h3>
                <p class="muted">Виклик виконано двічі; повідомлення з’являється лише під час створення:</p>
                <pre class="terminal"><?php echo $escape($databaseOutput); ?></pre>
                <ul class="status-list">
                    <li>Перший і другий виклик повернули один екземпляр: <span class="ok"><?php echo $databaseIsSingleton ? 'так (true)' : 'ні (false)'; ?></span></li>
                    <li>DSN підключення: <code><?php echo $escape($databaseDsn); ?></code></li>
                </ul>
            </div>
            <div class="panel accent-green">
                <h3>Factory · <code>EntityFactory::createEntity()</code></h3>
                <ul class="status-list">
                    <li><code>createEntity('product', [...])</code> → <span class="ok">Product #<?php echo $escape($product->getId()); ?></span></li>
                    <li><code>createEntity('user', [...])</code> → <span class="ok">User #<?php echo $escape($user->getId()); ?></span></li>
                    <li>Тип визначається через <code>match (strtolower($type))</code></li>
                    <li>Невідомий тип: <code>createEntity('category', [])</code> → <span class="err"><?php echo $escape($factoryError); ?></span></li>
                </ul>
            </div>
        </div>
    </section>

    <section id="task4" class="card">
        <h2><span class="tag">Завдання 4</span> Dependency Injection у <code>EntityService</code></h2>
        <p class="lead">
            <code>EntityService</code> не створює логер через <code>new</code>, а отримує залежність
            <code>LoggerInterface</code> через конструктор:
            <code>public function __construct(private LoggerInterface $logger) {}</code>.
            У бізнес-методах викликається <code>$this-&gt;logger-&gt;log(...)</code>, тому
            <code>ConsoleLogger</code> і <code>FileLogger</code> взаємозамінні.
        </p>
        <div class="two-col">
            <div class="panel accent-blue">
                <h3><span class="pill">ConsoleLogger</span> розрахунок ПДВ, знижки та виняток</h3>
                <pre class="terminal"><?php echo $escape($consoleLogOutput); ?></pre>
                <ul class="status-list">
                    <li>ПДВ для 42.90 грн × 3 шт. × 7.0 %: <span class="ok"><?php echo number_format($vatAmount, 2, '.', ' '); ?> грн</span></li>
                    <li>Знижка 15 % від 259.99 грн: <span class="ok"><?php echo number_format($discountedPrice, 2, '.', ' '); ?> грн</span></li>
                    <li><code>catch (Exception $e)</code>: <span class="err"><?php echo $escape($discountErrorMessage); ?></span></li>
                    <li><code>finally</code>: <?php echo $escape($discountFinallyMessage); ?></li>
                </ul>
            </div>
            <div class="panel accent-green">
                <h3><span class="pill green">FileLogger</span> запис у файл журналу</h3>
                <pre class="terminal"><?php echo $escape($fileLogOutput); ?></pre>
                <ul class="status-list">
                    <li>Другий екземпляр <code>EntityService</code> отримав <code>FileLogger</code> без зміни коду сервісу</li>
                    <li>Результат <code>applyDiscount(259.99, 15.0)</code>: <span class="ok"><?php echo number_format($fileDiscountedPrice, 2, '.', ' '); ?> грн</span></li>
                    <li>Запис дублюється у <code>storage/logs/app.log</code> (каталог ігнорується Git)</li>
                </ul>
            </div>
        </div>
    </section>

    <section id="task6" class="card">
        <h2><span class="tag green">Завдання 6</span> Індивідуальне завдання · варіант 3</h2>
        <p class="lead">
            Три архітектурні задачі варіанта 3: композиція класів <code>Book</code> і <code>Category</code>
            (табл. 4.2, задача 3), ієрархія двигунів (табл. 4.3, задача 4) та інкапсуляція алгоритму
            розрахунку зарплати <code>Worker</code> (табл. 4.4, задача 3).
        </p>

        <div class="subtask">
            <h3><span class="pill">Таблиця 4.2 · задача 3</span> Книги в категорії <code>Book</code> + <code>Category</code></h3>
            <p class="muted">
                Категорія <strong>#<?php echo $category->getCategoryId(); ?> «<?php echo $escape($category->getName()); ?>»</strong>
                · методи <code>addBook()</code>, <code>removeBook()</code>, <code>searchBooks()</code>
            </p>
            <table class="book-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Назва книги</th>
                        <th>Автори</th>
                        <th>Рік</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($booksBeforeRemoval as $book) { ?>
                        <tr<?php echo $book->getId() === $removedBookId ? ' class="removed"' : ''; ?>>
                            <td><?php echo $book->getId(); ?></td>
                            <td><?php echo $escape($book->getTitle()); ?></td>
                            <td><?php echo $escape($book->getAuthorsAsString()); ?></td>
                            <td><?php echo $book->getPubYear(); ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
            <ul class="status-list">
                <li>
                    Пошук <code>searchBooks('<?php echo $escape($searchQuery); ?>')</code>:
                    <?php if ($searchResults !== []) { ?>
                        <?php foreach ($searchResults as $index => $foundBook) { ?>
                            <span class="ok"><?php echo $escape($foundBook->getTitle()); ?> (<?php echo $escape($foundBook->getAuthorsAsString()); ?>)</span><?php echo $index < count($searchResults) - 1 ? ', ' : ''; ?>
                        <?php } ?>
                    <?php } else { ?>
                        <span class="warn">нічого не знайдено</span>
                    <?php } ?>
                </li>
                <li>
                    <code>removeBook(<?php echo $removedBookId; ?>)</code> «<?php echo $escape($removedBookTitle); ?>»:
                    <span class="<?php echo $removedBook ? 'ok' : 'err'; ?>"><?php echo $removedBook ? 'видалено (true)' : 'не знайдено (false)'; ?></span>
                </li>
                <li>
                    Залишилося книг у категорії: <strong><?php echo count($remainingBooks); ?></strong> —
                    <?php echo $escape(implode(', ', array_map(static fn (Book $item): string => $item->getTitle(), $remainingBooks))); ?>
                </li>
            </ul>
        </div>

        <div class="subtask">
            <h3><span class="pill amber">Таблиця 4.3 · задача 4</span> Ієрархія <code>Engine → DieselEngine → TurbojetEngine</code></h3>
            <p class="muted">
                Абстрактний метод <code>startEngine(): string</code> перевизначено в нащадках;
                <code>DieselEngine</code> звертається до <code>parent::prepareSystems()</code>,
                а <code>TurbojetEngine</code> — до <code>parent::startEngine()</code>.
            </p>
            <div class="two-col">
                <div class="panel">
                    <p class="class-line"><code>class DieselEngine extends Engine</code> · модель <?php echo $escape($dieselEngine->getModel()); ?></p>
                    <pre class="message"><?php echo $escape($dieselMessage); ?></pre>
                </div>
                <div class="panel">
                    <p class="class-line"><code>class TurbojetEngine extends DieselEngine</code> · модель <?php echo $escape($turbojetEngine->getModel()); ?></p>
                    <pre class="message"><?php echo $escape($turbojetMessage); ?></pre>
                </div>
            </div>
        </div>

        <div class="subtask">
            <h3><span class="pill green">Таблиця 4.4 · задача 3</span> Клас <code>Worker</code> · зарплата</h3>
            <p class="muted">
                Властивості <code>readonly</code> задаються через Constructor Property Promotion:
                базова ставка <strong><?php echo number_format($worker->getBaseRate(), 2, '.', ' '); ?> грн</strong>,
                кількість продукції <strong><?php echo $worker->getProductCount(); ?> шт.</strong>,
                ціна одиниці <strong><?php echo number_format($worker->getProductPrice(), 2, '.', ' '); ?> грн</strong>.
            </p>
            <p class="formula">$Base + ($PCount × 0.05 × $PP) = <?php echo number_format($worker->getBaseRate(), 2, '.', ''); ?> + (<?php echo $worker->getProductCount(); ?> × 0.05 × <?php echo number_format($worker->getProductPrice(), 2, '.', ''); ?>)</p>
            <div class="result-box">
                <p class="big">Зарплата: <?php echo number_format($workerSalary, 2, '.', ' '); ?> грн</p>
                <p class="muted">Преміальна частина (5 % від вартості виготовленої продукції): <strong><?php echo number_format($workerBonus, 2, '.', ' '); ?> грн</strong></p>
            </div>
        </div>
    </section>
</main>

<footer>
    Лабораторна робота №4 · PHP <?php echo PHP_VERSION; ?> · Composer autoload · PHPUnit 10.5 · Laravel Pint ·
    <code>php -S localhost:8000</code>
</footer>
</body>
</html>
