<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isSupplier = $user && $user->hasRole('supplier');

        $query = PurchaseOrder::with(['supplier:id,name,company_name'])
            ->withCount('items');

        if ($isSupplier) {
            $query->where('supplier_id', $user->id)
                ->where('status', '!=', 'draft');
        }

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
        })->orderBy('name')->get(['id', 'name', 'company_name']);

        return view('orders.index', [
            'orders' => $query->latest()->paginate(10)->withQueryString(),
            'suppliers' => $suppliers,
            'isSupplier' => $isSupplier,
            'sidebarLinks' => $this->sidebarLinks($request),
        ]);
    }

    public function create(Request $request): View
    {
        $validated = $request->validate([
            'product_id' => ['nullable', 'integer', Rule::exists('product', 'id')],
        ]);

        $suppliers = User::where('status', 1)
            ->whereHas('role', function (Builder $q): void {
                $q->whereRaw('LOWER(name) = ?', ['supplier']);
            })
            ->orderBy('name')
            ->get(['id', 'name', 'company_name']);

        $products = Product::orderBy('product_name')->get(['id', 'product_name', 'price', 'cost_price']);

        return view('orders.create', [
            'poNumber' => PurchaseOrder::generatePoNumber(),
            'suppliers' => $suppliers,
            'products' => $products,
            'selectedProductId' => $validated['product_id'] ?? null,
            'sidebarLinks' => $this->sidebarLinks($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'po_number' => ['required', 'string', 'max:100', 'unique:purchase_order,po_number'],
            'supplier_id' => ['required', 'integer', 'exists:users,id'],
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

            ActivityLog::create([
                'user_id' => $request->user()?->id,
                'action' => sprintf('Created draft purchase order %s (Total: %.2f)', $order->po_number, $totalAmount),
            ]);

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
            'sidebarLinks' => $this->sidebarLinks($request),
        ]);
    }

    public function show(Request $request, PurchaseOrder $order): View
    {
        $user = $request->user();
        if ($user && $user->hasRole('supplier')) {
            abort_if($order->supplier_id !== $user->id || $order->status === 'draft', 403);
        }

        if ($order->status === 'draft') {
            return redirect()->route('admin.orders.review', $order);
        }

        $order->load(['supplier', 'items.product']);

        return view('orders.show', [
            'order' => $order,
            'isSupplier' => $user?->hasRole('supplier') ?? false,
            'sidebarLinks' => $this->sidebarLinks($request),
        ]);
    }

    public function updateStatus(Request $request, PurchaseOrder $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(PurchaseOrder::ADMIN_STATUS_LABELS))],
            'payment_status' => ['required', Rule::in([PurchaseOrder::PAYMENT_PAID, PurchaseOrder::PAYMENT_UNPAID])],
        ]);

        $order->update([
            'status' => $validated['status'],
            'payment_status' => (int) $validated['payment_status'],
        ]);

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Purchase order updated.');
    }

    public function placeOrder(Request $request, PurchaseOrder $order): RedirectResponse
    {
        if ($order->status !== 'draft') {
            return redirect()->route('admin.orders.show', $order)
                ->with('error', 'This purchase order has already been placed.');
        }

        DB::transaction(function () use ($request, $order): void {
            $order->update(['status' => 'sent']);

            ActivityLog::create([
                'user_id' => $request->user()?->id,
                'action' => "Placed purchase order {$order->po_number}",
            ]);
        });

        return redirect()->route('admin.orders.index')
            ->with('success', "Purchase order {$order->po_number} placed successfully.");
    }

    public function approve(Request $request, PurchaseOrder $order): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user || ! $user->hasRole('supplier'), 403);
        abort_if($order->supplier_id !== $user->id, 403);

        if ($order->status !== 'sent') {
            return back()->with('error', 'Only purchase orders in "Sent" status can be approved.');
        }

        $order->update(['status' => 'approved']);

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Purchase order approved successfully.');
    }

    public function receive(Request $request, PurchaseOrder $order): RedirectResponse
    {
        if ($order->status === 'draft') {
            return back()->with('error', 'Place this purchase order before receiving stock.');
        }

        if ($order->status === 'cancelled') {
            return back()->with('error', 'Cannot receive stock for a cancelled purchase order.');
        }

        $validated = $request->validate([
            'receive_qty' => ['required', 'array'],
            'receive_qty.*' => ['nullable', 'integer', 'min:0'],
        ]);

        $order->load('items.product');

        $totalReceivedNow = 0;

        foreach ($order->items as $item) {
            $qtyToReceive = (int) ($validated['receive_qty'][$item->id] ?? 0);
            if ($qtyToReceive > $item->remainingToReceive()) {
                return back()->withErrors([
                    'receive_qty' => "Receive quantity for {$item->product->product_name} exceeds remaining ordered quantity ({$item->remainingToReceive()}).",
                ]);
            }
            $totalReceivedNow += $qtyToReceive;
        }

        if ($totalReceivedNow === 0) {
            return back()->withErrors(['receive_qty' => 'Please enter at least 1 quantity to receive.']);
        }

        DB::transaction(function () use ($order, $validated): void {
            foreach ($order->items as $item) {
                $qtyToReceive = (int) ($validated['receive_qty'][$item->id] ?? 0);
                if ($qtyToReceive <= 0) {
                    continue;
                }

                $item->update([
                    'received_quantity' => $item->received_quantity + $qtyToReceive,
                ]);

                $inventory = Inventory::firstOrCreate(
                    ['product_id' => $item->product_id],
                    ['quantity' => 0, 'min_stock_level' => 5]
                );

                $previousQty = (int) $inventory->quantity;
                $newQty = $previousQty + $qtyToReceive;

                $inventory->update(['quantity' => $newQty]);
                $item->product->update(['status' => Product::STATUS_AVAILABLE]);

            }

            $order->refresh()->load('items');
            $allReceived = $order->items->every(fn (PurchaseOrderItem $i): bool => $i->received_quantity >= $i->quantity);

            $order->update([
                'status' => $allReceived ? 'received' : 'partially_received',
            ]);

        });

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Purchased products received and inventory updated.');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function sidebarLinks(Request $request): array
    {
        $role = strtolower(trim($request->user()?->role?->name ?? 'admin'));

        return config("sidebars.{$role}", config('sidebars.admin'));
    }
}
