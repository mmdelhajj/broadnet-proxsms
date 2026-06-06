<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'name', 'email', 'password', 'parent_id', 'balance', 'currency',
        'timezone', 'phone', 'company', 'status', 'plan_id', 'is_admin',
        'two_factor_enabled', 'referral_code', 'referred_by', 'wallet_balance',
        'announcements_seen_at',
    ];

    protected $hidden = [
        'password', 'remember_token', 'two_factor_secret',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'balance' => 'decimal:4',
            'wallet_balance' => 'decimal:4',
            'is_admin' => 'boolean',
            'two_factor_enabled' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'announcements_seen_at' => 'datetime',
        ];
    }

    // ---- Relationships -----------------------------------------------------

    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function subAccounts(): HasMany
    {
        return $this->hasMany(User::class, 'parent_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    public function contactGroups(): HasMany
    {
        return $this->hasMany(ContactGroup::class);
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function senderIds(): HasMany
    {
        return $this->hasMany(SenderId::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    // ---- Account / tenancy helpers ----------------------------------------

    public function isAdmin(): bool
    {
        return $this->is_admin || $this->hasAnyRole(['super-admin', 'admin', 'manager', 'sales']);
    }

    public function isSubAccount(): bool
    {
        return ! is_null($this->parent_id);
    }

    /**
     * The owning customer account. Sub-accounts share their parent's
     * data (contacts, balance, campaigns). This is the tenant boundary.
     */
    public function accountOwner(): User
    {
        return $this->isSubAccount() ? ($this->parent ?? $this) : $this;
    }

    public function accountOwnerId(): int
    {
        return $this->parent_id ?? $this->id;
    }

    public function activePlan(): ?Plan
    {
        return $this->accountOwner()->plan;
    }

    /** Count of published announcements newer than this user last viewed them. */
    public function unreadAnnouncementCount(): int
    {
        return Announcement::where('is_published', true)
            ->when($this->announcements_seen_at, fn ($q, $t) => $q->where('created_at', '>', $t))
            ->count();
    }
}
