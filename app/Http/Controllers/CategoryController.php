<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::query()
            ->with('parent:id,name')
            ->withCount('products')
            ->orderBy('id')
            ->get();

        return response()->json(['status' => 'success', 'meta' => ['total' => $categories->count()], 'data' => $categories], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'parent_id' => ['sometimes', 'nullable', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255', 'unique:categories,name'],
            'slug' => ['required', 'string', 'max:255', 'unique:categories,slug'],
            'description' => ['sometimes', 'nullable', 'string'],
            'tax_rate' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $category = Category::create($validated);

        return response()->json(['status' => 'created', 'data' => $category], 201);
    }

    public function show(string $id): JsonResponse
    {
        $category = Category::with(['parent:id,name', 'children:id,name,parent_id', 'products.suppliers:id,name'])->find((int) $id);
        if ($category === null) {
            return response()->json(['status' => 'error', 'message' => 'Категорію не знайдено.'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $category], 200);
    }
}
