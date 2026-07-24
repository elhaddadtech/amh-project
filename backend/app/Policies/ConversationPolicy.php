<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        if (! $user->active) {
            return false;
        }

        return $conversation->participants()->where('user_id', $user->id)->exists();
    }

    public function participate(User $user, Conversation $conversation): bool
    {
        return $this->view($user, $conversation);
    }
}
