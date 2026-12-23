<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'full_name' => fake()->name(),
            'phone' => '+38067'.fake()->unique()->numerify('#######'),
            'email' => fake()->unique()->safeEmail(),
            'bonus_balance' => fake()->randomFloat(2, 0, 2500),
            'registered_at' => fake()->dateTimeBetween('-3 years', 'now'),
        ];
    }
}
