<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RejetDemande extends Model
{
    /** @use HasFactory<\Database\Factories\RejetDemandeFactory> */
    use HasFactory;

    protected $table = 'rejets_demande';

    /** La table utilise `date_rejet`, pas les colonnes Laravel `created_at` / `updated_at`. */
    public $timestamps = false;

    protected $fillable = [
        'demande_id',
        'workflow_affectation_id',
        'cause_id',
        'description',
        'commentaire_rejeteur',
        'peut_etre_ressoumis',
        'date_rejet',
        'rejete_par',
    ];

    protected function casts(): array
    {
        return [
            'date_rejet' => 'datetime',
            'peut_etre_ressoumis' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if ($model->date_rejet === null) {
                $model->date_rejet = now();
            }
        });
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(Demande::class);
    }

    public function cause(): BelongsTo
    {
        return $this->belongsTo(CauseRejet::class, 'cause_id');
    }

    public function rejetePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejete_par');
    }
}