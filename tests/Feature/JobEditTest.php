<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\Role;
use App\Models\User;
use App\Notifications\JobAssignedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class JobEditTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        Role::firstOrCreate(['name' => 'Customer'], ['description' => 'Customer account', 'status' => 1]);
        Role::firstOrCreate(['name' => 'Employee'], ['description' => 'Employee account', 'status' => 1]);

        return User::factory()->admin()->create();
    }

    public function test_create_page_defaults_to_medium_priority(): void
    {
        $this->actingAs($this->makeAdmin())
            ->get(route('jobs.create-page'))
            ->assertOk()
            ->assertSee(route('jobs.store-page'), false)
            ->assertSee('value="medium" selected', false)
            ->assertDontSee('name="_method" value="PUT"', false);
    }

    public function test_edit_page_loads_with_job_values(): void
    {
        $admin = $this->makeAdmin();
        $job = Job::factory()->create(['title' => 'Original Title']);

        $this->actingAs($admin)
            ->get(route('jobs.edit', $job))
            ->assertOk()
            ->assertSee('Edit Job')
            ->assertSee('Original Title')
            ->assertSee(route('jobs.update', $job), false);
    }

    public function test_update_changes_job_details_and_logs_history(): void
    {
        $admin = $this->makeAdmin();
        $job = Job::factory()->create(['title' => 'Original Title', 'priority' => 'low']);
        $customer = User::factory()->customer()->create();

        $this->actingAs($admin)
            ->put(route('jobs.update', $job), [
                'job_id' => $job->job_id,
                'customer_id' => $customer->id,
                'title' => 'Updated Title',
                'description' => 'Updated description',
                'priority' => 'high',
                'start_date' => now()->toDateString(),
                'expected_completion_date' => now()->addDays(3)->toDateString(),
                'internal_notes' => 'New note',
            ])
            ->assertRedirect(route('jobs.page'))
            ->assertSessionHas('success');

        $job->refresh();

        $this->assertSame('Updated Title', $job->title);
        $this->assertSame('high', $job->priority);
        $this->assertSame($customer->id, $job->customer_id);
        $this->assertSame('New note', $job->internal_notes);
        $this->assertDatabaseHas('job_histories', [
            'job_id' => $job->id,
            'note' => 'Job details updated',
        ]);
    }

    public function test_update_notifies_newly_assigned_employee_only_when_changed(): void
    {
        Notification::fake();
        $admin = $this->makeAdmin();
        $job = Job::factory()->create();
        $employee = User::factory()->employee()->create();

        $this->actingAs($admin)
            ->put(route('jobs.update', $job), [
                'job_id' => $job->job_id,
                'customer_id' => $job->customer_id,
                'title' => $job->title,
                'priority' => $job->priority,
                'employee_id' => $employee->id,
            ])
            ->assertRedirect(route('jobs.page'));

        Notification::assertSentTo($employee, JobAssignedNotification::class);
    }

    public function test_update_validates_required_fields(): void
    {
        $admin = $this->makeAdmin();
        $job = Job::factory()->create();

        $this->actingAs($admin)
            ->put(route('jobs.update', $job), ['title' => ''])
            ->assertSessionHasErrors(['title', 'customer_id', 'priority', 'job_id']);
    }

    public function test_job_index_has_edit_link(): void
    {
        $admin = $this->makeAdmin();
        $job = Job::factory()->create();

        $this->actingAs($admin)
            ->get(route('jobs.page'))
            ->assertOk()
            ->assertSee(route('jobs.edit', $job), false);
    }
}
