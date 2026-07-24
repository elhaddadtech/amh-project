<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\Chronotachygraphe;
use App\Models\User;

class ChronotachygraphePolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->active;
    }

    public function view(User $user, Chronotachygraphe $chronotachygraphe): bool
    {
        return (bool) $user->active;
    }

    public function create(User $user): bool
    {
        return $user->active && $user->hasRole(['admin', 'dv']);
    }

    public function update(User $user, Chronotachygraphe $chronotachygraphe): bool
    {
        if (! $user->active) {
            return false;
        }
        if ($user->hasRole('admin')) {
            return true;
        }
        if ($user->hasRole('dv')) {
            if ((int) $chronotachygraphe->created_by === (int) $user->id) {
                return true;
            }

            return Client::query()
                ->where('default_chronotachygraphe_id', $chronotachygraphe->id)
                ->exists();
        }

        return false;
    }

    public function delete(User $user, Chronotachygraphe $chronotachygraphe): bool
    {
        return $user->active && $user->hasRole('admin');
    }
}
