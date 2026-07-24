<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkflowAffectation extends Model
{
    /** @use HasFactory<\Database\Factories\WorkflowAffectationFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'demande_id',
        'etape',
        'role_cible',
        'assigne_a',
        'assigne_par',
        'date_debut',
        'date_fin',
        'statut',
        'commentaire',
    ];

    protected function casts(): array
    {
        return [
            'date_debut' => 'datetime',
            'date_fin' => 'datetime',
        ];
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(Demande::class);
    }

    public function assigneA(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigne_a');
    }

    public function assignePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigne_par');
    }
}
