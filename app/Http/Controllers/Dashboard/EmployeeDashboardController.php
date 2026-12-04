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
    public function index(Request $request): View
    {
        $employeeId = $request->user()->id;
        $assignedJobs = Job::where('employee_id', $employeeId);

        return view('dashboard.employee', [
            'totalJobs' => (clone $assignedJobs)->count(),
            'pendingJobs' => (clone $assignedJobs)->whereHas('jobStatus', function ($query): void {
                $query->whereRaw('LOWER(title) = ?', ['pending']);
            })->count(),
            'statuses' => JobStatus::orderBy('title')->get(['id', 'title']),
            'assignedJobs' => $assignedJobs->with(['customer:id,name', 'jobStatus:id,title'])
                ->latest()
                ->get(),
        ]);
    }

    public function updateStatus(Request $request, Job $job): RedirectResponse
    {
        $assignedJob = Job::where('employee_id', $request->user()->id)->findOrFail($job->id);
        $validated = $request->validate([
            'status' => ['required', 'integer', Rule::exists('job_status', 'id')],
        ]);

        $assignedJob->update(['status' => $validated['status']]);

        return redirect()->route('employee.dashboard')->with('success', 'Job status updated.');
    }
}
