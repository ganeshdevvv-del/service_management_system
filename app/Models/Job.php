<?php

namespace App\Models;

use Database\Factories\JobFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'job_id',
    'customer_id',
    'employee_id',
    'title',
    'description',
    'priority',
    'status',
    'start_date',
    'expected_completion_date',
    'internal_notes',
])]
class Job extends Model
{
    /** @use HasFactory<JobFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'expected_completion_date' => 'date',
        ];
    }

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

    public function histories(): HasMany
    {
        return $this->hasMany(JobHistory::class, 'job_id')->latest();
    }

    public static function generateJobId(): string
    {
        do {
            $jobId = 'JOB-'.random_int(1000, 9999);
        } while (self::where('job_id', $jobId)->exists());

        return $jobId;
    }
}
