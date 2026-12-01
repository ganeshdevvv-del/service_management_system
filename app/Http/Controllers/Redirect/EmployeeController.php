<?php

namespace App\Http\Controllers\Redirect;

use Illuminate\Contracts\View\View;

class EmployeeController
{
    public function index(): View
    {
        return view('dashboard.employee');
    }
}
