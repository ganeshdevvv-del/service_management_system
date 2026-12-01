<?php

namespace App\Http\Controllers\Redirect;

use Illuminate\Contracts\View\View;

class SuplierController
{
    public function index(): View
    {
        return view('dashboard.supplier');
    }
}
