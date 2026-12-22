<?php

declare(strict_types=1);

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\LoyaltyCardController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SupplierController;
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

// Ресурсні маршрути головної сутності Product (Етап 6, ЛР №6).
Route::prefix('products')->name('products.')->group(function (): void {
    Route::get('/', [ProductController::class, 'index'])->name('index');
    Route::post('/', [ProductController::class, 'store'])->middleware('product.access')->name('store');
    Route::get('/{id}', [ProductController::class, 'show'])->whereNumber('id')->name('show');
    Route::match(['put', 'patch'], '/{id}', [ProductController::class, 'update'])->whereNumber('id')->middleware('product.access')->name('update');
    Route::delete('/{id}', [ProductController::class, 'destroy'])->whereNumber('id')->middleware('product.access')->name('destroy');
});

// Маршрути для всіх інших сутностей схеми БД (ЛР №2, ЛР №6).
Route::prefix('categories')->name('categories.')->group(function (): void {
    Route::get('/', [CategoryController::class, 'index'])->name('index');
    Route::post('/', [CategoryController::class, 'store'])->middleware('product.access')->name('store');
    Route::get('/{id}', [CategoryController::class, 'show'])->whereNumber('id')->name('show');
});

Route::prefix('suppliers')->name('suppliers.')->group(function (): void {
    Route::get('/', [SupplierController::class, 'index'])->name('index');
    Route::post('/', [SupplierController::class, 'store'])->middleware('product.access')->name('store');
    Route::get('/{id}', [SupplierController::class, 'show'])->whereNumber('id')->name('show');
});

Route::prefix('customers')->name('customers.')->group(function (): void {
    Route::get('/', [CustomerController::class, 'index'])->name('index');
    Route::post('/', [CustomerController::class, 'store'])->middleware('product.access')->name('store');
    Route::get('/{id}', [CustomerController::class, 'show'])->whereNumber('id')->name('show');
});

Route::prefix('sales')->name('sales.')->group(function (): void {
    Route::get('/', [SaleController::class, 'index'])->name('index');
    Route::post('/', [SaleController::class, 'store'])->middleware('product.access')->name('store');
    Route::get('/{id}', [SaleController::class, 'show'])->whereNumber('id')->name('show');
});

Route::prefix('employees')->name('employees.')->group(function (): void {
    Route::get('/', [EmployeeController::class, 'index'])->name('index');
    Route::get('/{id}', [EmployeeController::class, 'show'])->whereNumber('id')->name('show');
});

Route::prefix('loyalty-cards')->name('loyalty-cards.')->group(function (): void {
    Route::get('/', [LoyaltyCardController::class, 'index'])->name('index');
    Route::get('/{id}', [LoyaltyCardController::class, 'show'])->whereNumber('id')->name('show');
});

Route::prefix('payments')->name('payments.')->group(function (): void {
    Route::get('/', [PaymentController::class, 'index'])->name('index');
    Route::get('/{id}', [PaymentController::class, 'show'])->whereNumber('id')->name('show');
});

Route::prefix('receipts')->name('receipts.')->group(function (): void {
    Route::get('/', [ReceiptController::class, 'index'])->name('index');
    Route::get('/{id}', [ReceiptController::class, 'show'])->whereNumber('id')->name('show');
});
