<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use App\Models\Inventory;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProductController
{
    /**
     * Display the product dashboard with summary metrics, filters, and product list.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in([Product::STATUS_AVAILABLE, Product::STATUS_OUT_OF_STOCK])],
        ]);

        $productsQuery = Product::with('inventory')
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('product_name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($filters['status'] ?? null, function (Builder $query, string $status): void {
                $query->where('status', (int) $status);
            });

        $productsQuery->latest();

        $totalProducts = Product::count();
        $availableProducts = Product::where('status', Product::STATUS_AVAILABLE)->count();
        $totalStockValue = DB::table('product')
            ->join('inventory', 'product.id', '=', 'inventory.product_id')
            ->selectRaw('COALESCE(SUM(product.price * inventory.quantity), 0) as total_value')
            ->value('total_value');

        $products = $productsQuery->paginate(10)->withQueryString();
        $sidebarLinks = $this->sidebarLinks($request);

        return view('products.index', compact(
            'products',
            'totalProducts',
            'availableProducts',
            'totalStockValue',
            'filters',
            'sidebarLinks',
        ));
    }

    /**
     * Show the form for creating a new product.
     */
    public function create(Request $request): View
    {
        return view('products.create', [
            'sidebarLinks' => $this->sidebarLinks($request),
        ]);
    }

    /**
     * Store a newly created product and its initial stock quantity.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateProduct($request);
        $quantity = (int) $data['quantity'];
        $imagePath = $request->hasFile('image')
            ? $request->file('image')->store('images/products', 'public')
            : null;

        $product = DB::transaction(function () use ($request, $data, $quantity, $imagePath): Product {
            $product = Product::create([
                'product_name' => $data['product_name'],
                'sku' => $data['sku'] ?? null,
                'price' => $data['price'],
                'cost_price' => $data['cost_price'] ?? 0,
                'description' => $data['description'] ?? null,
                'status' => (int) $data['status'],
                'image' => $imagePath,
            ]);

            Inventory::create([
                'product_id' => $product->id,
                'quantity' => $quantity,
                'min_stock_level' => 5,
            ]);

            $this->logAction($request, "Created product {$product->product_name} (Stock: {$quantity})");

            return $product;
        });

        return redirect()
            ->route('admin.products.index')
            ->with('success', "Product \"{$product->product_name}\" created successfully.");
    }

    /**
     * Display details and stock controls for a single product.
     */
    public function show(Request $request, Product $product): View
    {
        $product->load('inventory')->loadCount('purchaseOrderItems');

        return view('products.show', [
            'product' => $product,
            'sidebarLinks' => $this->sidebarLinks($request),
        ]);
    }

    /**
     * Show the form for editing an existing product.
     */
    public function edit(Request $request, Product $product): View
    {
        $product->load('inventory');

        return view('products.edit', [
            'product' => $product,
            'sidebarLinks' => $this->sidebarLinks($request),
        ]);
    }

    /**
     * Update an existing product and its inventory quantity.
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validateProduct($request, true, $product->id);
        $quantity = (int) $data['quantity'];
        $imagePath = $this->resolveUpdatedImage($request, $product, ! empty($data['remove_image']));

        DB::transaction(function () use ($request, $product, $data, $quantity, $imagePath): void {
            $product->update([
                'product_name' => $data['product_name'],
                'sku' => $data['sku'] ?? null,
                'price' => $data['price'],
                'cost_price' => $data['cost_price'] ?? 0,
                'description' => $data['description'] ?? null,
                'status' => (int) $data['status'],
                'image' => $imagePath,
            ]);

            $product->inventory()->updateOrCreate(
                ['product_id' => $product->id],
                ['quantity' => $quantity],
            );

            $this->logAction($request, "Updated product {$product->product_name}");
        });

        return redirect()
            ->route('admin.products.index')
            ->with('success', "Product \"{$product->product_name}\" updated successfully.");
    }

    /**
     * Toggle a product between Available and Out of Stock.
     */
    public function toggleStatus(Request $request, Product $product): RedirectResponse
    {
        $newStatus = $product->isAvailable()
            ? Product::STATUS_OUT_OF_STOCK
            : Product::STATUS_AVAILABLE;

        $product->update(['status' => $newStatus]);

        $this->logAction($request, "Changed product {$product->product_name} status to {$product->statusLabel()}");

        return back()->with('success', "Product \"{$product->product_name}\" marked as {$product->statusLabel()}.");
    }

    /**
     * Quickly update a product's stock quantity from the dashboard or details page.
     */
    public function updateStock(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0'],
        ]);

        $quantity = (int) $validated['quantity'];

        DB::transaction(function () use ($request, $product, $quantity): void {
            $product->inventory()->updateOrCreate(
                ['product_id' => $product->id],
                ['quantity' => $quantity],
            );

            if ($quantity === 0) {
                $product->update(['status' => Product::STATUS_OUT_OF_STOCK]);
            } elseif (! $product->isAvailable()) {
                $product->update(['status' => Product::STATUS_AVAILABLE]);
            }

            $this->logAction($request, "Updated stock for {$product->product_name} to {$quantity}");
        });

        return back()->with('success', "Stock for \"{$product->product_name}\" updated to {$quantity}.");
    }

    /**
     * Remove a product if it is not linked to any purchase orders.
     */
    public function destroy(Request $request, Product $product): RedirectResponse
    {
        if ($product->purchaseOrderItems()->exists()) {
            return back()->with('error', 'Product is linked to existing purchase orders and cannot be deleted.');
        }

        $productName = $product->product_name;

        DB::transaction(function () use ($request, $product, $productName): void {
            $product->inventory()->delete();

            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }

            $product->delete();

            $this->logAction($request, "Deleted product {$productName}");
        });

        return redirect()
            ->route('admin.products.index')
            ->with('success', "Product \"{$productName}\" deleted successfully.");
    }

    /**
     * Validate product fields for store and update requests.
     *
     * @return array<string, mixed>
     */
    private function validateProduct(Request $request, bool $isUpdate = false, ?int $productId = null): array
    {
        $rules = [
            'product_name' => ['required', 'string', 'max:150'],
            'sku' => ['nullable', 'string', 'max:100', Rule::unique('product', 'sku')->ignore($productId)],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'cost_price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in([Product::STATUS_AVAILABLE, Product::STATUS_OUT_OF_STOCK])],
            'quantity' => ['required', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        if ($isUpdate) {
            $rules['remove_image'] = ['nullable', 'boolean'];
        }

        return $request->validate($rules);
    }

    /**
     * Store a new product image or remove the existing one when requested.
     */
    private function resolveUpdatedImage(Request $request, Product $product, bool $removeImage): ?string
    {
        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }

            return $request->file('image')->store('images/products', 'public');
        }

        if ($removeImage && $product->image) {
            Storage::disk('public')->delete($product->image);

            return null;
        }

        return $product->image;
    }

    /**
     * Record a product-related activity log entry when an authenticated user is present.
     */
    private function logAction(Request $request, string $action): void
    {
        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => $action,
        ]);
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
