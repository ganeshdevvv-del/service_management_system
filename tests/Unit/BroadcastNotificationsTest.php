<?php

namespace Tests\Unit;

use App\Models\Job;
use App\Notifications\JobAssignedNotification;
use App\Notifications\JobCompletedNotification;
use PHPUnit\Framework\TestCase;
use stdClass;

class BroadcastNotificationsTest extends TestCase
{
    public function test_job_notifications_are_stored_and_broadcast(): void
    {
        $notifiable = new stdClass;
        $job = new Job;

        $this->assertSame(
            ['database', 'broadcast'],
            (new JobAssignedNotification($job))->via($notifiable),
        );
        $this->assertSame(
            ['database', 'broadcast'],
            (new JobCompletedNotification($job, 'Employee'))->via($notifiable),
        );
    }
}
