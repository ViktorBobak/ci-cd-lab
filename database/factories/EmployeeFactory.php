<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'employee_code' => fake()->unique()->numerify('EMP-####'),
            'position' => fake()->randomElement(['cashier', 'manager', 'storekeeper']),
            'hire_date' => fake()->dateTimeBetween('-5 years', '-1 month')->format('Y-m-d'),
            'hourly_rate' => fake()->randomFloat(2, 120, 350),
            'shift_status' => fake()->randomElement(['off_duty', 'on_shift']),
        ];
    }
}
