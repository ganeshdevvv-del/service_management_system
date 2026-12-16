<?php

namespace Tests\Feature;

use App\Mail\WelcomeEmail;
use App\Models\Job;
use App\Models\Role;
use App\Models\User;
use App\Notifications\JobAssignedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class WelcomeEmailAndJobAssignedNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_welcome_email_is_sent_when_admin_creates_a_user(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();
        $role = Role::firstOrCreate(['name' => 'Employee'], ['description' => 'Employee account', 'status' => 1]);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'role_id' => $role->id,
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'status' => 1,
        ])->assertRedirect(route('admin.users.index'));

        Mail::assertSent(WelcomeEmail::class, fn (WelcomeEmail $mail): bool => $mail->user->email === 'newuser@example.com');
    }

    public function test_welcome_email_is_sent_when_creating_customer_employee_supplier(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();
        Role::firstOrCreate(['name' => 'Customer'], ['description' => 'Customer account', 'status' => 1]);
        Role::firstOrCreate(['name' => 'Employee'], ['description' => 'Employee account', 'status' => 1]);
        Role::firstOrCreate(['name' => 'Supplier'], ['description' => 'Supplier account', 'status' => 1]);

        $this->actingAs($admin)->post(route('customers.store'), [
            'name' => 'New Customer',
            'email' => 'newcustomer@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'status' => 1,
        ])->assertRedirect(route('customers.index'));

        $this->actingAs($admin)->post(route('employees.store'), [
            'name' => 'New Employee',
            'email' => 'newemployee@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'status' => 1,
        ])->assertRedirect(route('employees.index'));

        $this->actingAs($admin)->post(route('suppliers.store'), [
            'name' => 'New Supplier',
            'email' => 'newsupplier@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'status' => 1,
        ])->assertRedirect(route('suppliers.index'));

        Mail::assertSent(WelcomeEmail::class, fn (WelcomeEmail $mail): bool => $mail->user->email === 'newcustomer@example.com');
        Mail::assertSent(WelcomeEmail::class, fn (WelcomeEmail $mail): bool => $mail->user->email === 'newemployee@example.com');
        Mail::assertSent(WelcomeEmail::class, fn (WelcomeEmail $mail): bool => $mail->user->email === 'newsupplier@example.com');
    }

    public function test_job_assigned_notification_is_sent_on_job_creation(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->create();
        $employee = User::factory()->employee()->create();

        $this->actingAs($admin)->post(route('jobs.store-page'), [
            'job_id' => Job::generateJobId(),
            'customer_id' => $customer->id,
            'title' => 'Fix something',
            'priority' => 'medium',
            'employee_id' => $employee->id,
            'start_date' => now()->toDateString(),
        ])->assertRedirect(route('jobs.page'));

        Notification::assertSentTo($employee, JobAssignedNotification::class);
    }

    public function test_job_assigned_notification_is_sent_on_assign(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->employee()->create();
        $job = Job::factory()->create();

        $this->actingAs($admin)->patch(route('jobs.assign', $job), [
            'employee_id' => $employee->id,
        ])->assertRedirect();

        Notification::assertSentTo($employee, JobAssignedNotification::class);
    }

    public function test_job_assigned_notification_is_not_sent_when_unassigning(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->employee()->create();
        $job = Job::factory()->assigned($employee)->create();

        $this->actingAs($admin)->patch(route('jobs.assign', $job), [
            'employee_id' => null,
        ])->assertRedirect();

        Notification::assertNothingSent();
    }
}
