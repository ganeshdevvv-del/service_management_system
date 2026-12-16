<?php

namespace Database\Factories;

use App\Models\Inventory;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inventory>
 */
class InventoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'quantity' => fake()->numberBetween(10, 100),
            'min_stock_level' => 5,
        ];
    }

    /**
     * Mark the inventory item as low stock.
     */
    public function lowStock(int $quantity = 3, int $minStockLevel = 5): static
    {
        return $this->state(fn (): array => [
            'quantity' => $quantity,
            'min_stock_level' => $minStockLevel,
        ]);
    }

    /**
     * Mark the inventory item as out of stock.
     */
    public function outOfStock(): static
    {
        return $this->state(fn (): array => [
            'quantity' => 0,
        ]);
    }
}
