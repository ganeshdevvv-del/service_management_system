<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use App\Models\Job;
use App\Models\JobHistory;
use App\Models\JobStatus;
use App\Models\Role;
use App\Models\User;
use App\Notifications\JobAssignedNotification;
use App\Notifications\JobCompletedNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class JobManagementController
{
    public function index(Request $request): View
    {
        $showingPending = $request->boolean('pending');
        $showingAssigned = ! $showingPending && $request->boolean('assigned');
        $showingCompleted = ! $showingPending && ! $showingAssigned && $request->boolean('completed');
        $jobs = Job::query();

        if ($showingPending) {
            $jobs = $this->pendingJobs();
        } elseif ($showingAssigned) {
            $jobs = $this->assignedJobs();
        } elseif ($showingCompleted) {
            $jobs = $this->completedJobs();
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $jobs->where(function (Builder $q) use ($search): void {
                $q->where('job_id', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%");
            });
        }

        if ($request->filled('employee_id')) {
            $empId = (int) $request->employee_id;
            $jobs->where('employee_id', $empId);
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
            'assignedCount' => $this->assignedJobs()->count(),
            'completedCount' => $this->completedJobs()->count(),
            'showingPending' => $showingPending,
            'showingAssigned' => $showingAssigned,
            'showingCompleted' => $showingCompleted,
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
            'employees' => $this->activeUsersWithRole('employee'),
            'statuses' => JobStatus::orderBy('id')->get(['id', 'title']),
            'routePrefix' => $isManager ? 'manager' : 'admin',
            'sidebarLinks' => config($isManager ? 'sidebars.manager' : 'sidebars.admin'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $customerRoleId = Role::whereRaw('LOWER(name) = ?', ['customer'])->value('id');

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
            'start_date' => ['nullable', 'date'],
            'expected_completion_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'internal_notes' => ['nullable', 'string'],
            'employee_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('role_id', Role::whereRaw('LOWER(name) = ?', ['employee'])->value('id')),
            ],
        ]);

        $employeeId = isset($validated['employee_id']) ? (int) $validated['employee_id'] : null;

        if (empty($validated['status'])) {
            $defaultTitle = $employeeId !== null ? 'assigned' : 'new';
            $validated['status'] = JobStatus::whereRaw('LOWER(title) = ?', [$defaultTitle])->value('id')
                ?? JobStatus::value('id');
        }

        $job = DB::transaction(function () use ($request, $validated, $employeeId): Job {
            $job = Job::create([
                'job_id' => $validated['job_id'],
                'customer_id' => $validated['customer_id'],
                'employee_id' => $employeeId,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'priority' => $validated['priority'],
                'status' => $validated['status'],
                'start_date' => $validated['start_date'] ?? null,
                'expected_completion_date' => $validated['expected_completion_date'] ?? null,
                'internal_notes' => $validated['internal_notes'] ?? null,
            ]);

            JobHistory::create([
                'job_id' => $job->id,
                'user_id' => $request->user()?->id,
                'status_title' => $job->jobStatus?->title ?? 'New',
                'note' => 'Job created',
            ]);

            ActivityLog::create([
                'user_id' => $request->user()?->id,
                'action' => "Created job {$job->job_id}: {$job->title}",
            ]);

            return $job;
        });

        $this->notifyAssignedEmployees($job, $employeeId === null ? [] : [$employeeId]);

        return redirect()->route('jobs.page')->with('success', 'Job created successfully.');
    }

    public function assign(Request $request, Job $job): RedirectResponse
    {
        $employeeRoleId = Role::whereRaw('LOWER(name) = ?', ['employee'])->value('id');

        $validated = $request->validate([
            'employee_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('role_id', $employeeRoleId),
            ],
        ]);

        $employeeId = isset($validated['employee_id']) ? (int) $validated['employee_id'] : null;
        $previousEmployeeId = $job->employee_id;
        $job->update(['employee_id' => $employeeId]);

        // If job is still New and now has employees, move status to Assigned
        $assignedStatusId = JobStatus::whereRaw('LOWER(title) = ?', ['assigned'])->value('id');
        if ($employeeId !== null && $assignedStatusId && strtolower($job->jobStatus?->title ?? 'new') === 'new') {
            $job->update(['status' => $assignedStatusId]);
        }

        $employeeName = $employeeId === null ? null : User::whereKey($employeeId)->value('name');
        $note = $employeeName === null ? 'Unassigned employee' : "Assigned employee: {$employeeName}";

        JobHistory::create([
            'job_id' => $job->id,
            'user_id' => $request->user()?->id,
            'status_title' => $job->fresh()->jobStatus?->title,
            'note' => $note,
        ]);

        if ($employeeId !== null && $employeeId !== $previousEmployeeId) {
            $this->notifyAssignedEmployees($job, [$employeeId]);
        }

        return back()->with('success', 'Job assignment updated successfully.');
    }

    public function updateStatus(Request $request, Job $job): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'integer', Rule::exists('job_status', 'id')],
            'internal_notes' => ['nullable', 'string'],
            'history_note' => ['nullable', 'string', 'max:500'],
        ]);

        $status = JobStatus::findOrFail($validated['status']);

        $job->update([
            'status' => $status->id,
            'internal_notes' => $validated['internal_notes'] ?? $job->internal_notes,
        ]);

        $note = ! empty($validated['history_note'])
            ? $validated['history_note']
            : "Status updated to {$status->title}";

        JobHistory::create([
            'job_id' => $job->id,
            'user_id' => $request->user()?->id,
            'status_title' => $status->title,
            'note' => $note,
        ]);

        if (strtolower($status->title) === 'completed') {
            $this->notifyManagersCompleted($job, $request->user()?->name ?? 'System');
        }

        return back()->with('success', 'Job status and notes updated.');
    }

    /**
     * @param  list<int>  $employeeIds
     */
    private function notifyAssignedEmployees(Job $job, array $employeeIds): void
    {
        if ($employeeIds === []) {
            return;
        }

        $employees = User::whereIn('id', $employeeIds)->get();
        foreach ($employees as $employee) {
            $employee->notify(new JobAssignedNotification($job));

            try {
                Mail::raw(
                    "Hello {$employee->name}, you have been assigned to job {$job->job_id}: {$job->title}.",
                    function ($message) use ($employee, $job): void {
                        $message->to($employee->email)->subject("Job Assigned: {$job->job_id}");
                    }
                );
            } catch (\Throwable) {
                // Keep app working even if mail server is unavailable locally.
            }
        }
    }

    private function notifyManagersCompleted(Job $job, string $completedBy): void
    {
        $managers = User::where('status', 1)
            ->whereHas('role', function (Builder $q): void {
                $q->whereIn(DB::raw('LOWER(name)'), ['admin', 'manager']);
            })
            ->get();

        foreach ($managers as $manager) {
            $manager->notify(new JobCompletedNotification($job, $completedBy));

            try {
                Mail::raw(
                    "Job {$job->job_id} ({$job->title}) was marked completed by {$completedBy}.",
                    function ($message) use ($manager, $job): void {
                        $message->to($manager->email)->subject("Job Completed: {$job->job_id}");
                    }
                );
            } catch (\Throwable) {
                // Ignore mail transport errors in local environment.
            }
        }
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
                    $statusQuery->whereIn(DB::raw('LOWER(title)'), ['new', 'pending']);
                });
        });
    }

    /**
     * @return Builder<Job>
     */
    private function completedJobs(): Builder
    {
        return Job::whereHas('jobStatus', function (Builder $query): void {
            $query->whereRaw('LOWER(title) = ?', ['completed']);
        });
    }

    /**
     * @return Builder<Job>
     */
    private function assignedJobs(): Builder
    {
        return Job::whereNotNull('employee_id')
            ->whereDoesntHave('jobStatus', function (Builder $query): void {
                $query->whereRaw('LOWER(title) = ?', ['completed']);
            });
    }

    /**
     * @return Collection<int, User>
     */
    private function activeUsersWithRole(string $roleName): Collection
    {
        return User::where('status', 1)
            ->whereHas('role', function (Builder $query) use ($roleName): void {
                $query->whereRaw('LOWER(name) = ?', [strtolower($roleName)]);
            })
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
