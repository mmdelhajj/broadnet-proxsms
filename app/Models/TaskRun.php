<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaskRun extends Model
{
    protected $fillable = ['command', 'status', 'ran_at'];

    protected $casts = ['ran_at' => 'datetime'];
}
