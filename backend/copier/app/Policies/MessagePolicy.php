<?php

namespace App\Policies;

use App\Models\Message;
use App\Models\User;

class MessagePolicy
{
    public function view(User $user, Message $message): bool
    {
        if (! $user->active) {
            return false;
        }

        return (int) $message->expediteur_id === (int) $user->id
            || (int) $message->destinataire_id === (int) $user->id;
    }

    public function markRead(User $user, Message $message): bool
    {
        if (! $user->active) {
            return false;
        }

        return (int) $message->destinataire_id === (int) $user->id;
    }
}
