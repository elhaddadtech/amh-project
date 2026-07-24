<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WorkflowConfig;

class WorkflowConfigPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->active && $user->hasRole('admin');
    }

    public function view(User $user, WorkflowConfig $workflowConfig): bool
    {
        return $user->active && $user->hasRole('admin');
    }

    public function create(User $user): bool
    {
        return $user->active && $user->hasRole('admin');
    }

    public function update(User $user, WorkflowConfig $workflowConfig): bool
    {
        return $user->active && $user->hasRole('admin');
    }

    public function delete(User $user, WorkflowConfig $workflowConfig): bool
    {
        return $user->active && $user->hasRole('admin');
    }

    public function reorder(User $user): bool
    {
        return $user->active && $user->hasRole('admin');
    }
}
