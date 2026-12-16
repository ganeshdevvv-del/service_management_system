<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CustomerController extends RoleAccountController
{
    protected const string ROLE = 'customer';

    protected const array COUNTS = ['customerJobs', 'tickets'];

    public function show(Request $request, User $customer): View
    {
        abort_unless($customer->hasRole(static::ROLE), 404);

        $customer->load([
            'customerJobs.jobStatus',
            'customerJobs.employee',
            'tickets',
        ]);

        return view('customers.show', [
            'customer' => $customer,
            'sidebarLinks' => $request->user()->sidebarLinks(),
        ]);
    }

    public function edit(Request $request, User $customer): View
    {
        return $this->editAccount($request, $customer);
    }

    public function update(Request $request, User $customer): RedirectResponse
    {
        return $this->updateAccount($request, $customer);
    }

    public function destroy(Request $request, User $customer): RedirectResponse
    {
        abort_unless($customer->hasRole(static::ROLE), 404);

        if ($customer->customerJobs()->exists() || $customer->tickets()->exists()) {
            return back()->with('error', 'Customer has existing jobs or tickets and cannot be deleted.');
        }

        $customer->delete();

        return $this->accountResponse($request, $customer, 'deleted');
    }
}
