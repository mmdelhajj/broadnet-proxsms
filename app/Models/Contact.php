<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contact extends Model
{
    use BelongsToAccount;

    protected $fillable = [
        'user_id', 'group_id', 'phone', 'first_name', 'last_name',
        'email', 'custom', 'subscribed',
    ];

    protected $casts = [
        'custom' => 'array',
        'subscribed' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(ContactGroup::class, 'group_id');
    }

    /** Merge-tag context for {first_name} etc. */
    public function tagContext(): array
    {
        return array_merge([
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'phone' => $this->phone,
            'email' => $this->email,
        ], $this->custom ?? []);
    }
}
