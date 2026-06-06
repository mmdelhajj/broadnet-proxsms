<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Automation extends Model
{
    use BelongsToAccount;

    protected $fillable = [
        'user_id', 'name', 'trigger', 'group_id', 'date_field', 'body',
        'sender_id', 'is_active', 'last_run_on',
    ];

    protected $casts = ['is_active' => 'boolean', 'last_run_on' => 'date'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(ContactGroup::class, 'group_id');
    }
}
