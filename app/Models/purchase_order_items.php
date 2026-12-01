<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable('purchase_order_id', 'product_id', 'current_proice', 'quantity')]
class purchase_order_items extends Model
{
    //
}
