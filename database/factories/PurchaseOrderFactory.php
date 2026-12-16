<?php

namespace Database\Factories;

use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseOrder>
 */
class PurchaseOrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'po_number' => fake()->unique()->numerify('PO-####'),
            'supplier_id' => User::factory()->supplier(),
            'status' => 'draft',
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
            'total_amount' => 0,
            'order_date' => now()->toDateString(),
            'notes' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Mark the purchase order as sent.
     */
    public function sent(): static
    {
        return $this->state(fn (): array => [
            'status' => 'sent',
        ]);
    }

    /**
     * Mark the purchase order as approved.
     */
    public function approved(): static
    {
        return $this->state(fn (): array => [
            'status' => 'approved',
        ]);
    }

    /**
     * Mark the purchase order as partially received.
     */
    public function partiallyReceived(): static
    {
        return $this->state(fn (): array => [
            'status' => 'partially_received',
        ]);
    }

    /**
     * Mark the purchase order as received.
     */
    public function received(): static
    {
        return $this->state(fn (): array => [
            'status' => 'received',
        ]);
    }

    /**
     * Mark the purchase order as cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (): array => [
            'status' => 'cancelled',
        ]);
    }

    /**
     * Mark the purchase order as paid.
     */
    public function paid(): static
    {
        return $this->state(fn (): array => [
            'payment_status' => PurchaseOrder::PAYMENT_PAID,
        ]);
    }
}
