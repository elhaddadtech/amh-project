<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DemandeType extends Model
{
    /** @use HasFactory<\Database\Factories\DemandeTypeFactory> */
    use HasFactory;

    protected $fillable = [
        'code',
        'libelle',
        'description',
        'workflow_definition',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'workflow_definition' => 'array',
            'actif' => 'boolean',
        ];
    }

    public function demandes(): HasMany
    {
        return $this->hasMany(Demande::class, 'type_demande_id');
    }

    public function workflowConfigs(): HasMany
    {
        return $this->hasMany(WorkflowConfig::class, 'type_demande_id');
    }
}
