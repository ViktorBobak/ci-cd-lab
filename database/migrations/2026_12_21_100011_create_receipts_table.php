<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receipts', function (Blueprint $table): void {
            $table->id();
            // Зв'язок 1:1 (композиція): продаж формує рівно один фіскальний чек.
            $table->foreignId('sale_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('number', 32)->unique();
            $table->string('fiscal_number', 64)->unique();
            $table->timestamp('issued_at')->useCurrent();
            $table->decimal('total', 12, 2);
            $table->decimal('vat_total', 12, 2);
            $table->string('print_status', 32)->default('pending');
            $table->timestamps();

            $table->index('print_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipts');
    }
};
