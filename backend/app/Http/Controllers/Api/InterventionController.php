<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DemandeResource;
use App\Http\Resources\InterventionResource;
use App\Models\AppSetting;
use App\Models\ConditionsPrealable;
use App\Models\ControleDisque;
use App\Models\Demande;
use App\Models\EssaisLwkHistorique;
use App\Models\EssaisMetrologique;
use App\Models\HistoriqueDemande;
use App\Models\Intervention;
use App\Models\PlombagesControle;
use App\Models\QuestionControle;
use App\Models\RejetDemande;
use App\Models\ReponseQuestion;
use App\Models\Test1000m;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\WorkflowAffectation;
use App\Services\DemandeDefaultConversationSyncService;
use App\Services\InterventionReportCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class InterventionController extends Controller {
  public function show(Request $request, Intervention $intervention): InterventionResource {
    $this->authorize('view', $intervention);

    $intervention->load($this->interventionRelations());

    return new InterventionResource($intervention);
  }

  public function update(Request $request, Intervention $intervention): InterventionResource | JsonResponse {
    $intervention->loadMissing('demande');
    $user                  = $request->user();
    $narrowRtcReponsesOnly = $user !== null
    && $user->hasRole(['rts', 'sous_rts'])
    && !$user->hasRole(['admin', 'dv', 'installateur', 'verificateur']);

    if ($narrowRtcReponsesOnly) {
      $this->authorize('attachRtcAuditReponses', $intervention);
    } else {
      $this->authorize('update', $intervention);
    }

    $hasMetadataVaiColumn = Schema::hasColumn('interventions', 'metadata_vai');

    $rules = [
      'date_intervention'                               => ['sometimes', 'date'],
      'heure_debut'                                     => ['nullable', 'date_format:H:i'],
      'heure_fin'                                       => ['nullable', 'date_format:H:i'],
      'temperature_controle'                            => ['nullable', 'numeric'],
      'lieu_controle'                                   => ['nullable', 'in:piste,center'],
      'observations_generales'                          => ['nullable', 'string'],
      'conditions_prealable'                            => ['nullable', 'array'],
      'conditions_prealable.vehicule_a_vide'            => ['nullable', 'boolean'],
      'conditions_prealable.vehicule_en_bon_etat'       => ['nullable', 'boolean'],
      'conditions_prealable.pression_ag'                => ['nullable', 'numeric'],
      'conditions_prealable.pression_ad'                => ['nullable', 'numeric'],
      'conditions_prealable.pression_arg'               => ['nullable', 'numeric'],
      'conditions_prealable.pression_ard'               => ['nullable', 'numeric'],
      'conditions_prealable.ptac_kg'                    => ['nullable', 'numeric', 'min:0'],
      'conditions_prealable.usure_ag'                   => ['nullable', 'numeric'],
      'conditions_prealable.usure_ad'                   => ['nullable', 'numeric'],
      'conditions_prealable.usure_arg'                  => ['nullable', 'numeric'],
      'conditions_prealable.usure_ard'                  => ['nullable', 'numeric'],
      'conditions_prealable.usure_pneus'                => ['nullable', 'array'],
      'conditions_prealable.usure_pneus.g'              => ['nullable', 'array', 'size:8'],
      'conditions_prealable.usure_pneus.g.*'            => ['nullable', 'numeric'],
      'conditions_prealable.usure_pneus.d'              => ['nullable', 'array', 'size:8'],
      'conditions_prealable.usure_pneus.d.*'            => ['nullable', 'numeric'],
      'conditions_prealable.marque_pneu'                => ['nullable', 'string', 'max:50'],
      'conditions_prealable.reference_pneu'             => ['nullable', 'string', 'max:50'],
      'plombages_controle'                              => ['nullable', 'array'],
      'plombages_controle.plombage_tachygraphe'         => ['nullable', 'boolean'],
      'plombages_controle.plombage_capteur'             => ['nullable', 'boolean'],
      'plombages_controle.plombage_connexions'          => ['nullable', 'boolean'],
      'plombages_controle.plaque_installation_presente' => ['nullable', 'boolean'],
      'plombages_controle.plaque_installation_plombee'  => ['nullable', 'boolean'],
      'plombages_controle.observations'                 => ['nullable', 'string'],
      'controle_disque'                                 => ['nullable', 'array'],
      'controle_disque.kilometrage_avant'               => ['nullable', 'numeric', 'min:0'],
      'controle_disque.kilometrage_apres'               => ['nullable', 'numeric', 'min:0'],
      'controle_disque.distance_parcourue'              => ['nullable', 'numeric', 'min:0'],
      'controle_disque.horloge_valeur'                  => ['nullable', 'numeric'],
      'controle_disque.horloge_valeur_2'                => ['nullable', 'numeric'],
      'controle_disque.horloge_conforme'                => ['nullable', 'boolean'],
      'controle_disque.distance_valeur'                 => ['nullable', 'numeric'],
      'controle_disque.distance_conforme'               => ['nullable', 'boolean'],
      'controle_disque.tests_activite'                  => ['nullable', 'array'],
      'essais_metrologique'                             => ['nullable', 'array'],
      'essais_metrologique.l_ins_mm'                    => ['nullable', 'numeric'],
      'essais_metrologique.l_cor_mm'                    => ['nullable', 'numeric'],
      'essais_metrologique.l_moyen_mm'                  => ['nullable', 'numeric'],
      'essais_metrologique.w1'                          => ['nullable', 'numeric'],
      'essais_metrologique.w2'                          => ['nullable', 'numeric'],
      'essais_metrologique.w3'                          => ['nullable', 'numeric'],
      'essais_metrologique.w_moyen'                     => ['nullable', 'numeric'],
      'essais_metrologique.k_ins'                       => ['nullable', 'numeric'],
      'essais_metrologique.k_cor'                       => ['nullable', 'numeric'],
      'essais_metrologique.compatible_etalonnage'       => ['nullable', 'boolean'],
      'essais_metrologique.refus_incompatibilite'       => ['nullable', 'string'],
      'test_1000m'                                      => ['nullable', 'array'],
      'test_1000m.vitesse_banc_kmh'                     => ['nullable', 'numeric'],
      'test_1000m.vitesse_chrono_kmh'                   => ['nullable', 'numeric'],
      'test_1000m.ecart_vitesse_kmh'                    => ['nullable', 'numeric'],
      'test_1000m.distance_banc_m'                      => ['nullable', 'numeric'],
      'test_1000m.distance_chrono_m'                    => ['nullable', 'numeric'],
      'test_1000m.ecart_distance_pct'                   => ['nullable', 'numeric'],
      'test_1000m.conforme'                             => ['nullable', 'boolean'],
      'reponses_questions'                              => ['nullable', 'array'],
      'reponses_questions.*.question_id'                => ['required', 'exists:questions_controle,id'],
      'reponses_questions.*.reponse_ok_nok'             => ['nullable', 'boolean'],
      'reponses_questions.*.reponse_valeur'             => ['nullable', 'numeric'],
      'reponses_questions.*.reponse_texte'              => ['nullable', 'string'],
      'reponses_questions.*.observation'                => ['nullable', 'string'],
    ];

    if ($hasMetadataVaiColumn) {
      $rules = array_merge($rules, [
        'metadata_vai'                                => ['nullable', 'array'],
        'metadata_vai.conflit_interet'                => ['nullable', 'boolean'],
        'metadata_vai.conflit_observation'            => ['nullable', 'string'],
        'metadata_vai.depose_echange_standard'        => ['nullable', 'boolean'],
        'metadata_vai.voltage'                        => ['nullable', 'string', 'in:12V,24V'],
        'metadata_vai.equipements_codes'              => ['nullable', 'array'],
        'metadata_vai.equipements_codes.*'            => ['string'],
        'metadata_vai.inspection_sous_accreditation'  => ['nullable', 'boolean'],
        'metadata_vai.horloge_ecart'                  => ['nullable', 'numeric'],
        'metadata_vai.distance_ecart'                 => ['nullable', 'numeric'],
        'metadata_vai.metrologie_l'                   => ['nullable', 'numeric'],
        'metadata_vai.controle_disque_horloge_ecart'  => ['nullable', 'numeric'],
        'metadata_vai.controle_disque_distance_ecart' => ['nullable', 'numeric'],
        'metadata_vai.installation_l_mm'              => ['nullable', 'numeric'],
      ]);
    }

    $this->normalizeControleDisqueKilometrageRequest($request);

    $data = $request->validate($rules);

    if (($guard = $this->guardRtcOnlyInterventionPayload($narrowRtcReponsesOnly, $request, $data)) !== null) {
      return $guard;
    }

    $claimFail = $this->claimDemandeFromSharedQueue($request, $intervention);
    if ($claimFail !== null) {
      return $claimFail;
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

    $isAdministrativeCorrection   = $user !== null && $user->hasRole(['admin', 'dv']);
    $beforeAdministrativeSnapshot = $isAdministrativeCorrection
    ? $this->captureInterventionPayloadSnapshot($intervention, $data)
    : [];

    /* Traçabilité L/W/K : snapshot AVANT écrasement pour les interventions d'installation. */
    $lwkAvant = null;
    if ($intervention->type_intervention === 'installation' && !empty($data['essais_metrologique'])) {
      $intervention->loadMissing('essaisMetrologique');
      $lwkAvant = $this->lwkSnapshot($intervention->essaisMetrologique);
    }

    DB::transaction(function () use ($intervention, $data, $request, $lwkAvant) {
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

      if (!empty($data['conditions_prealable'])) {
        ConditionsPrealable::query()->updateOrCreate(
          ['intervention_id' => $intervention->id],
          $data['conditions_prealable'],
        );
      }

      if (!empty($data['plombages_controle'])) {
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

      if (!empty($data['essais_metrologique'])) {
        EssaisMetrologique::query()->updateOrCreate(
          ['intervention_id' => $intervention->id],
          $data['essais_metrologique'],
        );

        if ($intervention->type_intervention === 'installation') {
          $this->traceLwkHistorique($intervention, $data['essais_metrologique'], $lwkAvant, $request);

          /* Nouvelles valeurs enregistrées : le retraitement L/W/K est consommé. */
          $demandeRel = $intervention->demande;
          if ($demandeRel !== null) {
            $metaDemande = is_array($demandeRel->wizard_metadata) ? $demandeRel->wizard_metadata : [];
            if (!empty($metaDemande['lwk_retraitement_en_cours'])) {
              unset($metaDemande['lwk_retraitement_en_cours']);
              $demandeRel->wizard_metadata = $metaDemande;
              $demandeRel->save();
            }
          }
        }
      }

      if (!empty($data['test_1000m'])) {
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

      if (!empty($data['reponses_questions'])) {
        foreach ($data['reponses_questions'] as $row) {
          ReponseQuestion::query()->updateOrCreate(
            [
              'intervention_id' => $intervention->id,
              'question_id'     => $row['question_id'],
            ],
            [
              'reponse_ok_nok' => $row['reponse_ok_nok'] ?? null,
              'reponse_valeur' => $row['reponse_valeur'] ?? null,
              'reponse_texte'  => $row['reponse_texte'] ?? null,
              'observation'    => $row['observation'] ?? null,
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
      $changes                     = $this->diffInterventionPayloadSnapshots($beforeAdministrativeSnapshot, $afterAdministrativeSnapshot);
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

  /**
   * Clés L/W/K tracées pour les retraitements Installateur.
   *
   * @return list<string>
   */
  private function lwkTrackedKeys(): array {
    return [
      'l_ins_mm', 'l_cor_mm', 'l_moyen_mm',
      'w1', 'w2', 'w3', 'w_moyen', 'w_ins', 'w_cor',
      'k_ins', 'k_cor',
    ];
  }

  /**
   * @return array<string, mixed>|null
   */
  private function lwkSnapshot(?EssaisMetrologique $em): ?array {
    if ($em === null) {
      return null;
    }

    $snapshot = [];
    foreach ($this->lwkTrackedKeys() as $key) {
      $snapshot[$key] = $em->{$key};
    }

    return $snapshot;
  }

  /**
   * Conserve la trace d'un écrasement L/W/K : anciennes valeurs, nouvelles valeurs,
   * auteur et numéro de tentative (1er retraitement = tentative 1).
   * Ne crée une entrée que si au moins une valeur tracée change réellement.
   *
   * @param  array<string, mixed>  $payload
   */
  private function traceLwkHistorique(Intervention $intervention, array $payload, ?array $avant, Request $request): void {
    $nouvelles = $avant ?? [];
    foreach ($this->lwkTrackedKeys() as $key) {
      if (array_key_exists($key, $payload)) {
        $nouvelles[$key] = $payload[$key];
      }
    }

    if ($avant !== null && $avant == $nouvelles) {
      return; // aucune modification effective des valeurs tracées
    }

    $derniereTentative = (int) EssaisLwkHistorique::query()
      ->where('intervention_id', $intervention->id)
      ->max('tentative');

    EssaisLwkHistorique::query()->create([
      'demande_id'      => $intervention->demande_id,
      'intervention_id' => $intervention->id,
      'tentative'       => $derniereTentative + 1,
      'anciennes'       => $avant,
      'nouvelles'       => $nouvelles,
      'modifie_par'     => $request->user()?->id,
    ]);
  }

  private function normalizeVpVerifierMetrologyPayload(Intervention $intervention, array &$data): void {
    if ($intervention->type_intervention !== 'vp') {
      return;
    }

    if (!array_key_exists('essais_metrologique', $data) || !is_array($data['essais_metrologique'])) {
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
  private function captureInterventionPayloadSnapshot(Intervention $intervention, array $data): array {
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
      'plombages_controle'   => 'plombagesControle',
      'controle_disque'      => 'controleDisque',
      'essais_metrologique'  => 'essaisMetrologique',
      'test_1000m'           => 'test1000m',
    ];

    foreach ($relationMap as $payloadKey => $relationName) {
      if (!array_key_exists($payloadKey, $data) || !is_array($data[$payloadKey])) {
        continue;
      }

      $related = $intervention->{$relationName};
      foreach (array_keys($data[$payloadKey]) as $field) {
        $snapshot[$payloadKey . '.' . $field] = $this->normalizeHistoryValue(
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
          fn($answer) => (int) $answer->question_id === $questionId,
        );
        foreach (['reponse_ok_nok', 'reponse_valeur', 'reponse_texte', 'observation'] as $field) {
          if (array_key_exists($field, $row)) {
            $snapshot['reponses_questions.' . $questionId . '.' . $field] = $this->normalizeHistoryValue(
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
  private function diffInterventionPayloadSnapshots(array $before, array $after): array {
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
  private function recordAdministrativeInterventionHistory(Intervention $intervention, Request $request, array $changes): void {
    $parts = [];
    foreach ($changes as $field => $change) {
      $parts[] = $field . ': ' . $this->historyValueToString($change['old']) . ' -> ' . $this->historyValueToString($change['new']);
    }

    $commentaire = sprintf(
      'Correction admin intervention #%d (%s phase %d): %s',
      (int) $intervention->id,
      (string) $intervention->type_intervention,
      (int) $intervention->phase,
      implode('; ', $parts),
    );

    if (strlen($commentaire) > 60000) {
      $commentaire = substr($commentaire, 0, 59980) . '...';
    }

    HistoriqueDemande::query()->create([
      'demande_id'     => $intervention->demande_id,
      'ancien_statut'  => null,
      'nouveau_statut' => null,
      'utilisateur_id' => $request->user()?->id,
      'commentaire'    => $commentaire,
    ]);
  }

  private function normalizeHistoryValue(mixed $value): mixed {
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

  private function historyValueToString(mixed $value): string {
    if ($value === null || $value === '') {
      return 'null';
    }

    return (string) $value;
  }

  /**
   * Renvoi automatique à l'Installateur après TEST 1000 m NON CONFORME
   * (banc à rouleaux 50 km/h ±5 km/h) détecté par le Vérificateur.
   *
   * Contrairement au rejet non-conformité classique : pas de photos de motif,
   * la demande repasse directement « en_cours » chez l'Installateur concerné
   * pour retraitement des valeurs L/W/K (traçées dans essais_lwk_historiques).
   */
  public function renvoyerTest1000m(Request $request, Intervention $intervention): JsonResponse {
    $user = $request->user();
    abort_unless($user && $user->active && $user->hasRole(['verificateur', 'admin', 'dv']), 403);

    $intervention->loadMissing('demande');
    $demande = $intervention->demande;
    if (!$demande) {
      return response()->json(['message' => 'Demande introuvable.'], 422);
    }

    abort_unless(
      in_array($intervention->type_intervention, ['vai', 'vp'], true),
      422,
      'Le TEST 1000 m concerne uniquement les interventions VAI/VP.',
    );
    abort_unless(
      $demande->statut === 'en_cours',
      422,
      "La demande n'est pas en cours de traitement terrain.",
    );

    $intervention->loadMissing('test1000m');
    $t1 = $intervention->test1000m;
    abort_unless(
      $t1 !== null && $t1->conforme === false,
      422,
      "Le TEST 1000 m enregistré n'est pas NON CONFORME.",
    );

    $instIv = Intervention::query()
      ->where('demande_id', $demande->id)
      ->where('type_intervention', 'installation')
      ->orderByDesc('phase')
      ->orderByDesc('id')
      ->first();
    $installerId = (int) ($instIv?->technicien_id ?? 0);
    abort_unless(
      $installerId > 0,
      422,
      'Aucun Installateur identifié pour le retraitement.',
    );

    $old = (string) $demande->statut;

    DB::transaction(function () use ($demande, $request, $installerId, $old): void {
      WorkflowAffectation::query()
        ->where('demande_id', $demande->id)
        ->where('statut', 'en_cours')
        ->update(['statut' => 'annulee', 'date_fin' => now()]);

      $meta                        = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
      $meta['reaffect_role_cible'] = 'installateur';
      // Retraitement L/W/K : l'Installateur doit RESSAISIR les valeurs (formulaire vide),
      // les anciennes valeurs restant tracées dans essais_lwk_historiques.
      $meta['lwk_retraitement_en_cours'] = true;
      // Chaînage automatique : à la fin du retraitement, retour direct au Vérificateur.
      $meta['renvoi_test1000m_en_cours'] = true;
      $demande->wizard_metadata          = $meta;

      $demande->assigned_to   = $installerId;
      $demande->statut        = 'en_cours';
      $demande->current_phase = 1;
      $demande->save();

      WorkflowAffectation::query()->create([
        'demande_id'  => $demande->id,
        'etape'       => 'assignation',
        'role_cible'  => 'installateur',
        'assigne_a'   => $installerId,
        'assigne_par' => $request->user()->id,
        'date_debut'  => now(),
        'statut'      => 'en_cours',
        'commentaire' => 'Renvoi automatique TEST 1000 m NON CONFORME — retraitement L/W/K.',
      ]);

      HistoriqueDemande::query()->create([
        'demande_id'     => $demande->id,
        'ancien_statut'  => $old,
        'nouveau_statut' => 'en_cours',
        'utilisateur_id' => $request->user()->id,
        'commentaire'    => 'Renvoi automatique à l\'Installateur : TEST 1000 m NON CONFORME '
        . '(banc à rouleaux 50 km/h ±5 km/h) — retraitement des valeurs L/W/K requis.',
      ]);
    });

    app(InterventionReportCacheService::class)->invalidateDemande($demande);

    app(DemandeDefaultConversationSyncService::class)->syncForDemande($demande->fresh());

    return response()->json([
      'message'     => "Demande renvoyée à l'Installateur pour retraitement des valeurs L/W/K.",
      'statut'      => $demande->statut,
      'assigned_to' => $installerId,
    ]);
  }

  public function terminer(Request $request, Intervention $intervention): JsonResponse {
    $this->authorize('terminer', $intervention);

    $intervention->loadMissing('demande');
    if (in_array($intervention->type_intervention, ['vai', 'vp'], true) && Schema::hasColumn('interventions', 'metadata_vai')) {
      $meta             = is_array($intervention->metadata_vai) ? $intervention->metadata_vai : [];
      $normalizeVoltage = static function (?string $raw): string {
        return strtoupper(str_replace(' ', '', trim((string) ($raw ?? ''))));
      };
      $rawVoltage = $normalizeVoltage(isset($meta['voltage']) ? (string) $meta['voltage'] : '');
      $voltageOk  = in_array($rawVoltage, ['12', '12V', '24', '24V'], true);
      if (!$voltageOk && $intervention->demande !== null) {
        $intervention->demande->loadMissing('chronotachygraphe');
        $fallback   = $intervention->demande->chronotachygraphe?->voltage;
        $rawVoltage = $normalizeVoltage($fallback !== null ? (string) $fallback : '');
        $voltageOk  = in_array($rawVoltage, ['12', '12V', '24', '24V'], true);
      }
      if (!$voltageOk) {
        return response()->json([
          'message' => "Impossible de terminer l'intervention : renseignez le voltage (12V ou 24V).",
          'errors'  => [
            'metadata_vai.voltage' => ['Le voltage est obligatoire pour terminer la vérification.'],
          ],
        ], 422);
      }
    }

    /** @var Demande $demande */
    $demande = $intervention->demande;

    if (!$demande) {
      return response()->json(['message' => 'Demande introuvable.'], 422);
    }

    /* Chaînage du retraitement : après un renvoi TEST 1000 m, la fin du traitement
     * Installateur retourne AUTOMATIQUEMENT au Vérificateur pour le nouveau test. */
    if (
      $intervention->type_intervention === 'installation'
      && $demande->statut === 'en_cours'
    ) {
      $metaDemande = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
      if (!empty($metaDemande['renvoi_test1000m_en_cours'])) {
        $verifIv = Intervention::query()
          ->where('demande_id', $demande->id)
          ->whereIn('type_intervention', ['vai', 'vp'])
          ->orderByDesc('phase')
          ->orderByDesc('id')
          ->first();
        $verifierId = (int) ($verifIv?->technicien_id ?? 0);

        if ($verifierId > 0) {
          DB::transaction(function () use ($demande, $request, $verifierId, $intervention): void {
            WorkflowAffectation::query()
              ->where('demande_id', $demande->id)
              ->where('statut', 'en_cours')
              ->update(['statut' => 'annulee', 'date_fin' => now()]);

            $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
            unset($meta['renvoi_test1000m_en_cours'], $meta['lwk_retraitement_en_cours']);
            $meta['reaffect_role_cible'] = 'verificateur';
            $demande->wizard_metadata    = $meta;

            $demande->assigned_to = $verifierId;
            $demande->statut      = 'en_cours';
            $demande->save();

            WorkflowAffectation::query()->create([
              'demande_id'  => $demande->id,
              'etape'       => 'assignation',
              'role_cible'  => 'verificateur',
              'assigne_a'   => $verifierId,
              'assigne_par' => $request->user()->id,
              'date_debut'  => now(),
              'statut'      => 'en_cours',
              'commentaire' => 'Retour automatique après retraitement L/W/K — nouveau TEST 1000 m.',
            ]);

            HistoriqueDemande::query()->create([
              'demande_id'     => $demande->id,
              'ancien_statut'  => 'en_cours',
              'nouveau_statut' => 'en_cours',
              'utilisateur_id' => $request->user()->id,
              'commentaire'    => "Retraitement Installateur terminé (intervention #{$intervention->id}) "
              . '— retour automatique au Vérificateur pour nouveau TEST 1000 m.',
            ]);
          });

          $verifierUser = User::find($verifierId);
          if ($verifierUser) {
            // Ré-attribue les interventions VAI/VP au Vérificateur (miroir de syncInterventionTechnicienForRole).
            Intervention::query()
              ->where('demande_id', $demande->id)
              ->whereIn('type_intervention', ['vai', 'vp'])
              ->update(['technicien_id' => $verifierId]);
          }
          app(InterventionReportCacheService::class)->invalidateDemande($demande);
          app(DemandeDefaultConversationSyncService::class)->syncForDemande($demande->fresh());

          return response()->json([
            'message'     => 'Retraitement enregistré. Demande renvoyée automatiquement au Vérificateur pour le nouveau TEST 1000 m.',
            'demande_id'  => $demande->id,
            'statut'      => $demande->statut,
            'assigned_to' => $verifierId,
          ]);
        }
      }
    }

    $old = $demande->statut;
    if (in_array($demande->statut, ['en_cours', 'en_attente_affectation'], true)) {
      $demande->statut = 'terminee_technicien';

      /* Fin de l'étape Vérification : lever la contrainte de rôle issue du
       * renvoi TEST 1000 m — l'étape suivante est la soumission RTC (ADV),
       * plus aucune affectation technicien n'est attendue. */
      $metaTerminaison = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
      $metaModifiee    = false;
      if (
        in_array($intervention->type_intervention, ['vai', 'vp'], true)
        && ($metaTerminaison['reaffect_role_cible'] ?? '') === 'verificateur'
      ) {
        unset($metaTerminaison['reaffect_role_cible']);
        unset($metaTerminaison['renvoi_test1000m_en_cours'], $metaTerminaison['lwk_retraitement_en_cours']);
        $metaModifiee = true;
      }
      if ($metaModifiee) {
        $demande->wizard_metadata = $metaTerminaison;
      }

      $demande->save();

      HistoriqueDemande::query()->create([
        'demande_id'     => $demande->id,
        'ancien_statut'  => $old,
        'nouveau_statut' => $demande->statut,
        'utilisateur_id' => $request->user()->id,
        'commentaire'    => 'Intervention terminée (phase ' . $intervention->phase . ')',
      ]);

      $this->clearDemandeNotifications($demande);

      $autoRouted = false;
      if (AppSetting::autoRoutingEnabled()) {
        $autoRouted = $this->autoRouteDemandeAfterTerminer($demande, $request->user());
      }

      if (!$autoRouted) {
        /* Routage manuel : l'ADV / l'administrateur doit assigner le prochain rôle. */
        $this->notifyRole('admin', 'demande_completed', $demande, $request->user());
        $this->notifyRole('dv', 'demande_completed', $demande, $request->user());
      }

      app(DemandeDefaultConversationSyncService::class)->syncForDemande($demande);
    }

    return response()->json([
      'message'    => 'Intervention terminée.',
      'demande_id' => $demande->id,
      'statut'     => $demande->statut,
    ]);
  }

  /**
   * Routage automatique (workflow auto) : après la clôture d'une étape par le technicien,
   * affecte directement la demande au rôle suivant (vérificateur ou RTC) — sans attendre
   * une action manuelle ADV. Retourne true si la demande a été routée automatiquement,
   * false sinon (aucune suite automatisable : l'ADV devra être notifié).
   */
  private function autoRouteDemandeAfterTerminer(Demande $demande, User $actor): bool {
    $next = $demande->nextAutoRole();
    if ($next === null) {
      return false;
    }

    $old  = $demande->statut;
    $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];

    if ($next === 'rts') {
      $assignee = $this->pickAutoRoutingAssignee(['rts', 'sous_rts']);

      $demande->statut      = 'en_attente_validation_rts';
      $demande->assigned_to = $assignee?->id;
      unset($meta['reaffect_role_cible']);
      $demande->wizard_metadata = $meta;
      $demande->save();

      HistoriqueDemande::query()->create([
        'demande_id'     => $demande->id,
        'ancien_statut'  => $old,
        'nouveau_statut' => $demande->statut,
        'utilisateur_id' => $actor->id,
        'commentaire'    => 'Soumission RTC automatique (routage auto).',
      ]);

      if ($assignee) {
        $this->notifyUser($assignee, 'submitted_to_rts', $demande, $actor);
      } else {
        $this->notifyRole('rts', 'submitted_to_rts', $demande);
        $this->notifyRole('sous_rts', 'submitted_to_rts', $demande);
      }

      return true;
    }

    if (!in_array($next, ['installateur', 'verificateur'], true)) {
      return false;
    }

    $assignee = $this->pickAutoRoutingAssignee([$next]);

    if (!$assignee) {
      /* Aucun compte disponible pour le rôle attendu OU plusieurs comptes en ligne en
       * même temps : la demande reste en file partagée, réclamable par le premier
       * technicien du rôle qui enregistre le kilométrage (prendre à la sauvegarde). */
      $demande->statut             = 'en_attente_affectation';
      $demande->assigned_to        = null;
      $meta['reaffect_role_cible'] = $next;
      $demande->wizard_metadata    = $meta;
      $demande->save();

      HistoriqueDemande::query()->create([
        'demande_id'     => $demande->id,
        'ancien_statut'  => $old,
        'nouveau_statut' => $demande->statut,
        'utilisateur_id' => $actor->id,
        'commentaire'    => 'Routage automatique vers le rôle « ' . $next . ' » (aucun compte en ligne).',
      ]);

      $this->notifyRole($next, 'new_demande', $demande, $actor);

      return true;
    }

    /* Le rôle suivant dispose d'un compte : affectation directe (statut en_cours,
     * WorkflowAffectation, interventions du stade, notification d'affectation). */
    app(DemandeController::class)->applyTechnicianAssignment($demande, $assignee, $actor);

    return true;
  }

  /**
   * Sélectionne le technicien / RTC à affecter pour le routage auto :
   * priorité aux comptes en ligne (les plus récemment actifs), sinon premier compte actif.
   *
   * Répartition « premier kilométrage enregistré gagne » : lorsque plusieurs comptes du
   * rôle sont en ligne simultanément, on n'en désigne aucun — la demande reste
   * réclamable (file partagée, prise par le premier technicien du rôle qui enregistre
   * le kilométrage). Un seul compte en ligne (ou aucun) : affectation directe.
   *
   * @param  list<string>  $roles
   */
  private function pickAutoRoutingAssignee(array $roles): ?User {
    $online = User::query()
      ->onlineForRole($roles)
      ->orderByDesc('last_seen_at')
      ->orderBy('id')
      ->get();

    if ($online->count() >= 2) {
      /* Plusieurs comptes en ligne du rôle : pas de pré-affectation, la demande
       * reste réclamable — le premier technicien qui enregistre le kilométrage
       * (prendre à la sauvegarde) remporte la demande. */
      return null;
    }

    if ($online->count() === 1) {
      return $online->first();
    }

    return User::query()
      ->whereIn('role', $roles)
      ->where('active', true)
      ->orderBy('id')
      ->first();
  }

  private function notifyUser(User $user, string $type, Demande $demande, ?User $actor = null): void {
    $message = $this->buildNotificationMessage($type, $demande, $actor);
    UserNotification::create([
      'user_id'    => $user->id,
      'type'       => $type,
      'demande_id' => $demande->id,
      'message'    => $message,
      'created_at' => now(),
    ]);
  }

  private function formatDemandeLabel(Demande $demande): string {
    $demande->loadMissing(['demandeType', 'vehicule']);
    $type   = $demande->demandeType?->libelle ?? 'Demande';
    $numero = $demande->numero_demande ?? '#' . $demande->id;

    return "{$type} n°{$numero}";
  }

  private function getProprietaire(Demande $demande): string {
    return $demande->vehicule?->proprietaire ?? 'inconnu';
  }

  private function buildNotificationMessage(string $type, Demande $demande, ?User $actor = null): string {
    $label        = $this->formatDemandeLabel($demande);
    $proprietaire = $this->getProprietaire($demande);
    $actorName    = $actor?->nom ?? 'un technicien';

    return match ($type) {
      'assignment' => "Nouvelle demande de type {$label} affectée à vous — Propriétaire {$proprietaire}",
      'submitted_to_rts' => "{$label} soumise pour validation RTC — Propriétaire {$proprietaire}",
      'demande_completed' => "{$label} terminée par {$actorName} — Veuillez l'assigner",
      'new_demande' => "Nouvelle demande de type {$label} à traiter — Propriétaire {$proprietaire}",
      default => "{$label} — Propriétaire {$proprietaire}",
    };
  }

  private function notifyRole(string $role, string $type, Demande $demande, ?User $actor = null): void {
    $message = $this->buildNotificationMessage($type, $demande, $actor);
    User::query()->where('role', $role)->where('active', true)->each(function (User $user) use ($type, $demande, $message) {
      UserNotification::create([
        'user_id'    => $user->id,
        'type'       => $type,
        'demande_id' => $demande->id,
        'message'    => $message,
        'created_at' => now(),
      ]);
    });
  }

  private function clearDemandeNotifications(Demande $demande): void {
    UserNotification::query()
      ->where('demande_id', $demande->id)
      ->delete();
  }

  public function rejeterDemande(Request $request, Intervention $intervention): JsonResponse | DemandeResource {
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

    $claimFail = $this->claimDemandeFromSharedQueue($request, $intervention, requireKilometrage: false);
    if ($claimFail !== null) {
      return $claimFail;
    }
    $demande = $intervention->demande;
    if ($demande === null) {
      return response()->json(['message' => 'Demande introuvable.'], 422);
    }

    if (!in_array($demande->statut, ['en_cours', 'en_attente_affectation'], true)) {
      return response()->json(['message' => 'Cette demande ne peut plus être rejetée depuis le terrain.'], 422);
    }

    $rejetCategorie = $intervention->blockingRejetCategory();
    if ($rejetCategorie === null) {
      return response()->json([
        'message' => "Aucune non-conformité bloquante détectée. Indiquez NOK / Non conforme sur une question ou un contrôle, ou terminez l'intervention normalement.",
      ], 422);
    }

    $photoError = $this->validateNonConformRejetPhotos($intervention);
    if ($photoError !== null) {
      return response()->json(['message' => $photoError], 422);
    }

    $result = DB::transaction(function () use ($request, $intervention, $demande, $data, $rejetCategorie) {
      $old                      = $demande->statut;
      $demande->statut          = 'rejetee';
      $demande->rejet_categorie = $rejetCategorie;
      $demande->assigned_to     = null;
      $demande->save();

      RejetDemande::query()->create([
        'demande_id'              => $demande->id,
        'workflow_affectation_id' => null,
        'cause_id'                => null,
        'description'             => $data['description'],
        'commentaire_rejeteur'    => null,
        'peut_etre_ressoumis'     => false,
        'rejete_par'              => $request->user()->id,
      ]);

      $commentaire = $rejetCategorie === 'nok'
        ? 'Rejet pour non-conformité (NOK, terrain, intervention ' . $intervention->id . ')'
        : 'Rejet pour non-conformité (refus, terrain, intervention ' . $intervention->id . ')';

      HistoriqueDemande::query()->create([
        'demande_id'     => $demande->id,
        'ancien_statut'  => $old,
        'nouveau_statut' => $demande->statut,
        'utilisateur_id' => $request->user()->id,
        'commentaire'    => $commentaire,
      ]);

      $demande->load(['demandeType', 'client', 'vehicule', 'chronotachygraphe', 'creator', 'assignedUser']);

      return new DemandeResource($demande->fresh());
    });

    app(DemandeDefaultConversationSyncService::class)->syncForDemande($demande->fresh());

    return $result;
  }

  private function guardRtcOnlyInterventionPayload(bool $narrowRtcReponsesOnly, Request $request, array $data): ?JsonResponse {
    if (!$narrowRtcReponsesOnly) {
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
    if (!is_array($rows) || $rows === []) {
      return response()->json(['message' => 'La liste des réponses RTC est vide.'], 422);
    }

    $ids = array_values(array_unique(array_map(static fn($row): int => (int) ($row['question_id'] ?? 0), $rows)));
    if (in_array(0, $ids, true)) {
      return response()->json(['message' => 'Question RTC invalide (identifiant manquant).'], 422);
    }

    foreach ($rows as $row) {
      if (!array_key_exists('reponse_ok_nok', $row) || !is_bool($row['reponse_ok_nok'])) {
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
  private function normalizeControleDisqueKilometrageRequest(Request $request): void {
    if (!$request->has('controle_disque')) {
      return;
    }

    $cd = $request->input('controle_disque');
    if (!is_array($cd)) {
      return;
    }

    foreach (['kilometrage_avant', 'kilometrage_apres', 'distance_parcourue'] as $field) {
      if (!array_key_exists($field, $cd)) {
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

  private function normalizeKilometrageDecimal(mixed $value): mixed {
    if ($value === null || $value === '') {
      return $value;
    }

    $normalized = is_string($value) ? str_replace(',', '.', trim($value)) : $value;
    if (!is_numeric($normalized)) {
      return $value;
    }

    return round(max(0, (float) $normalized), 2);
  }

  /**
   * Rejet terrain : photos véhicule (min. 2) + photos motif (min. 1) obligatoires.
   */
  private function validateNonConformRejetPhotos(Intervention $intervention): ?string {
    $intervention->loadMissing('photosVehicule');

    $photos        = $intervention->photosVehicule;
    $vehiculeCount = $photos->where('type_photo', 'vehicule')->count();
    $motifCount    = $photos->where('type_photo', 'motif_non_conformite')->count();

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

    return 'Rejet impossible : importez ' . implode(' et ', $missing) . ' avant de saisir le motif.';
  }

  private function claimDemandeFromSharedQueue(Request $request, Intervention $intervention, bool $requireKilometrage = true): ?JsonResponse {
    $demande = $intervention->demande;
    $user    = $request->user();
    if ($demande === null || $user === null) {
      return null;
    }

    $role = strtolower((string) $user->role);
    if (!in_array($role, ['installateur', 'verificateur'], true)) {
      return null;
    }

    if (!AppSetting::autoRoutingEnabled()) {
      return null;
    }

    if ((int) ($demande->assigned_to ?? 0) === (int) $user->id) {
      return null;
    }

    $controleDisque = $request->input('controle_disque');
    $hasKilometrage = is_array($controleDisque)
      && (
        (isset($controleDisque['kilometrage_avant']) && $controleDisque['kilometrage_avant'] !== null && $controleDisque['kilometrage_avant'] !== '')
        || (isset($controleDisque['kilometrage_apres']) && $controleDisque['kilometrage_apres'] !== null && $controleDisque['kilometrage_apres'] !== '')
      );
    if ($requireKilometrage && !$hasKilometrage) {
      return null;
    }

    if (!$demande->isClaimableByRole($role)) {
      return response()->json([
        'message' => 'Cette demande vient d\'être prise par un collègue. La liste va se rafraîchir.',
      ], 422);
    }

    $result = app(DemandeController::class)->prendre($request, $demande);
    if ($result instanceof JsonResponse) {
      return $result;
    }

    $intervention->unsetRelation('demande');
    $intervention->load('demande');
    return null;
  }

  /**
   * @return list<string>
   */
  private function interventionRelations(): array {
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
