<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class ActivityLogController
{
    public function index(): View
    {
        $crudActions = [
            'Created job %',
            'Updated job details %',
            'Deleted job %',
            'Created user %',
            'Updated user %',
            'Deleted user %',
            'Created customer %',
            'Updated customer %',
            'Deleted customer %',
            'Created employee %',
            'Updated employee %',
            'Deleted employee %',
            'Created supplier %',
            'Updated supplier %',
            'Deleted supplier %',
            'Created ticket %',
            'Submitted ticket %',
            'Updated ticket details %',
            'Deleted ticket %',
            'Created product %',
            'Updated product %',
            'Deleted product %',
            'Created purchase order %',
        ];

        $activityLogs = ActivityLog::query()
            ->where(function (Builder $query) use ($crudActions): void {
                foreach ($crudActions as $index => $actionPattern) {
                    $method = $index === 0 ? 'where' : 'orWhere';
                    $query->{$method}('action', 'like', $actionPattern);
                }
            })
            ->with('user:id,name')
            ->latest()
            ->paginate(15);

        return view('activity-logs.index', compact('activityLogs'));
    }
}
