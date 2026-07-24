<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhotoVehicule extends Model
{
    /** @use HasFactory<\Database\Factories\PhotoVehiculeFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $table = 'photos_vehicule';

    protected $fillable = [
        'intervention_id',
        'type_photo',
        'description',
        'chemin_fichier',
        'date_prise',
        'prise_par',
    ];

    protected function casts(): array
    {
        return [
            'date_prise' => 'datetime',
        ];
    }

    public function intervention(): BelongsTo
    {
        return $this->belongsTo(Intervention::class);
    }

    public function prisePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prise_par');
    }
}
