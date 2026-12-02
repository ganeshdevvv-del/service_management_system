<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['supplier_id', 'payment_status', 'total_amount'])]
class purchase_order extends Model
{
    protected $table = 'purchase_order';
}
