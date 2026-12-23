<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_supplier', function (Blueprint $table): void {
            $table->id();
            // Зв'язок M:M: товар постачають багато постачальників, постачальник постачає багато товарів.
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->decimal('supply_price', 10, 2)->nullable();
            $table->unsignedSmallInteger('lead_time_days')->default(1);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            // Унікальний складений індекс запобігає дублюванню пар зв'язку.
            $table->unique(['product_id', 'supplier_id']);
            $table->index('supplier_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_supplier');
    }
};
