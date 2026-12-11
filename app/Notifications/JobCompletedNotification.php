<?php

namespace App\Notifications;

use App\Models\Job;
use Illuminate\Notifications\Notification;

class JobCompletedNotification extends Notification
{
    public function __construct(public Job $job, public string $completedBy) {}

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
            'title' => 'Job Completed',
            'message' => "Job {$this->job->job_id} ({$this->job->title}) was marked completed by {$this->completedBy}.",
            'job_id' => $this->job->id,
            'job_code' => $this->job->job_id,
            'url' => null,
        ];
    }
}
