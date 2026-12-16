<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role_id' => fn (): int => $this->resolveRoleId('Customer'),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'phone' => fake()->numerify('9#########'),
            'address' => fake()->address(),
            'gender' => fake()->randomElement(['Male', 'Female', 'Other', 'Prefer not to say']),
            'department' => null,
            'designation' => null,
            'company_name' => null,
            'notes' => null,
            'status' => 1,
            'profile' => null,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Mark the user account as inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 2,
        ]);
    }

    /**
     * Assign the Admin role to the user.
     */
    public function admin(): static
    {
        return $this->withRole('Admin');
    }

    /**
     * Assign the Manager role to the user.
     */
    public function manager(): static
    {
        return $this->withRole('Manager');
    }

    /**
     * Assign the Employee role to the user.
     */
    public function employee(): static
    {
        return $this->withRole('Employee', [
            'department' => 'Field Service',
            'designation' => 'Technician',
        ]);
    }

    /**
     * Assign the Customer role to the user.
     */
    public function customer(): static
    {
        return $this->withRole('Customer');
    }

    /**
     * Assign the Supplier role to the user.
     */
    public function supplier(): static
    {
        return $this->withRole('Supplier', [
            'company_name' => fake()->company(),
        ]);
    }

    /**
     * Assign a specific role by name (case-insensitive).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function withRole(string $roleName, array $attributes = []): static
    {
        return $this->state(fn (): array => array_merge([
            'role_id' => $this->resolveRoleId($roleName),
        ], $attributes));
    }

    /**
     * Resolve or create a role record by name (case-insensitive).
     */
    private function resolveRoleId(string $roleName): int
    {
        $role = Role::query()
            ->whereRaw('LOWER(name) = ?', [strtolower(trim($roleName))])
            ->first();

        if (! $role) {
            $role = Role::query()->create([
                'name' => ucfirst(strtolower(trim($roleName))),
                'description' => ucfirst(strtolower(trim($roleName))).' account',
                'status' => 1,
            ]);
        }

        return (int) $role->id;
    }
}
