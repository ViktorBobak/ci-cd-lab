<?php

declare(strict_types=1);

use App\Http\Middleware\EnsureManagerAccess;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'product.access' => EnsureManagerAccess::class,
        ]);

        // Тимчасові CSRF-винятки для JSON API-тестування через curl/Postman/PowerShell.
        $middleware->validateCsrfTokens(except: [
            'products', 'products/*',
            'categories', 'categories/*',
            'suppliers', 'suppliers/*',
            'customers', 'customers/*',
            'sales', 'sales/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
