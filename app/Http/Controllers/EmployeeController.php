<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\JsonResponse;

class EmployeeController extends Controller
{
    public function index(): JsonResponse
    {
        $employees = Employee::with('user:id,name,email,role')->withCount('sales')->orderBy('id')->get();

        return response()->json(['status' => 'success', 'meta' => ['total' => $employees->count()], 'data' => $employees], 200);
    }

    public function show(string $id): JsonResponse
    {
        $employee = Employee::with(['user:id,name,email,role', 'sales.items.product'])->find((int) $id);
        if ($employee === null) {
            return response()->json(['status' => 'error', 'message' => 'Працівника не знайдено.'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $employee], 200);
    }
}
