<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Inventory;
use App\Models\Job;
use App\Models\JobHistory;
use App\Models\JobStatus;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Role;
use App\Models\Ticket;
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
        $roles = $this->seedRoles();
        $statuses = $this->seedJobStatuses();
        $defaultUsers = $this->seedDefaultUsers($roles);

        $this->seedSampleCatalogAndOrders($defaultUsers['supplier'], $defaultUsers['admin']);
        $this->seedSampleJobsAndTickets(
            $defaultUsers['customer'],
            $defaultUsers['employee'],
            $defaultUsers['admin'],
            $statuses,
        );

        // Ensure every existing product has an inventory record.
        foreach (Product::all() as $product) {
            Inventory::query()->firstOrCreate(
                ['product_id' => $product->id],
                ['quantity' => 0, 'min_stock_level' => 5]
            );
        }
    }

    /**
     * Seed the core system roles idempotently.
     *
     * @return array<string, Role>
     */
    private function seedRoles(): array
    {
        $rolesData = [
            ['name' => 'Admin', 'description' => 'System administrator'],
            ['name' => 'Manager', 'description' => 'Manages daily operations'],
            ['name' => 'Customer', 'description' => 'Customer account'],
            ['name' => 'Supplier', 'description' => 'Supplies products'],
            ['name' => 'Employee', 'description' => 'Handles assigned jobs'],
        ];

        $roles = [];
        foreach ($rolesData as $roleItem) {
            $role = Role::query()
                ->whereRaw('LOWER(name) = ?', [strtolower($roleItem['name'])])
                ->first();

            if (! $role) {
                $role = Role::query()->create([
                    'name' => $roleItem['name'],
                    'description' => $roleItem['description'],
                    'status' => 1,
                ]);
            }

            $roles[strtolower($roleItem['name'])] = $role;
        }

        return $roles;
    }

    /**
     * Seed the core job status workflow states idempotently.
     *
     * @return array<string, JobStatus>
     */
    private function seedJobStatuses(): array
    {
        $jobStatuses = [
            ['title' => 'New', 'description' => 'New job created'],
            ['title' => 'Assigned', 'description' => 'Assigned to employee'],
            ['title' => 'In Progress', 'description' => 'Work is in progress'],
            ['title' => 'On Hold', 'description' => 'Job is temporarily paused'],
            ['title' => 'Completed', 'description' => 'Job is completed'],
            ['title' => 'Cancelled', 'description' => 'Job was cancelled'],
        ];

        $statuses = [];
        foreach ($jobStatuses as $statusItem) {
            $status = JobStatus::query()
                ->whereRaw('LOWER(title) = ?', [strtolower($statusItem['title'])])
                ->first();

            if (! $status) {
                $status = JobStatus::query()->create($statusItem);
            }

            $statuses[strtolower($statusItem['title'])] = $status;
        }

        return $statuses;
    }

    /**
     * Seed the default accounts for each role if they do not exist.
     *
     * @param  array<string, Role>  $roles
     * @return array<string, User>
     */
    private function seedDefaultUsers(array $roles): array
    {
        $defaultUsersData = [
            'admin' => [
                'role_id' => $roles['admin']->id,
                'name' => 'Admin User',
                'email' => 'admin@example.com',
                'phone' => '9876543210',
                'status' => 1,
            ],
            'manager' => [
                'role_id' => $roles['manager']->id,
                'name' => 'Manager User',
                'email' => 'manager@example.com',
                'phone' => '9876543211',
                'status' => 1,
            ],
            'employee' => [
                'role_id' => $roles['employee']->id,
                'name' => 'Employee User',
                'email' => 'employee@example.com',
                'phone' => '9876543212',
                'department' => 'Field Service',
                'designation' => 'Senior Technician',
                'status' => 1,
            ],
            'customer' => [
                'role_id' => $roles['customer']->id,
                'name' => 'Customer User',
                'email' => 'customer@example.com',
                'phone' => '9876543213',
                'address' => '123 Main Street',
                'status' => 1,
            ],
            'supplier' => [
                'role_id' => $roles['supplier']->id,
                'name' => 'Supplier User',
                'email' => 'supplier@example.com',
                'phone' => '9876543214',
                'company_name' => 'ABC Parts Co.',
                'status' => 1,
            ],
        ];

        $users = [];
        foreach ($defaultUsersData as $key => $userData) {
            $existing = User::withTrashed()->where('email', $userData['email'])->first();

            if (! $existing) {
                $existing = new User($userData);
                $existing->password = Hash::make('password');
                $existing->email_verified_at = now();
                $existing->save();
            }

            $users[$key] = $existing;
        }

        return $users;
    }

    /**
     * Seed sample products, inventory, and a purchase order on empty databases.
     */
    private function seedSampleCatalogAndOrders(User $supplier, User $admin): void
    {
        if (Product::query()->exists()) {
            return;
        }

        $productsData = [
            [
                'product_name' => 'Compressor Cooling Unit',
                'sku' => 'SKU-1001',
                'price' => 249.99,
                'cost_price' => 175.00,
                'description' => 'Standard replacement cooling unit for commercial service jobs.',
                'status' => Product::STATUS_AVAILABLE,
                'quantity' => 15,
            ],
            [
                'product_name' => 'Control Board Assembly',
                'sku' => 'SKU-1002',
                'price' => 129.50,
                'cost_price' => 85.00,
                'description' => 'Universal main control board module.',
                'status' => Product::STATUS_AVAILABLE,
                'quantity' => 4,
            ],
        ];

        $createdProducts = [];
        foreach ($productsData as $item) {
            $quantity = $item['quantity'];
            unset($item['quantity']);

            $product = Product::query()->create($item);
            Inventory::query()->create([
                'product_id' => $product->id,
                'quantity' => $quantity,
                'min_stock_level' => 5,
            ]);

            $createdProducts[] = $product;
        }

        if (! PurchaseOrder::query()->exists() && $createdProducts !== []) {
            $firstProduct = $createdProducts[0];
            $po = PurchaseOrder::query()->create([
                'po_number' => 'PO-1001',
                'supplier_id' => $supplier->id,
                'status' => 'sent',
                'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
                'total_amount' => (float) $firstProduct->cost_price * 5,
                'order_date' => now()->toDateString(),
                'notes' => 'Initial stock replenishment order.',
            ]);

            PurchaseOrderItem::query()->create([
                'purchase_order_id' => $po->id,
                'product_id' => $firstProduct->id,
                'current_price' => $firstProduct->cost_price,
                'quantity' => 5,
                'received_quantity' => 0,
            ]);

            ActivityLog::query()->create([
                'user_id' => $admin->id,
                'action' => "Created draft purchase order {$po->po_number}",
            ]);
        }
    }

    /**
     * Seed sample jobs, history, and tickets on empty databases.
     *
     * @param  array<string, JobStatus>  $statuses
     */
    private function seedSampleJobsAndTickets(User $customer, User $employee, User $admin, array $statuses): void
    {
        if (! Job::query()->exists()) {
            $job = Job::query()->create([
                'job_id' => 'JOB-1001',
                'customer_id' => $customer->id,
                'employee_id' => $employee->id,
                'title' => 'Quarterly HVAC Inspection',
                'description' => 'Routine inspection and filter replacement.',
                'priority' => 'medium',
                'status' => $statuses['assigned']->id,
                'start_date' => now()->toDateString(),
                'expected_completion_date' => now()->addDays(3)->toDateString(),
                'internal_notes' => 'Customer prefers morning appointments.',
            ]);

            JobHistory::query()->create([
                'job_id' => $job->id,
                'user_id' => $admin->id,
                'status_title' => $statuses['assigned']->title,
                'note' => "Assigned employee: {$employee->name}",
            ]);

            if (! Ticket::query()->exists()) {
                Ticket::query()->create([
                    'ticket_number' => 'TKT-1001',
                    'customer_id' => $customer->id,
                    'job_id' => $job->id,
                    'subject' => 'Cooling unit noise check',
                    'description' => 'Unit makes humming sound during startup.',
                    'priority' => 'medium',
                    'status' => 'in_progress',
                ]);
            }

            ActivityLog::query()->create([
                'user_id' => $admin->id,
                'action' => "Created job {$job->job_id}: {$job->title}",
            ]);
        }
    }
}
