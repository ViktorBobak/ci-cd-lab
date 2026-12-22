<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\LoyaltyCard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CustomerController extends Controller
{
    public function index(): JsonResponse
    {
        $customers = Customer::query()->with('loyaltyCard')->withCount('sales')->orderBy('id')->get();

        return response()->json(['status' => 'success', 'meta' => ['total' => $customers->count()], 'data' => $customers], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:32', 'unique:customers,phone'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255', 'unique:customers,email'],
            'bonus_balance' => ['sometimes', 'numeric', 'min:0'],
            'discount_percent' => ['sometimes', 'numeric', 'min:0', 'max:30'],
        ]);

        $customer = DB::transaction(function () use ($validated): Customer {
            $discount = (float) ($validated['discount_percent'] ?? 5.0);
            unset($validated['discount_percent']);
            $customer = Customer::create($validated);
            LoyaltyCard::create([
                'customer_id' => $customer->id,
                'card_number' => 'LC-'.Str::upper(Str::random(10)),
                'discount_percent' => $discount,
                'bonus_balance' => $customer->bonus_balance,
                'issued_at' => now()->toDateString(),
                'status' => 'active',
            ]);

            return $customer->load('loyaltyCard');
        });

        return response()->json(['status' => 'created', 'data' => $customer], 201);
    }

    public function show(string $id): JsonResponse
    {
        $customer = Customer::with(['loyaltyCard', 'sales.items.product'])->find((int) $id);
        if ($customer === null) {
            return response()->json(['status' => 'error', 'message' => 'Покупця не знайдено.'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $customer], 200);
    }
}
