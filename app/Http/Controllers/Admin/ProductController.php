<?php

namespace App\Http\Controllers\Admin;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController
{
    public function index(): JsonResponse
    {
        return response()->json(Product::latest()->paginate(15));
    }

  
}
