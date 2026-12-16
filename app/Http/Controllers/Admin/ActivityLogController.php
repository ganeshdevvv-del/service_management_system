<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class ActivityLogController
{
    public function index(): View
    {
        $activityLogs = ActivityLog::with('user:id,name')
            ->where(function (Builder $query): void {
                $query->where('action', 'like', '%job%')
                    ->orWhere('action', 'like', '%user%')
                    ->orWhere('action', 'like', '%customer%')
                    ->orWhere('action', 'like', '%employee%')
                    ->orWhere('action', 'like', '%supplier%')
                    ->orWhere('action', 'like', '%ticket%')
                    ->orWhere('action', 'like', '%product%')
                    ->orWhere('action', 'like', '%purchase order%');
            })
            ->latest()
            ->paginate(15);

        return view('activity-logs.index', compact('activityLogs'));
    }
}
