<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    use BelongsToAccount;

    // The 8 simplified statuses surfaced to customers.
    public const STATUS_QUEUED = 'queued';
    public const STATUS_SENDING = 'sending';
    public const STATUS_SENT = 'sent';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_UNDELIVERED = 'undelivered';
    public const STATUS_FAILED = 'failed';
    public const STATUS_RECEIVED = 'received';   // inbound
    public const STATUS_REJECTED = 'rejected';   // blacklist / unsubscribed / rejected

    protected $fillable = [
        'user_id', 'campaign_id', 'gateway_id', 'direction', 'type', 'from', 'to',
        'body', 'media_url', 'status', 'provider_message_id', 'raw_response',
        'error', 'segments', 'encoding', 'cost', 'scheduled_at', 'sent_at', 'delivered_at',
    ];

    protected $casts = [
        'cost' => 'decimal:4',
        'scheduled_at' => 'datetime',
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    protected $hidden = ['raw_response']; // admin-only; never serialise to customers

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function gateway(): BelongsTo
    {
        return $this->belongsTo(SmsGateway::class, 'gateway_id');
    }

    public function isProcessed(): bool
    {
        return ! in_array($this->status, [self::STATUS_QUEUED, self::STATUS_SENDING], true);
    }
}
