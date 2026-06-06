<?php

namespace App\Policies;

use App\Models\ContactGroup;
use App\Models\User;
use App\Policies\Concerns\ChecksOwnership;

class ContactGroupPolicy
{
    use ChecksOwnership;

    public function view(User $user, ContactGroup $group): bool
    {
        return $this->owns($user, $group);
    }

    public function update(User $user, ContactGroup $group): bool
    {
        return $this->owns($user, $group);
    }

    public function delete(User $user, ContactGroup $group): bool
    {
        return $this->owns($user, $group);
    }
}
