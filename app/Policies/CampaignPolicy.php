<?php

namespace App\Policies;

use App\Models\Campaign;
use App\Models\User;
use App\Policies\Concerns\ChecksOwnership;

class CampaignPolicy
{
    use ChecksOwnership;

    public function view(User $user, Campaign $campaign): bool
    {
        return $this->owns($user, $campaign);
    }

    public function update(User $user, Campaign $campaign): bool
    {
        return $this->owns($user, $campaign);
    }

    public function delete(User $user, Campaign $campaign): bool
    {
        return $this->owns($user, $campaign);
    }
}
