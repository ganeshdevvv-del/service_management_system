<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssignmentValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_creation_requires_an_active_supplier(): void
    {
        $admin = User::factory()->admin()->create();
        $inactive = User::factory()->supplier()->inactive()->create();
        $deleted = User::factory()->supplier()->create();
        $deleted->delete();
        $supplier = User::factory()->supplier()->create();
        $data = [
            'po_number' => PurchaseOrder::generatePoNumber(),
            'order_date' => now()->toDateString(),
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
            'items' => [['product_id' => Product::factory()->create()->id, 'quantity' => 1, 'current_price' => 10]],
        ];

        $this->actingAs($admin);
        foreach ([$admin, $inactive, $deleted] as $invalid) {
            $this->post(route('admin.orders.store'), $data + ['supplier_id' => $invalid->id])
                ->assertSessionHasErrors('supplier_id');
        }
        $this->assertDatabaseCount('purchase_order', 0);

        $this->post(route('admin.orders.store'), $data + ['supplier_id' => (string) $supplier->id])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('purchase_order', ['supplier_id' => $supplier->id]);
    }

    public function test_job_creation_and_updates_reject_ineligible_accounts(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $customer = User::factory()->customer()->inactive()->create();
        $employee = User::factory()->employee()->inactive()->create();
        $data = ['job_id' => Job::generateJobId(), 'title' => 'Inspection', 'priority' => 'medium'];

        $this->post(route('jobs.store-page'), $data + ['customer_id' => $customer->id, 'employee_id' => $employee->id])
            ->assertSessionHasErrors(['customer_id', 'employee_id']);
        $this->assertDatabaseCount('jobs', 0);

        $job = Job::factory()->create();
        $this->put(route('jobs.update', $job), $data + [
            'customer_id' => User::factory()->employee()->create()->id,
            'employee_id' => $job->customer_id,
        ])->assertSessionHasErrors(['customer_id', 'employee_id']);
        $this->assertSame($job->customer_id, $job->fresh()->customer_id);
    }

    public function test_inactive_employee_cannot_be_assigned_or_claim_a_job(): void
    {
        $employee = User::factory()->employee()->inactive()->create();
        $job = Job::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('jobs.assign', $job), ['employee_id' => $employee->id])
            ->assertSessionHasErrors('employee_id');
        $this->actingAs($employee)->post(route('employee.jobs.claim', $job))->assertForbidden();
        $this->assertNull($job->refresh()->employee_id);
    }

    public function test_deactivated_customer_cannot_submit_tickets_from_an_existing_session(): void
    {
        $customer = User::factory()->customer()->create();
        $this->actingAs($customer);
        User::whereKey($customer->id)->update(['status' => 2]);

        $this->post(route('customer.tickets.store'), [
            'subject' => 'Service request',
            'description' => 'Please inspect the equipment.',
            'priority' => 'medium',
        ])->assertForbidden();

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_ticket_conversion_validates_the_ticket_owner_and_employee(): void
    {
        $ticket = Ticket::factory()->create(['customer_id' => User::factory()->customer()->inactive()]);
        $this->actingAs(User::factory()->admin()->create())->post(route('tickets.store-job', $ticket), [
            'job_id' => Job::generateJobId(),
            'title' => 'Inspection',
            'priority' => 'medium',
            'customer_id' => User::factory()->customer()->create()->id,
            'employee_id' => User::factory()->employee()->inactive()->create()->id,
        ])->assertSessionHasErrors(['customer_id', 'employee_id']);

        $this->assertNull($ticket->refresh()->job_id);
    }
}
