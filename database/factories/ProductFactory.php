<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_name' => fake()->words(3, true),
            'price' => fake()->randomFloat(2, 5, 500),
            'description' => fake()->sentence(10),
            'status' => Product::STATUS_AVAILABLE,
            'image' => null,
        ];
    }

    /**
     * Mark the product as out of stock.
     */
    public function outOfStock(): static
    {
        return $this->state(fn (): array => [
            'status' => Product::STATUS_OUT_OF_STOCK,
        ]);
    }
}
