<?php

namespace App\Http\Controllers\Redirect;

use Illuminate\Contracts\View\View;

class AdminController
{
    public function index(): View
    {
        return view('dashboard.admin');
    }

    public function showManagers(): View
    {
        return view('dashboard.manager');
    }

    public function showEmployees(): View
    {
        return view('dashboard.employee');
    }

    public function showSuppliers(): View
    {
        return view('dashboard.supplier');
    }

    public function showCustomers(): View
    {
        return view('dashboard.customer');
    }
}
