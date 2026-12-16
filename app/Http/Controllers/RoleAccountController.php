<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

abstract class RoleAccountController
{
    protected const string ROLE = '';

    protected const array COUNTS = [];

    public function index(Request $request): View
    {
        $accounts = User::forRole(static::ROLE)
            ->withCount(static::COUNTS);

        User::applySearch(
            $accounts,
            $request->string('search')->toString()
        );

        if (in_array($request->status, ['1', '2'], true)) {
            $accounts->where('status', (int) $request->status);
        }

        $resource = static::ROLE.'s';

        return view($resource.'.index', [
            $resource => $accounts->latest()
                ->paginate(10)
                ->withQueryString(),

            'sidebarLinks' => $request->user()->sidebarLinks(),
        ]);
    }

    public function create(Request $request): View
    {
        return view(static::ROLE.'s.create', [
            'sidebarLinks' => $request->user()->sidebarLinks(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedAccount($request);

        $data['role_id'] = Role::whereRaw(
            'LOWER(name) = ?',
            [static::ROLE]
        )->firstOrFail()->id;

        $account = User::create($data);

        $account->sendWelcomeEmail();

        return $this->accountResponse(
            $request,
            $account,
            'created'
        );
    }

    protected function editAccount(
        Request $request,
        User $account
    ): View {
        abort_unless($account->hasRole(static::ROLE), 404);

        return view(static::ROLE.'s.edit', [
            static::ROLE => $account,
            'sidebarLinks' => $request->user()->sidebarLinks(),
        ]);
    }

    protected function updateAccount(
        Request $request,
        User $account
    ): RedirectResponse {
        abort_unless($account->hasRole(static::ROLE), 404);

        $account->update(
            $this->validatedAccount($request, $account)
        );

        return $this->accountResponse(
            $request,
            $account,
            'updated'
        );
    }

    protected function accountResponse(
        Request $request,
        User $account,
        string $action
    ): RedirectResponse {
        ActivityLog::record(
            $request->user()->id,
            ucfirst($action).' '.static::ROLE.' '.$account->name
        );

        return redirect()
            ->route(static::ROLE.'s.index')
            ->with(
                'success',
                ucfirst(static::ROLE)." {$action} successfully."
            );
    }

    private function validatedAccount(
        Request $request,
        ?User $account = null
    ): array {
        $email = Rule::unique('users', 'email');

        if ($account) {
            $email->ignore($account);
        }

        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', $email],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string'],
            'status' => ['required', 'in:1,2'],
        ];

        if (static::ROLE !== 'employee') {
            $rules['notes'] = ['nullable', 'string'];
        }

        if (! $account) {
            $rules['password'] = [
                'required',
                'string',
                'min:8',
                'confirmed',
            ];
        }

        return $request->validate($rules);
    }
}
