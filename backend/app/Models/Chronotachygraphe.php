<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Chronotachygraphe extends Model
{
    /** @use HasFactory<\Database\Factories\ChronotachygrapheFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'chronotachygraphes';

    protected $fillable = [
        'created_by',
        'marque',
        'type_modele',
        'numero_serie',
        'annee_fabrication',
        'numero_homologation',
        'v_max',
        'voltage',
        'circonference_installee',
        'circonference_corrigee',
        'coefficient_w_installe',
        'coefficient_w_corrige',
        'constante_k_installe',
        'constante_k_corrige',
        'date_installation',
        'date_dernier_controle',
    ];

    protected function casts(): array
    {
        return [
            'annee_fabrication' => 'integer',
            'v_max' => 'integer',
            'circonference_installee' => 'decimal:2',
            'circonference_corrigee' => 'decimal:2',
            'coefficient_w_installe' => 'decimal:2',
            'coefficient_w_corrige' => 'decimal:2',
            'constante_k_installe' => 'decimal:2',
            'constante_k_corrige' => 'decimal:2',
            'date_installation' => 'date',
            'date_dernier_controle' => 'date',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function demandes(): HasMany
    {
        return $this->hasMany(Demande::class, 'chronotachygraphe_id');
    }
}
