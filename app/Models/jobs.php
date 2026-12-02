<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['job_id', 'customer_id', 'employee_id', 'title', 'description', 'priority', 'status'])]
class jobs extends Model {}
