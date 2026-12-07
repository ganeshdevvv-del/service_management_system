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
        $jobs = Job::where('employee_id', $employeeId);
        $showingCompleted = $request->boolean('completed');
        $validatedFilters = $request->validate([
            'priority' => ['nullable', Rule::in(['low', 'medium', 'high'])],
        ]);
        $priorityFilter = $validatedFilters['priority'] ?? null;
        $assignedJobs = (clone $jobs)->with(['customer', 'jobStatus']);

        if ($showingCompleted) {
            $assignedJobs->whereHas('jobStatus', function ($query) {
                $query->where('title', 'Completed');
            });
        }
        if ($priorityFilter !== null) {
            $assignedJobs->where('priority', $priorityFilter);
        }
        return view('dashboard.employee.index', [
            'totalJobs' => (clone $jobs)->count(),

            'pendingJobs' => (clone $jobs)->whereHas('jobStatus', function ($query) {
                $query->where('title', 'Pending');
            })->count(),

            'completedJobs' => (clone $jobs)->whereHas('jobStatus', function ($query) {
                $query->where('title', 'Completed');
            })->count(),

            'showingCompleted' => $showingCompleted,
            'priorityFilter' => $priorityFilter,
            'assignedJobs' => $assignedJobs->latest()->get(),
            'availableJobs' => Job::whereNull('employee_id')
                ->with(['customer', 'jobStatus'])
                ->latest()
                ->get(),
            'statuses' => JobStatus::orderBy('title')->get(),
        ]);
    }

    // Claim Job
    public function claimJob(Request $request, Job $job): RedirectResponse
    {
        if ($job->employee_id !== null) {
            return back()->withErrors([
                'job' => 'This job is already assigned.',
            ]);
        }
        $job->update([
            'employee_id' => $request->user()->id,
        ]);

        return redirect()->route('employee.jobs.show', $job)
            ->with('success', 'Job assigned to you.');
    }

    // Remove Assigned Job
    public function unassignJob(Request $request, Job $job): RedirectResponse
    {
        if ($job->employee_id != $request->user()->id) {
            abort(404);
        }

        $job->update([
            'employee_id' => null,
        ]);

        return redirect()->route('employee.dashboard')
            ->with('success', 'Job removed successfully.');
    }

    // Show Job
    public function show(Request $request, Job $job): View
    {
        $job = Job::where('employee_id', $request->user()->id)
            ->with(['customer', 'jobStatus'])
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

        $request->validate([
            'status' => ['required', 'integer', Rule::exists('job_status', 'id')],
        ]);
        $job->update([
            'status' => $request->status,
        ]);
        return redirect()->route('employee.dashboard')
            ->with('success', 'Job status updated.');
    }
}
