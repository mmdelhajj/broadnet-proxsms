<?php

namespace App\Policies;

use App\Models\Message;
use App\Models\User;
use App\Policies\Concerns\ChecksOwnership;

class MessagePolicy
{
    use ChecksOwnership;

    public function view(User $user, Message $message): bool
    {
        return $this->owns($user, $message);
    }
}
