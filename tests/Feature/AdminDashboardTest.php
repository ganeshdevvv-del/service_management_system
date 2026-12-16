<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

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
