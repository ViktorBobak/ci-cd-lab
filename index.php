<?php

declare(strict_types=1);

use App\Services\DataProcessor;
use App\Services\EntityService;
use Faker\Factory;

require_once __DIR__.'/vendor/autoload.php';

$entityService = new EntityService;
$dataProcessor = new DataProcessor;

// Завдання 3: Faker генерує 10 цін на товари (грн), анонімна функція з use фільтрує їх.
$faker = Factory::create('uk_UA');
$productPrices = [];

for ($i = 0; $i < 10; $i++) {
    $productPrices[] = $faker->randomFloat(2, 25, 1200);
}

$minPriceThreshold = 500.0;
$filteredPrices = array_values(array_filter(
    $productPrices,
    static function (float $price) use ($minPriceThreshold): bool {
        return $price > $minPriceThreshold;
    }
));
$filteredSum = array_sum($filteredPrices);

// Завдання 2: типізована операція Product::calculateVat().
$vatPrice = 42.90;
$vatQuantity = 3;
$vatRate = 7.0;
$goodsTotal = round($vatPrice * $vatQuantity, 2);
$vatAmount = $entityService->calculateVat($vatPrice, $vatQuantity, $vatRate);
$totalWithVat = round($goodsTotal + $vatAmount, 2);

// Завдання 4: коректна знижка та обробка винятку для знижки 150 %.
$discountPrice = 259.99;
$validDiscount = 15.0;
$invalidDiscount = 150.0;
$discountedPrice = $entityService->applyDiscount($discountPrice, $validDiscount);
$savedAmount = round($discountPrice - $discountedPrice, 2);

$discountErrorMessage = '';
$discountAttemptFinished = false;

try {
    $invalidResult = $entityService->applyDiscount($discountPrice, $invalidDiscount);
    $discountErrorMessage = 'Помилки не сталося: '.$invalidResult;
} catch (Exception $e) {
    $discountErrorMessage = $e->getMessage();
} finally {
    $discountAttemptFinished = true;
}

// Завдання 5 (варіант 3): три алгоритмічні функції з DataProcessor.
$numbersInput = [-3, 5, 0, 7, -2];
$numbersResult = $dataProcessor->insertZeroAfterPositive($numbersInput);

$sentenceInput = 'Сьогодні у супермаркеті діє акція на свіжий хліб та молоко';
$lastThreeWords = $dataProcessor->getLastThreeWords($sentenceInput);

