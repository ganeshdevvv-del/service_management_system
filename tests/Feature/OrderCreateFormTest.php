<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderCreateFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_form_renders_without_javascript(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('admin.orders.create'));

        $response->assertOk();
        $response->assertSee('id="add-product-row"', false);
        $response->assertSee('+ Add Product Row');
        $response->assertSee('items[0][product_id]', false);
    }

    public function test_add_product_row_link_adds_a_new_row(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('admin.orders.create', ['rows' => 2]));

        $response->assertOk();
        $response->assertSee('items[0][product_id]', false);
        $response->assertSee('items[1][product_id]', false);
    }

    public function test_selected_product_prefills_unit_price(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['price' => 150, 'cost_price' => 120]);

        $response = $this->actingAs($admin)->get(route('admin.orders.create', ['product_id' => $product->id]));

        $response->assertOk();
        $response->assertSee('value="120"', false);
    }

    public function test_reordering_from_product_details_prefills_the_order_without_changing_stock(): void
    {
        $product = Product::factory()->withInventory(25)->create(['cost_price' => 120]);
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.products.show', $product))
            ->assertOk()
            ->assertSee('method="GET" action="'.route('admin.orders.create').'"', false)
            ->assertSee('name="product_id" value="'.$product->id.'"', false)
            ->assertSee('name="quantity"', false);

        $this->get(route('admin.orders.create', ['product_id' => $product->id, 'quantity' => 12]))
            ->assertOk()
            ->assertViewHas('selectedProductId', (string) $product->id)
            ->assertSee('name="items[0][quantity]" min="1" value="12"', false)
            ->assertSee('value="120"', false);

        $this->assertSame(25, $product->refresh()->stockQuantity());
        $this->assertDatabaseCount('purchase_order', 0);
    }

    public function test_order_prefill_rejects_zero_quantity(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.orders.create', ['product_id' => Product::factory()->create()->id, 'quantity' => 0]))
            ->assertSessionHasErrors('quantity');
    }
}
