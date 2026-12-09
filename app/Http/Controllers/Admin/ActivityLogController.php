<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use Illuminate\Contracts\View\View;

class ActivityLogController
{
    public function index(): View
    {
        $activityLogs = ActivityLog::with('user:id,name')
            ->latest()
            ->paginate(15);

        return view('activity-logs.index', compact('activityLogs'));
    }
}
