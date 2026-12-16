<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use App\Models\Job;
use App\Models\JobHistory;
use App\Models\JobStatus;
use App\Models\User;
use App\Notifications\JobAssignedNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
            $jobs = Job::available();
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

        return view('jobs.index', [
            'jobs' => $jobs->with(['customer:id,name', 'employee:id,name', 'jobStatus:id,title'])
                ->latest()
                ->paginate(10)
                ->withQueryString(),
            'employees' => User::activeUsersWithRole('employee'),
            'pendingCount' => Job::available()->count(),
            'assignedCount' => $this->assignedJobs()->count(),
            'completedCount' => $this->completedJobs()->count(),
            'showingPending' => $showingPending,
            'showingAssigned' => $showingAssigned,
            'showingCompleted' => $showingCompleted,
            'sidebarLinks' => $request->user()->sidebarLinks(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('jobs.create', ['jobId' => Job::generateJobId()] + $this->jobFormData($request));
    }

    public function edit(Request $request, Job $job): View
    {
        return view('jobs.edit', ['job' => $job] + $this->jobFormData($request));
    }

    /** @return array{customers: mixed, employees: mixed, statuses: mixed, sidebarLinks: array} */
    private function jobFormData(Request $request): array
    {

        return [
            'customers' => User::activeUsersWithRole('customer'),
            'employees' => User::activeUsersWithRole('employee'),
            'statuses' => JobStatus::orderBy('id')->get(['id', 'title']),
            'sidebarLinks' => $request->user()->sidebarLinks(),
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->saveJob($request, new Job);
    }

    public function update(Request $request, Job $job): RedirectResponse
    {
        return $this->saveJob($request, $job);
    }

    private function saveJob(Request $request, Job $job): RedirectResponse
    {
        $creating = ! $job->exists;

        $uniqueJobId = Rule::unique('jobs', 'job_id');
        if ($job->exists) {
            $uniqueJobId->ignore($job);
        }

        $validated = $request->validate([
            'job_id' => ['required', 'string', 'max:150', $uniqueJobId],
            'customer_id' => ['bail', 'required', 'integer', User::activeRoleRule('customer')],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'priority' => ['required', Rule::in(['low', 'medium', 'high'])],
            'status' => ['nullable', 'integer', Rule::exists('job_status', 'id')],
            'start_date' => ['nullable', 'date'],
            'expected_completion_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'internal_notes' => ['nullable', 'string'],
            'employee_id' => ['bail', 'nullable', 'integer', User::activeRoleRule('employee')],
        ]);

        $employeeId = isset($validated['employee_id']) ? (int) $validated['employee_id'] : null;
        $previousEmployeeId = $job->employee_id;

        if (empty($validated['status'])) {
            $defaultTitle = $employeeId !== null ? 'assigned' : 'new';
            $validated['status'] = JobStatus::whereRaw('LOWER(title) = ?', [$defaultTitle])->value('id')
                ?? JobStatus::value('id');
        }

        $validated['employee_id'] = $employeeId;
        $validated += [
            'description' => null,
            'start_date' => null,
            'expected_completion_date' => null,
            'internal_notes' => null,
        ];

        $action = $creating ? 'Created' : 'Updated';
        DB::transaction(function () use ($request, $validated, $job, $creating, $action): void {
            $job->fill($validated)->save();

            JobHistory::create([
                'job_id' => $job->id,
                'user_id' => $request->user()?->id,
                'status_title' => $job->jobStatus?->title ?? ($creating ? 'New' : 'Updated'),
                'note' => $creating ? 'Job created' : 'Job details updated',
            ]);

            ActivityLog::record($request->user()?->id, "{$action} job {$job->job_id}: {$job->title}");
        });

        $this->notifyNewAssignee($job, $previousEmployeeId);

        return redirect()->route('jobs.page')->with('success', 'Job '.strtolower($action).' successfully.');
    }

    private function notifyNewAssignee(Job $job, ?int $previousEmployeeId): void
    {
        if ($job->employee_id !== null && $job->employee_id !== $previousEmployeeId) {
            $job->employee?->notify(new JobAssignedNotification($job));
        }
    }

    public function assign(Request $request, Job $job): RedirectResponse
    {

        $validated = $request->validate([
            'employee_id' => ['bail', 'nullable', 'integer', User::activeRoleRule('employee')],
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

        $this->notifyNewAssignee($job, $previousEmployeeId);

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

        return back()->with('success', 'Job status and notes updated.');
    }

    private function completedJobs(): Builder
    {
        return Job::whereHas('jobStatus', function (Builder $query): void {
            $query->whereRaw('LOWER(TRIM(title)) = ?', ['completed']);
        });
    }

    private function assignedJobs(): Builder
    {
        return Job::open()->whereNotNull('employee_id');
    }
}
