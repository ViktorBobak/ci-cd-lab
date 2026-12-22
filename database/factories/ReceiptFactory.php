<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Receipt;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Receipt>
 */
class ReceiptFactory extends Factory
{
    protected $model = Receipt::class;

    public function definition(): array
    {
        $total = fake()->randomFloat(2, 80, 2600);

        return [
            'sale_id' => Sale::factory(),
            'number' => 'R-'.fake()->unique()->numerify('######'),
            'fiscal_number' => 'FN-'.fake()->unique()->numerify('########'),
            'issued_at' => now(),
            'total' => $total,
            'vat_total' => round($total * 0.2 / 1.2, 2),
            'print_status' => 'printed',
        ];
    }
}
