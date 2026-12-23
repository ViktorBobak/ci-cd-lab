<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sale>
 */
class SaleFactory extends Factory
{
    protected $model = Sale::class;

    public function definition(): array
    {
        $subtotal = fake()->randomFloat(2, 80, 2500);

        return [
            'employee_id' => Employee::factory(),
            'customer_id' => Customer::factory(),
            'receipt_number' => fake()->unique()->numerify('RCP-######'),
            'status' => 'completed',
            'subtotal' => $subtotal,
            'discount_total' => 0,
            'vat_total' => round($subtotal * 0.2 / 1.2, 2),
            'total' => $subtotal,
        ];
    }
}
