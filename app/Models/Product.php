<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

#[Fillable(['product_name', 'sku', 'price', 'cost_price', 'description', 'status', 'image'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    public const int STATUS_AVAILABLE = 1;

    public const int STATUS_OUT_OF_STOCK = 2;

    /** @var array<int, string> */
    public const array STATUS_LABELS = [
        self::STATUS_AVAILABLE => 'Available',
        self::STATUS_OUT_OF_STOCK => 'Out of Stock',
    ];

    protected $table = 'product';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'status' => 'integer',
        ];
    }

    /**
     * Get the inventory record for this product.
     */
    public function inventory(): HasOne
    {
        return $this->hasOne(Inventory::class, 'product_id');
    }

    /**
     * Get purchase order items referencing this product.
     */
    public function purchaseOrderItems(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class, 'product_id');
    }

    /**
     * Determine whether the product is marked as available.
     */
    public function isAvailable(): bool
    {
        return (int) $this->status === self::STATUS_AVAILABLE;
    }

    /**
     * Get a readable label for the product's current status.
     */
    public function statusLabel(): string
    {
        return self::STATUS_LABELS[(int) $this->status] ?? 'Unknown';
    }

    /**
     * Get the current stock quantity from inventory.
     */
    public function stockQuantity(): int
    {
        return (int) ($this->inventory?->quantity ?? 0);
    }

    public function minStockLevel(): int
    {
        return (int) ($this->inventory?->min_stock_level ?? 5);
    }

    /**
     * Resolve the public URL for the product image, if present.
     */
    public function imageUrl(): ?string
    {
        if (! $this->image) {
            return null;
        }

        if (filter_var($this->image, FILTER_VALIDATE_URL)) {
            return $this->image;
        }

        if (str_starts_with($this->image, 'images/products/')) {
            return Storage::disk('public')->url($this->image);
        }

        return asset($this->image);
    }
}
