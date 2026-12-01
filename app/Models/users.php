<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['role_id', 'name', 'email', 'password', 'phone', 'address', 'gender', 'profile'])]
class users extends Model
{
    // public function role(){
    //     return $this -> belongsTo(Role::class);
    // }

}
