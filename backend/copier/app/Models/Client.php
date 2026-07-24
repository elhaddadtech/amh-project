<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    /** @use HasFactory<\Database\Factories\ClientFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'nom',
        'ice',
        'cin',
        'adresse',
        'telephone',
        'email',
        'contact_personne',
        'default_chronotachygraphe_id',
        'created_by',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function vehicules(): HasMany
    {
        return $this->hasMany(Vehicule::class);
    }

    public function demandes(): HasMany
    {
        return $this->hasMany(Demande::class);
    }

    public function photosDocuments(): HasMany
    {
        return $this->hasMany(PhotoDocument::class);
    }

    public function defaultChronotachygraphe(): BelongsTo
    {
        return $this->belongsTo(Chronotachygraphe::class, 'default_chronotachygraphe_id');
    }
}
