<?php

declare(strict_types=1);

use App\Http\Controllers\ProductController;
use App\Http\Controllers\SystemController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Маршрути вебзастосунку системи продажу товарів у супермаркеті
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/health', [SystemController::class, 'health'])->name('health');
Route::get('/system-info', [SystemController::class, 'info'])->name('system-info');

Route::prefix('products')->name('products.')->group(function () {
    Route::get('/', [ProductController::class, 'index'])->name('index');

    Route::post('/', [ProductController::class, 'store'])
        ->middleware('product.access')
        ->name('store');

    Route::get('/{id}', [ProductController::class, 'show'])
        ->whereNumber('id')
        ->name('show');
});
