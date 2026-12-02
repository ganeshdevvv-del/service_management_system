<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'description'])]
class jobs_status extends Model
{
    protected $table = 'job_status';
}
