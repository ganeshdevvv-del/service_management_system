<?php

namespace App\Notifications;

use App\Models\Job;
use Illuminate\Notifications\Notification;

class JobAssignedNotification extends Notification
{
    public function __construct(public Job $job) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'New Job Assigned',
            'message' => "You have been assigned to job {$this->job->job_id}: {$this->job->title}",
            'job_id' => $this->job->id,
            'job_code' => $this->job->job_id,
            'url' => route('employee.jobs.index'),
        ];
    }
}
