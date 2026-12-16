<?php

namespace Database\Factories;

use App\Models\Job;
use App\Models\JobHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobHistory>
 */
class JobHistoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'job_id' => Job::factory(),
            'user_id' => User::factory(),
            'status_title' => 'New',
            'note' => fake()->sentence(6),
        ];
    }
}
