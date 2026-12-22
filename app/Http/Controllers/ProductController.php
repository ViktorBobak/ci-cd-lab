<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    /**
     * Повертає список товарів із жадібно завантаженими категорією та постачальниками.
     * Eager Loading (with) усуває проблему N+1 запитів.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min(50, (int) $request->query('per_page', 15)));

        $query = Product::query()
            ->with(['category:id,name,slug', 'suppliers:id,name,email'])
            ->orderBy('id');

        if (! $request->boolean('include_inactive')) {
            $query->where('is_active', true);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->query('category_id'));
        }

        if ($request->filled('supplier_id')) {
            $query->whereHas('suppliers', fn ($q) => $q->where('suppliers.id', (int) $request->query('supplier_id')));
        }

        if ($request->filled('search')) {
            $search = '%'.$request->string('search')->toString().'%';
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', $search)
                    ->orWhere('sku', 'like', $search)
                    ->orWhere('barcode', 'like', $search);
            });
        }

        $products = $query->paginate($perPage);

        return response()->json([
            'status' => 'success',
            'meta' => [
                'total' => $products->total(),
                'per_page' => $products->perPage(),
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
            ],
            'data' => $products->items(),
        ], 200);
    }

    /**
     * Створює товар у БД, валідує зовнішній ключ category_id та синхронізує M:M-зв'язок із постачальниками.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'sku' => ['required', 'string', 'max:32', 'unique:products,sku'],
            'barcode' => ['required', 'string', 'regex:/^\d{8,14}$/', 'unique:products,barcode'],
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'price' => ['required', 'numeric', 'min:0.01'],
            'cost_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'vat_rate' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100'],
            'stock_quantity' => [
                'required',
                'integer',
                'min:0',
                'max:'.(int) config('products.max_stock_quantity', 100000),
            ],
            'min_stock' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
            'suppliers' => ['sometimes', 'array'],
            'suppliers.*' => ['integer', 'distinct', 'exists:suppliers,id'],
        ]);

        $price = round((float) $validated['price'], 2);
        $supplierIds = array_values($validated['suppliers'] ?? []);
        unset($validated['suppliers']);

        $validated['price'] = $price;
        $validated['cost_price'] = array_key_exists('cost_price', $validated) && $validated['cost_price'] !== null
            ? round((float) $validated['cost_price'], 2)
            : round($price * 0.8, 2);
        $validated['vat_rate'] = array_key_exists('vat_rate', $validated) && $validated['vat_rate'] !== null
            ? round((float) $validated['vat_rate'], 2)
            : 20.0;
        $validated['stock_quantity'] = (int) $validated['stock_quantity'];
        $validated['min_stock'] = (int) ($validated['min_stock'] ?? 5);
        $validated['is_active'] = (bool) ($validated['is_active'] ?? true);

        $product = Product::create($validated);

        $syncData = [];
        foreach ($supplierIds as $index => $supplierId) {
            $syncData[$supplierId] = [
                'supply_price' => $product->cost_price,
                'lead_time_days' => 3,
                'is_primary' => $index === 0,
            ];
        }
        $product->suppliers()->sync($syncData);
        $product->load(['category:id,name,slug', 'suppliers:id,name,email']);

        return response()->json([
            'status' => 'created',
            'message' => 'Товар успішно збережено в базі даних супермаркету.',
            'data' => $product,
        ], 201);
    }

    /**
     * Повертає товар разом із категорією та постачальниками.
     */
    public function show(string $id): JsonResponse
    {
        $product = Product::with(['category:id,name,slug', 'suppliers:id,name,email'])
            ->find((int) $id);

        if ($product === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Товар із зазначеним ідентифікатором не знайдено.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $product,
        ], 200);
    }

    /**
     * Оновлює товар і (за наявності) пересинхронізовує зв'язок M:M із постачальниками.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $product = Product::find((int) $id);
        if ($product === null) {
            return response()->json(['status' => 'error', 'message' => 'Товар не знайдено.'], 404);
        }

        $validated = $request->validate([
            'category_id' => ['sometimes', 'required', 'integer', 'exists:categories,id'],
            'sku' => ['sometimes', 'required', 'string', 'max:32', Rule::unique('products', 'sku')->ignore($product->id)],
            'barcode' => ['sometimes', 'required', 'string', 'regex:/^\d{8,14}$/', Rule::unique('products', 'barcode')->ignore($product->id)],
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:255'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0.01'],
            'cost_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'vat_rate' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100'],
            'stock_quantity' => ['sometimes', 'required', 'integer', 'min:0', 'max:'.(int) config('products.max_stock_quantity', 100000)],
            'min_stock' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
            'suppliers' => ['sometimes', 'array'],
            'suppliers.*' => ['integer', 'distinct', 'exists:suppliers,id'],
        ]);

        $supplierIds = $validated['suppliers'] ?? null;
        unset($validated['suppliers']);
        $product->update($validated);

        if ($supplierIds !== null) {
            $syncData = [];
            foreach (array_values($supplierIds) as $index => $supplierId) {
                $syncData[$supplierId] = [
                    'supply_price' => $product->cost_price,
                    'lead_time_days' => 3,
                    'is_primary' => $index === 0,
                ];
            }
            $product->suppliers()->sync($syncData);
        }

        $product->load(['category:id,name,slug', 'suppliers:id,name,email']);

        return response()->json(['status' => 'updated', 'data' => $product], 200);
    }

    /**
     * Видаляє товар із БД (каскадно очищає product_supplier).
     */
    public function destroy(string $id): JsonResponse
    {
        $product = Product::find((int) $id);
        if ($product === null) {
            return response()->json(['status' => 'error', 'message' => 'Товар не знайдено.'], 404);
        }

        $product->delete();

        return response()->json(['status' => 'deleted', 'message' => 'Товар видалено.'], 200);
    }
}
