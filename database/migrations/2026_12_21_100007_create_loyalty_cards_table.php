<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loyalty_cards', function (Blueprint $table): void {
            $table->id();
            // Зв'язок 1:1 (композиція): картка належить одному покупцю.
            $table->foreignId('customer_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('card_number', 32)->unique();
            $table->decimal('discount_percent', 5, 2)->default(5.00);
            $table->decimal('bonus_balance', 10, 2)->default(0);
            $table->date('issued_at');
            $table->string('status', 32)->default('active');
            $table->timestamps();

            $table->index(['status', 'discount_percent']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loyalty_cards');
    }
};
