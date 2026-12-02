<?php

namespace Database\Seeders;

use App\Models\roles;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $adminRole = roles::query()->firstOrCreate(['name' => 'admin']);

        User::factory()->create([
            'role_id' => $adminRole->id,
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
    }
}
