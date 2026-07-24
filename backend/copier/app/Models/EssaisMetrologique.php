<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EssaisMetrologique extends Model
{
    /** @use HasFactory<\Database\Factories\EssaisMetrologiqueFactory> */
    use HasFactory;

    protected $table = 'essais_metrologiques';

    public $timestamps = false;

    protected $fillable = [
        'intervention_id',
        'l_moyen_mm',
        'l_ins_mm',
        'l_cor_mm',
        'w1',
        'w2',
        'w3',
        'w_moyen',
        'w_ins',
        'w_cor',
        'k_ins',
        'k_cor',
        'compatible_etalonnage',
        'refus_incompatibilite',
    ];

    protected function casts(): array
    {
        return [
            'l_moyen_mm' => 'decimal:2',
            'l_ins_mm' => 'decimal:2',
            'l_cor_mm' => 'decimal:2',
            'w1' => 'decimal:2',
            'w2' => 'decimal:2',
            'w3' => 'decimal:2',
            'w_moyen' => 'decimal:2',
            'w_ins' => 'decimal:2',
            'w_cor' => 'decimal:2',
            'k_ins' => 'decimal:2',
            'k_cor' => 'decimal:2',
            'compatible_etalonnage' => 'boolean',
        ];
    }

    public function intervention(): BelongsTo
    {
        return $this->belongsTo(Intervention::class);
    }
}
