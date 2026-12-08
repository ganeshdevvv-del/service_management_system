<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['job_id', 'customer_id', 'employee_id', 'title', 'description', 'priority', 'status'])]
class Job extends Model
{
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function jobStatus(): BelongsTo
    {
        return $this->belongsTo(JobStatus::class, 'status');
    }

    /**
     * Generate a unique job identifier like JOB-1042.
     */
    public static function generateJobId(): string
    {
        do {
            $jobId = 'JOB-'.random_int(1000, 9999);
        } while (self::where('job_id', $jobId)->exists());

        return $jobId;
    }
}
