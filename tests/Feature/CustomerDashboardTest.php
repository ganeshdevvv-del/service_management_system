<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\JobStatus;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleName, string $emailPrefix = 'user'): User
    {
        $role = Role::firstOrCreate(['name' => $roleName]);

        return User::create([
            'role_id' => $role->id,
            'name' => ucfirst($roleName).' '.ucfirst($emailPrefix),
            'email' => $emailPrefix.'-'.uniqid().'@example.test',
            'password' => Hash::make('password'),
            'status' => 1,
        ]);
    }

    public function test_guests_are_redirected_to_login_from_customer_routes(): void
    {
        $this->get(route('customer.dashboard'))->assertRedirect('/login');
        $this->get(route('customer.tickets.index'))->assertRedirect('/login');
        $this->get(route('customer.tickets.create'))->assertRedirect('/login');
    }

    public function test_non_customer_roles_cannot_access_customer_dashboard_or_tickets(): void
    {
        foreach (['admin', 'employee', 'manager', 'supplier'] as $roleName) {
            $user = $this->createUserWithRole($roleName, $roleName);

            $this->actingAs($user)
                ->get(route('customer.dashboard'))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('customer.tickets.index'))
                ->assertForbidden();
        }
    }

    public function test_customer_dashboard_displays_summary_counts_and_recent_items(): void
    {
        $customer = $this->createUserWithRole('customer', 'alice');
        $otherCustomer = $this->createUserWithRole('customer', 'bob');

        $pendingStatus = JobStatus::create(['title' => 'In Progress']);
        $completedStatus = JobStatus::create(['title' => 'Completed']);

        Job::create([
            'job_id' => 'JOB-1001',
            'customer_id' => $customer->id,
            'title' => 'Laptop Screen Replacement',
            'priority' => 'high',
            'status' => $pendingStatus->id,
        ]);

        Job::create([
            'job_id' => 'JOB-1002',
            'customer_id' => $customer->id,
            'title' => 'Keyboard Cleaning',
            'priority' => 'low',
            'status' => $completedStatus->id,
        ]);

        Ticket::factory()->create([
            'customer_id' => $customer->id,
            'subject' => 'Battery drains quickly',
            'status' => 'open',
        ]);

        Ticket::factory()->create([
            'customer_id' => $customer->id,
            'subject' => 'Follow up on invoice',
            'status' => 'resolved',
        ]);

        Ticket::factory()->create([
            'customer_id' => $otherCustomer->id,
            'subject' => 'Other customer ticket',
            'status' => 'open',
        ]);

        $response = $this->actingAs($customer)->get(route('customer.dashboard'));

        $response->assertOk()
            ->assertViewIs('dashboard.customer.index')
            ->assertViewHas('totalTickets', 2)
            ->assertViewHas('openTickets', 1)
            ->assertViewHas('resolvedTickets', 1)
            ->assertViewHas('activeJobsCount', 1)
            ->assertSee('Battery drains quickly')
            ->assertSee('Laptop Screen Replacement')
            ->assertDontSee('Other customer ticket');
    }

    public function test_customer_can_submit_a_ticket_request_optionally_linked_to_their_job(): void
    {
        $customer = $this->createUserWithRole('customer', 'alice');

        $job = Job::create([
            'job_id' => 'JOB-2001',
            'customer_id' => $customer->id,
            'title' => 'Router Setup',
            'priority' => 'medium',
        ]);

        $this->actingAs($customer)
            ->get(route('customer.tickets.create', ['job_id' => $job->id]))
            ->assertOk()
            ->assertSee('JOB-2001');

        $response = $this->actingAs($customer)->post(route('customer.tickets.store'), [
            'subject' => 'Connection drops intermittently',
            'description' => 'The router restarts every evening.',
            'priority' => 'high',
            'job_id' => $job->id,
        ]);

        $response->assertRedirect(route('customer.tickets.index'));

        $this->assertDatabaseHas('tickets', [
            'customer_id' => $customer->id,
            'job_id' => $job->id,
            'subject' => 'Connection drops intermittently',
            'priority' => 'high',
            'status' => 'open',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $customer->id,
        ]);
    }

    public function test_customer_cannot_link_another_customers_job_to_a_ticket(): void
    {
        $customer = $this->createUserWithRole('customer', 'alice');
        $otherCustomer = $this->createUserWithRole('customer', 'bob');

        $otherJob = Job::create([
            'job_id' => 'JOB-3001',
            'customer_id' => $otherCustomer->id,
            'title' => 'Private Job',
            'priority' => 'low',
        ]);

        $response = $this->actingAs($customer)->post(route('customer.tickets.store'), [
            'subject' => 'Unauthorized link attempt',
            'description' => 'Trying to reference another customer job.',
            'priority' => 'low',
            'job_id' => $otherJob->id,
        ]);

        $response->assertSessionHasErrors('job_id');
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_customer_can_filter_view_and_close_their_own_tickets_only(): void
    {
        $customer = $this->createUserWithRole('customer', 'alice');
        $otherCustomer = $this->createUserWithRole('customer', 'bob');

        $openHighTicket = Ticket::factory()->create([
            'customer_id' => $customer->id,
            'subject' => 'Urgent Hardware Fault',
            'priority' => 'high',
            'status' => 'open',
        ]);

        $closedLowTicket = Ticket::factory()->create([
            'customer_id' => $customer->id,
            'subject' => 'Minor Question',
            'priority' => 'low',
            'status' => 'closed',
        ]);

        $otherTicket = Ticket::factory()->create([
            'customer_id' => $otherCustomer->id,
            'subject' => 'Bob Ticket',
            'priority' => 'high',
            'status' => 'open',
        ]);

        $this->actingAs($customer)
            ->get(route('customer.tickets.index', ['status' => 'open', 'priority' => 'high']))
            ->assertOk()
            ->assertSee($openHighTicket->subject)
            ->assertDontSee($closedLowTicket->subject)
            ->assertDontSee($otherTicket->subject);

        $this->actingAs($customer)
            ->get(route('customer.tickets.show', $openHighTicket))
            ->assertOk()
            ->assertSee($openHighTicket->subject);

        $this->actingAs($customer)
            ->patch(route('customer.tickets.close', $openHighTicket))
            ->assertRedirect(route('customer.tickets.show', $openHighTicket));

        $this->assertDatabaseHas('tickets', [
            'id' => $openHighTicket->id,
            'status' => 'closed',
        ]);

        $this->actingAs($customer)
            ->get(route('customer.tickets.show', $otherTicket))
            ->assertForbidden();

        $this->actingAs($customer)
            ->patch(route('customer.tickets.close', $otherTicket))
            ->assertForbidden();
    }
}
