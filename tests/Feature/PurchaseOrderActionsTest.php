<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseOrderActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_supplier_can_filter_approved_orders_within_their_visibility(): void
    {
        $supplier = User::factory()->supplier()->create();
        $approved = PurchaseOrder::factory()->approved()->create(['supplier_id' => $supplier->id]);
        PurchaseOrder::factory()->sent()->create(['supplier_id' => $supplier->id]);
        PurchaseOrder::factory()->approved()->create();
        $url = route('admin.orders.index', ['status' => 'approved']);

        $this->actingAs(User::factory()->admin()->create())->get($url)
            ->assertOk()->assertSee('value="approved" selected', false)
            ->assertViewHas('orders', fn ($orders): bool => $orders->total() === 2 && $orders->every('status', 'approved'));

        $this->actingAs($supplier)->get($url)
            ->assertOk()->assertSee('value="approved" selected', false)
            ->assertDontSee('value="draft"', false)
            ->assertViewHas('orders', fn ($orders): bool => $orders->getCollection()->modelKeys() === [$approved->id]);
    }

    public function test_payment_changes_only_payment_for_sent_and_approved_orders(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $product = Product::factory()->withInventory(50)->create();

        foreach ([PurchaseOrder::factory()->sent()->create(), PurchaseOrder::factory()->approved()->create()] as $order) {
            $status = $order->status;
            $item = PurchaseOrderItem::factory()->create([
                'purchase_order_id' => $order->id,
                'product_id' => $product->id,
            ]);

            $this->get(route('admin.orders.show', $order))->assertOk()
                ->assertSee(route('admin.orders.payment', $order), false)
                ->assertSee(route('admin.orders.cancel', $order), false)
                ->assertDontSee('name="status"', false);

            $this->patch(route('admin.orders.payment', $order), ['payment_status' => PurchaseOrder::PAYMENT_PAID])
                ->assertRedirect(route('admin.orders.show', $order))->assertSessionHasNoErrors();

            $this->assertSame(PurchaseOrder::PAYMENT_PAID, $order->refresh()->payment_status);
            $this->assertSame($status, $order->status);

            $this->patch(route('admin.orders.payment', $order), [
                'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
                'status' => 'received',
                'receive_qty' => [$item->id => 1],
            ])->assertSessionHasNoErrors();

            $this->assertSame(PurchaseOrder::PAYMENT_UNPAID, $order->refresh()->payment_status);
            $this->assertSame($status, $order->status);
            $this->assertSame(0, $item->refresh()->received_quantity);
            $this->assertSame(50, $product->refresh()->stockQuantity());
        }
    }

    public function test_only_admin_can_change_payment_or_cancel_and_cancellation_preserves_payment(): void
    {
        $order = PurchaseOrder::factory()->sent()->paid()->create();
        $this->actingAs($order->supplier)->patch(route('admin.orders.payment', $order))->assertForbidden();
        $this->patch(route('admin.orders.cancel', $order))->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('admin.orders.payment', $order), ['payment_status' => 3])
            ->assertSessionHasErrors('payment_status');
        $this->patch(route('admin.orders.cancel', $order), ['payment_status' => PurchaseOrder::PAYMENT_UNPAID])
            ->assertSessionHas('success');

        $this->assertSame('cancelled', $order->refresh()->status);
        $this->assertSame(PurchaseOrder::PAYMENT_PAID, $order->payment_status);
    }

    public function test_placing_approving_and_receiving_preserve_payment_and_receipts_block_cancellation(): void
    {
        $admin = User::factory()->admin()->create();
        $order = PurchaseOrder::factory()->paid()->create();
        $item = PurchaseOrderItem::factory()->create(['purchase_order_id' => $order->id, 'quantity' => 2]);

        $this->actingAs($admin)->patch(route('admin.orders.place', $order))->assertSessionHas('success');
        $this->assertSame('sent', $order->refresh()->status);
        $this->actingAs($order->supplier)->patch(route('admin.orders.approve', $order))->assertSessionHas('success');
        $this->assertSame('approved', $order->refresh()->status);

        $this->actingAs($admin);
        foreach (['partially_received', 'received'] as $status) {
            $this->post(route('admin.orders.receive', $order), ['receive_qty' => [$item->id => 1]])
                ->assertSessionHas('success');
            $this->patch(route('admin.orders.cancel', $order))->assertSessionHas('error');
            $this->assertSame($status, $order->refresh()->status);
            $this->assertSame(PurchaseOrder::PAYMENT_PAID, $order->payment_status);
        }
    }

    public function test_order_status_control_receives_stock_without_changing_payment(): void
    {
        $order = PurchaseOrder::factory()->approved()->paid()->create();
        $product = Product::factory()->withInventory(50)->create();
        $item = PurchaseOrderItem::factory()->create([
            'purchase_order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 10,
        ]);
        $url = route('admin.orders.receive', $order);
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.orders.show', $order))
            ->assertOk()->assertSeeInOrder(['Payment Status', 'Update Payment', 'Order Status', 'Update Status'])
            ->assertSee('name="receipt_status" form="receive-stock"', false);

        $this->post($url, ['receipt_status' => 'partially_received', 'receive_qty' => [$item->id => 10]])
            ->assertSessionHasErrors('receipt_status');
        $this->assertSame(50, $product->refresh()->stockQuantity());

        $this->post($url, ['receipt_status' => 'partially_received', 'receive_qty' => [$item->id => 4]])
            ->assertSessionHas('success');
        $this->assertSame('partially_received', $order->refresh()->status);
        $this->assertSame(54, $product->refresh()->stockQuantity());

        $this->post($url, ['receipt_status' => 'received'])->assertSessionHas('success');
        $this->assertSame('received', $order->refresh()->status);
        $this->assertSame(PurchaseOrder::PAYMENT_PAID, $order->payment_status);
        $this->assertSame(10, $item->refresh()->received_quantity);
        $this->assertEqualsCanonicalizing(['Products Partially Received', 'Products Fully Received'], $admin->notifications->pluck('data.title')->all());
        $this->assertSame(60, $product->refresh()->stockQuantity());
    }
}
