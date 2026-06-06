<?php

namespace App\Policies;

use App\Models\Contact;
use App\Models\User;
use App\Policies\Concerns\ChecksOwnership;

class ContactPolicy
{
    use ChecksOwnership;

    public function view(User $user, Contact $contact): bool
    {
        return $this->owns($user, $contact);
    }

    public function update(User $user, Contact $contact): bool
    {
        return $this->owns($user, $contact);
    }

    public function delete(User $user, Contact $contact): bool
    {
        return $this->owns($user, $contact);
    }
}
