<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_activity_with_the_actor_name(): void
    {
        $admin = User::factory()->admin()->create();
        ActivityLog::factory()->create(['user_id' => $admin->id, 'action' => 'Placed purchase order PO-1234']);

        $this->actingAs($admin)->get(route('admin.activity-log.index'))
            ->assertOk()
            ->assertSeeText('Placed purchase order PO-1234')
            ->assertSeeText($admin->name);
    }
}
