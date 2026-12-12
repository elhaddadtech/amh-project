<?php

namespace App\Policies;

use App\Models\QuestionControle;
use App\Models\User;

class QuestionControlePolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->active;
    }

    public function view(User $user, QuestionControle $questionControle): bool
    {
        return (bool) $user->active;
    }

    public function create(User $user): bool
    {
        return $user->active && $user->hasRole(['admin', 'super_admin']);
    }

    public function update(User $user, QuestionControle $questionControle): bool
    {
        return $user->active && $user->hasRole(['admin', 'super_admin']);
    }

    public function delete(User $user, QuestionControle $questionControle): bool
    {
        return $user->active && $user->hasRole(['admin', 'super_admin']);
    }

    public function reorder(User $user): bool
    {
        return $user->active && $user->hasRole(['admin', 'super_admin']);
    }
}
