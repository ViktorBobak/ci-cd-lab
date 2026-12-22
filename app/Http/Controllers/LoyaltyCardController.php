<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\LoyaltyCard;
use Illuminate\Http\JsonResponse;

class LoyaltyCardController extends Controller
{
    public function index(): JsonResponse
    {
        $cards = LoyaltyCard::with('customer:id,full_name,phone,email')->orderBy('id')->get();

        return response()->json(['status' => 'success', 'meta' => ['total' => $cards->count()], 'data' => $cards], 200);
    }

    public function show(string $id): JsonResponse
    {
        $card = LoyaltyCard::with('customer.sales')->find((int) $id);
        if ($card === null) {
            return response()->json(['status' => 'error', 'message' => 'Картку лояльності не знайдено.'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $card], 200);
    }
}
