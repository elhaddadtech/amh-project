<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'demande_id',
        'expediteur_id',
        'destinataire_id',
        'type',
        'sujet',
        'contenu',
        'est_lu',
        'lu_le',
        'est_archive',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'est_lu' => 'boolean',
            'est_archive' => 'boolean',
            'lu_le' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(Demande::class);
    }

    public function expediteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'expediteur_id');
    }

    public function destinataire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'destinataire_id');
    }

    /** Messages visibles dans la messagerie liée à une demande (reçus ou envoyés). */
    public function scopeForMailbox($query, int $userId)
    {
        return $query->where(function ($q) use ($userId) {
            $q->where('destinataire_id', $userId)->orWhere('expediteur_id', $userId);
        });
    }
}
