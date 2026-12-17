<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Events\BroadcastNotificationCreated;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_alerts_only_repeat_after_restocking(): void
    {
        Event::fake([BroadcastNotificationCreated::class]);
        $admin = User::factory()->admin()->create();
        $inventory = Inventory::factory()->create(['min_stock_level' => 8]);

        foreach ([8, 7, 0, 0, 10, 6] as $quantity) {
            $inventory->update(['quantity' => $quantity]);
        }

        Event::assertDispatched(BroadcastNotificationCreated::class, fn (BroadcastNotificationCreated $event): bool => $event->notifiable->is($admin)
            && $event->data['title'] === 'Low Stock'
            && str_contains($event->data['message'], '8 units left'));
        $this->assertEqualsCanonicalizing(['Low Stock', 'Out of Stock', 'Low Stock'], $admin->notifications->pluck('data.title')->all());
    }

    public function test_dashboard_counts_items_at_or_below_their_own_stock_minimum(): void
    {
        $admin = User::factory()->admin()->create();
        Inventory::factory()->lowStock(8, 8)->create();
        Inventory::factory()->lowStock(7, 10)->create();
        Inventory::factory()->create(['quantity' => 4, 'min_stock_level' => 3]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('lowStockItems', 2)
            ->assertSeeText('At or below minimum stock level');
    }
}
