<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_toggle_product_status_from_dashboard(): void
    {
        $adminRole = Role::create(['name' => 'Admin', 'status' => 1]);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        $product = Product::factory()->create();

        $indexResponse = $this->actingAs($admin)->get(route('admin.products.index'));

        $indexResponse
            ->assertOk()
            ->assertSee(route('admin.products.toggle-status', $product), false)
            ->assertSee('title="Click to change status"', false);

        $toggleResponse = $this
            ->actingAs($admin)
            ->from(route('admin.products.index'))
            ->patch(route('admin.products.toggle-status', $product));

        $toggleResponse->assertRedirect(route('admin.products.index'));
        $this->assertSame(Product::STATUS_OUT_OF_STOCK, (int) $product->fresh()->status);
    }

    public function test_product_status_toggles_back_to_available(): void
    {
        $adminRole = Role::create(['name' => 'Admin', 'status' => 1]);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        $product = Product::factory()->outOfStock()->create();

        $this
            ->actingAs($admin)
            ->patch(route('admin.products.toggle-status', $product));

        $this->assertSame(Product::STATUS_AVAILABLE, (int) $product->fresh()->status);
    }
}
