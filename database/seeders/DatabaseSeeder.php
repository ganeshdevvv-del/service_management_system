<?php

namespace Database\Seeders;

use App\Models\Inventory;
use App\Models\JobStatus;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Create default roles (keep existing role names)
        $rolesData = [
            ['name' => 'Admin', 'description' => 'System administrator'],
            ['name' => 'Manager', 'description' => 'Manages daily operations'],
            ['name' => 'Customer', 'description' => 'Customer account'],
            ['name' => 'Supplier', 'description' => 'Supplies products'],
            ['name' => 'Employee', 'description' => 'Handles assigned jobs'],
        ];

        $roles = [];
        foreach ($rolesData as $roleItem) {
            $roles[strtolower($roleItem['name'])] = Role::query()->firstOrCreate(
                ['name' => $roleItem['name']],
                ['description' => $roleItem['description'], 'status' => 1]
            );
        }

        // 2. Create all 6 job statuses from roadmap
        $jobStatuses = [
            ['title' => 'New', 'description' => 'New job created'],
            ['title' => 'Assigned', 'description' => 'Assigned to employee'],
            ['title' => 'In Progress', 'description' => 'Work is in progress'],
            ['title' => 'On Hold', 'description' => 'Job is temporarily paused'],
            ['title' => 'Completed', 'description' => 'Job is completed'],
            ['title' => 'Cancelled', 'description' => 'Job was cancelled'],
        ];

        foreach ($jobStatuses as $statusItem) {
            JobStatus::query()->firstOrCreate(
                ['title' => $statusItem['title']],
                ['description' => $statusItem['description']]
            );
        }

        // 3. Create default users (only if they do not exist yet)
        $defaultUsers = [
            [
                'role_id' => $roles['admin']->id,
                'name' => 'Admin User',
                'email' => 'admin@example.com',
                'phone' => '9876543210',
                'status' => 1,
            ],
            [
                'role_id' => $roles['manager']->id,
                'name' => 'Manager User',
                'email' => 'manager@example.com',
                'phone' => '9876543211',
                'status' => 1,
            ],
            [
                'role_id' => $roles['employee']->id,
                'name' => 'Employee User',
                'email' => 'employee@example.com',
                'phone' => '9876543212',
                'department' => 'Field Service',
                'designation' => 'Senior Technician',
                'status' => 1,
            ],
            [
                'role_id' => $roles['customer']->id,
                'name' => 'Customer User',
                'email' => 'customer@example.com',
                'phone' => '9876543213',
                'address' => '123 Main Street',
                'status' => 1,
            ],
            [
                'role_id' => $roles['supplier']->id,
                'name' => 'Supplier User',
                'email' => 'supplier@example.com',
                'phone' => '9876543214',
                'company_name' => 'ABC Parts Co.',
                'status' => 1,
            ],
        ];

        foreach ($defaultUsers as $userData) {
            if (! User::withTrashed()->where('email', $userData['email'])->exists()) {
                User::create(array_merge($userData, [
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ]));
            }
        }

        // Ensure every existing product has an inventory record
        $products = Product::all();
        foreach ($products as $product) {
            Inventory::query()->firstOrCreate(
                ['product_id' => $product->id],
                ['quantity' => 0, 'min_stock_level' => 5]
            );
        }
    }
}
