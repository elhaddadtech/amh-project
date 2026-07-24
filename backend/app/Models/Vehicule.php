<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicule extends Model
{
    /** @use HasFactory<\Database\Factories\VehiculeFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'client_id',
        'immatriculation',
        'numero_chassis',
        'marque',
        'type_vehicule',
        'date_mec',
        'kilometrage_actuel',
        'proprietaire',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'date_mec' => 'date',
            'kilometrage_actuel' => 'decimal:2',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function demandes(): HasMany
    {
        return $this->hasMany(Demande::class);
    }
}
