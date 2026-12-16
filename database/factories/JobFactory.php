<?php

namespace Database\Factories;

use App\Models\Job;
use App\Models\JobStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Job>
 */
class JobFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = now()->toDateString();

        return [
            'job_id' => fake()->unique()->numerify('JOB-####'),
            'customer_id' => User::factory()->customer(),
            'employee_id' => null,
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'priority' => fake()->randomElement(['low', 'medium', 'high']),
            'status' => fn (): int => $this->resolveStatusId('New'),
            'start_date' => $startDate,
            'expected_completion_date' => now()->addDays(7)->toDateString(),
            'internal_notes' => null,
        ];
    }

    /**
     * Mark the job as assigned to an employee.
     */
    public function assigned(?User $employee = null): static
    {
        return $this->state(fn (): array => [
            'employee_id' => $employee?->id ?? User::factory()->employee(),
            'status' => $this->resolveStatusId('Assigned'),
        ]);
    }

    /**
     * Mark the job as completed by an employee.
     */
    public function completed(?User $employee = null): static
    {
        return $this->state(fn (): array => [
            'employee_id' => $employee?->id ?? User::factory()->employee(),
            'status' => $this->resolveStatusId('Completed'),
        ]);
    }

    /**
     * Resolve or create a job status record by title (case-insensitive).
     */
    private function resolveStatusId(string $title): int
    {
        $status = JobStatus::query()
            ->whereRaw('LOWER(title) = ?', [strtolower(trim($title))])
            ->first();

        if (! $status) {
            $status = JobStatus::query()->create([
                'title' => $title,
                'description' => "{$title} status",
            ]);
        }

        return (int) $status->id;
    }
}
