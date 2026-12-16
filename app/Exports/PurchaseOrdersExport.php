<?php

namespace App\Exports;

use App\Models\PurchaseOrder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class PurchaseOrdersExport implements FromCollection, WithHeadings, WithMapping
{
    public function collection(): Collection
    {
        return PurchaseOrder::with(['supplier', 'items.product'])
            ->orderByDesc('order_date')
            ->get();
    }

    public function headings(): array
    {
        return [
            'PO Number',
            'Supplier',
            'Order Date',
            'Status',
            'Payment Status',
            'Total Amount',
            'Items',
            'Notes',
        ];
    }

    public function map($order): array
    {
        $items = $order->items->map(function ($item) {
            return $item->product->product_name
                .' x '.$item->quantity
                .' @ '.$item->current_price;
        })->implode('; ');

        return [
            $order->po_number,
            $order->supplier->name ?? 'Unknown',
            $order->order_date?->format('Y-m-d'),
            $order->status,
            $order->payment_status,
            $order->total_amount,
            $items,
            $order->notes,
        ];
    }
}
