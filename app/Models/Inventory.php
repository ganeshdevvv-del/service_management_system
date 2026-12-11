<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'quantity', 'min_stock_level'])]
class Inventory extends Model
{
    protected $table = 'inventory';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'min_stock_level' => 'integer',
        ];
    }

    /**
     * Get the product associated with this inventory record.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function isLowStock(): bool
    {
        return (int) $this->quantity <= (int) ($this->min_stock_level ?? 5);
    }
}
