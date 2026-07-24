<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlombagesControle extends Model
{
    /** @use HasFactory<\Database\Factories\PlombagesControleFactory> */
    use HasFactory;

    protected $table = 'plombages_controle';

    public $timestamps = false;

    protected $fillable = [
        'intervention_id',
        'plombage_tachygraphe',
        'plombage_capteur',
        'plombage_connexions',
        'plaque_installation_presente',
        'plaque_installation_plombee',
        'observations',
    ];

    protected function casts(): array
    {
        return [
            'plombage_tachygraphe' => 'boolean',
            'plombage_capteur' => 'boolean',
            'plombage_connexions' => 'boolean',
            'plaque_installation_presente' => 'boolean',
            'plaque_installation_plombee' => 'boolean',
        ];
    }

    public function intervention(): BelongsTo
    {
        return $this->belongsTo(Intervention::class);
    }
}
