<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ControleDisque extends Model
{
    /** @use HasFactory<\Database\Factories\ControleDisqueFactory> */
    use HasFactory;

    protected $table = 'controle_disque';

    public $timestamps = false;

    protected $fillable = [
        'intervention_id',
        'kilometrage_avant',
        'kilometrage_apres',
        'distance_parcourue',
        'horloge_valeur',
        'horloge_valeur_2',
        'horloge_conforme',
        'distance_valeur',
        'distance_conforme',
        'tests_activite',
    ];

    protected function casts(): array
    {
        return [
            'kilometrage_avant' => 'decimal:2',
            'kilometrage_apres' => 'decimal:2',
            'distance_parcourue' => 'decimal:2',
            'horloge_valeur' => 'decimal:2',
            'horloge_valeur_2' => 'decimal:2',
            'distance_valeur' => 'decimal:2',
            'horloge_conforme' => 'boolean',
            'distance_conforme' => 'boolean',
            'tests_activite' => 'array',
        ];
    }

    public function intervention(): BelongsTo
    {
        return $this->belongsTo(Intervention::class);
    }
}
