<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\Job;
use App\Models\JobStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmployeeDashboardController
{
    // Employee Dashboard
    public function index(Request $request): View
    {
        $employeeId = $request->user()->id;

        return view('dashboard.employee.index',
            [
                'totalJobs' => Job::where('employee_id', $employeeId)->count(),

                'pendingJobs' => Job::where('employee_id', $employeeId)
                    ->whereHas('jobStatus', function ($query) {
                        $query->whereIn('title', ['Pending', 'Assigned', 'In Progress']);
                    })->count(),

                'availableJobsCount' => Job::whereNull('employee_id')->count(),
                'recentCompletedJobs' => Job::where('employee_id', $employeeId)
                    ->whereHas('jobStatus', function ($query) {
                        $query->where('title', 'Completed');
                    })
                    ->with('customer:id,name')
                    ->latest('updated_at')
                    ->limit(5)
                    ->get(),
            ]
        );
    }

    // Employee Jobs
    public function jobs(Request $request): View
    {
        $employeeId = $request->user()->id;
        $request->validate([
            'tab' => ['nullable', Rule::in(['assigned', 'available'])],
            'priority' => ['nullable', Rule::in(['low', 'medium', 'high'])],
        ]);

        $activeTab = $request->tab ?? 'assigned';
        $priority = $request->priority;
        $assignedJobs = Job::where('employee_id', $employeeId)
            ->with(['customer', 'jobStatus']);

        $availableJobs = Job::whereNull('employee_id')
            ->with(['customer', 'jobStatus']);

        if ($request->boolean('completed')) {
            $assignedJobs->whereHas('jobStatus', function ($query) {
                $query->where('title', 'Completed');
            });
        }

        if ($priority) {
            $assignedJobs->where('priority', $priority);
            $availableJobs->where('priority', $priority);
        }

        return view('dashboard.employee.jobs.index', [
            'completedJobs' => Job::where('employee_id', $employeeId)
                ->whereHas('jobStatus', fn ($query) => $query->where('title', 'Completed'))
                ->count(),

            'showingCompleted' => $request->boolean('completed'),
            'activeTab' => $activeTab,
            'priorityFilter' => $priority,
            'assignedJobs' => $assignedJobs->latest()->get(),
            'availableJobs' => $availableJobs->latest()->get(),
            'statuses' => JobStatus::orderBy('title')->get(),
        ]);
    }

    // Claim Job
    public function claimJob(Request $request, Job $job): RedirectResponse
    {
        if ($job->employee_id !== null) {
            return back()->withErrors(['job' => 'This job is already assigned.']);
        }
        $job->update([
            'employee_id' => $request->user()->id,
        ]);

        return redirect()->route('employee.jobs.index')
            ->with('success', 'Job assigned to you.');
    }

    // Remove Assigned Job
    public function unassignJob(Request $request, Job $job): RedirectResponse
    {
        if ($job->employee_id != $request->user()->id) {
            abort(404);
        }
        $job->update(['employee_id' => null]);

        return redirect()->route('employee.jobs.index')
            ->with('success', 'Job removed successfully.');
    }

    // Show Job
    public function show(Request $request, Job $job): View
    {
        $job = Job::with(['customer', 'jobStatus'])
            ->where('employee_id', $request->user()->id)
            ->findOrFail($job->id);

        return view('dashboard.employee.jobs.show', [
            'job' => $job,
            'statuses' => JobStatus::orderBy('title')->get(),
        ]);
    }

    // Update Job Status
    public function updateStatus(Request $request, Job $job): RedirectResponse
    {
        $job = Job::where('employee_id', $request->user()->id)
            ->findOrFail($job->id);
        $validated = $request->validate([
            'status' => ['required', 'integer', Rule::exists('job_status', 'id')],
        ]);
        $job->update([
            'status' => $validated['status'],
        ]);

        return redirect()->route('employee.jobs.index')
            ->with('success', 'Job status updated.');
    }
}
