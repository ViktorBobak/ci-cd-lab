<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(): JsonResponse
    {
        $suppliers = Supplier::query()->withCount('products')->orderBy('id')->get();

        return response()->json(['status' => 'success', 'meta' => ['total' => $suppliers->count()], 'data' => $suppliers], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:suppliers,name'],
            'contact_person' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:32'],
            'email' => ['required', 'email', 'max:255', 'unique:suppliers,email'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $supplier = Supplier::create($validated);

        return response()->json(['status' => 'created', 'data' => $supplier], 201);
    }

    public function show(string $id): JsonResponse
    {
        $supplier = Supplier::with('products:id,name,sku,price')->find((int) $id);
        if ($supplier === null) {
            return response()->json(['status' => 'error', 'message' => 'Постачальника не знайдено.'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $supplier], 200);
    }
}
