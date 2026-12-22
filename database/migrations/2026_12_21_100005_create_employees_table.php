<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table): void {
            $table->id();
            // Зв'язок 1:1: працівник має один обліковий запис користувача.
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('employee_code', 32)->unique();
            $table->string('position', 64);
            $table->date('hire_date');
            $table->decimal('hourly_rate', 10, 2);
            $table->string('shift_status', 32)->default('off_duty');
            $table->timestamps();

            $table->index(['position', 'shift_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
