<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BroadcastMessage extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'expediteur_id',
        'sujet',
        'message',
        'is_sent',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'is_sent' => 'boolean',
            'sent_at' => 'datetime',
        ];
    }

    public function expediteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'expediteur_id');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(BroadcastMessageRecipient::class);
    }

    public static function unreadCountForUser(int $userId): int
    {
        return (int) BroadcastMessageRecipient::query()
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->count();
    }
}
