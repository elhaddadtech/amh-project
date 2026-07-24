<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CauseRejet extends Model
{
    /** @use HasFactory<\Database\Factories\CauseRejetFactory> */
    use HasFactory;

    protected $table = 'causes_rejet';

    public $timestamps = false;

    protected $fillable = [
        'code',
        'libelle',
        'description',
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
