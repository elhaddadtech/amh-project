<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistoriqueDemande extends Model
{
    /** @use HasFactory<\Database\Factories\HistoriqueDemandeFactory> */
    use HasFactory;

    /**
     * La table utilise date_changement (pas created_at / updated_at).
     */
    public const CREATED_AT = 'date_changement';

    public const UPDATED_AT = null;

    protected $table = 'historique_demandes';

    protected $fillable = [
        'demande_id',
        'ancien_statut',
        'nouveau_statut',
        'utilisateur_id',
        'commentaire',
    ];

    protected function casts(): array
    {
        return [
            'date_changement' => 'datetime',
        ];
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(Demande::class);
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'utilisateur_id');
    }
}
