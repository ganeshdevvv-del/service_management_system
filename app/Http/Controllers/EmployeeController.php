<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Job;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmployeeController
{
    public function index(Request $request): View
    {
        $query = User::whereHas('role', function (Builder $q): void {
            $q->whereRaw('LOWER(name) = ?', ['employee']);
        });

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function (Builder $q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('department', 'like', "%{$search}%")
                    ->orWhere('designation', 'like', "%{$search}%");
            });
        }

        if (in_array($request->status, ['1', '2'], true)) {
            $query->where('status', (int) $request->status);
        }

        return view('employees.index', [
            'employees' => $query->latest()->paginate(10)->withQueryString(),
            'sidebarLinks' => $this->sidebarLinks($request),
        ]);
    }

    public function create(Request $request): View
    {
        return view('employees.create', [
            'sidebarLinks' => $this->sidebarLinks($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'department' => ['nullable', 'string', 'max:150'],
            'designation' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string'],
            'status' => ['required', 'in:1,2'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $employeeRole = Role::whereRaw('LOWER(name) = ?', ['employee'])->firstOrFail();

        $employee = User::create([
            'role_id' => $employeeRole->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'department' => $validated['department'] ?? null,
            'designation' => $validated['designation'] ?? null,
            'address' => $validated['address'] ?? null,
            'status' => (int) $validated['status'],
            'password' => $validated['password'],
        ]);

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => "Created employee {$employee->name}",
        ]);

        return redirect()->route('employees.index')
            ->with('success', 'Employee created successfully.');
    }

    public function show(Request $request, User $employee): View
    {
        abort_unless($employee->hasRole('employee'), 404);

        $allJobs = Job::with(['customer:id,name', 'jobStatus:id,title'])
            ->where('employee_id', $employee->id)
            ->latest()
            ->get();

        $completedJobs = $allJobs->filter(function (Job $job): bool {
            return strtolower($job->jobStatus?->title ?? '') === 'completed';
        });

        $activeJobs = $allJobs->reject(function (Job $job): bool {
            return in_array(strtolower($job->jobStatus?->title ?? ''), ['completed', 'cancelled'], true);
        });

        return view('employees.show', [
            'employee' => $employee,
            'activeJobs' => $activeJobs,
            'completedJobs' => $completedJobs,
            'sidebarLinks' => $this->sidebarLinks($request),
        ]);
    }

    public function edit(Request $request, User $employee): View
    {
        abort_unless($employee->hasRole('employee'), 404);

        return view('employees.edit', [
            'employee' => $employee,
            'sidebarLinks' => $this->sidebarLinks($request),
        ]);
    }

    public function update(Request $request, User $employee): RedirectResponse
    {
        abort_unless($employee->hasRole('employee'), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($employee->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'department' => ['nullable', 'string', 'max:150'],
            'designation' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string'],
            'status' => ['required', 'in:1,2'],
        ]);

        $employee->update($validated);

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => "Updated employee {$employee->name}",
        ]);

        return redirect()->route('employees.index')
            ->with('success', 'Employee updated successfully.');
    }

    public function toggleStatus(Request $request, User $employee): RedirectResponse
    {
        abort_unless($employee->hasRole('employee'), 404);

        $newStatus = (int) $employee->status === 1 ? 2 : 1;
        $employee->update(['status' => $newStatus]);

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => "Changed employee {$employee->name} status to ".($newStatus === 1 ? 'Active' : 'Inactive'),
        ]);

        return back()->with('success', 'Employee status updated.');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function sidebarLinks(Request $request): array
    {
        $role = strtolower(trim($request->user()?->role?->name ?? 'admin'));

        return config("sidebars.{$role}", config('sidebars.admin'));
    }
}
