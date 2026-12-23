<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Customer;
use App\Models\LoyaltyCard;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LoyaltyCard>
 */
class LoyaltyCardFactory extends Factory
{
    protected $model = LoyaltyCard::class;

    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'card_number' => 'LC-'.fake()->unique()->numerify('########'),
            'discount_percent' => fake()->randomElement([3.0, 5.0, 7.0, 10.0]),
            'bonus_balance' => fake()->randomFloat(2, 0, 1500),
            'issued_at' => fake()->dateTimeBetween('-3 years', 'now')->format('Y-m-d'),
            'status' => 'active',
        ];
    }
}
