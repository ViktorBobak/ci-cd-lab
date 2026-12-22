<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'sku' => fake()->unique()->numerify('SMK-#####'),
            'barcode' => '482'.fake()->unique()->numerify('##########'),
            'name' => fake()->words(3, true),
            'price' => fake()->randomFloat(2, 25, 450),
            'cost_price' => fn (array $attributes): float => round($attributes['price'] * 0.8, 2),
            'vat_rate' => fake()->randomElement([7.0, 20.0]),
            'stock_quantity' => fake()->numberBetween(0, 120),
            'min_stock' => fake()->numberBetween(3, 10),
            'is_active' => fake()->boolean(90),
        ];
    }
}
