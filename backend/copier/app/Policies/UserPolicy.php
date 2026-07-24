<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->active && $user->hasRole(['admin', 'dv']);
    }

    public function view(User $user, User $model): bool
    {
        return $user->active && ($user->hasRole(['admin', 'dv']) || $user->id === $model->id);
    }

    public function create(User $user): bool
    {
        return $user->active && $user->hasRole('admin');
    }

    public function update(User $user, User $model): bool
    {
        return $user->active && $user->hasRole('admin');
    }

    public function delete(User $user, User $model): bool
    {
        return $user->active && $user->hasRole('admin') && $user->id !== $model->id;
    }

    public function resetPassword(User $user, User $model): bool
    {
        return $this->update($user, $model);
    }
}
