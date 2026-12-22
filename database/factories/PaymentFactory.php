<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Payment;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        $method = fake()->randomElement(['cash', 'card']);

        return [
            'sale_id' => Sale::factory(),
            'method' => $method,
            'amount' => fake()->randomFloat(2, 80, 2600),
            'change_amount' => $method === 'cash' ? fake()->randomFloat(2, 0, 100) : 0,
            'transaction_ref' => $method === 'card' ? 'TX-'.fake()->unique()->numerify('########') : null,
            'status' => 'approved',
            'paid_at' => now(),
        ];
    }
}
