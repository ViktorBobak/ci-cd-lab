<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\JsonResponse;

class PaymentController extends Controller
{
    public function index(): JsonResponse
    {
        $payments = Payment::with('sale:id,receipt_number,total,status')->orderByDesc('id')->get();

        return response()->json(['status' => 'success', 'meta' => ['total' => $payments->count()], 'data' => $payments], 200);
    }

    public function show(string $id): JsonResponse
    {
        $payment = Payment::with('sale.items.product')->find((int) $id);
        if ($payment === null) {
            return response()->json(['status' => 'error', 'message' => 'Платіж не знайдено.'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $payment], 200);
    }
}
