<?php

namespace App\Http\Controllers\Dashboard;

use App\Mail\JobCompletedEmail;
use App\Models\Job;
use App\Models\JobStatus;
use App\Models\User;
use App\Notifications\AdminAlert;
use App\Notifications\JobCompletedNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmployeeDashboardController
{
    public function index(Request $request): View
    {
        $employee = $request->user();

        return view('dashboard.employee.index', [
            'totalJobs' => $employee->jobsAsEmployee()->count(),
            'pendingJobs' => $employee->jobsAsEmployee()
                ->whereHas('jobStatus', function (Builder $query): void {
                    $query->whereIn('title', ['New', 'Pending', 'Assigned', 'In Progress', 'On Hold']);
                })
                ->count(),
            'availableJobsCount' => Job::available()->count(),
            'recentCompletedJobs' => $employee->jobsAsEmployee()
                ->whereRelation('jobStatus', 'title', 'Completed')
                ->with('customer:id,name')
                ->latest('updated_at')
                ->limit(5)
                ->get(),
        ]);
    }

    public function jobs(Request $request): View
    {
        $employee = $request->user();
        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(['assigned', 'available'])],
            'priority' => ['nullable', Rule::in(['low', 'medium', 'high'])],
        ]);

        $activeTab = $filters['tab'] ?? 'assigned';
        $priority = $filters['priority'] ?? null;
        $showingCompleted = $activeTab === 'assigned' && $request->boolean('completed');

        if ($activeTab === 'available') {
            $jobs = Job::available()->with('customer:id,name');
        } else {
            $jobs = $employee->jobsAsEmployee()->with(['customer:id,name', 'jobStatus:id,title']);
        }

        if ($priority !== null) {
            $jobs->where('priority', $priority);
        }

        $completedJobs = null;
        if ($activeTab === 'assigned') {
            $completed = (clone $jobs)->whereRelation('jobStatus', 'title', 'Completed');
            if ($showingCompleted) {
                $jobs = $completed;
            } else {
                $completedJobs = $completed->count();
            }
        }

        $jobs = $jobs->latest()->orderByDesc('id')->paginate(10)->withQueryString();

        return view('dashboard.employee.jobs.index', [
            'activeTab' => $activeTab,
            'priorityFilter' => $priority,
            'showingCompleted' => $showingCompleted,
            'jobs' => $jobs,
            'completedJobs' => $showingCompleted ? $jobs->total() : $completedJobs,
            'statuses' => $activeTab === 'assigned' && ! $showingCompleted
                ? JobStatus::orderBy('id')->get(['id', 'title'])
                : [],
        ]);
    }

    public function claimJob(Request $request, Job $job): RedirectResponse
    {
        $employee = $request->user();
        abort_unless(User::activeForRole('employee')->whereKey($employee->id)->exists(), 403);

        DB::transaction(function () use ($employee, $job): void {
            $availableJob = Job::available()->lockForUpdate()->find($job->id);
            if (! $availableJob) {
                throw ValidationException::withMessages(['job' => 'This job is no longer available.']);
            }

            $assignedStatusId = JobStatus::whereRaw('LOWER(title) = ?', ['assigned'])->value('id');

            $availableJob->update(array_filter([
                'employee_id' => $employee->id,
                'status' => $assignedStatusId,
            ]));

            $availableJob->recordHistory($employee, 'Job claimed by '.$employee->name);
            AdminAlert::sendAfterCommit('Job Claimed', "{$employee->name} claimed job {$availableJob->job_id} ({$availableJob->title}).", route('jobs.page'));
        });

        return redirect()->route('employee.jobs.index')
            ->with('success', 'Job assigned to you.');
    }

    public function unassignJob(Request $request, Job $job): RedirectResponse
    {
        $employee = $request->user();
        DB::transaction(function () use ($employee, $job): void {
            $ownedJob = $employee->jobsAsEmployee()->lockForUpdate()->findOrFail($job->id);
            if ($ownedJob->isClosed()) {
                throw ValidationException::withMessages(['job' => 'Closed jobs cannot be unassigned.']);
            }

            $ownedJob->update(['employee_id' => null]);

            $ownedJob->recordHistory($employee, $employee->name.' removed themselves from this job');
            AdminAlert::sendAfterCommit('Job Released', "{$employee->name} released job {$ownedJob->job_id} ({$ownedJob->title}).", route('jobs.page'));
        });

        return redirect()->route('employee.jobs.index')
            ->with('success', 'Job removed successfully.');
    }

    public function updateStatus(Request $request, Job $job): RedirectResponse
    {
        $employee = $request->user();
        abort_unless((int) $job->employee_id === $employee->id, 404);

        $validated = $request->validate([
            'status' => ['required', 'integer', Rule::exists('job_status', 'id')],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $status = JobStatus::findOrFail($validated['status']);

        $updatedJob = DB::transaction(function () use ($job, $employee, $validated, $status): ?Job {
            $ownedJob = $employee->jobsAsEmployee()->lockForUpdate()->findOrFail($job->id);

            if ($status->isCompleted() && $ownedJob->jobStatus?->isCompleted()) {
                return null;
            }

            if ($ownedJob->isClosed()) {
                throw ValidationException::withMessages(['status' => 'Only an administrator or manager can reopen a closed job.']);
            }

            $ownedJob->update(['status' => $status->id]);
            $ownedJob->setRelation('jobStatus', $status);

            $ownedJob->recordHistory($employee, $validated['note'] ?? "Status updated to {$status->title}");

            return $ownedJob;
        });

        if (! $updatedJob) {
            return redirect()->route('employee.jobs.index')
                ->with('success', 'This job was already completed. No changes were made.');
        }

        if ($status->isCompleted()) {
            $this->notifyManagers($updatedJob, $employee->name);
        }

        return redirect()->route('employee.jobs.index')
            ->with('success', 'Job status and work notes updated.');
    }

    private function notifyManagers(Job $job, string $completedBy): void
    {
        $managers = User::where('status', 1)
            ->whereHas('role', function (Builder $q): void {
                $q->whereIn(DB::raw('LOWER(name)'), ['admin', 'manager']);
            })
            ->get();

        foreach ($managers as $manager) {
            $manager->notify(new JobCompletedNotification($job, $completedBy));

            Mail::to($manager)->queue(new JobCompletedEmail($job->job_id, $job->title, $completedBy));
        }
    }
}
