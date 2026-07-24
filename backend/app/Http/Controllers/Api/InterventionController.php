<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DemandeResource;
use App\Http\Resources\InterventionResource;
use App\Models\ConditionsPrealable;
use App\Models\ControleDisque;
use App\Models\Demande;
use App\Models\EssaisMetrologique;
use App\Models\HistoriqueDemande;
use App\Models\Intervention;
use App\Models\PlombagesControle;
use App\Models\QuestionControle;
use App\Models\ReponseQuestion;
use App\Models\RejetDemande;
use App\Models\Test1000m;
use App\Services\DemandeDefaultConversationSyncService;
use App\Services\InterventionReportCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class InterventionController extends Controller
{
    public function show(Request $request, Intervention $intervention): InterventionResource
    {
        $this->authorize('view', $intervention);

        $intervention->load($this->interventionRelations());

        return new InterventionResource($intervention);
    }

    public function update(Request $request, Intervention $intervention): InterventionResource|JsonResponse
    {
        $intervention->loadMissing('demande');
        $user = $request->user();
        $narrowRtcReponsesOnly = $user !== null
            && $user->hasRole(['rts', 'sous_rts'])
            && ! $user->hasRole(['admin', 'dv', 'installateur', 'verificateur']);

        if ($narrowRtcReponsesOnly) {
            $this->authorize('attachRtcAuditReponses', $intervention);
        } else {
            $this->authorize('update', $intervention);
        }

        $hasMetadataVaiColumn = Schema::hasColumn('interventions', 'metadata_vai');

        $rules = [
            'date_intervention' => ['sometimes', 'date'],
            'heure_debut' => ['nullable', 'date_format:H:i'],
            'heure_fin' => ['nullable', 'date_format:H:i'],
            'temperature_controle' => ['nullable', 'numeric'],
            'lieu_controle' => ['nullable', 'in:piste,center'],
            'observations_generales' => ['nullable', 'string'],
            'conditions_prealable' => ['nullable', 'array'],
            'conditions_prealable.vehicule_a_vide' => ['nullable', 'boolean'],
            'conditions_prealable.vehicule_en_bon_etat' => ['nullable', 'boolean'],
            'conditions_prealable.pression_ag' => ['nullable', 'numeric'],
            'conditions_prealable.pression_ad' => ['nullable', 'numeric'],
            'conditions_prealable.pression_arg' => ['nullable', 'numeric'],
            'conditions_prealable.pression_ard' => ['nullable', 'numeric'],
            'conditions_prealable.ptac_kg' => ['nullable', 'numeric', 'min:0'],
            'conditions_prealable.usure_ag' => ['nullable', 'numeric'],
            'conditions_prealable.usure_ad' => ['nullable', 'numeric'],
            'conditions_prealable.usure_arg' => ['nullable', 'numeric'],
            'conditions_prealable.usure_ard' => ['nullable', 'numeric'],
            'conditions_prealable.usure_pneus' => ['nullable', 'array'],
            'conditions_prealable.usure_pneus.g' => ['nullable', 'array', 'size:8'],
            'conditions_prealable.usure_pneus.g.*' => ['nullable', 'numeric'],
            'conditions_prealable.usure_pneus.d' => ['nullable', 'array', 'size:8'],
            'conditions_prealable.usure_pneus.d.*' => ['nullable', 'numeric'],
            'conditions_prealable.marque_pneu' => ['nullable', 'string', 'max:50'],
            'conditions_prealable.reference_pneu' => ['nullable', 'string', 'max:50'],
            'plombages_controle' => ['nullable', 'array'],
            'plombages_controle.plombage_tachygraphe' => ['nullable', 'boolean'],
            'plombages_controle.plombage_capteur' => ['nullable', 'boolean'],
            'plombages_controle.plombage_connexions' => ['nullable', 'boolean'],
            'plombages_controle.plaque_installation_presente' => ['nullable', 'boolean'],
            'plombages_controle.plaque_installation_plombee' => ['nullable', 'boolean'],
            'plombages_controle.observations' => ['nullable', 'string'],
            'controle_disque' => ['nullable', 'array'],
            'controle_disque.kilometrage_avant' => ['nullable', 'numeric', 'min:0'],
            'controle_disque.kilometrage_apres' => ['nullable', 'numeric', 'min:0'],
            'controle_disque.distance_parcourue' => ['nullable', 'numeric', 'min:0'],
            'controle_disque.horloge_valeur' => ['nullable', 'numeric'],
            'controle_disque.horloge_valeur_2' => ['nullable', 'numeric'],
            'controle_disque.horloge_conforme' => ['nullable', 'boolean'],
            'controle_disque.distance_valeur' => ['nullable', 'numeric'],
            'controle_disque.distance_conforme' => ['nullable', 'boolean'],
            'controle_disque.tests_activite' => ['nullable', 'array'],
            'essais_metrologique' => ['nullable', 'array'],
            'essais_metrologique.l_ins_mm' => ['nullable', 'numeric'],
            'essais_metrologique.l_cor_mm' => ['nullable', 'numeric'],
            'essais_metrologique.l_moyen_mm' => ['nullable', 'numeric'],
            'essais_metrologique.w1' => ['nullable', 'numeric'],
            'essais_metrologique.w2' => ['nullable', 'numeric'],
            'essais_metrologique.w3' => ['nullable', 'numeric'],
            'essais_metrologique.w_moyen' => ['nullable', 'numeric'],
            'essais_metrologique.k_ins' => ['nullable', 'numeric'],
            'essais_metrologique.k_cor' => ['nullable', 'numeric'],
            'essais_metrologique.compatible_etalonnage' => ['nullable', 'boolean'],
            'essais_metrologique.refus_incompatibilite' => ['nullable', 'string'],
            'test_1000m' => ['nullable', 'array'],
            'test_1000m.vitesse_banc_kmh' => ['nullable', 'numeric'],
            'test_1000m.vitesse_chrono_kmh' => ['nullable', 'numeric'],
            'test_1000m.ecart_vitesse_kmh' => ['nullable', 'numeric'],
            'test_1000m.distance_banc_m' => ['nullable', 'numeric'],
            'test_1000m.distance_chrono_m' => ['nullable', 'numeric'],
            'test_1000m.ecart_distance_pct' => ['nullable', 'numeric'],
            'test_1000m.conforme' => ['nullable', 'boolean'],
            'reponses_questions' => ['nullable', 'array'],
            'reponses_questions.*.question_id' => ['required', 'exists:questions_controle,id'],
            'reponses_questions.*.reponse_ok_nok' => ['nullable', 'boolean'],
            'reponses_questions.*.reponse_valeur' => ['nullable', 'numeric'],
            'reponses_questions.*.reponse_texte' => ['nullable', 'string'],
            'reponses_questions.*.observation' => ['nullable', 'string'],
        ];

        if ($hasMetadataVaiColumn) {
            $rules = array_merge($rules, [
                'metadata_vai' => ['nullable', 'array'],
                'metadata_vai.conflit_interet' => ['nullable', 'boolean'],
                'metadata_vai.conflit_observation' => ['nullable', 'string'],
                'metadata_vai.depose_echange_standard' => ['nullable', 'boolean'],
                'metadata_vai.voltage' => ['nullable', 'string', 'in:12V,24V'],
                'metadata_vai.equipements_codes' => ['nullable', 'array'],
                'metadata_vai.equipements_codes.*' => ['string'],
                'metadata_vai.inspection_sous_accreditation' => ['nullable', 'boolean'],
                'metadata_vai.horloge_ecart' => ['nullable', 'numeric'],
                'metadata_vai.distance_ecart' => ['nullable', 'numeric'],
                'metadata_vai.metrologie_l' => ['nullable', 'numeric'],
                'metadata_vai.controle_disque_horloge_ecart' => ['nullable', 'numeric'],
                'metadata_vai.controle_disque_distance_ecart' => ['nullable', 'numeric'],
                'metadata_vai.installation_l_mm' => ['nullable', 'numeric'],
            ]);
        }

        $this->normalizeControleDisqueKilometrageRequest($request);

        $data = $request->validate($rules);

        if (($guard = $this->guardRtcOnlyInterventionPayload($narrowRtcReponsesOnly, $request, $data)) !== null) {
            return $guard;
        }

        $intervention->loadMissing([
            'demande.demandeType',
            'conditionsPrealable',
            'plombagesControle',
            'controleDisque',
            'essaisMetrologique',
            'test1000m',
        ]);

        $this->normalizeVpVerifierMetrologyPayload($intervention, $data);

        $isAdministrativeCorrection = $user !== null && $user->hasRole(['admin', 'dv']);
        $beforeAdministrativeSnapshot = $isAdministrativeCorrection
            ? $this->captureInterventionPayloadSnapshot($intervention, $data)
            : [];

        DB::transaction(function () use ($intervention, $data) {
            $scalarKeys = [
                'date_intervention', 'heure_debut', 'heure_fin', 'temperature_controle',
                'lieu_controle', 'observations_generales',
            ];

            if (Schema::hasColumn('interventions', 'metadata_vai')) {
                $scalarKeys[] = 'metadata_vai';
            }

            $scalar = array_intersect_key($data, array_flip($scalarKeys));
            if ($scalar !== []) {
                $intervention->update($scalar);
            }

            if (! empty($data['conditions_prealable'])) {
                ConditionsPrealable::query()->updateOrCreate(
                    ['intervention_id' => $intervention->id],
                    $data['conditions_prealable'],
                );
            }

            if (! empty($data['plombages_controle'])) {
                PlombagesControle::query()->updateOrCreate(
                    ['intervention_id' => $intervention->id],
                    $data['plombages_controle'],
                );
            }

            if (array_key_exists('controle_disque', $data) && $data['controle_disque'] !== null) {
                ControleDisque::query()->updateOrCreate(
                    ['intervention_id' => $intervention->id],
                    $data['controle_disque'],
                );
            }

            if (! empty($data['essais_metrologique'])) {
                EssaisMetrologique::query()->updateOrCreate(
                    ['intervention_id' => $intervention->id],
                    $data['essais_metrologique'],
                );
            }

            if (! empty($data['test_1000m'])) {
                $test1000 = $data['test_1000m'];
                if (
                    isset($test1000['vitesse_banc_kmh'], $test1000['vitesse_chrono_kmh'])
                    && is_numeric($test1000['vitesse_banc_kmh'])
                    && is_numeric($test1000['vitesse_chrono_kmh'])
                ) {
                    $data['test_1000m']['ecart_vitesse_kmh'] = round(
                        (float) $test1000['vitesse_chrono_kmh'] - (float) $test1000['vitesse_banc_kmh'],
                        2,
                    );
                }

                Test1000m::query()->updateOrCreate(
                    ['intervention_id' => $intervention->id],
                    $data['test_1000m'],
                );
            }

            if (! empty($data['reponses_questions'])) {
                foreach ($data['reponses_questions'] as $row) {
                    ReponseQuestion::query()->updateOrCreate(
                        [
                            'intervention_id' => $intervention->id,
                            'question_id' => $row['question_id'],
                        ],
                        [
                            'reponse_ok_nok' => $row['reponse_ok_nok'] ?? null,
                            'reponse_valeur' => $row['reponse_valeur'] ?? null,
                            'reponse_texte' => $row['reponse_texte'] ?? null,
                            'observation' => $row['observation'] ?? null,
                        ],
                    );
                }
            }
        });

        $intervention->refresh();
        $intervention->loadMissing('demande');

        if ($isAdministrativeCorrection && $intervention->demande !== null) {
            $intervention->loadMissing([
                'conditionsPrealable',
                'plombagesControle',
                'controleDisque',
                'essaisMetrologique',
                'test1000m',
            ]);
            $afterAdministrativeSnapshot = $this->captureInterventionPayloadSnapshot($intervention, $data);
            $changes = $this->diffInterventionPayloadSnapshots($beforeAdministrativeSnapshot, $afterAdministrativeSnapshot);
            if ($changes !== []) {
                $this->recordAdministrativeInterventionHistory($intervention, $request, $changes);
            }
        }

        $cacheService = app(InterventionReportCacheService::class);
        if ($intervention->demande !== null) {
            $cacheService->invalidateDemande($intervention->demande);
        } else {
            $cacheService->invalidate($intervention);
        }

        $intervention->load($this->interventionRelations());

        return new InterventionResource($intervention->fresh()->load($this->interventionRelations()));
    }

    private function normalizeVpVerifierMetrologyPayload(Intervention $intervention, array &$data): void
    {
        if ($intervention->type_intervention !== 'vp') {
            return;
        }

        if (! array_key_exists('essais_metrologique', $data) || ! is_array($data['essais_metrologique'])) {
            return;
        }

        /*
         * VP has only one verifier-side K value. Some older admin edits sent the
         * visible "k" field as k_ins while reports read k_cor, so keep k_cor as
         * the authoritative value for VP whenever that visible field is posted.
         */
        if (array_key_exists('k_ins', $data['essais_metrologique'])) {
            $data['essais_metrologique']['k_cor'] = $data['essais_metrologique']['k_ins'];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function captureInterventionPayloadSnapshot(Intervention $intervention, array $data): array
    {
        $snapshot = [];

        foreach ([
            'date_intervention',
            'heure_debut',
            'heure_fin',
            'temperature_controle',
            'lieu_controle',
            'observations_generales',
            'metadata_vai',
        ] as $field) {
            if (array_key_exists($field, $data)) {
                $snapshot[$field] = $this->normalizeHistoryValue($intervention->{$field});
            }
        }

        $relationMap = [
            'conditions_prealable' => 'conditionsPrealable',
            'plombages_controle' => 'plombagesControle',
            'controle_disque' => 'controleDisque',
            'essais_metrologique' => 'essaisMetrologique',
            'test_1000m' => 'test1000m',
        ];

        foreach ($relationMap as $payloadKey => $relationName) {
            if (! array_key_exists($payloadKey, $data) || ! is_array($data[$payloadKey])) {
                continue;
            }

            $related = $intervention->{$relationName};
            foreach (array_keys($data[$payloadKey]) as $field) {
                $snapshot[$payloadKey.'.'.$field] = $this->normalizeHistoryValue(
                    $related !== null ? $related->{$field} : null,
                );
            }
        }

        if (array_key_exists('reponses_questions', $data) && is_array($data['reponses_questions'])) {
            $intervention->loadMissing('reponsesQuestions');
            foreach ($data['reponses_questions'] as $row) {
                $questionId = (int) ($row['question_id'] ?? 0);
                if ($questionId <= 0) {
                    continue;
                }
                $current = $intervention->reponsesQuestions->first(
                    fn ($answer) => (int) $answer->question_id === $questionId,
                );
                foreach (['reponse_ok_nok', 'reponse_valeur', 'reponse_texte', 'observation'] as $field) {
                    if (array_key_exists($field, $row)) {
                        $snapshot['reponses_questions.'.$questionId.'.'.$field] = $this->normalizeHistoryValue(
                            $current !== null ? $current->{$field} : null,
                        );
                    }
                }
            }
        }

        return $snapshot;
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array<string, array{old: mixed, new: mixed}>
     */
    private function diffInterventionPayloadSnapshots(array $before, array $after): array
    {
        $changes = [];
        foreach (array_unique(array_merge(array_keys($before), array_keys($after))) as $field) {
            $old = $before[$field] ?? null;
            $new = $after[$field] ?? null;
            if ($old !== $new) {
                $changes[$field] = ['old' => $old, 'new' => $new];
            }
        }

        return $changes;
    }

    /**
     * @param  array<string, array{old: mixed, new: mixed}>  $changes
     */
    private function recordAdministrativeInterventionHistory(Intervention $intervention, Request $request, array $changes): void
    {
        $parts = [];
        foreach ($changes as $field => $change) {
            $parts[] = $field.': '.$this->historyValueToString($change['old']).' -> '.$this->historyValueToString($change['new']);
        }

        $commentaire = sprintf(
            'Correction admin intervention #%d (%s phase %d): %s',
            (int) $intervention->id,
            (string) $intervention->type_intervention,
            (int) $intervention->phase,
            implode('; ', $parts),
        );

        if (strlen($commentaire) > 60000) {
            $commentaire = substr($commentaire, 0, 59980).'...';
        }

        HistoriqueDemande::query()->create([
            'demande_id' => $intervention->demande_id,
            'ancien_statut' => null,
            'nouveau_statut' => null,
            'utilisateur_id' => $request->user()?->id,
            'commentaire' => $commentaire,
        ]);
    }

    private function normalizeHistoryValue(mixed $value): mixed
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_int($value) || is_float($value) || (is_string($value) && is_numeric($value))) {
            $normalized = rtrim(rtrim(number_format((float) $value, 6, '.', ''), '0'), '.');

            return $normalized === '-0' ? '0' : $normalized;
        }

        if (is_array($value) || is_object($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        if (is_string($value)) {
            return trim($value);
        }

        return $value;
    }

    private function historyValueToString(mixed $value): string
    {
        if ($value === null || $value === '') {
            return 'null';
        }

        return (string) $value;
    }

    public function terminer(Request $request, Intervention $intervention): JsonResponse
    {
        $this->authorize('terminer', $intervention);

        $intervention->loadMissing('demande');
        if (in_array($intervention->type_intervention, ['vai', 'vp'], true) && Schema::hasColumn('interventions', 'metadata_vai')) {
            $meta = is_array($intervention->metadata_vai) ? $intervention->metadata_vai : [];
            $normalizeVoltage = static function (?string $raw): string {
                return strtoupper(str_replace(' ', '', trim((string) ($raw ?? ''))));
            };
            $rawVoltage = $normalizeVoltage(isset($meta['voltage']) ? (string) $meta['voltage'] : '');
            $voltageOk = in_array($rawVoltage, ['12', '12V', '24', '24V'], true);
            if (! $voltageOk && $intervention->demande !== null) {
                $intervention->demande->loadMissing('chronotachygraphe');
                $fallback = $intervention->demande->chronotachygraphe?->voltage;
                $rawVoltage = $normalizeVoltage($fallback !== null ? (string) $fallback : '');
                $voltageOk = in_array($rawVoltage, ['12', '12V', '24', '24V'], true);
            }
            if (! $voltageOk) {
                return response()->json([
                    'message' => "Impossible de terminer l'intervention : renseignez le voltage (12V ou 24V).",
                    'errors' => [
                        'metadata_vai.voltage' => ['Le voltage est obligatoire pour terminer la vérification.'],
                    ],
                ], 422);
            }
        }

        /** @var Demande $demande */
        $demande = $intervention->demande;

        if (! $demande) {
            return response()->json(['message' => 'Demande introuvable.'], 422);
        }

        $old = $demande->statut;
        if (in_array($demande->statut, ['en_cours', 'en_attente_affectation'], true)) {
            $demande->statut = 'terminee_technicien';
            $demande->save();

            HistoriqueDemande::query()->create([
                'demande_id' => $demande->id,
                'ancien_statut' => $old,
                'nouveau_statut' => $demande->statut,
                'utilisateur_id' => $request->user()->id,
                'commentaire' => 'Intervention terminée (phase '.$intervention->phase.')',
            ]);

            app(DemandeDefaultConversationSyncService::class)->syncForDemande($demande);
        }

        return response()->json([
            'message' => 'Intervention terminée.',
            'demande_id' => $demande->id,
            'statut' => $demande->statut,
        ]);
    }

    public function rejeterDemande(Request $request, Intervention $intervention): JsonResponse|DemandeResource
    {
        $this->authorize('rejeterDemande', $intervention);

        $data = $request->validate([
            'description' => ['required', 'string', 'min:1'],
        ]);

        $intervention->refresh();
        $intervention->loadMissing('demande');
        /** @var Demande|null $demande */
        $demande = $intervention->demande;
        if ($demande === null) {
            return response()->json(['message' => 'Demande introuvable.'], 422);
        }

        if (! in_array($demande->statut, ['en_cours', 'en_attente_affectation'], true)) {
            return response()->json(['message' => 'Cette demande ne peut plus être rejetée depuis le terrain.'], 422);
        }

        if (! $intervention->hasBlockingNonConformity()) {
            return response()->json([
                'message' => 'Aucune non-conformité bloquante détectée. Indiquez NOK / Non conforme sur un contrôle obligatoire, ou terminez l’intervention normalement.',
            ], 422);
        }

        $photoError = $this->validateNonConformRejetPhotos($intervention);
        if ($photoError !== null) {
            return response()->json(['message' => $photoError], 422);
        }

        $result = DB::transaction(function () use ($request, $intervention, $demande, $data) {
            $old = $demande->statut;
            $demande->statut = 'rejetee';
            $demande->rejet_categorie = 'non_conforme';
            $demande->assigned_to = null;
            $demande->save();

            RejetDemande::query()->create([
                'demande_id' => $demande->id,
                'workflow_affectation_id' => null,
                'cause_id' => null,
                'description' => $data['description'],
                'commentaire_rejeteur' => null,
                'peut_etre_ressoumis' => false,
                'rejete_par' => $request->user()->id,
            ]);

            HistoriqueDemande::query()->create([
                'demande_id' => $demande->id,
                'ancien_statut' => $old,
                'nouveau_statut' => $demande->statut,
                'utilisateur_id' => $request->user()->id,
                'commentaire' => 'Rejet pour non-conformité (terrain, intervention '.$intervention->id.')',
            ]);

            $demande->load(['demandeType', 'client', 'vehicule', 'chronotachygraphe', 'creator', 'assignedUser']);

            return new DemandeResource($demande->fresh());
        });

        app(DemandeDefaultConversationSyncService::class)->syncForDemande($demande->fresh());

        return $result;
    }

    private function guardRtcOnlyInterventionPayload(bool $narrowRtcReponsesOnly, Request $request, array $data): ?JsonResponse
    {
        if (! $narrowRtcReponsesOnly) {
            return null;
        }

        $inputKeys = array_keys($request->all());
        sort($inputKeys);
        if ($inputKeys !== ['reponses_questions']) {
            return response()->json([
                'message' => 'Seules les réponses questionnaire RTC peuvent être enregistrées depuis ce rôle.',
            ], 422);
        }

        $rows = $data['reponses_questions'] ?? [];
        if (! is_array($rows) || $rows === []) {
            return response()->json(['message' => 'La liste des réponses RTC est vide.'], 422);
        }

        $ids = array_values(array_unique(array_map(static fn ($row): int => (int) ($row['question_id'] ?? 0), $rows)));
        if (in_array(0, $ids, true)) {
            return response()->json(['message' => 'Question RTC invalide (identifiant manquant).'], 422);
        }

        foreach ($rows as $row) {
            if (! array_key_exists('reponse_ok_nok', $row) || ! is_bool($row['reponse_ok_nok'])) {
                return response()->json([
                    'message' => 'Chaque réponse RTC doit indiquer conforme (true) ou non conforme (false).',
                ], 422);
            }
        }

        $rtcCount = QuestionControle::query()->where('categorie', 'RTC')->whereIn('id', $ids)->count();

        return $rtcCount !== count($ids)
            ? response()->json(['message' => 'Certaines questions ne sont pas de catégorie RTC.'], 422)
            : null;
    }

    /**
     * Colonnes integer (compteur km) : accepte décimales / virgule côté client, arrondi avant validation.
     */
    private function normalizeControleDisqueKilometrageRequest(Request $request): void
    {
        if (! $request->has('controle_disque')) {
            return;
        }

        $cd = $request->input('controle_disque');
        if (! is_array($cd)) {
            return;
        }

        foreach (['kilometrage_avant', 'kilometrage_apres', 'distance_parcourue'] as $field) {
            if (! array_key_exists($field, $cd)) {
                continue;
            }
            $value = $cd[$field];
            if ($value === null || $value === '') {
                continue;
            }
            $cd[$field] = $this->normalizeKilometrageDecimal($value);
        }

        $request->merge(['controle_disque' => $cd]);
    }

    private function normalizeKilometrageDecimal(mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return $value;
        }

        $normalized = is_string($value) ? str_replace(',', '.', trim($value)) : $value;
        if (! is_numeric($normalized)) {
            return $value;
        }

        return round(max(0, (float) $normalized), 2);
    }

    /**
     * Rejet terrain : photos véhicule (min. 2) + photos motif (min. 1) obligatoires.
     */
    private function validateNonConformRejetPhotos(Intervention $intervention): ?string
    {
        $intervention->loadMissing('photosVehicule');

        $photos = $intervention->photosVehicule;
        $vehiculeCount = $photos->where('type_photo', 'vehicule')->count();
        $motifCount = $photos->where('type_photo', 'motif_non_conformite')->count();

        $missing = [];
        if ($vehiculeCount < 2) {
            $missing[] = 'photo(s) du véhicule (minimum 2)';
        }
        if ($motifCount < 1) {
            $missing[] = 'photo(s) du motif (minimum 1)';
        }

        if ($missing === []) {
            return null;
        }

        return 'Rejet impossible : importez '.implode(' et ', $missing).' avant de saisir le motif.';
    }

    /**
     * @return list<string>
     */
    private function interventionRelations(): array
    {
        return [
            'demande.demandeType',
            'technicien',
            'conditionsPrealable',
            'plombagesControle',
            'controleDisque',
            'essaisMetrologique',
            'test1000m',
            'reponsesQuestions.question',
            'photosVehicule.prisePar',
        ];
    }
}
