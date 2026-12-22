<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Receipt;
use Illuminate\Http\JsonResponse;

class ReceiptController extends Controller
{
    public function index(): JsonResponse
    {
        $receipts = Receipt::with('sale:id,receipt_number,total,status')->orderByDesc('id')->get();

        return response()->json(['status' => 'success', 'meta' => ['total' => $receipts->count()], 'data' => $receipts], 200);
    }

    public function show(string $id): JsonResponse
    {
        $receipt = Receipt::with('sale.items.product', 'sale.payments', 'sale.employee.user')->find((int) $id);
        if ($receipt === null) {
            return response()->json(['status' => 'error', 'message' => 'Чек не знайдено.'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $receipt], 200);
    }
}
