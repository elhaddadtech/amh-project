<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChronoMarqueOption extends Model
{
    protected $table = 'chrono_marque_options';

    protected $fillable = ['chrono_marque_id', 'option_type', 'libelle', 'ordre', 'actif'];

    protected function casts(): array
    {
        return [
            'actif' => 'boolean',
        ];
    }

    public function marque(): BelongsTo
    {
        return $this->belongsTo(ChronoMarque::class, 'chrono_marque_id');
    }
}
