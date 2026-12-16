<?php

namespace App\Models;

use Database\Factories\PurchaseOrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['po_number', 'supplier_id', 'status', 'payment_status', 'total_amount', 'order_date', 'notes'])]
class PurchaseOrder extends Model
{
    /** @use HasFactory<PurchaseOrderFactory> */
    use HasFactory;

    public const array STATUS_LABELS = [
        'draft' => 'Draft',
        'sent' => 'Sent',
        'approved' => 'Approved',
        'partially_received' => 'Partially Received',
        'received' => 'Fully Received',
        'cancelled' => 'Cancelled',
    ];

    public const array FILTER_STATUS_LABELS = self::STATUS_LABELS;

    public const int PAYMENT_PAID = 1;

    public const int PAYMENT_UNPAID = 2;

    protected $table = 'purchase_order';

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'payment_status' => 'integer',
            'order_date' => 'date',
        ];
    }

    public static function visibleToSupplier(int $supplierId): Builder
    {
        return self::where('supplier_id', $supplierId)->where('status', '!=', 'draft');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supplier_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class, 'purchase_order_id');
    }

    public static function generatePoNumber(): string
    {
        do {
            $poNumber = 'PO-'.random_int(1000, 9999);
        } while (self::where('po_number', $poNumber)->exists());

        return $poNumber;
    }

    public function canCancel(): bool
    {
        return in_array($this->status, ['draft', 'sent', 'approved'], true)
            && $this->items->every(fn (PurchaseOrderItem $item): bool => $item->received_quantity === 0);
    }

    public function canReceive(): bool
    {
        return in_array($this->status, ['sent', 'approved', 'partially_received'], true);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function paymentStatusLabel(): string
    {
        return (int) $this->payment_status === self::PAYMENT_PAID ? 'Paid' : 'Not Paid';
    }
}
