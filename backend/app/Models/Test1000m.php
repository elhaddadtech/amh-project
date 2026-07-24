<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Test1000m extends Model
{
    /** @use HasFactory<\Database\Factories\Test1000mFactory> */
    use HasFactory;

    protected $table = 'test_1000m';

    public $timestamps = false;

    protected $fillable = [
        'intervention_id',
        'vitesse_banc_kmh',
        'vitesse_chrono_kmh',
        'ecart_vitesse_kmh',
        'distance_banc_m',
        'distance_chrono_m',
        'ecart_distance_pct',
        'conforme',
    ];

    protected function casts(): array
    {
        return [
            'vitesse_banc_kmh' => 'decimal:2',
            'vitesse_chrono_kmh' => 'decimal:2',
            'ecart_vitesse_kmh' => 'decimal:2',
            'distance_banc_m' => 'decimal:2',
            'distance_chrono_m' => 'decimal:2',
            'ecart_distance_pct' => 'decimal:2',
            'conforme' => 'boolean',
        ];
    }

    public function intervention(): BelongsTo
    {
        return $this->belongsTo(Intervention::class);
    }
}
