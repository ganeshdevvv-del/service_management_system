<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmployeeController extends RoleAccountController
{
    protected const string ROLE = 'employee';

    public function show(Request $request, User $employee): View
    {
        abort_unless($employee->hasRole(static::ROLE), 404);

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
            'sidebarLinks' => $request->user()->sidebarLinks(),
        ]);
    }

    public function edit(Request $request, User $employee): View
    {
        return $this->editAccount($request, $employee);
    }

    public function update(Request $request, User $employee): RedirectResponse
    {
        return $this->updateAccount($request, $employee);
    }

    public function toggleStatus(Request $request, User $employee): RedirectResponse
    {
        abort_unless($employee->hasRole(static::ROLE), 404);

        $newStatus = $employee->nextStatus();
        $employee->update(['status' => $newStatus]);

        return back()->with('success', 'Employee status updated.');
    }

    public function destroy(Request $request, User $employee): RedirectResponse
    {
        abort_unless($employee->hasRole(static::ROLE), 404);

        if ($employee->jobsAsEmployee()->exists()) {
            return back()->with('error', 'Employee has assigned jobs and cannot be deleted.');
        }

        $employee->delete();

        return $this->accountResponse($request, $employee, 'deleted');
    }
}
