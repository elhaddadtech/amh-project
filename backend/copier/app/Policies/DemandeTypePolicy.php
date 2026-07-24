<?php

namespace App\Policies;

use App\Models\DemandeType;
use App\Models\User;

class DemandeTypePolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->active;
    }

    public function update(User $user, DemandeType $demandeType): bool
    {
        return $user->active && $user->hasRole('admin');
    }
}
