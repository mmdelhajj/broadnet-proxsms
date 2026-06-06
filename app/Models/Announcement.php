<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $fillable = ['title', 'body', 'send_sms', 'is_published', 'created_by'];

    protected $casts = ['send_sms' => 'boolean', 'is_published' => 'boolean'];
}
