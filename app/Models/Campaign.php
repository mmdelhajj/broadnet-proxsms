<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    use BelongsToAccount;

    public const STATUS_QUEUING = 'queuing';
    public const STATUS_QUEUED = 'queued';
    public const STATUS_SENDING = 'sending';
    public const STATUS_DONE = 'done';
    public const STATUS_PAUSED = 'paused';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'user_id', 'name', 'type', 'body', 'sender_id', 'gateway_id', 'media_url',
        'status', 'scheduled_at', 'recurring', 'next_run_at', 'total', 'sent',
        'delivered', 'failed', 'cost', 'speed_limit', 'append_unsubscribe',
        'locked_at', 'lock_token',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'next_run_at' => 'datetime',
        'locked_at' => 'datetime',
        'cost' => 'decimal:4',
        'append_unsubscribe' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function gateway(): BelongsTo
    {
        return $this->belongsTo(SmsGateway::class, 'gateway_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function isPaused(): bool
    {
        return $this->status === self::STATUS_PAUSED;
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, [self::STATUS_DONE, self::STATUS_FAILED], true);
    }
}
