<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Throwable;

class ReceiveStockConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    protected function beforeRefreshingDatabase(): void
    {
        if (DB::getDriverName() !== 'mysql' || DB::getDatabaseName() !== 'receiving_test' || ! function_exists('pcntl_fork')) {
            $this->markTestSkipped('Requires PCNTL and a disposable MySQL 8 receiving_test database.');
        }
    }

    public function test_concurrent_orders_increment_the_same_inventory_without_losing_stock(): void
    {
        $product = Product::factory()->withInventory(100)->create();
        $first = $this->orderItem($product, 20);
        $second = $this->orderItem($product, 30);

        $this->receiveConcurrently($first, $second);

        $this->assertSame(150, $product->inventory->quantity);
        $this->assertSame('received', $first->purchaseOrder->status);
        $this->assertSame('received', $second->purchaseOrder->status);
    }

    public function test_two_valid_receipts_complete_the_same_order(): void
    {
        $product = Product::factory()->withInventory(100)->create();
        $item = $this->orderItem($product, 50);

        $this->receiveConcurrently($item, $item);

        $this->assertSame(150, $product->inventory->quantity);
        $this->assertSame(50, $item->refresh()->received_quantity);
        $this->assertSame('received', $item->purchaseOrder->status);
    }

    public function test_concurrent_receipts_recheck_the_remaining_quantity_after_waiting(): void
    {
        $product = Product::factory()->withInventory(100)->create();
        $item = $this->orderItem($product, 40);

        $this->receiveConcurrently($item, $item, expectError: true);

        $this->assertSame(120, $product->inventory->quantity);
        $this->assertSame(20, $item->refresh()->received_quantity);
        $this->assertSame('partially_received', $item->purchaseOrder->status);
    }

    public function test_concurrent_first_receipts_create_one_inventory_record(): void
    {
        $product = Product::factory()->create();
        $this->receiveConcurrently($this->orderItem($product, 20), $this->orderItem($product, 30));

        $this->assertSame(50, Inventory::where('product_id', $product->id)->sole()->quantity);
    }

    private function orderItem(Product $product, int $quantity): PurchaseOrderItem
    {
        return PurchaseOrderItem::factory()->create([
            'purchase_order_id' => PurchaseOrder::factory()->approved(),
            'product_id' => $product->id,
            'quantity' => $quantity,
        ]);
    }

    private function receiveConcurrently(PurchaseOrderItem $first, PurchaseOrderItem $second, bool $expectError = false): void
    {
        $admin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();
        [$parent, $child] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);
        DB::purge();
        $pid = pcntl_fork();
        $this->assertNotSame(-1, $pid);

        if ($pid === 0) {
            fclose($parent);
            try {
                if (fread($child, 1) !== '1') {
                    exit(1);
                }

                $response = $this->actingAs($otherAdmin)->post(route('admin.orders.receive', $second->purchase_order_id), [
                    'receive_qty' => [$second->id => 30],
                ]);
                if ($expectError) {
                    $response->assertSessionHasErrors('receive_qty');
                } else {
                    $response->assertSessionHasNoErrors()->assertSessionHas('success');
                }
                exit(0);
            } catch (Throwable $exception) {
                fwrite(STDERR, $exception->getMessage());
                exit(1);
            }
        }

        fclose($child);
        try {
            DB::transaction(function () use ($admin, $first, $parent): void {
                $this->actingAs($admin)->post(route('admin.orders.receive', $first->purchase_order_id), [
                    'receive_qty' => [$first->id => 20],
                ])->assertSessionHasNoErrors()->assertSessionHas('success');

                fwrite($parent, '1');
                $this->waitForBlockedReceipt();
            });
        } finally {
            fclose($parent);
            pcntl_waitpid($pid, $status);
        }

        $this->assertTrue(pcntl_wifexited($status) && pcntl_wexitstatus($status) === 0, 'The competing receipt failed.');
    }

    private function waitForBlockedReceipt(): void
    {
        $deadline = microtime(true) + 5;
        do {
            $waiting = DB::table('performance_schema.data_lock_waits as waits')
                ->join('performance_schema.threads as blocker', 'blocker.THREAD_ID', '=', 'waits.BLOCKING_THREAD_ID')
                ->whereRaw('blocker.PROCESSLIST_ID = CONNECTION_ID()')
                ->exists();

            if ($waiting) {
                return;
            }

            usleep(10000);
        } while (microtime(true) < $deadline);

        $this->fail('The second receipt never waited on the first transaction.');
    }
}
