<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

class ClientPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->active;
    }

    public function view(User $user, Client $client): bool
    {
        return (bool) $user->active;
    }

    public function create(User $user): bool
    {
        return $user->active && $user->hasRole(['admin', 'dv']);
    }

    public function update(User $user, Client $client): bool
    {
        return $user->active && $user->hasRole(['admin', 'dv']);
    }

    public function delete(User $user, Client $client): bool
    {
        return $user->active && $user->hasRole(['admin', 'dv']);
    }
}
