<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['product_name', 'price', 'description', 'status', 'image'])]
class Product extends Model
{
    protected $table = 'product';
}
