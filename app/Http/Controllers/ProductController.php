<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Тимчасове in-memory сховище товарів супермаркету.
     *
     * У лабораторній роботі №6 буде замінено на моделі Eloquent ORM
     * та таблицю products реляційної бази даних.
     *
     * @var array<int, array<string, int|float|string|bool>>
     */
    private array $items = [
        [
            'id' => 1,
            'sku' => 'SKU-1001',
            'barcode' => '4820001234567',
            'name' => 'Молоко «Селянське» 2,5% 1 л',
            'price' => 42.90,
            'cost_price' => 31.50,
            'vat_rate' => 20.0,
            'stock_quantity' => 48,
            'min_stock' => 10,
            'is_active' => true,
        ],
        [
            'id' => 2,
            'sku' => 'SKU-1002',
            'barcode' => '4820001234574',
            'name' => 'Хліб «Український» житній 650 г',
            'price' => 28.50,
            'cost_price' => 19.80,
            'vat_rate' => 20.0,
            'stock_quantity' => 35,
            'min_stock' => 8,
            'is_active' => true,
        ],
        [
            'id' => 3,
            'sku' => 'SKU-1003',
            'barcode' => '4820001234581',
            'name' => 'Сир кисломолочний 9% 400 г',
            'price' => 64.90,
            'cost_price' => 49.20,
            'vat_rate' => 20.0,
            'stock_quantity' => 12,
            'min_stock' => 6,
            'is_active' => true,
        ],
        [
            'id' => 4,
            'sku' => 'SKU-1004',
            'barcode' => '4820001234598',
            'name' => 'Кава мелена «Арабіка» 250 г',
            'price' => 289.00,
            'cost_price' => 214.50,
            'vat_rate' => 20.0,
            'stock_quantity' => 7,
            'min_stock' => 4,
            'is_active' => true,
        ],
    ];

    /**
     * Повертає перелік товарів довідника у форматі JSON (HTTP 200 OK).
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'meta' => [
                'total' => count($this->items),
            ],
            'data' => array_values($this->items),
        ], 200);
    }

    /**
     * Створює новий товар у довіднику після декларативної валідації (HTTP 201 Created).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'sku' => [
                'required',
                'string',
                'max:32',
                function (string $attribute, mixed $value, Closure $fail): void {
                    foreach ($this->items as $item) {
                        if ($item['sku'] === $value) {
                            $fail('Товар із таким SKU вже існує в довіднику.');

                            return;
                        }
                    }
                },
            ],
            'barcode' => [
                'required',
                'string',
                'regex:/^\d{8,14}$/',
                function (string $attribute, mixed $value, Closure $fail): void {
                    foreach ($this->items as $item) {
                        if ($item['barcode'] === $value) {
                            $fail('Товар із таким штрихкодом вже існує в довіднику.');

                            return;
                        }
                    }
                },
            ],
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'price' => ['required', 'numeric', 'min:0.01'],
            'stock_quantity' => [
                'required',
                'integer',
                'min:0',
                'max:'.(int) config('products.max_stock_quantity', 100000),
            ],
            'cost_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'vat_rate' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100'],
            'min_stock' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $price = round((float) $validated['price'], 2);
        $nextId = max(array_column($this->items, 'id')) + 1;

        $newItem = [
            'id' => $nextId,
            'sku' => $validated['sku'],
            'barcode' => $validated['barcode'],
            'name' => $validated['name'],
            'price' => $price,
            'cost_price' => array_key_exists('cost_price', $validated) && $validated['cost_price'] !== null
                ? round((float) $validated['cost_price'], 2)
                : round($price * 0.8, 2),
            'vat_rate' => array_key_exists('vat_rate', $validated) && $validated['vat_rate'] !== null
                ? round((float) $validated['vat_rate'], 2)
                : 20.0,
            'stock_quantity' => (int) $validated['stock_quantity'],
            'min_stock' => (int) ($validated['min_stock'] ?? 5),
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ];

        $this->items[] = $newItem;

        return response()->json([
            'status' => 'created',
            'message' => 'Товар успішно додано до довідника супермаркету.',
            'data' => $newItem,
        ], 201);
    }

    /**
     * Повертає товар за числовим ідентифікатором (HTTP 200 OK або 404 Not Found).
     */
    public function show(string $id): JsonResponse
    {
        $itemId = (int) $id;

        foreach ($this->items as $item) {
            if ($item['id'] === $itemId) {
                return response()->json([
                    'status' => 'success',
                    'data' => $item,
                ], 200);
            }
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Товар із зазначеним ідентифікатором не знайдено.',
        ], 404);
    }
}
