<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Intervention extends Model
{
    /** @use HasFactory<\Database\Factories\InterventionFactory> */
    use HasFactory;

    protected $fillable = [
        'demande_id',
        'phase',
        'type_intervention',
        'technicien_id',
        'created_by',
        'date_intervention',
        'heure_debut',
        'heure_fin',
        'temperature_controle',
        'lieu_controle',
        'observations_generales',
        'metadata_vai',
    ];

    protected function casts(): array
    {
        return [
            'phase' => 'integer',
            'date_intervention' => 'date',
            'temperature_controle' => 'decimal:2',
            'metadata_vai' => 'array',
            'reports_cache' => 'array',
        ];
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(Demande::class);
    }

    public function technicien(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technicien_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function conditionsPrealable(): HasOne
    {
        return $this->hasOne(ConditionsPrealable::class);
    }

    public function plombagesControle(): HasOne
    {
        return $this->hasOne(PlombagesControle::class);
    }

    public function controleDisque(): HasOne
    {
        return $this->hasOne(ControleDisque::class);
    }

    public function essaisMetrologique(): HasOne
    {
        return $this->hasOne(EssaisMetrologique::class);
    }

    public function lwkHistoriques(): HasMany
    {
        return $this->hasMany(EssaisLwkHistorique::class)->orderBy('tentative');
    }

    public function test1000m(): HasOne
    {
        return $this->hasOne(Test1000m::class);
    }

    public function reponsesQuestions(): HasMany
    {
        return $this->hasMany(ReponseQuestion::class);
    }

    public function photosVehicule(): HasMany
    {
        return $this->hasMany(PhotoVehicule::class);
    }

    /**
     * Non-conformité bloquante : NOK explicite sur contrôle obligatoire (questions obligatoires,
     * conditions d’essai, conformités disque / test 1000m / activité, compatibilité métrologique, plombages).
     */
    public function hasBlockingNonConformity(): bool
    {
        $this->loadMissing([
            'conditionsPrealable',
            'plombagesControle',
            'controleDisque',
            'essaisMetrologique',
            'test1000m',
            'reponsesQuestions.question',
        ]);

        $cp = $this->conditionsPrealable;
        if ($cp !== null) {
            if ($cp->vehicule_a_vide === false || $cp->vehicule_en_bon_etat === false) {
                return true;
            }
        }

        foreach ($this->reponsesQuestions as $rep) {
            $q = $rep->question;
            if ($q === null) {
                continue;
            }
            $oblig = (bool) ($q->obligatoire ?? true);
            if ($oblig && $rep->reponse_ok_nok === false) {
                return true;
            }
        }

        $pl = $this->plombagesControle;
        if ($pl !== null) {
            foreach (['plombage_tachygraphe', 'plombage_capteur', 'plombage_connexions', 'plaque_installation_presente', 'plaque_installation_plombee'] as $k) {
                if ($pl->{$k} === false) {
                    return true;
                }
            }
        }

        $cd = $this->controleDisque;
        if ($cd !== null) {
            if ($cd->horloge_conforme === false || $cd->distance_conforme === false) {
                return true;
            }
            $tests = $cd->tests_activite;
            if (is_array($tests)) {
                foreach ($tests as $row) {
                    if (is_array($row) && array_key_exists('conforme', $row) && $row['conforme'] === false) {
                        return true;
                    }
                }
            }
        }

        $em = $this->essaisMetrologique;
        if ($em !== null && $em->compatible_etalonnage === false) {
            return true;
        }

        $t1 = $this->test1000m;
        if ($t1 !== null && $t1->conforme === false) {
            return true;
        }

        return false;
    }
}
