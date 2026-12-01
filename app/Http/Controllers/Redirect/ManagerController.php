<?php

namespace App\Http\Controllers\Redirect;

use Illuminate\Contracts\View\View;

class ManagerController
{
    public function index(): View
    {
        return view('dashboard.manager');
    }
}
