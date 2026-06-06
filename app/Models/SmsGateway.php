<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsGateway extends Model
{
    protected $fillable = [
        'name', 'driver', 'settings', 'is_active', 'sms_types',
        'countries', 'user_id', 'priority', 'supports_inbound',
    ];

    protected $casts = [
        // Credentials are encrypted at rest — never store gateway secrets in plaintext.
        'settings' => 'encrypted:array',
        'sms_types' => 'array',
        'countries' => 'array',
        'is_active' => 'boolean',
        'supports_inbound' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function setting(string $key, $default = null)
    {
        return ($this->settings ?? [])[$key] ?? $default;
    }
}
