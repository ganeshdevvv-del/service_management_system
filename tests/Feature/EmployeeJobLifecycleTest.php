<?php

namespace Tests\Feature;

use App\Mail\JobCompletedEmail;
use App\Models\Job;
use App\Models\JobStatus;
use App\Models\User;
use App\Notifications\JobCompletedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EmployeeJobLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_available_list_count_and_direct_claim_exclude_closed_jobs(): void
    {
        $admin = User::factory()->admin()->create();
        $inactive = User::factory()->admin()->create(['status' => 0]);
        $employee = User::factory()->employee()->create();
        $open = Job::factory()->create();
        $completed = Job::factory()->completed()->create(['employee_id' => null]);
        $cancelled = Job::factory()->create(['status' => JobStatus::factory()->create(['title' => 'Cancelled'])->id]);

        $this->actingAs($employee)->get(route('employee.dashboard'))
            ->assertOk()->assertViewHas('availableJobsCount', 1);
        $this->get(route('employee.jobs.index', ['tab' => 'available']))
            ->assertOk()->assertViewHas('jobs', fn ($jobs): bool => $jobs->getCollection()->modelKeys() === [$open->id]);

        foreach ([$completed, $cancelled] as $job) {
            $this->post(route('employee.jobs.claim', $job))->assertSessionHasErrors('job');
            $this->assertNull($job->refresh()->employee_id);
        }

        $this->post(route('employee.jobs.claim', $open))->assertSessionHas('success');
        $this->assertSame($employee->id, $open->refresh()->employee_id);
        $this->delete(route('employee.jobs.unassign', $open))->assertSessionHas('success');
        $this->assertNull($open->refresh()->employee_id);
        $this->assertEqualsCanonicalizing(['Job Claimed', 'Job Released'], $admin->notifications->pluck('data.title')->all());
        $this->assertCount(0, $inactive->notifications);
        $this->assertCount(0, $employee->notifications);
    }

    public function test_both_tabs_paginate_only_matching_jobs_and_keep_filters(): void
    {
        $employee = User::factory()->employee()->create();
        $customer = User::factory()->customer()->create();
        $attributes = ['customer_id' => $customer->id, 'priority' => 'high'];
        $available = Job::factory()->count(11)->create($attributes);
        $completed = Job::factory()->completed($employee)->count(11)->create($attributes);
        Job::factory()->assigned($employee)->create($attributes);
        Job::factory()->create(['priority' => 'low']);
        Job::factory()->completed($employee)->create(['priority' => 'low']);

        $this->actingAs($employee);
        $this->get(route('employee.jobs.index', ['priority' => 'high']))
            ->assertOk()->assertViewHas('completedJobs', 11);
        $this->get(route('employee.jobs.index'))
            ->assertOk()->assertViewHas('completedJobs', 12);

        foreach (['assigned' => $completed, 'available' => $available] as $tab => $expected) {
            $filters = ['tab' => $tab, 'priority' => 'high'];
            if ($tab === 'assigned') {
                $filters['completed'] = 1;
            }

            $nextPage = route('employee.jobs.index', $filters + ['page' => 2]);
            $this->get(route('employee.jobs.index', $filters))
                ->assertOk()
                ->assertViewHas('jobs', fn ($jobs): bool => $jobs->count() === 10 && $jobs->total() === 11)
                ->assertSee($nextPage);

            $this->get($nextPage)
                ->assertOk()
                ->assertViewHas('completedJobs', $tab === 'assigned' ? 11 : null)
                ->assertViewHas('jobs', fn ($jobs): bool => $jobs->getCollection()->modelKeys() === [$expected->first()->id]);
        }
    }

    public function test_employee_cannot_release_or_reopen_a_completed_job(): void
    {
        $employee = User::factory()->employee()->create();
        $job = Job::factory()->completed($employee)->create();
        $pending = JobStatus::factory()->create(['title' => 'Pending']);

        $this->actingAs($employee)->get(route('employee.jobs.index'))
            ->assertOk()->assertDontSee(route('employee.jobs.unassign', $job), false);
        $this->delete(route('employee.jobs.unassign', $job))->assertSessionHasErrors('job');
        $this->patch(route('employee.jobs.status', $job), ['status' => $pending->id])->assertSessionHasErrors('status');

        $this->assertSame($employee->id, $job->refresh()->employee_id);
        $this->assertSame('Completed', $job->jobStatus->title);
        $this->assertDatabaseCount('job_histories', 0);
    }

    public function test_repeated_completion_sends_one_notification_and_email_per_recipient_and_records_one_history(): void
    {
        $employee = User::factory()->employee()->create();
        $admin = User::factory()->admin()->create();
        $manager = User::factory()->manager()->create();
        $job = Job::factory()->assigned($employee)->create();
        $completed = JobStatus::factory()->create(['title' => 'Completed']);
        Notification::fake();
        Mail::fake();

        $this->actingAs($employee);
        foreach ([1, 2] as $attempt) {
            $this->patch(route('employee.jobs.status', $job), ['status' => $completed->id, 'note' => 'Done'])
                ->assertRedirect(route('employee.jobs.index'))->assertSessionHasNoErrors();
        }

        $this->assertSame($completed->id, $job->refresh()->status);
        $this->assertDatabaseCount('job_histories', 1);
        Mail::assertQueued(JobCompletedEmail::class, 2);
        foreach ([$admin, $manager] as $recipient) {
            Mail::assertQueued(JobCompletedEmail::class, fn (JobCompletedEmail $mail): bool => $mail->hasTo($recipient->email)
                && $mail->jobCode === $job->job_id && $mail->completedBy === $employee->name);
        }
        Notification::assertSentToTimes($admin, JobCompletedNotification::class, 1);
        Notification::assertSentToTimes($manager, JobCompletedNotification::class, 1);
    }
}
