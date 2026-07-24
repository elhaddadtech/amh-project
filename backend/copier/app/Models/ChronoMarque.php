<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChronoMarque extends Model
{
    protected $table = 'chrono_marques';

    protected $fillable = ['libelle', 'ordre', 'actif'];

    protected function casts(): array
    {
        return [
            'actif' => 'boolean',
        ];
    }

    public function options(): HasMany
    {
        return $this->hasMany(ChronoMarqueOption::class, 'chrono_marque_id');
    }
}
