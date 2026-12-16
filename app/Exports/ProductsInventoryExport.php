<?php

namespace App\Exports;

use App\Models\Product;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ProductsInventoryExport implements FromCollection, WithHeadings, WithMapping
{
    public function collection(): Collection
    {
        return Product::query()
            ->with('inventory')
            ->orderBy('product_name')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Product ID',
            'Product',
            'Price',
            'Cost Price',
            'Stock Quantity',
            'Status',
        ];
    }

    public function map($product): array
    {
        return [
            $product->id,
            $product->product_name,
            $product->price,
            $product->cost_price,
            $product->inventory->quantity ?? 0,
            $product->status,
        ];
    }
}
