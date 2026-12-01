<?php

namespace App\Http\Controllers\Redirect;

use Illuminate\Contracts\View\View;

class CustomerController
{
    public function index(): View
    {
        return view('dashboard.customer');
    }
}
