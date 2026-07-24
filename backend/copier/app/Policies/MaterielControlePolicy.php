<?php

namespace App\Policies;

use App\Models\MaterielControle;
use App\Models\User;

class MaterielControlePolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->active;
    }

    public function view(User $user, MaterielControle $materielControle): bool
    {
        return (bool) $user->active;
    }

    public function create(User $user): bool
    {
        return $user->active && $user->hasRole('admin');
    }

    public function update(User $user, MaterielControle $materielControle): bool
    {
        return $user->active && $user->hasRole('admin');
    }

    public function delete(User $user, MaterielControle $materielControle): bool
    {
        return $user->active && $user->hasRole('admin');
    }
}
