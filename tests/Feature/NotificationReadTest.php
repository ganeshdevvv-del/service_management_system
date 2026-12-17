<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\AdminAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationReadTest extends TestCase
{
    use RefreshDatabase;

    public function test_mark_all_only_updates_the_current_users_unread_alerts(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->admin()->create();
        foreach ([$admin, $admin, $other] as $user) {
            $user->notify(new AdminAlert('Job Claimed', 'Job was claimed.', route('jobs.page')));
        }

        $this->actingAs($admin)->patch(route('notifications.read-all'))->assertSessionHas('success');

        $this->assertCount(2, $admin->readNotifications);
        $this->assertCount(1, $other->unreadNotifications);
    }

    public function test_reading_one_alert_keeps_the_admin_signed_in_on_the_same_page(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->notify(new AdminAlert('Low Stock', 'Stock is low.', 'http://127.0.0.1:8000/admin/inventory'));
        $alert = $admin->notifications()->firstOrFail();
        $admin->notify(new AdminAlert('Job Claimed', 'Job was claimed.', route('jobs.page')));
        $page = route('notifications.index', ['page' => 1]);

        $this->actingAs($admin)->from($page)->patch(route('notifications.read', $alert->id))
            ->assertRedirect($page)->assertSessionHas('success');

        $this->get($page)->assertOk();
        $this->assertAuthenticatedAs($admin);
        $this->assertTrue($alert->refresh()->read());
        $this->assertCount(1, $admin->unreadNotifications);
    }
}
