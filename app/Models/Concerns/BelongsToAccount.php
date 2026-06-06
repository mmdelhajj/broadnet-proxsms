<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Tenant-scoping helper for customer-owned resources.
 *
 * A customer and all of its sub-accounts share one data boundary
 * (the "account owner" = parent customer). Scoping by the owner id
 * is what prevents IDOR between separate customers.
 */
trait BelongsToAccount
{
    public function scopeForAccount(Builder $query, User $user): Builder
    {
        return $query->where($this->getTable() . '.user_id', $user->accountOwnerId());
    }
}
