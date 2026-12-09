<?php

namespace App\Http\Controllers\Admin;

use App\Models\Job;
use App\Models\JobStatus;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JobManagementController
{
    public function index(Request $request): View
    {
        $showingPending = $request->boolean('pending');
        $showingAssigned = ! $showingPending && $request->boolean('assigned');
        $jobs = Job::query();

        if ($showingPending) {
            $jobs = $this->pendingJobs();
        } elseif ($showingAssigned) {
            $jobs->whereNotNull('employee_id');
        }
        $isManager = strtolower(trim($request->user()->role?->name ?? '')) === 'manager';
        $routePrefix = $isManager ? 'manager' : 'admin';

        return view('jobs.index', [
            'jobs' => $jobs->with(['customer:id,name', 'employee:id,name', 'jobStatus:id,title'])
                ->latest()
                ->paginate(10)
                ->withQueryString(),
            'employees' => $this->activeUsersWithRole('employee'),
            'pendingCount' => $this->pendingJobs()->count(),
            'assignedCount' => Job::whereNotNull('employee_id')->count(),
            'showingPending' => $showingPending,
            'showingAssigned' => $showingAssigned,
            'routePrefix' => $routePrefix,
            'sidebarLinks' => config("sidebars.{$routePrefix}"),
        ]);
    }

    public function create(Request $request): View
    {
        $isManager = strtolower(trim($request->user()->role?->name ?? '')) === 'manager';

        return view('jobs.create', [
            'jobId' => Job::generateJobId(),
            'customers' => $this->activeUsersWithRole('customer'),
            'statuses' => JobStatus::orderBy('title')->get(['id', 'title']),
            'routePrefix' => $isManager ? 'manager' : 'admin',
            'sidebarLinks' => config($isManager ? 'sidebars.manager' : 'sidebars.admin'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $customerRoleId = Role::where('name', 'customer')->value('id');

        $validated = $request->validate([
            'job_id' => ['required', 'string', 'max:150', Rule::unique('jobs', 'job_id')],
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role_id', $customerRoleId),
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'priority' => ['required', Rule::in(['low', 'medium', 'high'])],
            'status' => ['nullable', 'integer', Rule::exists('job_status', 'id')],
        ]);

        if (empty($validated['status'])) {
            $validated['status'] = JobStatus::whereRaw('LOWER(title) = ?', ['pending'])
                ->value('id');
        }

        Job::create($validated);

        return redirect()->route('jobs.page')->with('success', 'Job created successfully.');
    }

    public function assign(Request $request, Job $job): RedirectResponse
    {
        $employeeRoleId = Role::where('name', 'employee')->value('id');

        $validated = $request->validate([
            'employee_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('role_id', $employeeRoleId),
            ],
        ]);

        $job->update(['employee_id' => $validated['employee_id'] ?? null]);

        return redirect()->route('jobs.page')->with('success', 'Job assignment updated successfully.');
    }

    /**
     * @return Builder<Job>
     */
    private function pendingJobs(): Builder
    {
        return Job::where(function (Builder $query): void {
            $query->whereNull('employee_id')
                ->orWhereNull('status')
                ->orWhereHas('jobStatus', function (Builder $statusQuery): void {
                    $statusQuery->whereRaw('LOWER(title) = ?', ['pending']);
                });
        });
    }

    /**
     * @return Collection<int, User>
     */
    private function activeUsersWithRole(string $roleName): Collection
    {
        return User::where('status', 1)
            ->whereHas('role', function (Builder $query) use ($roleName): void {
                $query->where('name', $roleName);
            })
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
