<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;

class PhoneNumber extends Model
{
    use BelongsToAccount;

    protected $fillable = ['user_id', 'number', 'country', 'status', 'no_expiry', 'expires_at'];

    protected $casts = ['no_expiry' => 'boolean', 'expires_at' => 'datetime'];
}
