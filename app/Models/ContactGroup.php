<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContactGroup extends Model
{
    use BelongsToAccount;

    protected $fillable = [
        'user_id', 'name', 'public_token', 'public_subscribe', 'custom_fields',
        'optin_keyword', 'optout_keyword',
    ];

    protected $casts = ['custom_fields' => 'array', 'public_subscribe' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(function (ContactGroup $g) {
            $g->public_token ??= \Illuminate\Support\Str::random(32);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class, 'group_id');
    }
}
