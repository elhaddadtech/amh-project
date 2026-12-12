<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuestionControle extends Model
{
    /** @use HasFactory<\Database\Factories\QuestionControleFactory> */
    use HasFactory;

    protected $table = 'questions_controle';

    protected $fillable = [
        'categorie',
        'type',
        'question_text',
        'type_reponse',
        'options_select',
        'seuil_vai',
        'seuil_vp',
        'ordre',
        'obligatoire',
        'actif',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'options_select' => 'array',
            'seuil_vai' => 'decimal:2',
            'seuil_vp' => 'decimal:2',
            'ordre' => 'integer',
            'obligatoire' => 'boolean',
            'actif' => 'boolean',
        ];
    }

    public function reponses(): HasMany
    {
        return $this->hasMany(ReponseQuestion::class, 'question_id');
    }
}
