<?php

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

        // Тимчасовий виняток для тестування POST /products через curl/Postman
        // без попереднього отримання сесійного CSRF-токена.
        $middleware->validateCsrfTokens(except: [
            'products',
            'products/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
