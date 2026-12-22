<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Receipt;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SaleController extends Controller
{
    private const RELATIONS = [
        'employee.user:id,name,email',
        'customer.loyaltyCard',
        'items.product:id,name,sku,price',
        'payments',
        'receipt',
    ];

    public function index(): JsonResponse
    {
        $sales = Sale::query()
            ->with(self::RELATIONS)
            ->orderByDesc('id')
            ->paginate(15);

        return response()->json([
            'status' => 'success',
            'meta' => ['total' => $sales->total(), 'per_page' => $sales->perPage(), 'current_page' => $sales->currentPage()],
            'data' => $sales->items(),
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'customer_id' => ['sometimes', 'nullable', 'integer', 'exists:customers,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', 'in:cash,card'],
            'tendered' => ['sometimes', 'numeric', 'min:0'],
        ]);

        $sale = DB::transaction(function () use ($validated): Sale {
            $customer = isset($validated['customer_id'])
                ? Customer::with('loyaltyCard')->find((int) $validated['customer_id'])
                : null;
            $discountPercent = (float) ($customer?->loyaltyCard?->discount_percent ?? 0.0);

            $subtotal = 0.0;
            $discountTotal = 0.0;
            $vatTotal = 0.0;
            $preparedItems = [];

            foreach ($validated['items'] as $row) {
                $product = Product::query()->lockForUpdate()->find((int) $row['product_id']);
                $quantity = (int) $row['quantity'];

                if ($product === null || ! $product->is_active) {
                    throw ValidationException::withMessages(['items' => 'Товар відсутній або неактивний.']);
                }

                if (! $product->isAvailable($quantity)) {
                    throw ValidationException::withMessages([
                        'items' => "Недостатньо товару «{$product->name}» на складі (залишок {$product->stock_quantity}).",
                    ]);
                }

                $lineSubtotal = round((float) $product->price * $quantity, 2);
                $lineDiscount = round($lineSubtotal * $discountPercent / 100, 2);
                $lineTotal = round($lineSubtotal - $lineDiscount, 2);
                $vatAmount = round($lineTotal * (float) $product->vat_rate / (100 + (float) $product->vat_rate), 2);

                $preparedItems[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'unit_price' => (float) $product->price,
                    'discount_percent' => $discountPercent,
                    'vat_amount' => $vatAmount,
                    'line_total' => $lineTotal,
                ];

                $subtotal += $lineSubtotal;
                $discountTotal += $lineDiscount;
                $vatTotal += $vatAmount;
            }

            $total = round($subtotal - $discountTotal, 2);

            $sale = Sale::create([
                'employee_id' => (int) $validated['employee_id'],
                'customer_id' => $customer?->id,
                'receipt_number' => 'RCP-'.Str::upper(Str::random(8)),
                'status' => 'completed',
                'subtotal' => round($subtotal, 2),
                'discount_total' => round($discountTotal, 2),
                'vat_total' => round($vatTotal, 2),
                'total' => $total,
            ]);

            foreach ($preparedItems as $item) {
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item['product']->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'discount_percent' => $item['discount_percent'],
                    'vat_amount' => $item['vat_amount'],
                    'line_total' => $item['line_total'],
                ]);
                $item['product']->decrement('stock_quantity', $item['quantity']);
            }

            $tendered = (float) ($validated['tendered'] ?? $total);
            $change = $validated['payment_method'] === 'cash' ? max(0.0, round($tendered - $total, 2)) : 0.0;

            Payment::create([
                'sale_id' => $sale->id,
                'method' => $validated['payment_method'],
                'amount' => $validated['payment_method'] === 'cash' ? $tendered : $total,
                'change_amount' => $change,
                'transaction_ref' => $validated['payment_method'] === 'card' ? 'TX-'.Str::upper(Str::random(12)) : null,
                'status' => 'approved',
                'paid_at' => now(),
            ]);

            Receipt::create([
                'sale_id' => $sale->id,
                'number' => 'R-'.now()->format('ymdHis').'-'.$sale->id,
                'fiscal_number' => 'FN-'.now()->format('ymdHis').$sale->id,
                'issued_at' => now(),
                'total' => $total,
                'vat_total' => round($vatTotal, 2),
                'print_status' => 'printed',
            ]);

            return $sale->load(self::RELATIONS);
        });

        return response()->json(['status' => 'created', 'data' => $sale], 201);
    }

    public function show(string $id): JsonResponse
    {
        $sale = Sale::with(self::RELATIONS)->find((int) $id);
        if ($sale === null) {
            return response()->json(['status' => 'error', 'message' => 'Продаж не знайдено.'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $sale], 200);
    }
}
