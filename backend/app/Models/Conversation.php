<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    protected $fillable = [
        'demande_id',
        'is_group',
        'is_demande_default',
        'name',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_group' => 'boolean',
            'is_demande_default' => 'boolean',
        ];
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(Demande::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(ConversationParticipant::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ConversationMessage::class);
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(ConversationMessage::class)->latestOfMany();
    }

    public function participantRowFor(int $userId): ?ConversationParticipant
    {
        return $this->participants()->where('user_id', $userId)->first();
    }

    public function unreadCountForUser(int $userId): int
    {
        $p = $this->participantRowFor($userId);
        if ($p === null) {
            return 0;
        }
        $since = $p->last_read_at;

        return (int) $this->messages()
            ->where('user_id', '!=', $userId)
            ->when($since !== null, fn ($q) => $q->where('created_at', '>', $since))
            ->count();
    }

    public function displayTitleFor(User $viewer): string
    {
        if ($this->is_group) {
            return $this->name ?: 'Groupe';
        }

        $this->loadMissing('participants.user');

        $other = $this->participants->first(fn ($p) => (int) $p->user_id !== (int) $viewer->id);

        return $other?->user?->nom ?? 'Conversation';
    }

    public function demandeSubtitle(): string
    {
        $numero = $this->relationLoaded('demande')
            ? ($this->demande?->numero_demande ?? (string) $this->demande_id)
            : (string) $this->demande_id;

        return 'Demande '.$numero;
    }
}