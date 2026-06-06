<?php

namespace App\Policies\Concerns;

use App\Models\User;

trait ChecksOwnership
{
    /** Admins bypass ownership checks entirely. */
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    protected function owns(User $user, $resource): bool
    {
        return (int) $resource->user_id === (int) $user->accountOwnerId();
    }
}
