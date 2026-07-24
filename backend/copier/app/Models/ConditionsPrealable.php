<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConditionsPrealable extends Model
{
    /** @use HasFactory<\Database\Factories\ConditionsPrealableFactory> */
    use HasFactory;

    protected $table = 'conditions_prealables';

    public $timestamps = false;

    protected $fillable = [
        'intervention_id',
        'vehicule_a_vide',
        'vehicule_en_bon_etat',
        'pression_ag',
        'pression_ad',
        'pression_arg',
        'pression_ard',
        'ptac_kg',
        'usure_ag',
        'usure_ad',
        'usure_arg',
        'usure_ard',
        'usure_pneus',
        'marque_pneu',
        'reference_pneu',
    ];

    protected function casts(): array
    {
        return [
            'vehicule_a_vide' => 'boolean',
            'vehicule_en_bon_etat' => 'boolean',
            'pression_ag' => 'decimal:2',
            'pression_ad' => 'decimal:2',
            'pression_arg' => 'decimal:2',
            'pression_ard' => 'decimal:2',
            'ptac_kg' => 'decimal:2',
            'usure_ag' => 'decimal:2',
            'usure_ad' => 'decimal:2',
            'usure_arg' => 'decimal:2',
            'usure_ard' => 'decimal:2',
            'usure_pneus' => 'array',
        ];
    }

    public function intervention(): BelongsTo
    {
        return $this->belongsTo(Intervention::class);
    }
}
