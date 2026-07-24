<?php

namespace App\Policies;

use App\Models\CauseRejet;
use App\Models\User;

class CauseRejetPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->active;
    }

    public function view(User $user, CauseRejet $causeRejet): bool
    {
        return (bool) $user->active;
    }

    public function create(User $user): bool
    {
        return $user->active && $user->hasRole('admin');
    }

    public function update(User $user, CauseRejet $causeRejet): bool
    {
        return $user->active && $user->hasRole('admin');
    }

    public function delete(User $user, CauseRejet $causeRejet): bool
    {
        return $user->active && $user->hasRole('admin');
    }
}
