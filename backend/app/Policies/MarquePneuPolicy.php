<?php

namespace App\Policies;

use App\Models\MarquePneu;
use App\Models\User;

class MarquePneuPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->active;
    }

    public function view(User $user, MarquePneu $marquePneu): bool
    {
        return (bool) $user->active;
    }

    public function create(User $user): bool
    {
        return $user->active && $user->hasRole('admin');
    }

    public function update(User $user, MarquePneu $marquePneu): bool
    {
        return $user->active && $user->hasRole('admin');
    }

    public function delete(User $user, MarquePneu $marquePneu): bool
    {
        return $user->active && $user->hasRole('admin');
    }

    public function reorder(User $user): bool
    {
        return $user->active && $user->hasRole('admin');
    }
}
