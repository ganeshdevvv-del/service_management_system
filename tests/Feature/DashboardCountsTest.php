<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\JobStatus;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardCountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_filters_and_counts_do_not_overlap(): void
    {
        $employee = User::factory()->employee()->create();
        $pending = Job::factory()->create();
        $assigned = Job::factory()->create(['employee_id' => $employee->id]);
        $completed = Job::factory()->completed()->create(['employee_id' => null]);
        $cancelled = JobStatus::factory()->create(['title' => 'Cancelled']);
        Job::factory()->create(['status' => $cancelled->id]);
        Job::factory()->create(['status' => $cancelled->id, 'employee_id' => $employee->id]);

        $this->actingAs(User::factory()->admin()->create());
        foreach (['pending' => $pending, 'assigned' => $assigned, 'completed' => $completed] as $filter => $expected) {
            $this->get(route('jobs.page', [$filter => 1]))
                ->assertOk()
                ->assertViewHas('pendingCount', 1)
                ->assertViewHas('assignedCount', 1)
                ->assertViewHas('completedCount', 1)
                ->assertViewHas('jobs', fn ($jobs): bool => $jobs->getCollection()->modelKeys() === [$expected->id]);
        }
    }

    public function test_supplier_totals_match_visible_orders_and_exclude_paid_and_unpaid_drafts(): void
    {
        $supplier = User::factory()->supplier()->create();
        $attributes = ['supplier_id' => $supplier->id];
        PurchaseOrder::factory()->create($attributes);
        PurchaseOrder::factory()->paid()->create($attributes);
        PurchaseOrder::factory()->sent()->create($attributes);
        PurchaseOrder::factory()->approved()->paid()->create($attributes);
        PurchaseOrder::factory()->sent()->create();

        $this->actingAs($supplier)->get(route('supplier.dashboard'))
            ->assertOk()->assertViewHas('totalOrders', 2)
            ->assertViewHas('paidOrders', 1)->assertViewHas('unpaidOrders', 1);
        $this->get(route('admin.orders.index'))
            ->assertOk()->assertViewHas('orders', fn ($orders): bool => $orders->total() === 2);
    }

    public function test_customer_counts_only_their_own_open_jobs(): void
    {
        $customer = User::factory()->customer()->create();
        $attributes = ['customer_id' => $customer->id];
        Job::factory()->create($attributes);
        Job::factory()->create($attributes + ['status' => null]);
        Job::factory()->completed()->create($attributes);
        Job::factory()->create($attributes + ['status' => JobStatus::factory()->create(['title' => 'Cancelled'])->id]);
        Job::factory()->create();

        $this->actingAs($customer)->get(route('customer.dashboard'))
            ->assertOk()->assertViewHas('activeJobsCount', 2);
    }

    public function test_manager_active_count_includes_new_jobs(): void
    {
        Job::factory()->create();
        Job::factory()->assigned()->create();
        Job::factory()->completed()->create();

        $this->actingAs(User::factory()->manager()->create())->get(route('manager.dashboard'))
            ->assertOk()->assertViewHas('totalJobs', 3)->assertViewHas('activeJobs', 2);
    }
}
