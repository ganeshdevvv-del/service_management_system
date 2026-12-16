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
        $price = fake()->randomFloat(2, 10, 500);

        return [
            'product_name' => fake()->words(3, true),
            'sku' => strtoupper(fake()->unique()->bothify('SKU-####??')),
            'price' => $price,
            'cost_price' => round($price * 0.7, 2),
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

    /**
     * Create an associated inventory record after the product is created.
     */
    public function withInventory(int $quantity = 10, int $minStockLevel = 5): static
    {
        return $this->afterCreating(function (Product $product) use ($quantity, $minStockLevel): void {
            $product->inventory()->updateOrCreate(
                ['product_id' => $product->id],
                [
                    'quantity' => $quantity,
                    'min_stock_level' => $minStockLevel,
                ]
            );
        });
    }
}
