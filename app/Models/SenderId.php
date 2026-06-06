<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SenderId extends Model
{
    // Lifecycle:
    //  pending           -> awaiting admin review
    //  rejected          -> admin rejected
    //  provider_pending  -> admin approved, submitted to Broadnet, awaiting them
    //  approved          -> Broadnet accepted (final; customer can use it)
    //  provider_rejected -> Broadnet rejected
    //  blocked           -> admin blocked
    public const PENDING = 'pending';
    public const REJECTED = 'rejected';
    public const PROVIDER_PENDING = 'provider_pending';
    public const APPROVED = 'approved';
    public const PROVIDER_REJECTED = 'provider_rejected';
    public const BLOCKED = 'blocked';

    protected $fillable = [
        'user_id', 'sender_id', 'status', 'gateway_id', 'provider_response',
        'submitted_at', 'is_default', 'no_expiry', 'expires_at',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'no_expiry' => 'boolean',
        'expires_at' => 'datetime',
        'submitted_at' => 'datetime',
    ];

    protected $hidden = ['provider_response']; // admin-only raw detail

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function gateway(): BelongsTo
    {
        return $this->belongsTo(SmsGateway::class, 'gateway_id');
    }

    /** Only Broadnet-approved senders are usable for sending. */
    public function isUsable(): bool
    {
        return $this->status === self::APPROVED
            && ($this->no_expiry || is_null($this->expires_at) || $this->expires_at->isFuture());
    }

    /**
     * What the CUSTOMER is allowed to see. They never see "admin approved but
     * awaiting Broadnet" as approved — only the final Broadnet approval counts.
     */
    public function customerStatus(): string
    {
        return match ($this->status) {
            self::APPROVED => 'approved',
            self::REJECTED, self::PROVIDER_REJECTED, self::BLOCKED => 'rejected',
            default => 'pending', // pending + provider_pending both look "pending"
        };
    }

    /** Granular label for the admin panel. */
    public function adminLabel(): string
    {
        return match ($this->status) {
            self::PENDING => 'Pending review',
            self::REJECTED => 'Rejected',
            self::PROVIDER_PENDING => 'Awaiting Broadnet',
            self::APPROVED => 'Approved (Broadnet)',
            self::PROVIDER_REJECTED => 'Broadnet rejected',
            self::BLOCKED => 'Blocked',
            default => ucfirst($this->status),
        };
    }
}
