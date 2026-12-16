<?php

namespace Tests\Feature;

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
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SchemaAndFactoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_expected_tables_and_columns_exist(): void
    {
        $expectedSchema = [
            'users' => [
                'id', 'role_id', 'name', 'email', 'email_verified_at', 'password',
                'remember_token', 'phone', 'address', 'gender', 'notes', 'status',
                'profile', 'created_at', 'updated_at', 'deleted_at',
            ],
            'roles' => ['id', 'name', 'description', 'status', 'created_at', 'updated_at'],
            'jobs' => [
                'id', 'job_id', 'customer_id', 'employee_id', 'title', 'description',
                'priority', 'status', 'start_date', 'expected_completion_date',
                'internal_notes', 'created_at', 'updated_at',
            ],
            'job_status' => ['id', 'title', 'description', 'created_at', 'updated_at'],
            'job_histories' => ['id', 'job_id', 'user_id', 'status_title', 'note', 'created_at', 'updated_at'],
            'product' => [
                'id', 'product_name', 'sku', 'price', 'cost_price',
                'description', 'status', 'image', 'created_at', 'updated_at',
            ],
            'inventory' => ['id', 'product_id', 'quantity', 'min_stock_level', 'created_at', 'updated_at'],
            'purchase_order' => [
                'id', 'po_number', 'supplier_id', 'status', 'payment_status',
                'total_amount', 'order_date', 'notes', 'created_at', 'updated_at',
            ],
            'purchase_order_items' => [
                'id', 'purchase_order_id', 'product_id', 'current_price',
                'quantity', 'received_quantity', 'created_at', 'updated_at',
            ],
            'tickets' => [
                'id', 'ticket_number', 'customer_id', 'job_id', 'subject',
                'description', 'priority', 'status', 'created_at', 'updated_at',
            ],
            'activity_logs' => ['id', 'user_id', 'action', 'created_at', 'updated_at'],
            'notifications' => ['id', 'type', 'notifiable_type', 'notifiable_id', 'data', 'read_at', 'created_at', 'updated_at'],
            'queue_jobs' => ['id', 'queue', 'payload', 'attempts', 'reserved_at', 'available_at', 'created_at'],
            'failed_jobs' => ['id', 'uuid', 'connection', 'queue', 'payload', 'exception', 'failed_at'],
            'job_batches' => ['id', 'name', 'total_jobs', 'pending_jobs', 'failed_jobs', 'failed_job_ids', 'options', 'cancelled_at', 'created_at', 'finished_at'],
        ];

        foreach ($expectedSchema as $table => $columns) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");
            $this->assertTrue(Schema::hasColumns($table, $columns), "Missing columns on table: {$table}");
        }
    }

    public function test_database_seeder_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $roleCountAfterFirst = Role::query()->count();
        $statusCountAfterFirst = JobStatus::query()->count();
        $userCountAfterFirst = User::withTrashed()->count();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($roleCountAfterFirst, Role::query()->count());
        $this->assertSame($statusCountAfterFirst, JobStatus::query()->count());
        $this->assertSame($userCountAfterFirst, User::withTrashed()->count());
    }

    public function test_all_model_factories_create_valid_records(): void
    {
        $role = Role::factory()->create();
        $admin = User::factory()->admin()->create();
        $manager = User::factory()->manager()->create();
        $employee = User::factory()->employee()->create();
        $customer = User::factory()->customer()->create();
        $supplier = User::factory()->supplier()->create();
        $inactiveUser = User::factory()->inactive()->unverified()->create();

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
        $this->assertTrue($admin->hasRole('admin'));
        $this->assertTrue($manager->hasRole('manager'));
        $this->assertTrue($employee->hasRole('employee'));
        $this->assertTrue($customer->hasRole('customer'));
        $this->assertTrue($supplier->hasRole('supplier'));
        $this->assertSame(2, $inactiveUser->status);
        $this->assertNull($inactiveUser->email_verified_at);

        $jobStatus = JobStatus::factory()->create();
        $job = Job::factory()->assigned($employee)->create([
            'customer_id' => $customer->id,
        ]);
        $completedJob = Job::factory()->completed($employee)->create([
            'customer_id' => $customer->id,
        ]);
        $history = JobHistory::factory()->create([
            'job_id' => $job->id,
            'user_id' => $admin->id,
        ]);

        $this->assertNotNull($job->expected_completion_date);
        $this->assertDatabaseHas('job_status', ['id' => $jobStatus->id]);
        $this->assertDatabaseHas('jobs', ['id' => $completedJob->id]);
        $this->assertDatabaseHas('job_histories', ['id' => $history->id]);

        $product = Product::factory()->withInventory(12, 4)->create();
        $outOfStockProduct = Product::factory()->outOfStock()->create();
        $lowInventory = Inventory::factory()->lowStock(2, 5)->create([
            'product_id' => $outOfStockProduct->id,
        ]);

        $this->assertSame(12, $product->stockQuantity());
        $this->assertSame(4, $product->minStockLevel());
        $this->assertTrue($lowInventory->isLowStock());

        $order = PurchaseOrder::factory()->sent()->paid()->create([
            'supplier_id' => $supplier->id,
        ]);
        $orderItem = PurchaseOrderItem::factory()->create([
            'purchase_order_id' => $order->id,
            'product_id' => $product->id,
        ]);

        $this->assertDatabaseHas('purchase_order', ['id' => $order->id, 'status' => 'sent']);
        $this->assertDatabaseHas('purchase_order_items', ['id' => $orderItem->id]);

        $ticket = Ticket::factory()->inProgress()->forJob($job)->create([
            'customer_id' => $customer->id,
        ]);
        $log = ActivityLog::factory()->create([
            'user_id' => $admin->id,
        ]);

        $this->assertDatabaseHas('tickets', ['id' => $ticket->id, 'job_id' => $job->id]);
        $this->assertDatabaseHas('activity_logs', ['id' => $log->id]);
    }
}
