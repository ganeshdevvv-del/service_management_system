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

class AdminManagerTicketTest extends TestCase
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

    public function test_guests_and_non_admin_manager_roles_cannot_access_ticket_management(): void
    {
        $customer = $this->createUserWithRole('customer', 'cust');
        $ticket = Ticket::factory()->create(['customer_id' => $customer->id]);

        $this->get(route('tickets.index'))->assertRedirect('/login');
        $this->get(route('tickets.show', $ticket))->assertRedirect('/login');
        $this->get(route('tickets.create-job', $ticket))->assertRedirect('/login');

        foreach (['customer', 'employee', 'supplier'] as $roleName) {
            $user = $roleName === 'customer'
                ? $customer
                : $this->createUserWithRole($roleName, $roleName);

            $this->actingAs($user)->get(route('tickets.index'))->assertForbidden();
            $this->actingAs($user)->get(route('tickets.show', $ticket))->assertForbidden();
            $this->actingAs($user)->get(route('tickets.create-job', $ticket))->assertForbidden();
            $this->actingAs($user)->post(route('tickets.store-job', $ticket), [])->assertForbidden();
            $this->actingAs($user)->patch(route('tickets.status', $ticket), ['status' => 'closed'])->assertForbidden();
        }
    }

    public function test_admin_and_manager_can_view_and_filter_requested_tickets(): void
    {
        $admin = $this->createUserWithRole('admin', 'admin');
        $manager = $this->createUserWithRole('manager', 'manager');
        $customer = $this->createUserWithRole('customer', 'alice');

        $openHighTicket = Ticket::factory()->create([
            'customer_id' => $customer->id,
            'subject' => 'Server Rack Overheating',
            'priority' => 'high',
            'status' => 'open',
        ]);

        $resolvedLowTicket = Ticket::factory()->create([
            'customer_id' => $customer->id,
            'subject' => 'Mouse Replacement',
            'priority' => 'low',
            'status' => 'resolved',
        ]);

        foreach ([$admin, $manager] as $staff) {
            $this->actingAs($staff)
                ->get(route('tickets.index', ['status' => 'open', 'priority' => 'high']))
                ->assertOk()
                ->assertSee($openHighTicket->subject)
                ->assertDontSee($resolvedLowTicket->subject);

            $this->actingAs($staff)
                ->get(route('tickets.show', $openHighTicket))
                ->assertOk()
                ->assertSee($openHighTicket->subject)
                ->assertSee($customer->name);
        }
    }

    public function test_admin_can_create_and_assign_a_job_from_a_requested_ticket(): void
    {
        $admin = $this->createUserWithRole('admin', 'admin');
        $customer = $this->createUserWithRole('customer', 'alice');
        $employee = $this->createUserWithRole('employee', 'tech');
        $assignedStatus = JobStatus::create(['title' => 'Assigned']);

        $ticket = Ticket::factory()->create([
            'customer_id' => $customer->id,
            'subject' => 'Printer Paper Jam',
            'description' => 'Office printer jams on every print job.',
            'priority' => 'high',
            'status' => 'open',
        ]);

        $this->actingAs($admin)
            ->get(route('tickets.create-job', $ticket))
            ->assertOk()
            ->assertSee($ticket->subject)
            ->assertSee($employee->name);

        $response = $this->actingAs($admin)->post(route('tickets.store-job', $ticket), [
            'job_id' => 'JOB-5501',
            'title' => 'Fix Office Printer Jam',
            'description' => 'Inspect rollers and clean feed tray.',
            'priority' => 'high',
            'employee_id' => $employee->id,
        ]);

        $response->assertRedirect(route('tickets.show', $ticket));

        $createdJob = Job::where('job_id', 'JOB-5501')->first();

        $this->assertNotNull($createdJob);
        $this->assertSame($customer->id, $createdJob->customer_id);
        $this->assertSame($employee->id, $createdJob->employee_id);
        $this->assertSame($assignedStatus->id, $createdJob->status);

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'job_id' => $createdJob->id,
            'status' => 'in_progress',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => "Created job JOB-5501 for ticket {$ticket->ticket_number}",
        ]);
    }

    public function test_manager_can_create_a_job_from_a_requested_ticket_and_update_status(): void
    {
        $manager = $this->createUserWithRole('manager', 'mgr');
        $customer = $this->createUserWithRole('customer', 'bob');
        $pendingStatus = JobStatus::create(['title' => 'Pending']);

        $ticket = Ticket::factory()->create([
            'customer_id' => $customer->id,
            'subject' => 'VPN Access Issue',
            'priority' => 'medium',
            'status' => 'open',
        ]);

        $this->actingAs($manager)
            ->post(route('tickets.store-job', $ticket), [
                'job_id' => 'JOB-6601',
                'title' => 'Restore Customer VPN Access',
                'description' => 'Verify VPN credentials.',
                'priority' => 'medium',
            ])
            ->assertRedirect(route('tickets.show', $ticket));

        $job = Job::where('job_id', 'JOB-6601')->firstOrFail();

        $this->assertSame($customer->id, $job->customer_id);
        $this->assertNull($job->employee_id);
        $this->assertSame($pendingStatus->id, $job->status);

        $this->actingAs($manager)
            ->patch(route('tickets.status', $ticket), ['status' => 'resolved'])
            ->assertRedirect(route('tickets.show', $ticket));

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => 'resolved',
        ]);
    }

    public function test_cannot_create_duplicate_job_for_ticket_already_linked_to_a_job(): void
    {
        $admin = $this->createUserWithRole('admin', 'admin');
        $customer = $this->createUserWithRole('customer', 'alice');

        $existingJob = Job::create([
            'job_id' => 'JOB-7701',
            'customer_id' => $customer->id,
            'title' => 'Existing Job',
            'priority' => 'low',
        ]);

        $ticket = Ticket::factory()->create([
            'customer_id' => $customer->id,
            'job_id' => $existingJob->id,
            'status' => 'in_progress',
        ]);

        $this->actingAs($admin)
            ->get(route('tickets.create-job', $ticket))
            ->assertRedirect(route('tickets.show', $ticket))
            ->assertSessionHasErrors('job');

        $this->actingAs($admin)
            ->post(route('tickets.store-job', $ticket), [
                'job_id' => 'JOB-7702',
                'title' => 'Duplicate Job',
                'priority' => 'low',
            ])
            ->assertRedirect(route('tickets.show', $ticket))
            ->assertSessionHasErrors('job');

        $this->assertDatabaseMissing('jobs', ['job_id' => 'JOB-7702']);
    }
}
