<?php

namespace App\Models;

use App\Notifications\AdminAlert;
use Database\Factories\InventoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'quantity', 'min_stock_level'])]
class Inventory extends Model
{
    /** @use HasFactory<InventoryFactory> */
    use HasFactory;

    protected $table = 'inventory';

    protected static function booted(): void
    {
        static::saved(function (self $inventory): void {
            if (! $inventory->isLowStock()) {
                return;
            }

            $previousQuantity = $inventory->getOriginal('quantity');
            $previousMinimum = $inventory->getOriginal('min_stock_level') ?? 5;
            $outOfStock = $inventory->quantity === 0;
            if ($previousQuantity !== null && $previousQuantity <= $previousMinimum
                && (! $outOfStock || $previousQuantity === 0)) {
                return;
            }

            $name = $inventory->product->product_name;
            $minimum = $inventory->min_stock_level ?? 5;
            AdminAlert::sendAfterCommit(
                $outOfStock ? 'Out of Stock' : 'Low Stock',
                "{$name} has {$inventory->quantity} units left (minimum {$minimum}).",
                route('admin.inventory.index', ['low_stock' => 1]),
            );
        });
    }

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'min_stock_level' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function isLowStock(): bool
    {
        return (int) $this->quantity <= (int) ($this->min_stock_level ?? 5);
    }
}
