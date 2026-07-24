<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReponseQuestion extends Model
{
    /** @use HasFactory<\Database\Factories\ReponseQuestionFactory> */
    use HasFactory;

    protected $table = 'reponses_questions';

    public const UPDATED_AT = null;

    protected $fillable = [
        'intervention_id',
        'question_id',
        'reponse_ok_nok',
        'reponse_valeur',
        'reponse_texte',
        'observation',
    ];

    protected function casts(): array
    {
        return [
            'reponse_ok_nok' => 'boolean',
            'reponse_valeur' => 'decimal:2',
        ];
    }

    public function intervention(): BelongsTo
    {
        return $this->belongsTo(Intervention::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(QuestionControle::class, 'question_id');
    }
}
