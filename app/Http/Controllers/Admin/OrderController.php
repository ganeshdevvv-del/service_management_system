<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use App\Notifications\AdminAlert;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderController
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isSupplier = $user && $user->hasRole('supplier');

        $query = $isSupplier ? PurchaseOrder::visibleToSupplier($user->id) : PurchaseOrder::query();
        $query->with(['supplier:id,name'])->withCount('items');

        if ($request->filled('status') && array_key_exists((string) $request->status, PurchaseOrder::FILTER_STATUS_LABELS)) {
            $query->where('status', (string) $request->status);
        }

        if ($request->filled('supplier_id') && ! $isSupplier) {
            $query->where('supplier_id', (int) $request->supplier_id);
        }

        if (in_array($request->payment_status, ['1', '2'], true)) {
            $query->where('payment_status', (int) $request->payment_status);
        }

        $suppliers = User::whereHas('role', function (Builder $q): void {
            $q->whereRaw('LOWER(name) = ?', ['supplier']);
        })->orderBy('name')->get(['id', 'name']);

        return view('orders.index', [
            'orders' => $query->latest()->paginate(10)->withQueryString(),
            'suppliers' => $suppliers,
            'isSupplier' => $isSupplier,
            'sidebarLinks' => $request->user()->sidebarLinks(),
        ]);
    }

    public function create(Request $request): View
    {
        $validated = $request->validate([
            'product_id' => ['nullable', 'integer', Rule::exists('product', 'id')],
            'quantity' => ['sometimes', 'integer', 'min:1'],
        ]);

        $suppliers = User::activeUsersWithRole('supplier');

        $products = Product::orderBy('product_name')->get(['id', 'product_name', 'price', 'cost_price']);

        $selectedProductId = $validated['product_id'] ?? null;
        $selectedProductPrice = null;

        if ($selectedProductId !== null) {
            $selectedProduct = $products->firstWhere('id', $selectedProductId);
            if ($selectedProduct) {
                $selectedProductPrice = (float) ($selectedProduct->cost_price > 0 ? $selectedProduct->cost_price : $selectedProduct->price);
            }
        }

        return view('orders.create', [
            'poNumber' => PurchaseOrder::generatePoNumber(),
            'suppliers' => $suppliers,
            'products' => $products,
            'selectedProductId' => $selectedProductId,
            'selectedQuantity' => (int) ($validated['quantity'] ?? 1),
            'selectedProductPrice' => $selectedProductPrice,
            'sidebarLinks' => $request->user()->sidebarLinks(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'po_number' => ['required', 'string', 'max:100', 'unique:purchase_order,po_number'],
            'supplier_id' => ['bail', 'required', 'integer', User::activeRoleRule('supplier')],
            'order_date' => ['required', 'date'],
            'payment_status' => ['required', Rule::in([PurchaseOrder::PAYMENT_PAID, PurchaseOrder::PAYMENT_UNPAID])],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:product,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.current_price' => ['required', 'numeric', 'min:0'],
        ]);

        $order = DB::transaction(function () use ($request, $validated): PurchaseOrder {
            $totalAmountInCents = 0;

            foreach ($validated['items'] as $item) {
                $unitPriceInCents = (int) round((float) $item['current_price'] * 100);
                $totalAmountInCents += $unitPriceInCents * (int) $item['quantity'];
            }
            $totalAmount = $totalAmountInCents / 100;

            $order = PurchaseOrder::create([
                'po_number' => $validated['po_number'],
                'supplier_id' => (int) $validated['supplier_id'],
                'status' => 'draft',
                'payment_status' => (int) $validated['payment_status'],
                'total_amount' => $totalAmount,
                'order_date' => $validated['order_date'],
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $item) {
                PurchaseOrderItem::create([
                    'purchase_order_id' => $order->id,
                    'product_id' => (int) $item['product_id'],
                    'current_price' => round((float) $item['current_price'], 2),
                    'quantity' => (int) $item['quantity'],
                    'received_quantity' => 0,
                ]);
            }

            ActivityLog::record($request->user()?->id, sprintf('Created draft purchase order %s (Total: %.2f)', $order->po_number, $totalAmount));

            return $order;
        });

        return redirect()->route('admin.orders.review', $order)
            ->with('success', "Draft purchase order {$order->po_number} created. Review the details before placing it.");
    }

    public function review(Request $request, PurchaseOrder $order): View
    {
        abort_unless($order->status === 'draft', 404);

        $order->load(['supplier', 'items.product']);

        return view('orders.review', [
            'order' => $order,
            'sidebarLinks' => $request->user()->sidebarLinks(),
        ]);
    }

    public function show(Request $request, PurchaseOrder $order): View
    {
        $user = $request->user();
        if ($user && $user->hasRole('supplier')) {
            abort_if($order->supplier_id !== $user->id || $order->status === 'draft', 403);
        }

        $order->load(['supplier', 'items.product']);

        return view('orders.show', [
            'order' => $order,
            'isSupplier' => $user?->hasRole('supplier') ?? false,
            'sidebarLinks' => $request->user()->sidebarLinks(),
        ]);
    }

    public function updatePayment(Request $request, PurchaseOrder $order): RedirectResponse
    {
        $validated = $request->validate([
            'payment_status' => ['required', 'integer', Rule::in([PurchaseOrder::PAYMENT_PAID, PurchaseOrder::PAYMENT_UNPAID])],
        ]);

        $order->update(['payment_status' => (int) $validated['payment_status']]);

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Payment status updated.');
    }

    public function cancel(PurchaseOrder $order): RedirectResponse
    {
        return DB::transaction(function () use ($order): RedirectResponse {
            $lockedOrder = PurchaseOrder::lockForUpdate()->findOrFail($order->id);

            if (! $lockedOrder->canCancel()) {
                return back()->with('error', 'Only open orders with no stock received can be cancelled.');
            }

            $lockedOrder->update(['status' => 'cancelled']);

            return redirect()->route('admin.orders.show', $lockedOrder)
                ->with('success', 'Purchase order cancelled.');
        });
    }

    public function placeOrder(Request $request, PurchaseOrder $order): RedirectResponse
    {
        return DB::transaction(function () use ($request, $order): RedirectResponse {
            $placed = PurchaseOrder::whereKey($order->id)->where('status', 'draft')->update(['status' => 'sent']);
            if (! $placed) {
                return redirect()->route('admin.orders.show', $order)
                    ->with('error', 'Only draft orders can be placed.');
            }

            ActivityLog::record($request->user()->id, "Placed purchase order {$order->po_number}");

            return redirect()->route('admin.orders.index')
                ->with('success', "Purchase order {$order->po_number} placed successfully.");
        });
    }

    public function approve(Request $request, PurchaseOrder $order): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user || ! $user->hasRole('supplier'), 403);
        abort_if($order->supplier_id !== $user->id, 403);

        $approved = PurchaseOrder::whereKey($order->id)
            ->where('supplier_id', $user->id)
            ->where('status', 'sent')
            ->update(['status' => 'approved']);

        if (! $approved) {
            return back()->with('error', 'Only purchase orders in "Sent" status can be approved.');
        }

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Purchase order approved successfully.');
    }

    public function receive(Request $request, PurchaseOrder $order): RedirectResponse
    {
        $validated = $request->validate([
            'receipt_status' => ['nullable', Rule::in(['partially_received', 'received'])],
            'receive_qty' => ['required_unless:receipt_status,received', 'array'],
            'receive_qty.*' => ['nullable', 'integer', 'min:0'],
        ]);

        return DB::transaction(function () use ($order, $validated): RedirectResponse {
            $lockedOrder = PurchaseOrder::lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->status === 'draft') {
                return back()->with('error', 'Place this purchase order before receiving stock.');
            }

            if (! $lockedOrder->canReceive()) {
                return back()->with('error', 'Cannot receive stock for a closed purchase order.');
            }

            $items = $lockedOrder->items()->orderBy('id')->lockForUpdate()->get();
            $receiptStatus = $validated['receipt_status'] ?? null;
            $receipts = [];

            foreach ($items as $item) {
                $remaining = $item->remainingToReceive();
                $quantity = $receiptStatus === 'received'
                    ? $remaining
                    : (int) ($validated['receive_qty'][$item->id] ?? 0);

                if ($quantity === 0) {
                    continue;
                }

                if ($quantity > $remaining) {
                    return back()->withErrors([
                        'receive_qty' => "Receive quantity for {$item->product->product_name} exceeds remaining ordered quantity ({$remaining}).",
                    ]);
                }

                $receipts[$item->id] = $quantity;
            }

            if ($receipts === []) {
                return back()->withErrors(['receive_qty' => 'Please enter at least 1 quantity to receive.']);
            }

            $allReceived = $items->every(
                fn (PurchaseOrderItem $item): bool => $item->remainingToReceive() === ($receipts[$item->id] ?? 0)
            );

            if ($receiptStatus === 'partially_received' && $allReceived) {
                return back()->withErrors(['receipt_status' => 'These quantities complete the order. Select Fully Received to confirm.']);
            }

            $receivedProducts = [];
            foreach ($items->sortBy('product_id') as $item) {
                if (! isset($receipts[$item->id])) {
                    continue;
                }

                $quantity = $receipts[$item->id];
                $item->increment('received_quantity', $quantity);

                // The product lock serializes first receipts when no inventory row exists yet.
                $product = Product::lockForUpdate()->findOrFail($item->product_id);
                $description = "{$product->product_name} × {$quantity}";
                if (! $allReceived && $item->remainingToReceive() === 0) {
                    $description .= ' (fully received)';
                }
                $receivedProducts[] = $description;
                $inventory = $product->inventory()->lockForUpdate()->first();
                if ($inventory) {
                    $inventory->increment('quantity', $quantity);
                } else {
                    $product->inventory()->create(['quantity' => $quantity]);
                }
                $product->update(['status' => Product::STATUS_AVAILABLE]);
            }

            $lockedOrder->update(['status' => $allReceived ? 'received' : 'partially_received']);

            $title = $allReceived ? 'Products Fully Received' : 'Products Partially Received';
            AdminAlert::sendAfterCommit(
                $title,
                "{$lockedOrder->po_number} — {$title}. ".Str::limit(implode(', ', $receivedProducts), 350),
                route('admin.orders.show', $lockedOrder),
            );

            return redirect()->route('admin.orders.show', $lockedOrder)
                ->with('success', 'Purchased products received and inventory updated.');
        }, 3);
    }
}
