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
            $query->where('supplier_id', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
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
        $suppliers = User::where('status', 1)
            ->whereHas('role', function (Builder $q): void {
                $q->whereRaw('LOWER(name) = ?', ['supplier']);
            })
            ->orderBy('name')
            ->get(['id', 'name', 'company_name']);

        $products = Product::orderBy('product_name')->get(['id', 'product_name', 'price', 'cost_price', 'sku']);

        return view('orders.create', [
            'poNumber' => PurchaseOrder::generatePoNumber(),
            'suppliers' => $suppliers,
            'products' => $products,
            'sidebarLinks' => $this->sidebarLinks($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'po_number' => ['required', 'string', 'max:100', 'unique:purchase_order,po_number'],
            'supplier_id' => ['required', 'integer', 'exists:users,id'],
            'order_date' => ['required', 'date'],
            'status' => ['required', Rule::in(['draft', 'sent'])],
            'payment_status' => ['required', Rule::in([PurchaseOrder::PAYMENT_PAID, PurchaseOrder::PAYMENT_UNPAID])],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:product,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.current_price' => ['required', 'numeric', 'min:0'],
        ]);

        $order = DB::transaction(function () use ($request, $validated): PurchaseOrder {
            $totalAmount = 0;

            foreach ($validated['items'] as $item) {
                $totalAmount += ((float) $item['current_price']) * ((int) $item['quantity']);
            }

            $order = PurchaseOrder::create([
                'po_number' => $validated['po_number'],
                'supplier_id' => (int) $validated['supplier_id'],
                'status' => $validated['status'],
                'payment_status' => (int) $validated['payment_status'],
                'total_amount' => $totalAmount,
                'order_date' => $validated['order_date'],
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $item) {
                PurchaseOrderItem::create([
                    'purchase_order_id' => $order->id,
                    'product_id' => (int) $item['product_id'],
                    'current_price' => (float) $item['current_price'],
                    'quantity' => (int) $item['quantity'],
                    'received_quantity' => 0,
                ]);
            }

            ActivityLog::create([
                'user_id' => $request->user()?->id,
                'action' => "Created purchase order {$order->po_number} (Total: {$totalAmount})",
            ]);

            return $order;
        });

        return redirect()->route('admin.orders.show', $order)
            ->with('success', "Purchase order {$order->po_number} created successfully.");
    }

    public function show(Request $request, PurchaseOrder $order): View
    {
        $user = $request->user();
        if ($user && $user->hasRole('supplier')) {
            abort_if($order->supplier_id !== $user->id, 403);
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
            'status' => ['required', Rule::in(array_keys(PurchaseOrder::STATUS_LABELS))],
            'payment_status' => ['required', Rule::in([PurchaseOrder::PAYMENT_PAID, PurchaseOrder::PAYMENT_UNPAID])],
        ]);

        $order->update([
            'status' => $validated['status'],
            'payment_status' => (int) $validated['payment_status'],
        ]);

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => "Updated purchase order {$order->po_number} status to {$order->statusLabel()}",
        ]);

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Purchase order updated.');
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

        ActivityLog::create([
            'user_id' => $user->id,
            'action' => "Approved purchase order {$order->po_number}",
        ]);

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Purchase order approved successfully.');
    }

    public function receive(Request $request, PurchaseOrder $order): RedirectResponse
    {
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

        DB::transaction(function () use ($request, $order, $validated): void {
            $reference = $order->po_number ?: 'PO-'.$order->id;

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

            ActivityLog::create([
                'user_id' => $request->user()?->id,
                'action' => "Received stock for purchase order {$reference}",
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
