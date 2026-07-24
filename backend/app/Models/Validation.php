<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Validation extends Model
{
    /** @use HasFactory<\Database\Factories\ValidationFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'demande_id',
        'intervention_id',
        'type_validation',
        'utilisateur_id',
        'nom_externe',
        'signature_data',
        'signature_path',
        'date_validation',
        'commentaire',
    ];

    protected function casts(): array
    {
        return [
            'date_validation' => 'datetime',
        ];
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(Demande::class);
    }

    public function intervention(): BelongsTo
    {
        return $this->belongsTo(Intervention::class);
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'utilisateur_id');
    }
}
