<?php

namespace App\Models;

use Database\Factories\JobFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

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

    private const array CLOSED_STATUSES = ['completed', 'cancelled'];

    public static function available(): Builder
    {
        return self::open()->whereNull('employee_id');
    }

    public static function open(): Builder
    {
        return self::whereDoesntHave('jobStatus', function (Builder $query): void {
            $query->whereIn(DB::raw('LOWER(TRIM(title))'), self::CLOSED_STATUSES);
        });
    }

    public function isClosed(): bool
    {
        return in_array(strtolower(trim($this->jobStatus?->title ?? '')), self::CLOSED_STATUSES, true);
    }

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

    public function recordHistory(User $actor, string $note): void
    {
        $this->histories()->create([
            'user_id' => $actor->id,
            'status_title' => $this->jobStatus?->title,
            'note' => $note,
        ]);
    }

    public static function generateJobId(): string
    {
        do {
            $jobId = 'JOB-'.random_int(1000, 9999);
        } while (self::where('job_id', $jobId)->exists());

        return $jobId;
    }
}
