<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MaterielControle extends Model
{
    /** @use HasFactory<\Database\Factories\MaterielControleFactory> */
    use HasFactory;

    protected $table = 'materiels_controle';

    public const UPDATED_AT = null;

    protected $fillable = [
        'code_amh',
        'designation',
        'categorie',
        'actif',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'actif' => 'boolean',
        ];
    }
}
