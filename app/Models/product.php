<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['product_name', 'price', 'description', 'status', 'image'])]
class product extends Model
{
    protected $table = 'product';
}
