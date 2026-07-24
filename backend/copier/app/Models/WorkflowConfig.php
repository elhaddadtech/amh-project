<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkflowConfig extends Model
{
    /** @use HasFactory<\Database\Factories\WorkflowConfigFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'type_demande_id',
        'sequence_role',
        'ordre',
        'est_final',
        'delai_heures',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'ordre' => 'integer',
            'est_final' => 'boolean',
            'delai_heures' => 'integer',
        ];
    }

    public function demandeType(): BelongsTo
    {
        return $this->belongsTo(DemandeType::class, 'type_demande_id');
    }
}
