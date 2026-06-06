<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Blacklist extends Model
{
    protected $table = 'blacklists';

    protected $fillable = ['user_id', 'phone', 'reason'];

    /**
     * True if a number is blacklisted globally (user_id null) or for this account.
     * Used on import AND at campaign-send time.
     */
    public static function isBlocked(string $phone, ?int $accountOwnerId = null): bool
    {
        return static::query()
            ->where('phone', $phone)
            ->where(function ($q) use ($accountOwnerId) {
                $q->whereNull('user_id');
                if ($accountOwnerId) {
                    $q->orWhere('user_id', $accountOwnerId);
                }
            })
            ->exists();
    }

    /** Set of blocked numbers (efficient bulk check for imports/campaigns). */
    public static function blockedSet(array $phones, ?int $accountOwnerId = null): array
    {
        if (empty($phones)) {
            return [];
        }

        return static::query()
            ->whereIn('phone', $phones)
            ->where(function ($q) use ($accountOwnerId) {
                $q->whereNull('user_id');
                if ($accountOwnerId) {
                    $q->orWhere('user_id', $accountOwnerId);
                }
            })
            ->pluck('phone')
            ->flip()
            ->all();
    }
}
