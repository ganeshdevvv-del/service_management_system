<?php

namespace App\Models;

use Database\Factories\JobStatusFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'description'])]
class JobStatus extends Model
{
    /** @use HasFactory<JobStatusFactory> */
    use HasFactory;

    protected $table = 'job_status';

    public function isCompleted(): bool
    {
        return strtolower(trim($this->title)) === 'completed';
    }
}
