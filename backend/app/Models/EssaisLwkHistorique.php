<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Trace des retraitements L/W/K de l'Installateur (rejet TEST 1000 m non conforme).
 * Les valeurs courantes vivent dans essais_metrologiques ; cette table conserve
 * chaque écrasement : anciennes valeurs, nouvelles valeurs, auteur, tentative.
 */
class EssaisLwkHistorique extends Model
{
    protected $fillable = [
        'demande_id',
        'intervention_id',
        'tentative',
        'anciennes',
        'nouvelles',
        'modifie_par',
    ];

    protected $casts = [
        'anciennes' => 'array',
        'nouvelles' => 'array',
        'tentative' => 'integer',
    ];

    public function intervention(): BelongsTo
    {
        return $this->belongsTo(Intervention::class);
    }

    public function modificateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifie_par');
    }
}
