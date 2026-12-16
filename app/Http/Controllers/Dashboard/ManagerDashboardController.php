<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\Job;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class ManagerDashboardController
{
    public function index(): View
    {
        $activeJobStatuses = ['New', 'Pending', 'Assigned', 'In Progress'];

        return view('dashboard.manager', [
            'teamMembers' => User::whereHas('role', function (Builder $query): void {
                $query->where('name', 'employee');
            })->count(),
            'totalJobs' => Job::count(),
            'activeJobs' => Job::whereHas('jobStatus', function (Builder $query) use ($activeJobStatuses): void {
                $query->whereIn('title', $activeJobStatuses);
            })->count(),
            'openTickets' => Ticket::whereIn('status', ['open', 'in_progress'])->count(),
        ]);
    }
}
