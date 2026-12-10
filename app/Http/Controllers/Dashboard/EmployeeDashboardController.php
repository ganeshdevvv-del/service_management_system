<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\ActivityLog;
use App\Models\Job;
use App\Models\JobHistory;
use App\Models\JobStatus;
use App\Models\User;
use App\Notifications\JobCompletedNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class EmployeeDashboardController
{
    public function index(Request $request): View
    {
        $employeeId = $request->user()->id;

        return view('dashboard.employee.index', [
            'totalJobs' => $this->jobsForEmployee($employeeId)->count(),
            'pendingJobs' => $this->jobsForEmployee($employeeId)
                ->whereHas('jobStatus', function (Builder $query): void {
                    $query->whereIn('title', ['New', 'Pending', 'Assigned', 'In Progress', 'On Hold']);
                })
                ->count(),
            'availableJobsCount' => Job::whereNull('employee_id')->count(),
            'recentCompletedJobs' => $this->jobsForEmployee($employeeId)
                ->whereHas('jobStatus', function (Builder $query): void {
                    $query->where('title', 'Completed');
                })
                ->with('customer:id,name')
                ->latest('updated_at')
                ->limit(5)
                ->get(),
        ]);
    }

    public function jobs(Request $request): View
    {
        $employeeId = $request->user()->id;
        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(['assigned', 'available'])],
            'priority' => ['nullable', Rule::in(['low', 'medium', 'high'])],
        ]);

        $activeTab = $filters['tab'] ?? 'assigned';
        $priority = $filters['priority'] ?? null;

        $assignedJobs = $this->jobsForEmployee($employeeId)
            ->with(['customer', 'jobStatus']);

        $availableJobs = Job::whereNull('employee_id')
            ->with(['customer', 'jobStatus']);

        if ($request->boolean('completed')) {
            $assignedJobs->whereHas('jobStatus', function (Builder $query): void {
                $query->where('title', 'Completed');
            });
        }

        if ($priority !== null) {
            $assignedJobs->where('priority', $priority);
            $availableJobs->where('priority', $priority);
        }

        return view('dashboard.employee.jobs.index', [
            'completedJobs' => $this->jobsForEmployee($employeeId)
                ->whereHas('jobStatus', function (Builder $query): void {
                    $query->where('title', 'Completed');
                })
                ->count(),
            'showingCompleted' => $request->boolean('completed'),
            'activeTab' => $activeTab,
            'priorityFilter' => $priority,
            'assignedJobs' => $assignedJobs->latest()->get(),
            'availableJobs' => $availableJobs->latest()->get(),
            'statuses' => JobStatus::orderBy('id')->get(),
        ]);
    }

    public function claimJob(Request $request, Job $job): RedirectResponse
    {
        if ($job->employee_id !== null) {
            return back()->withErrors(['job' => 'This job is already assigned.']);
        }

        $employeeId = $request->user()->id;

        $job->update(['employee_id' => $employeeId]);

        JobHistory::create([
            'job_id' => $job->id,
            'user_id' => $employeeId,
            'status_title' => $job->jobStatus?->title,
            'note' => 'Job claimed by '.$request->user()->name,
        ]);

        return redirect()->route('employee.jobs.index')
            ->with('success', 'Job assigned to you.');
    }

    public function unassignJob(Request $request, Job $job): RedirectResponse
    {
        $employeeId = $request->user()->id;
        abort_unless($this->employeeOwnsJob($job, $employeeId), 404);

        $job->update(['employee_id' => null]);

        JobHistory::create([
            'job_id' => $job->id,
            'user_id' => $employeeId,
            'status_title' => $job->jobStatus?->title,
            'note' => $request->user()->name.' removed themselves from this job',
        ]);

        return redirect()->route('employee.jobs.index')
            ->with('success', 'Job removed successfully.');
    }

    public function updateStatus(Request $request, Job $job): RedirectResponse
    {
        $employeeId = $request->user()->id;
        abort_unless($this->employeeOwnsJob($job, $employeeId), 404);

        $validated = $request->validate([
            'status' => ['required', 'integer', Rule::exists('job_status', 'id')],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $status = JobStatus::findOrFail($validated['status']);

        $job->update([
            'status' => $status->id,
        ]);

        $note = ! empty($validated['note'])
            ? $validated['note']
            : "Status updated to {$status->title}";

        JobHistory::create([
            'job_id' => $job->id,
            'user_id' => $employeeId,
            'status_title' => $status->title,
            'note' => $note,
        ]);

        ActivityLog::create([
            'user_id' => $employeeId,
            'action' => "Employee updated job {$job->job_id} to {$status->title}",
        ]);

        if (strtolower($status->title) === 'completed') {
            $managers = User::where('status', 1)
                ->whereHas('role', function (Builder $q): void {
                    $q->whereIn(DB::raw('LOWER(name)'), ['admin', 'manager']);
                })
                ->get();

            foreach ($managers as $manager) {
                $manager->notify(new JobCompletedNotification($job, $request->user()->name));

                try {
                    Mail::raw(
                        "Job {$job->job_id} ({$job->title}) was completed by {$request->user()->name}.",
                        function ($message) use ($manager, $job): void {
                            $message->to($manager->email)->subject("Job Completed: {$job->job_id}");
                        }
                    );
                } catch (\Throwable) {
                    // Ignore mail transport errors locally.
                }
            }
        }

        return redirect()->route('employee.jobs.index')
            ->with('success', 'Job status and work notes updated.');
    }

    /**
     * @return Builder<Job>
     */
    private function jobsForEmployee(int $employeeId): Builder
    {
        return Job::where('employee_id', $employeeId);
    }

    private function employeeOwnsJob(Job $job, int $employeeId): bool
    {
        return (int) $job->employee_id === $employeeId;
    }
}
