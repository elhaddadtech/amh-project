<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChronoVMaxOption extends Model
{
    protected $table = 'chrono_v_max_options';

    protected $fillable = ['valeur', 'ordre', 'actif'];

    protected function casts(): array
    {
        return [
            'actif' => 'boolean',
        ];
    }
}
