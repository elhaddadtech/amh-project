<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DemandeMessage extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'demande_id',
        'expediteur_id',
        'destinataire_ids',
        'read_by_user_ids',
        'message',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'destinataire_ids' => 'array',
            'read_by_user_ids' => 'array',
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
}
