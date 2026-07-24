<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vehicule;

class VehiculePolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->active;
    }

    public function view(User $user, Vehicule $vehicule): bool
    {
        return (bool) $user->active;
    }

    public function create(User $user): bool
    {
        return $user->active && $user->hasRole(['admin', 'dv']);
    }

    public function update(User $user, Vehicule $vehicule): bool
    {
        return $user->active && $user->hasRole(['admin', 'dv']);
    }

    public function delete(User $user, Vehicule $vehicule): bool
    {
        return $user->active && $user->hasRole(['admin', 'dv']);
    }
}