$mixedInput = 'Sale2026Laravel8PHP';
$mixedResult = $dataProcessor->sortDigitsBeforeLetters($mixedInput);
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Лабораторна робота №3 · Варіант 3 · PHP</title>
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

        .hero-inner, main {
            max-width: 980px;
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

        .big {
            margin: 8px 0 4px;
            font-size: 26px;
            font-weight: 700;
            color: var(--green);
            line-height: 1.2;
        }

        .two-col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .panel {
            background: #f8fafd;
            border: 1px solid var(--line);
            border-radius: 11px;
            padding: 15px 16px;
        }

        .chips {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            list-style: none;
            padding: 0;
            margin: 10px 0 0;
        }

        .chips.numbered {
            counter-reset: chip;
            flex-direction: column;
            align-items: flex-start;
        }

        .chips.numbered li {
            counter-increment: chip;
            display: flex;
            align-items: center;
            gap: 8px;
            background: var(--blue-soft);
            border: 1px solid #c7d9ff;
            color: #173a86;
            border-radius: 8px;
            padding: 4px 12px 4px 6px;
            font-weight: 600;
        }

        .chips.numbered li::before {
            content: counter(chip);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 21px;
            height: 21px;
            border-radius: 50%;
            background: var(--blue);
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
        }

        .kv-list {
            list-style: none;
            padding: 0;
            margin: 8px 0 0;
        }

        .kv-list li {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 5px 0;
            border-bottom: 1px dashed #d5deeb;
        }

        .kv-list li:last-child { border-bottom: 0; }

        .kv-list code {
            background: transparent;
            color: #173a86;
            padding: 0;
            font-weight: 700;
        }

        .kv-list span {
            font-weight: 600;
            text-align: right;
        }

        .result-box {
            background: #f4f8ff;
            border-left: 5px solid var(--blue);
            border-radius: 8px;
            padding: 13px 16px;
            margin-top: 12px;
        }

        .result-box p { margin: 4px 0; }

        .price-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
            margin: 8px 0 12px;
        }

        .price-chip {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            padding: 4px 9px;
            font-family: Consolas, "Courier New", monospace;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
        }

        .price-chip.selected {
            background: var(--green-soft);
            border-color: #86d4c8;
            color: #0b5f58;
        }

        .summary {
            margin: 6px 0 0;
            font-size: 14px;
        }

        .error-panel {
            background: #fffafa;
            border-color: #f4c7c3;
            border-left: 5px solid var(--red);
        }

        .error-text {
            margin: 8px 0;
            color: var(--red);
            font-weight: 700;
        }

        .finally-text {
            margin: 6px 0 0;
            color: var(--amber);
            background: var(--amber-soft);
            border-radius: 6px;
            padding: 6px 9px;
            font-size: 13.5px;
        }

        .algo-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
            margin-top: 12px;
        }

        .algo {
            background: #f8fafd;
            border: 1px solid var(--line);
            border-radius: 11px;
            padding: 14px;
            min-width: 0;
        }

        .algo-no {
            margin: 0 0 4px;
            color: var(--blue);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .algo h3 {
            margin: 0 0 10px;
            font-size: 15px;
        }

        .algo pre {
            margin: 3px 0 10px;
            padding: 9px 10px;
            background: #eef3fb;
            border-radius: 7px;
            color: #1e3a6e;
            font-size: 12.5px;
            white-space: pre-wrap;
            word-break: break-word;
        }

        .algo pre.out {
            background: var(--green-soft);
            color: #0b5f58;
            font-weight: 700;
            margin-bottom: 0;
        }

        footer {
            max-width: 980px;
            margin: 0 auto;
            padding: 0 20px 24px;
            color: var(--muted);
            font-size: 12.5px;
            text-align: center;
        }

        @media (max-width: 760px) {
            .two-col, .algo-grid { grid-template-columns: 1fr; }
            .hero h1 { font-size: 23px; }
        }
    </style>
</head>
<body>
<header class="hero">
    <div class="hero-inner">
        <p class="eyebrow">Лабораторна робота №3 · Варіант 3 · PHP 8.2</p>
        <h1>Основи PHP: структури даних, функції, Composer</h1>
        <p>
            Система продажу товарів у супермаркеті · головний клас <code>Product</code> ·
            локальний запуск через <code>php -S localhost:8000</code>
        </p>
    </div>
</header>

<main>
    <?php require __DIR__.'/app/Models/EntityArray.php'; ?>

    <section id="task2" class="card">
        <h2><span class="tag">Завдання 2</span> Користувацька функція та строга типізація</h2>
        <p class="lead">
            Метод <code>EntityService::calculateVat(float $price, int $quantity, float $vatRate = 20.0): float</code>
            реалізує операцію <code>Product::calculateVat()</code> із діаграми класів.
            Файл <code>app/Services/EntityService.php</code> починається з <code>declare(strict_types=1);</code>.
        </p>
        <div class="result-box">
            <p><code>calculateVat(<?php echo number_format($vatPrice, 2, '.', ''); ?>, <?php echo $vatQuantity; ?>, <?php echo number_format($vatRate, 1, '.', ''); ?>)</code></p>
            <p class="big">ПДВ: <?php echo number_format($vatAmount, 2, '.', ' '); ?> грн</p>
            <p class="muted">
                Ціна товару: <?php echo number_format($vatPrice, 2, '.', ' '); ?> грн ·
                кількість: <?php echo $vatQuantity; ?> шт. ·
                ставка ПДВ: <?php echo number_format($vatRate, 1, '.', ''); ?> % ·
                вартість партії: <strong><?php echo number_format($goodsTotal, 2, '.', ' '); ?> грн</strong> ·
                разом із ПДВ: <strong><?php echo number_format($totalWithVat, 2, '.', ' '); ?> грн</strong>
            </p>
        </div>
    </section>

    <section id="task3" class="card">
        <h2><span class="tag">Завдання 3</span> Анонімні функції (замикання) та Faker</h2>
        <p class="lead">
            Бібліотека <code>FakerPHP</code> генерує 10 випадкових цін на товари, а
            <code>array_filter()</code> з анонімною функцією та <code>use ($minPriceThreshold)</code>
            залишає лише ціни, більші за зовнішній критерій.
        </p>
        <div class="result-box">
            <p class="muted"><strong>Усі 10 цін (грн):</strong> <code>randomFloat(2, 25, 1200)</code>, локаль <code>uk_UA</code></p>
            <div class="price-grid">
                <?php foreach ($productPrices as $price) { ?>
                    <span class="price-chip"><?php echo number_format($price, 2, '.', ' '); ?></span>
                <?php } ?>
            </div>
            <p class="muted">
                <strong>Критерій:</strong> ціна &gt; <code>$minPriceThreshold = <?php echo number_format($minPriceThreshold, 2, '.', ' '); ?> грн</code>
            </p>
            <div class="price-grid">
                <?php foreach ($filteredPrices as $price) { ?>
                    <span class="price-chip selected"><?php echo number_format($price, 2, '.', ' '); ?></span>
                <?php } ?>
            </div>
            <p class="summary">
                Відібрано <strong><?php echo count($filteredPrices); ?></strong> із 10 цін ·
                сума відібраних: <strong><?php echo number_format($filteredSum, 2, '.', ' '); ?> грн</strong>
            </p>
        </div>
    </section>

    <section id="task4" class="card">
        <h2><span class="tag">Завдання 4</span> Обробка винятків: try / catch / finally</h2>
        <p class="lead">
            Метод <code>EntityService::applyDiscount(float $price, float $discount): float</code>
            повертає ціну зі знижкою, а для знижки поза межами 0–100 викидає
            <code>Exception('Неприпустиме значення знижки!')</code>.
        </p>
        <div class="two-col">
            <div class="panel">
                <h3>Коректний розрахунок знижки</h3>
                <p><code>applyDiscount(<?php echo number_format($discountPrice, 2, '.', ''); ?>, <?php echo number_format($validDiscount, 1, '.', ''); ?>)</code></p>
                <p class="big"><?php echo number_format($discountedPrice, 2, '.', ' '); ?> грн</p>
                <p class="muted">
                    Ціна без знижки: <?php echo number_format($discountPrice, 2, '.', ' '); ?> грн ·
                    знижка <?php echo number_format($validDiscount, 0); ?> % ·
                    економія: <strong><?php echo number_format($savedAmount, 2, '.', ' '); ?> грн</strong>
                </p>
            </div>
            <div class="panel error-panel">
                <h3>Некоректна знижка 150 % · try / catch / finally</h3>
                <p class="muted"><code>try { applyDiscount(<?php echo number_format($discountPrice, 2, '.', ''); ?>, <?php echo number_format($invalidDiscount, 0); ?>); }</code></p>
                <p class="error-text">catch (Exception $e): <?php echo htmlspecialchars($discountErrorMessage, ENT_QUOTES, 'UTF-8'); ?></p>
                <p class="finally-text">
                    finally: <?php echo $discountAttemptFinished ? 'Завершення спроби розрахунку.' : 'Блок не виконано'; ?>
                </p>
            </div>
        </div>
    </section>

    <section id="task5" class="card">
        <h2><span class="tag">Завдання 5</span> Індивідуальне алгоритмічне завдання · варіант 3</h2>
        <p class="lead">
            Три типові функції класу <code>App\Services\DataProcessor</code>
            (<code>app/Services/DataProcessor.php</code>) для задач 2, 3 і 7 з таблиць 3.2–3.4.
        </p>
        <div class="algo-grid">
            <div class="algo">
                <p class="algo-no">Таблиця 3.2 · задача 2</p>
                <h3>Вставити 0 після кожного додатного елемента</h3>
                <p class="muted">Вхідний масив:</p>
                <pre>[<?php echo htmlspecialchars(implode(', ', $numbersInput), ENT_QUOTES, 'UTF-8'); ?>]</pre>
                <p class="muted">Результат <code>insertZeroAfterPositive()</code>:</p>
                <pre class="out">[<?php echo htmlspecialchars(implode(', ', $numbersResult), ENT_QUOTES, 'UTF-8'); ?>]</pre>
            </div>
            <div class="algo">
                <p class="algo-no">Таблиця 3.3 · задача 3</p>
                <h3>Вибрати і зберегти 3 останні слова</h3>
                <p class="muted">Вхідний рядок:</p>
                <pre><?php echo htmlspecialchars($sentenceInput, ENT_QUOTES, 'UTF-8'); ?></pre>
                <p class="muted">Результат <code>getLastThreeWords()</code>:</p>
                <pre class="out"><?php echo htmlspecialchars(json_encode($lastThreeWords, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?></pre>
                <p class="muted">Разом: <strong><?php echo htmlspecialchars(implode(' ', $lastThreeWords), ENT_QUOTES, 'UTF-8'); ?></strong></p>
            </div>
            <div class="algo">
                <p class="algo-no">Таблиця 3.4 · задача 7</p>
                <h3>Цифри на початок, літери в кінець</h3>
                <p class="muted">Вхідний рядок:</p>
                <pre><?php echo htmlspecialchars($mixedInput, ENT_QUOTES, 'UTF-8'); ?></pre>
                <p class="muted">Результат <code>sortDigitsBeforeLetters()</code>:</p>
                <pre class="out"><?php echo htmlspecialchars($mixedResult, ENT_QUOTES, 'UTF-8'); ?></pre>
            </div>
        </div>
    </section>
</main>

<footer>
    Локальний сервер: <code>php -S localhost:8000</code> · PHP <?php echo PHP_VERSION; ?> ·
    Composer autoload · FakerPHP 1.24 · Laravel Pint · PHPUnit 10.5
</footer>
</body>
</html>
