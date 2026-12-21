<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class SystemController extends Controller
{
    /**
     * Перевірка стану вебзастосунку (Health Check).
     */
    public function health(): JsonResponse
    {
        return response()->json([
            'status' => 'OK',
            'service' => config('app.name'),
            'timestamp' => now()->toIso8601String(),
        ], 200);
    }

    /**
     * Діагностична інформація про середовище функціонування системи.
     */
    public function info(): JsonResponse
    {
        return response()->json([
            'application' => config('app.name'),
            'laravel_version' => app()->version(),
            'php_version' => PHP_VERSION,
            'environment' => app()->environment(),
            'products_prefix' => 'products',
            'protected_write_middleware' => 'product.access',
        ], 200);
    }
}
