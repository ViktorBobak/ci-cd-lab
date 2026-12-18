<?php

declare(strict_types=1);

/*
 * Завдання 1. Індексний масив товарів (сортування sort()) і
 * асоціативний масив головного класу Product (10 атрибутів UML-діаграми).
 */

$arrayOriginalProducts = ['Яблука', 'Хліб', 'Сир', 'Молоко', 'Кава'];
$arraySortedProducts = $arrayOriginalProducts;
sort($arraySortedProducts, SORT_STRING);

$arrayProductCard = [
    'id' => 101,
    'sku' => 'SKU-101',
    'barcode' => '4820000001017',
    'name' => 'Молоко 2,5% 1 л',
    'price' => 42.90,
    'costPrice' => 32.50,
    'vatRate' => 7.0,
    'stockQuantity' => 28,
    'minStock' => 10,
    'isActive' => true,
];
?>
<section id="task1" class="card">
    <h2><span class="tag">Завдання 1</span> Масиви та структури даних</h2>
    <p class="lead">
        Домен — система продажу товарів у супермаркеті; головний клас — <code>Product</code>.
        Реалізація: <code>app/Models/EntityArray.php</code>.
    </p>
    <div class="two-col">
        <div class="panel">
            <h3>Індексний масив · 5 товарів · <code>sort()</code></h3>
            <p class="muted">
                До сортування:
                <?php echo htmlspecialchars(implode(', ', $arrayOriginalProducts), ENT_QUOTES, 'UTF-8'); ?>
            </p>
            <ol class="chips vertical">
                <?php foreach ($arraySortedProducts as $arrayProductName) { ?>
                    <li><?php echo htmlspecialchars($arrayProductName, ENT_QUOTES, 'UTF-8'); ?></li>
                <?php } ?>
            </ol>
        </div>
        <div class="panel">
            <h3>Асоціативний масив <code>Product</code> · 10 атрибутів UML</h3>
            <ul class="kv-list">
                <?php foreach ($arrayProductCard as $arrayAttribute => $arrayValue) { ?>
                    <li>
                        <code><?php echo htmlspecialchars((string) $arrayAttribute, ENT_QUOTES, 'UTF-8'); ?></code>
                        <span>
                            <?php
                            $arrayDisplayValue = match (true) {
                                is_bool($arrayValue) => $arrayValue ? 'true' : 'false',
                                is_float($arrayValue) => number_format($arrayValue, $arrayAttribute === 'vatRate' ? 1 : 2, '.', ''),
                                default => (string) $arrayValue,
                            };
                    echo htmlspecialchars($arrayDisplayValue, ENT_QUOTES, 'UTF-8');
                    ?>
                        </span>
                    </li>
                <?php } ?>
            </ul>
        </div>
    </div>
</section>
