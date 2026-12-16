<?php

namespace Tests\Feature;

use App\Mail\JobCompletedEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Queue\WorkerOptions;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class JobCompletedEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_completion_email_preserves_the_job_details(): void
    {
        $mail = new JobCompletedEmail('JOB-1000', 'Repair A & B', 'Sam');

        $mail->assertHasSubject('Job Completed: JOB-1000');
        $mail->assertSeeInText('Job JOB-1000 (Repair A & B) was completed by Sam.');
    }

    public function test_delivery_failures_are_reported_retried_and_logged_when_exhausted(): void
    {
        $this->freezeTime();
        Exceptions::fake();
        $failures = [];
        Event::listen(MessageLogged::class, function (MessageLogged $event) use (&$failures): void {
            if ($event->message === 'Queue job failed permanently.') {
                $failures[] = $event->context;
            }
        });
        Event::listen(MessageSending::class, function (): never {
            throw new TransportException('Simulated delivery failure');
        });

        $mail = new JobCompletedEmail('JOB-1000', 'Repair', 'Sam');
        Mail::to('manager@example.com')->queue($mail->onConnection('database')->onQueue('delivery-test'));

        $worker = $this->app->make('queue.worker');
        foreach ([60, 300] as $delay) {
            $worker->runNextJob('database', 'delivery-test', new WorkerOptions(sleep: 0));
            $this->assertDatabaseHas('queue_jobs', ['available_at' => now()->addSeconds($delay)->timestamp]);
            $this->assertDatabaseCount('failed_jobs', 0);
            $this->travel($delay)->seconds();
        }

        $this->artisan('queue:work database --queue=delivery-test --once --no-interaction')->assertSuccessful();

        Exceptions::assertReported(TransportException::class);
        $this->assertDatabaseCount('queue_jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 1);
        $this->assertCount(1, $failures);
        $this->assertSame(3, $failures[0]['attempts']);
        $this->assertDatabaseHas('failed_jobs', ['uuid' => $failures[0]['uuid'], 'queue' => 'delivery-test']);
    }
}
