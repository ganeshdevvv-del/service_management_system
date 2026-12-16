<?php

namespace Database\Factories;

use App\Models\Job;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ticket_number' => fake()->unique()->numerify('TKT-####'),
            'customer_id' => User::factory()->customer(),
            'job_id' => null,
            'subject' => fake()->sentence(5),
            'description' => fake()->paragraph(),
            'priority' => fake()->randomElement(Ticket::PRIORITIES),
            'status' => 'open',
        ];
    }

    /**
     * Mark the ticket as in progress.
     */
    public function inProgress(): static
    {
        return $this->state(fn (): array => [
            'status' => 'in_progress',
        ]);
    }

    /**
     * Mark the ticket as resolved.
     */
    public function resolved(): static
    {
        return $this->state(fn (): array => [
            'status' => 'resolved',
        ]);
    }

    /**
     * Mark the ticket as closed.
     */
    public function closed(): static
    {
        return $this->state(fn (): array => [
            'status' => 'closed',
        ]);
    }

    /**
     * Link the ticket to a service job.
     */
    public function forJob(?Job $job = null): static
    {
        return $this->state(fn (): array => [
            'job_id' => $job?->id ?? Job::factory(),
        ]);
    }
}
