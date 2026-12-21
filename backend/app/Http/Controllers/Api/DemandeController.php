<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\DemandeDocumentsTrait;
use App\Http\Controllers\Controller;
use App\Http\Requests\Demande\StoreDemandeRequest;
use App\Http\Requests\Demande\StoreDemandeTransactionnelleRequest;
use App\Http\Requests\Demande\UpdateDemandeRequest;
use App\Http\Resources\DemandeResource;
use App\Models\AppSetting;
use App\Models\CentreAsset;
use App\Models\CentreConfiguration;
use App\Models\Chronotachygraphe;
use App\Models\Client;
use App\Models\Demande;
use App\Models\DemandeType;
use App\Models\HistoriqueDemande;
use App\Models\Intervention;
use App\Models\MaterielControle;
use App\Models\QuestionControle;
use App\Models\RejetDemande;
use App\Models\ReponseQuestion;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\Validation;
use App\Models\Vehicule;
use App\Models\WorkflowAffectation;
use App\Services\DemandeDefaultConversationSyncService;
use App\Services\DemandeListExportService;
use App\Services\DemandeRefusClientService;
use App\Services\DocumentNumeroSequenceService;
use App\Services\InterventionReportCacheService;
use App\Support\PdfSignatureInkBlue;
use ArPHP\I18N\Arabic;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DemandeController extends Controller {
  use DemandeDocumentsTrait;
  private function centreConfiguration(): CentreConfiguration {
    return CentreConfiguration::current();
  }

  private function centreAssetLocalPath(string $assetKey): ?string {
    return CentreAsset::currentForKey($assetKey)->resolvedLocalPath();
  }

  /**
   * @return array{path: string|null, ok: bool, url: string, key: string}
   */
  private function centreAssetPayload(string $assetKey): array {
    $asset = CentreAsset::currentForKey($assetKey);
    $path  = $asset->resolvedLocalPath();

    return [
      'path' => $path !== null ? str_replace('\\', '/', $path) : null,
      'ok'   => $path !== null && is_readable($path),
      'url'  => $asset->publicUrl(),
      'key'  => $assetKey,
    ];
  }

  /**
   * @return array{ligne1: string, ligne2: string, ligne3: string, ligne4: string}
   */
  private function centreFooterPayload(): array {
    $centre = $this->centreConfiguration();

    $line1Parts = array_filter([
      trim((string) $centre->centre_nom),
      trim((string) $centre->adresse),
    ]);
    if (filled($centre->ville)) {
      $line1Parts[] = trim((string) $centre->ville) . ' - Maroc';
    }
    $line2Parts = [];
    if (filled($centre->telephone)) {
      $line2Parts[] = 'Tél: ' . trim((string) $centre->telephone);
    }
    if (filled($centre->email)) {
      $line2Parts[] = 'Email: ' . trim((string) $centre->email);
    }

    $line3Parts = [];
    foreach (['ICE' => 'ice', 'RC' => 'rc', 'Patente' => 'patente'] as $label => $field) {
      if (filled($centre->{$field})) {
        $line3Parts[] = $label . ': ' . trim((string) $centre->{$field});
      }
    }

    $line4Parts = [];
    foreach (['IF' => 'if_fiscal', 'CNSS' => 'cnss'] as $label => $field) {
      if (filled($centre->{$field})) {
        $line4Parts[] = $label . ': ' . trim((string) $centre->{$field});
      }
    }

    return [
      'ligne1' => implode(', ', $line1Parts),
      'ligne2' => implode(' / ', $line2Parts),
      'ligne3' => implode(' - ', $line3Parts),
      'ligne4' => implode(' - ', $line4Parts),
    ];
  }

  public function index(Request $request): AnonymousResourceCollection {
    $this->authorize('viewAny', Demande::class);

    $user = $request->user();

    $query = Demande::query()
      ->with(['demandeType', 'client', 'vehicule', 'assignedUser', 'latestRejet', 'interventions.technicien', 'interventions.test1000m', 'validations.utilisateur', 'historiqueClotureTechnicien.utilisateur:id,nom,role']);
    /* Ordre de la liste : les plus récentes d'abord, par année puis numéro de séquence décroissant.
     * date_demande n'est pas un critère de tri : ses horodatages ne suivent pas
     * la numérotation (ex. 0290/2026 daté du 01/09 avant 0221/2026 du même jour).
     * RTC / S-RTC : les demandes en attente de validation restent toujours en tête de liste. */
    $priorityOrderRaw = $user->hasRole(['rts', 'sous_rts'])
      ? "CASE WHEN statut = 'en_attente_validation_rts' THEN 0 ELSE 1 END"
      : null;
    app(DemandeListExportService::class)->applyListOrdering($query, $priorityOrderRaw);

    $this->applyDemandeIndexFilters($query, $request);

    $perPage   = min((int) $request->query('per_page', 15), 100);
    $paginator = $query->paginate($perPage);

    $isTechOnly = $user->hasRole(['installateur', 'verificateur'])
    && !$user->hasRole(['admin', 'dv', 'rts', 'sous_rts', 'rc', 'dr', 'rq']);

    $canVoirSignalees = $user->hasRole(['admin', 'dv']);

    $additional = $this->demandeIndexTabCountsPayload($request, $user, $isTechOnly, $canVoirSignalees);

    return DemandeResource::collection($paginator)->additional($additional);
  }

  /**
   * Export Excel (.xlsx) des demandes selon les mêmes filtres que la liste (traitement par chunks).
   */
  public function exportExcel(Request $request, DemandeListExportService $exportService): StreamedResponse {
    $this->authorize('viewAny', Demande::class);

    $query = Demande::query()->with([
      'demandeType',
      'client',
      'vehicule',
      'assignedUser',
      'latestRejet',
      'validations.utilisateur',
    ]);

    $this->applyDemandeIndexFilters($query, $request);

    return $exportService->streamXlsx($query);
  }

  /**
   * Compteurs d’onglets : mis en cache quelques secondes (souvent identiques entre requêtes de pagination).
   *
   * @return array{
   *     rejetees_count: int,
   *     non_conformes_count: int,
   *     signalees_reaffectation_count: int,
   *     attente_action_dv_count: int
   * }
   */
  private function demandeIndexTabCountsPayload(Request $request, User $user, bool $isTechOnly, bool $canVoirSignalees): array {
    $ttl = (int) env('DEMANDE_INDEX_COUNTS_CACHE_TTL', 20);
    if ($ttl <= 0) {
      return $this->computeDemandeIndexTabCounts($request, $user, $isTechOnly, $canVoirSignalees);
    }

    $facet = $request->only(['q', 'statut', 'date_from', 'date_to', 'scope']);
    ksort($facet);
    $cacheKey = 'demande_index_tab_counts:v1:' . $user->id . ':' . hash('sha256', json_encode($facet, JSON_THROW_ON_ERROR));

    return Cache::remember($cacheKey, $ttl, fn() => $this->computeDemandeIndexTabCounts($request, $user, $isTechOnly, $canVoirSignalees));
  }

  /**
   * @return array{
   *     rejetees_count: int,
   *     non_conformes_count: int,
   *     signalees_reaffectation_count: int,
   *     attente_action_dv_count: int
   * }
   */
  private function computeDemandeIndexTabCounts(Request $request, User $user, bool $isTechOnly, bool $canVoirSignalees): array {
    $countBase = array_merge($request->query(), [
      'statut'   => null,
      'page'     => 1,
      'per_page' => 1,
    ]);
    $countRefusRequest = Request::create($request->path(), 'GET', array_merge($countBase, ['tab' => 'rejetees']));
    $countRefusRequest->setUserResolver(fn() => $request->user());
    $countNcRequest = Request::create($request->path(), 'GET', array_merge($countBase, ['tab' => 'non_conformes']));
    $countNcRequest->setUserResolver(fn() => $request->user());
    $countNokRequest = Request::create($request->path(), 'GET', array_merge($countBase, ['tab' => 'nok']));
    $countNokRequest->setUserResolver(fn() => $request->user());

    $countRefusQuery = Demande::query();
    $this->applyDemandeIndexFilters($countRefusQuery, $countRefusRequest);
    $countNcQuery = Demande::query();
    $this->applyDemandeIndexFilters($countNcQuery, $countNcRequest);
    $countNokQuery = Demande::query();
    $this->applyDemandeIndexFilters($countNokQuery, $countNokRequest);

    $countSignaleesRequest = Request::create($request->path(), 'GET', array_merge($countBase, ['tab' => 'signalees_reaffectation']));
    $countSignaleesRequest->setUserResolver(fn() => $request->user());
    $countSignaleesQuery = Demande::query();
    $this->applyDemandeIndexFilters($countSignaleesQuery, $countSignaleesRequest);

    $countAttenteDvRequest = Request::create($request->path(), 'GET', array_merge($countBase, ['tab' => 'attente_action_dv']));
    $countAttenteDvRequest->setUserResolver(fn() => $request->user());
    $countAttenteDvQuery = Demande::query();
    $this->applyDemandeIndexFilters($countAttenteDvQuery, $countAttenteDvRequest);

    return [
      /* Onglet « Refus client » masqué pour les techniciens : ne pas confondre avec leurs rejets terrain. */
      'rejetees_count'                => $isTechOnly ? 0 : $countRefusQuery->count(),
      'non_conformes_count'           => $countNcQuery->count(),
      'nok_count'                     => $countNokQuery->count(),
      'signalees_reaffectation_count' => ($isTechOnly || !$canVoirSignalees) ? 0 : $countSignaleesQuery->count(),
      'attente_action_dv_count'       => ($isTechOnly || !$canVoirSignalees) ? 0 : $countAttenteDvQuery->count(),
    ];
  }

  private function applyDemandeIndexFilters(Builder $query, Request $request): void {
    $user       = $request->user();
    $tab        = (string) $request->query('tab', 'toutes');
    $scope      = (string) $request->query('scope', '');
    $isTechOnly = $user->hasRole(['installateur', 'verificateur'])
    && !$user->hasRole(['admin', 'dv', 'rts', 'sous_rts', 'rc', 'dr', 'rq']);

    /* Les demandes en attente de signature sur tablette (brouillon de signature) ne doivent JAMAIS
     * apparaître dans la liste des demandes jusqu'à leur validation finale à l'étape 7. */
    $query->where(function (Builder $q): void {
      $q->whereNull('wizard_metadata->for_signature_only')
        ->orWhere('wizard_metadata->for_signature_only', false)
        ->orWhere('wizard_metadata->for_signature_only', 'false');
    });

    /* Routage auto : demandes réclamables par le rôle (assigned_to null, statut selon
     * le prochain rôle attendu). Mélangées aux demandes déjà affectées au user pour que
     * la file partagée soit visible — le premier technicien qui enregistre le
     * kilométrage la verrouille (prendre à la sauvegarde). */
    $claimableIds = $this->autoRoutingClaimableDemandeIds($user);

    if ($isTechOnly) {
      if (in_array($tab, ['rejetees', 'non_conformes'], true)) {
        $query->whereRejetNonConforme()
              ->whereHas('interventions', function ($q) use ($user) {
                $q->where('technicien_id', $user->id);
              });
      } elseif ($scope === 'technicien_non_traitees') {
        $query->where(function (Builder $q) use ($user, $claimableIds): void {
          $q->where('assigned_to', $user->id)
            ->whereIn('statut', ['brouillon', 'en_attente_affectation', 'en_cours']);
          if ($claimableIds !== []) {
            $q->orWhereIn('id', $claimableIds);
          }
        });
      } elseif (in_array($scope, ['verificateur_traitees', 'technicien_traitees'], true)) {
        $query->whereHas('interventions', function ($q) use ($user) {
                $q->where('technicien_id', $user->id);
              })
              ->whereIn('statut', ['terminee_technicien', 'en_attente_validation_rts', 'validee', 'rejetee']);
      } else {
        $query->where(function (Builder $q) use ($user, $claimableIds): void {
          $q->where('assigned_to', $user->id);
          if ($claimableIds !== []) {
            $q->orWhereIn('id', $claimableIds);
          }
        });
      }
    }

    if ($user->hasRole('verificateur') && !in_array($tab, ['rejetees', 'non_conformes'], true)) {
      if ($scope === 'verificateur_non_traitees') {
        $query->whereIn('statut', ['brouillon', 'en_attente_affectation', 'en_cours']);
      } elseif (in_array($scope, ['verificateur_traitees', 'technicien_traitees'], true)) {
        $query->whereIn('statut', ['terminee_technicien', 'en_attente_validation_rts', 'validee', 'rejetee']);
      }
    }

    /* RTC / S-RTC : aucune restriction d'affectation — même visibilité que l'ADV
     * sur la page Demandes (demande métier explicite). */
    if ($user->hasRole(['rts', 'sous_rts']) && !$user->hasRole(['admin', 'dv']) && $scope === 'rtc_miennes') {
      /* File RTC : demandes en attente de validation affectées au RTC connecté
       * ou encore libres (routage auto, préemptées à l'ouverture). */
      $query->where('statut', 'en_attente_validation_rts')
        ->where(function (Builder $q) use ($user): void {
          $q->where('assigned_to', $user->id)->orWhereNull('assigned_to');
        });
    }

    /* Rejetées : visibles dans « Toutes » (et onglet dédié) ; exclues des onglets par type de prestation. */
    $excludeRejeteeFromMix = in_array($tab, ['installation_vai', 'vp'], true)
      || ($user->hasRole('verificateur') && !in_array($tab, ['rejetees', 'non_conformes'], true) && $scope === 'verificateur_non_traitees');
    if ($excludeRejeteeFromMix) {
      $query->where('statut', '!=', 'rejetee');
    }

    if ($tab === 'rejetees' && !$isTechOnly) {
      $query->whereRejetRefusClient();
    }

    if ($tab === 'non_conformes' && !$isTechOnly) {
      $query->whereRejetNonConforme();
    }

    if ($tab === 'nok' && !$isTechOnly) {
      $query->whereRejetNok();
    }

    if ($tab === 'signalees_reaffectation') {
      if ($isTechOnly || !$user->hasRole(['admin', 'dv'])) {
        $query->whereRaw('1 = 0');
      } else {
        $query->whereNotNull('signalement_reaffectation_at')
              ->where('statut', 'en_attente_affectation');
      }
    }

    /* Terminée par le technicien : suite à traiter par ADV / administrateur (réaffectation VAI ou envoi RTC). */
    if ($tab === 'attente_action_dv') {
      if ($isTechOnly || !$user->hasRole(['admin', 'dv'])) {
        $query->whereRaw('1 = 0');
      } else {
        $query->where('statut', 'terminee_technicien');
      }
    }

    if ($tab === 'installation_vai') {
      $query->where(function (Builder $combo): void {
        $combo->where(function (Builder $q): void {
                $q->whereJsonContains('wizard_metadata->prestation_codes', 'installation')
                  ->whereJsonContains('wizard_metadata->prestation_codes', 'vai');
              })
              ->orWhere('wizard_metadata->prestation_choice', 'installation_vai')
              ->orWhere('wizard_metadata->conditions_contractuelles->procedure_appliquee', 'Inst+VAI')
              ->orWhere(function (Builder $q): void {
                $q->whereHas('demandeType', fn(Builder $t) => $t->where('code', 'installation'))
                  ->whereHas('interventions', fn(Builder $iv) => $iv->where('type_intervention', 'vai'));
              });
      });
    }

    if ($tab === 'vp') {
      $query->whereHas('demandeType', fn($q) => $q->where('code', $tab));
    }

    $statut = $request->query('statut');
    if ($statut && $excludeRejeteeFromMix && $statut === 'rejetee') {
      $statut = null;
    }
    if ($statut === 'nok') {
      $query->whereRejetNok();
      $statut = null;
    } elseif ($statut === 'non_conforme') {
      // Legacy/UI label "non_conforme" maps to refus bucket (rejet_categorie=non_conforme)
      $query->whereRejetNonConforme();
      $statut = null;
    } elseif ($statut === 'refus_client') {
      $query->whereRejetRefusClient();
      $statut = null;
    } elseif ($statut) {
      $query->where('statut', $statut);
    }

    $hasDateFilter           = $request->filled('date_from') || $request->filled('date_to');
    $hasSearchFilter         = trim((string) $request->query('q', '')) !== '';
    $hasStatusFilter         = filled($statut);
    $shouldApplyTodayDefault = $tab === 'toutes'
    && $scope === ''
    && !$hasDateFilter
    && !$hasSearchFilter
    && !$hasStatusFilter;

    if ($shouldApplyTodayDefault) {
      $query->whereDate('date_demande', now()->toDateString());
    }

    if ($request->filled('date_from')) {
      $query->whereDate('date_demande', '>=', $request->query('date_from'));
    }
    if ($request->filled('date_to')) {
      $query->whereDate('date_demande', '<=', $request->query('date_to'));
    }

    if ($request->filled('q')) {
      $raw = trim((string) $request->query('q'));
      if ($raw !== '') {
        $searchType = trim((string) $request->query('search_type', ''));

        if ($searchType !== '') {
          $this->applyDemandeExactFieldSearch($query, $searchType, $raw);

          return;
        }

        $like     = '%' . $raw . '%';
        $patterns = $this->demandeNumeroSearchPatterns($raw);
        $query->where(function ($qq) use ($like, $patterns, $raw) {
          $qq->where('numero_demande', 'like', $like)
             ->orWhere('numero_certificat', 'like', $like)
             ->orWhere('numero_rapport_verification', 'like', $like)
             ->orWhere('numero_ordre_service', 'like', $like)
             ->orWhereHas('client', function ($c) use ($like) {
               $c->where('nom', 'like', $like)
                 ->orWhere('cin', 'like', $like)
                 ->orWhere('ice', 'like', $like)
                 ->orWhere('contact_personne', 'like', $like);
             })
             ->orWhereHas('vehicule', function ($v) use ($like, $raw) {
               $v->where('immatriculation', 'like', $like)
                 ->orWhere('immatriculation', '=', $raw)
                 ->orWhere(DB::raw("REPLACE(REPLACE(LOWER(immatriculation), ' ', ''), '-', '')"), '=', $this->compactImmatriculation($raw))
                 ->orWhere('numero_chassis', 'like', $like)
                 ->orWhere('marque', 'like', $like)
                 ->orWhere('proprietaire', 'like', $like);
             })
             ->orWhereHas('assignedUser', fn($u) => $u->where('nom', 'like', $like))
             ->orWhereHas('demandeType', function ($t) use ($like) {
               $t->where('code', 'like', $like)
                 ->orWhere('libelle', 'like', $like);
             });

          if ($patterns !== []) {
            $this->applyDemandeNumeroTolerantSearch($qq, $patterns);
          }
        });
      }
    }
  }

  /**
   * Recherche tolérante aux formats de numéros (Ordre de service, Rapport de
   * vérification, Certificat) : espaces ignorés, année sur 2 ou 4 chiffres.
   *
   * @param  list<string>  $patterns
   */
  private function applyDemandeNumeroTolerantSearch(Builder $qq, array $patterns): void {
    $columns = ['numero_demande', 'numero_certificat', 'numero_rapport_verification', 'numero_ordre_service'];

    $qq->orWhere(function ($sub) use ($patterns, $columns): void {
      foreach ($columns as $column) {
        $expr = DB::raw("REPLACE(`$column`, ' ', '')");
        foreach ($patterns as $pattern) {
          $sub->orWhere($expr, 'like', '%' . $pattern . '%');
        }
      }
    });
  }

  /**
   * Recherche exacte sur un champ précis (search_type) — choix explicite de l'utilisateur
   * via le select « Critère » de la page demandes. Le terme saisi doit correspondre
   * EXACTEMENT à la valeur du champ cible (sensibilité à la casse et aux espaces neutralisée).
   *
   * Champs acceptés : proprietaire, numero_certificat, numero_ordre_service,
   * immatriculation, numero_rapport_verification, rapport_rejet, numero_demande.
   */
  private function applyDemandeExactFieldSearch(Builder $query, string $field, string $raw): void {
    switch ($field) {
      case 'proprietaire':
        $query->whereHas('vehicule', fn ($v) => $v->where(DB::raw('LOWER(proprietaire)'), 'like', '%' . strtolower(trim($raw)) . '%'));
        break;

      case 'immatriculation':
        $query->whereHas('vehicule', fn ($v) => $v->where(
          DB::raw("REPLACE(REPLACE(LOWER(immatriculation), ' ', ''), '-', '')"),
          '=',
          $this->compactImmatriculation($raw),
        ));
        break;

      case 'numero_certificat':
      case 'numero_ordre_service':
      case 'numero_rapport_verification':
      case 'numero_demande':
        $patterns = $this->demandeNumeroSearchPatterns($raw);
        if ($patterns === []) {
          $query->where($field, '=', $raw);
          break;
        }
        $query->where(function ($sub) use ($field, $patterns): void {
          $expr = $this->numeroCompactColumnExpr($field);
          foreach ($patterns as $pattern) {
            $sub->orWhere(DB::raw($expr), '=', $pattern);
          }
        });
        break;

      case 'rapport_rejet':
        $query->where('statut', 'rejetee');
        $patterns = $this->demandeNumeroSearchPatterns($raw);
        if ($patterns === []) {
          $query->where('numero_demande', '=', $raw);
          break;
        }
        $query->where(function ($sub) use ($patterns): void {
          $expr = $this->numeroCompactColumnExpr('numero_demande');
          foreach ($patterns as $pattern) {
            $sub->orWhere(DB::raw($expr), '=', $pattern);
          }
        });
        break;

      default:
        $like = '%' . $raw . '%';
        $query->where($field, 'like', $like);
    }
  }

  /**
   * Normalise une immatriculation pour la comparaison exacte :
   * minuscules, espaces et tirets supprimés. Ex. "82861-B-40"/"82861 b 40" → "82861b40".
   */
  private function compactImmatriculation(string $value): string {
    return strtolower((string) preg_replace('/[\s\-]+/u', '', trim($value)));
  }

  /**
   * Expression SQL qui réduit une colonne numéro à sa forme « compacte »
   * — identique à demandeNumeroSearchPatterns côté PHP : minuscules,
   * espaces/tirets supprimés, préfixe (ODS/RV/CERT/N°) retiré.
   * Ex. "RV- 1420 /2026" → "1420/2026".
   */
  private function numeroCompactColumnExpr(string $column): string {
    $expr = "REPLACE(REPLACE(LOWER(`$column`), ' ', ''), '-', '')";
    foreach (['ODS', 'RV', 'CERT', 'N'] as $prefix) {
      $expr = "REPLACE($expr, '" . strtolower($prefix) . "', '')";
    }

    return $expr;
  }

  /**
   * Variantes d’un numéro pour la recherche : sans espaces, sans préfixe
   * (ODS / RV / CERT), année 2 ↔ 4 chiffres. Ex. "RV- 1043 /2026" → "1043/2026", "1043/26".
   *
   * @return list<string>
   */
  private function demandeNumeroSearchPatterns(string $raw): array {
    $normalized = preg_replace('/\s+/u', '', trim($raw)) ?? '';
    if ($normalized === '') {
      return [];
    }

    $core     = preg_replace('/^(ODS|RV|CERT|N°|N)[\s\-_:.#]*/iu', '', $normalized) ?? $normalized;
    $variants = [$core];

    if (preg_match('/^(\d{1,6})\/(\d{2}|\d{4})$/', $core, $m)) {
      $numero = str_pad($m[1], 4, '0', STR_PAD_LEFT);
      $year   = $m[2];
      if (strlen($year) === 2) {
        $variants[] = $numero . '/' . $year;
        $variants[] = $numero . '/20' . $year;
      } else {
        $variants[] = $numero . '/' . $year;
        $variants[] = $numero . '/' . substr($year, -2);
      }
    }

    return array_values(array_unique(array_filter($variants, static fn($v) => $v !== '')));
  }

  public function store(StoreDemandeRequest $request): DemandeResource | \Illuminate\Http\JsonResponse {
    $validated = $request->validated();
    $type      = DemandeType::query()->findOrFail($validated['type_demande_id']);

    if ($type->code === 'installation' && empty($validated['chronotachygraphe_id'])) {
      return response()->json([
        'message' => 'Le chronotachygraphe est obligatoire pour une demande d’installation.',
      ], 422);
    }

    $assignedToId = $validated['assigned_to'] ?? null;
    /* Ne pas utiliser $validated['wizard_metadata'] : avec des règles « wizard_metadata.* »,
     * Laravel ne retourne dans validated() que ces sous-clés, ce qui efface étude de faisabilité,
     * conflit d’intérêt, etc. La validation des champs déclarés s’applique toujours au corps brut. */
    $wizardMetadata     = $request->input('wizard_metadata');
    $dateDemande        = $validated['date_demande'] ?? null;
    $numeroOrdreService = $validated['numero_ordre_service'] ?? null;

    unset($validated['assigned_to'], $validated['wizard_metadata'], $validated['date_demande'], $validated['numero_ordre_service']);

    return DB::transaction(function () use ($request, $validated, $assignedToId, $wizardMetadata, $dateDemande, $numeroOrdreService) {
      $numero = $this->generateUniqueNumero();
      $os     = $numeroOrdreService;
      if (!filled($os)) {
        $os = $this->generateNextOrdreService();
      }

      $demande = Demande::query()->create([
         ...$validated,
        'numero_demande'       => $numero,
        'numero_ordre_service' => $os,
        'statut'               => 'brouillon',
        'created_by'           => $request->user()->id,
        'date_demande'         => $dateDemande ? \Carbon\Carbon::parse($dateDemande) : now(),
        'wizard_metadata'      => $wizardMetadata,
      ]);

      HistoriqueDemande::query()->create([
        'demande_id'     => $demande->id,
        'ancien_statut'  => null,
        'nouveau_statut' => 'brouillon',
        'utilisateur_id' => $request->user()->id,
        'commentaire'    => 'Création de la demande',
      ]);

      if ($assignedToId) {
        $assignee = User::query()->findOrFail((int) $assignedToId);
        if (!$assignee->active) {
          throw ValidationException::withMessages([
            'assigned_to' => ['Utilisateur inactif.'],
          ]);
        }
        $this->applyTechnicianAssignment($demande, $assignee, $request->user());
        $demande->refresh();
      } elseif (AppSetting::autoRoutingEnabled()) {
        $this->autoAssignDemandeOnCreation($demande, $request->user());
        $demande->refresh();
      }

      $demande->ensureNumerosDocumentsALaCreation();
      $demande->refresh();

      $demande->load(['demandeType', 'client', 'vehicule', 'chronotachygraphe', 'creator', 'assignedUser']);

      $this->notifyRole('admin', 'new_demande', $demande);
      $this->notifyRole('dv', 'new_demande', $demande);

      return new DemandeResource($demande);
    });
  }

  /**
   * Création atomique : client, véhicule, chronotachygraphe (si besoin) et demande dans une seule transaction.
   */
  public function storeTransactionnel(StoreDemandeTransactionnelleRequest $request): DemandeResource {
    return DB::transaction(function () use ($request) {
      $d    = $request->validated();
      $user = $request->user();

      if (!empty($d['client_id'])) {
        $client = Client::query()->findOrFail((int) $d['client_id']);
        $this->authorize('view', $client);
        $clientId = $client->id;
      } else {
        $this->authorize('create', Client::class);
        $clientIn  = $d['client'];
        $nomClient = trim((string) ($clientIn['nom'] ?? ''));
        if ($nomClient === '') {
          $nomClient = trim((string) ($d['vehicule']['proprietaire'] ?? ''));
        }
        if ($nomClient === '') {
          $nomClient = 'RAS';
        }
        $clientId = Client::query()->create([
          'nom'              => $nomClient,
          'ice'              => $clientIn['ice'] ?? null,
          'cin'              => $clientIn['cin'] ?? null,
          'adresse'          => $clientIn['adresse'] ?? null,
          'telephone'        => $clientIn['telephone'] ?? null,
          'email'            => $clientIn['email'] ?? null,
          'contact_personne' => $clientIn['contact_personne'] ?? null,
          'created_by'       => $user->id,
        ])->id;
      }

      if (!empty($d['vehicule_id'])) {
        $vehicule = Vehicule::query()->findOrFail((int) $d['vehicule_id']);
        $this->authorize('view', $vehicule);
        if ((int) $vehicule->client_id !== (int) $clientId) {
          throw ValidationException::withMessages([
            'vehicule_id' => ['Ce véhicule n’est pas rattaché au client sélectionné.'],
          ]);
        }
        $vehiculeId = $vehicule->id;
      } else {
        $this->authorize('create', Vehicule::class);
        $vIn        = $d['vehicule'];
        $vehiculeId = Vehicule::query()->create([
          'client_id'          => $clientId,
          'immatriculation'    => $vIn['immatriculation'],
          'numero_chassis'     => $vIn['numero_chassis'],
          'marque'             => $vIn['marque'],
          'type_vehicule'      => $vIn['type_vehicule'],
          'date_mec'           => $vIn['date_mec'] ?? null,
          'proprietaire'       => $vIn['proprietaire'] ?? null,
          'kilometrage_actuel' => $vIn['kilometrage_actuel'] ?? null,
          'created_by'         => $user->id,
        ])->id;
      }

      $type     = DemandeType::query()->findOrFail($d['type_demande_id']);
      $chronoId = $d['chronotachygraphe_id'] ?? null;

      if ($chronoId) {
        $chrono = Chronotachygraphe::query()->findOrFail((int) $chronoId);
        $this->authorize('view', $chrono);
      } elseif ($this->chronotachygraphePayloadIsComplete($d['chronotachygraphe'] ?? null)) {
        $this->authorize('create', Chronotachygraphe::class);
        $cIn      = $d['chronotachygraphe'];
        $chronoId = Chronotachygraphe::query()->create([
          'marque'              => $cIn['marque'],
          'type_modele'         => $cIn['type_modele'] ?? null,
          'numero_serie'        => $cIn['numero_serie'],
          'annee_fabrication'   => $cIn['annee_fabrication'] ?? null,
          'numero_homologation' => $cIn['numero_homologation'] ?? null,
          'v_max'               => $cIn['v_max'] ?? null,
          'voltage'             => $cIn['voltage'] ?? null,
          'created_by'          => $user->id,
        ])->id;
      } else {
        $chronoId = null;
      }

      if ($type->code === 'installation' && empty($chronoId)) {
        throw ValidationException::withMessages([
          'chronotachygraphe' => ['Le chronotachygraphe est obligatoire pour une demande d’installation.'],
        ]);
      }

      $assignedToId    = $d['assigned_to'] ?? null;
      $wizardMetadata  = $request->input('wizard_metadata');
      $metaArr         = is_array($wizardMetadata) ? $wizardMetadata : [];
      $isClientRefusal = Demande::wizardMetadataIndiqueRefusClient($metaArr);
      if ($isClientRefusal) {
        $motif = trim((string) ($metaArr['refus_commentaire'] ?? ''));
        if ($motif === '') {
          throw ValidationException::withMessages([
            'wizard_metadata.refus_commentaire' => ['Le motif de refus est obligatoire.'],
          ]);
        }
        $assignedToId = null;
      }
      $numeroOrdreService = $d['numero_ordre_service'] ?? null;

      $numero = $this->generateUniqueNumero();
      if (!filled($numeroOrdreService)) {
        $numeroOrdreService = $this->generateNextOrdreService();
      }

      $demandeCreatedAt = now();

      $forSignatureOnly = $request->boolean('for_signature_only')
        || (($metaArr['client_signature_status'] ?? '') === 'a_signer' && empty($metaArr['client_signature_data']));

      if ($forSignatureOnly) {
        $metaArr['for_signature_only'] = true;
        if ($assignedToId) {
          $metaArr['pending_assigned_to'] = (int) $assignedToId;
          $assignedToId = null;
        }
        $initialStatut = 'brouillon';
      } else {
        $initialStatut = $isClientRefusal ? 'rejetee' : 'brouillon';
      }

      $demande = Demande::query()->create([
        'type_demande_id'      => $d['type_demande_id'],
        'client_id'            => $clientId,
        'vehicule_id'          => $vehiculeId,
        'chronotachygraphe_id' => $chronoId,
        'chauffeur_nom'        => $d['chauffeur_nom'] ?? null,
        'chauffeur_cin'        => $d['chauffeur_cin'] ?? null,
        'chauffeur_tel'        => $d['chauffeur_tel'] ?? null,
        'numero_demande'       => $numero,
        'numero_ordre_service' => $numeroOrdreService,
        'statut'               => $initialStatut,
        'rejet_categorie'      => $isClientRefusal ? 'refus_client' : null,
        'created_by'           => $user->id,
        'date_demande'         => $demandeCreatedAt,
        'wizard_metadata'      => $this->wizardMetadataWithDemandeDate($metaArr, $demandeCreatedAt),
      ]);

      HistoriqueDemande::query()->create([
        'demande_id'     => $demande->id,
        'ancien_statut'  => null,
        'nouveau_statut' => $initialStatut,
        'utilisateur_id' => $user->id,
        'commentaire'    => $forSignatureOnly
        ? 'Préparation de la demande pour signature tablette client'
        : ($isClientRefusal
          ? 'Demande rejetée : refus client à la création'
          : 'Création de la demande'),
      ]);

      if ($isClientRefusal) {
        RejetDemande::query()->create([
          'demande_id'              => $demande->id,
          'workflow_affectation_id' => null,
          'cause_id'                => null,
          'description'             => $motif,
          'commentaire_rejeteur'    => null,
          'peut_etre_ressoumis'     => false,
          'rejete_par'              => $user->id,
        ]);
      } elseif (!$forSignatureOnly && $assignedToId) {
        $assignee = User::query()->findOrFail((int) $assignedToId);
        if (!$assignee->active) {
          throw ValidationException::withMessages([
            'assigned_to' => ['Utilisateur inactif.'],
          ]);
        }
        $this->applyTechnicianAssignment($demande, $assignee, $user);
        $demande->refresh();
      } elseif (!$forSignatureOnly && AppSetting::autoRoutingEnabled()) {
        $this->autoAssignDemandeOnCreation($demande, $user);
        $demande->refresh();
      }

      $demande->ensureNumerosDocumentsALaCreation();
      $demande->refresh();

      $sigRaw          = trim((string) ($metaArr['client_signature_data'] ?? ''));
      $accordRaw       = $metaArr['validation_accord'] ?? null;
      $hasAccordChoice = $accordRaw === true || $accordRaw === false
        || $accordRaw === 1 || $accordRaw === 0
        || $accordRaw === '1' || $accordRaw === '0'
        || $accordRaw === 'true' || $accordRaw === 'false';
      if (!$forSignatureOnly && $sigRaw !== '' && $hasAccordChoice) {
        $accord = $accordRaw === true || $accordRaw === 1 || $accordRaw === '1' || $accordRaw === 'true';
        try {
          $this->applyClientSignatureFromPayload($demande, $user, [
            'validation_accord'      => $accord,
            'refus_commentaire'      => trim((string) ($metaArr['refus_commentaire'] ?? '')),
            'commentaire_validation' => trim((string) ($metaArr['commentaire_validation'] ?? '')),
            'signature_data'         => $sigRaw,
          ], applyRefusClosure: !$isClientRefusal);
        } catch (\InvalidArgumentException $e) {
          throw ValidationException::withMessages([
            'wizard_metadata.client_signature_data' => [$e->getMessage()],
          ]);
        }
        $demande->refresh();
      }

      $demande->load(['demandeType', 'client', 'vehicule', 'chronotachygraphe', 'creator', 'assignedUser', 'photosDocuments']);

      if (!$isClientRefusal && !$forSignatureOnly) {
        $this->notifyRole('admin', 'new_demande', $demande);
        $this->notifyRole('dv', 'new_demande', $demande);
        if ($assignedToId) {
          $this->createNotification($assignee, 'assignment', $demande, $user);
        }
      }

      return new DemandeResource($demande);
    });
  }

  public function show(Request $request, Demande $demande): DemandeResource {
    $this->authorize('view', $demande);

    $demande->ensureInterventionPhases($request->user()?->id);

    // Données des documents (JSON + HTML des plaquettes) pour le store Pinia front.
    if ($request->user() && $request->user()->can('viewOrdreService', $demande)) {
      $request->attributes->set('demande_documents', $this->buildDemandeDocumentsBundle($demande, $request));
    }

    $demande->load([
      'demandeType',
      'client',
      'vehicule.client',
      'chronotachygraphe',
      'creator',
      'assignedUser',
      'workflowAffectations.assigneA',
      'workflowAffectations.assignePar',
      'historique.utilisateur',
      'interventions.technicien',
      'interventions.conditionsPrealable',
      'interventions.plombagesControle',
      'interventions.controleDisque',
      'interventions.essaisMetrologique',
      'interventions.test1000m',
      'interventions.reponsesQuestions.question',
      'interventions.photosVehicule.prisePar',
      'photosDocuments',
      'validations.utilisateur',
      'latestRejet',
    ]);

    return new DemandeResource($demande);
  }

  public function resetClientSignature(Request $request, Demande $demande): JsonResponse {
    $this->authorize('resetClientSignature', $demande);

    $actorId = (int) $request->user()->id;

    $signaturePaths = Validation::query()
      ->where('demande_id', $demande->id)
      ->where('type_validation', 'client')
      ->pluck('signature_path')
      ->filter()
      ->map(fn($p) => ltrim((string) $p, '/'))
      ->values()
      ->all();

    $reopenForSignatureQueue = $demande->statut === 'rejetee'
    && trim((string) ($demande->rejet_categorie ?? '')) === 'refus_client';

    DB::transaction(function () use ($demande, $reopenForSignatureQueue, $actorId): void {
      Validation::query()
        ->where('demande_id', $demande->id)
        ->where('type_validation', 'client')
        ->delete();

      $meta                                 = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
      $meta['validation_accord']            = null;
      $meta['refus_commentaire']            = '';
      $meta['commentaire_validation']       = '';
      $meta['client_signature_data']        = null;
      $meta['client_signature_status']      = 'a_signer';
      $meta['client_signature_signed_at']   = null;
      $meta['client_signature_preview_url'] = '';
      $meta['refus_motif_attente_dv']       = false;

      $demande->wizard_metadata         = $meta;
      $demande->date_acceptation_client = null;

      if ($reopenForSignatureQueue) {
        $ancien                       = (string) $demande->statut;
        $demande->statut              = 'brouillon';
        $demande->rejet_categorie     = null;
        $demande->date_fin_traitement = null;
        $latestRejetId                = RejetDemande::query()
          ->where('demande_id', $demande->id)
          ->orderByDesc('date_rejet')
          ->orderByDesc('id')
          ->value('id');
        if ($latestRejetId !== null) {
          RejetDemande::query()->whereKey($latestRejetId)->delete();
        }
        $this->recordHistorique(
          $demande,
          $ancien,
          'brouillon',
          $actorId,
          'Réouverture pour nouvelle signature client (réinitialisation choix / signature). Retour en file pour signature@amh.ma.',
        );
      }

      $demande->save();
    });

    $demande->refresh();

    foreach ($signaturePaths as $rel) {
      if ($rel !== '') {
        Storage::disk('public')->delete($rel);
      }
    }

    return response()->json([
      'message'                => 'Validation et signature client réinitialisées. La demande repasse en file pour le compte signature (signature@amh.ma).',
      'signature_status'       => 'a_signer',
      'statut'                 => $demande->statut,
      'reopened_for_signature' => $reopenForSignatureQueue,
    ]);
  }

  public function resetClientSignatureOnly(Request $request, Demande $demande): JsonResponse {
    $this->authorize('resetClientSignatureOnly', $demande);

    $actorId = (int) $request->user()->id;

    $signaturePaths = Validation::query()
      ->where('demande_id', $demande->id)
      ->where('type_validation', 'client')
      ->pluck('signature_path')
      ->filter()
      ->map(fn($p) => ltrim((string) $p, '/'))
      ->values()
      ->all();

    DB::transaction(function () use ($demande, $actorId): void {
      Validation::query()
        ->where('demande_id', $demande->id)
        ->where('type_validation', 'client')
        ->delete();

      $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];

      $meta['client_signature_data']        = null;
      $meta['client_signature_status']      = 'a_signer';
      $meta['client_signature_signed_at']   = null;
      $meta['client_signature_preview_url'] = '';

      $ancien              = (string) $demande->statut;
      $requeueForSignature = in_array($ancien, ['validee', 'rejetee'], true);

      if ($requeueForSignature) {
        // Mémorise la décision d'origine pour la restaurer après re-signature client.
        $meta['statut_avant_renvoi_signature'] = $ancien;
      }

      $demande->wizard_metadata         = $meta;
      $demande->date_acceptation_client = null;

      if ($requeueForSignature) {
        $demande->statut                       = 'brouillon';
        $demande->rejet_categorie              = null;
        $demande->date_fin_traitement          = null;
      }

      $this->recordHistorique(
        $demande,
        $ancien,
        (string) $demande->statut,
        $actorId,
        $requeueForSignature
        ? 'Renvoyé pour signature client (décision conservée). Demande repassée en file signature (brouillon).'
        : 'Renvoyé pour signature client (décision conservée). Signature manquante / fichier absent.',
      );

      $demande->save();
    });

    $demande->refresh();

    foreach ($signaturePaths as $rel) {
      if ($rel !== '') {
        Storage::disk('public')->delete($rel);
      }
    }

    return response()->json([
      'message'          => 'Demande renvoyée pour signature. La décision (acceptation/refus) est conservée.',
      'signature_status' => 'a_signer',
      'statut'           => $demande->statut,
    ]);
  }

  /**
   * Enregistre le choix + signature client depuis le wizard ADV/admin (session courante).
   * Remplace l’ancien flux fragile (re-login signature@amh.ma / password côté frontend).
   */
  public function storeClientSignature(Request $request, Demande $demande): JsonResponse {
    $this->authorize('storeClientSignature', $demande);

    $data = $request->validate([
      'validation_accord'      => ['required', 'boolean'],
      'refus_commentaire'      => ['nullable', 'string', 'max:2000'],
      'commentaire_validation' => ['nullable', 'string', 'max:4000'],
      'signature_data'         => ['required', 'string'],
    ]);

    if ($demande->validations()->where('type_validation', 'client')->exists()) {
      return response()->json([
        'message'          => 'Signature client déjà enregistrée.',
        'signature_status' => 'signee',
        'statut'           => $demande->statut,
      ]);
    }

    try {
      $this->applyClientSignatureFromPayload($demande, $request->user(), $data, applyRefusClosure: true);
    } catch (\InvalidArgumentException $e) {
      return response()->json(['message' => $e->getMessage()], 422);
    }

    $demande->refresh();

    $motifRefus = !$data['validation_accord'] ? trim((string) ($data['refus_commentaire'] ?? '')) : '';

    return response()->json([
      'message'                => $data['validation_accord']
      ? 'Signature client enregistrée.'
      : ($motifRefus !== ''
        ? 'Refus client enregistré — demande classée (Refus client).'
        : 'Refus client enregistré. Le motif doit être complété par ADV/Admin à la validation finale.'),
      'validation_accord'      => (bool) $data['validation_accord'],
      'signature_status'       => 'signee',
      'statut'                 => $demande->statut,
      'rejet_categorie'        => $demande->rejet_categorie,
      'refus_motif_attente_dv' => !$data['validation_accord'] && $motifRefus === '',
    ]);
  }

  /**
   * Persiste la signature client (fichier + validation + metadata).
   *
   * @param  array{validation_accord: bool, refus_commentaire?: string|null, commentaire_validation?: string|null, signature_data: string}  $data
   *
   * @throws \InvalidArgumentException
   */
  private function applyClientSignatureFromPayload(
    Demande $demande,
    User $actor,
    array $data,
    bool $applyRefusClosure = true,
  ): void {
    if ($demande->validations()->where('type_validation', 'client')->exists()) {
      return;
    }

    $demande->loadMissing('client');

    $path = $this->persistInlineSignatureToStorage(
      'public',
      'signatures/validations/' . $demande->id,
      (string) $data['signature_data']
    );
    if ($path === null) {
      throw new \InvalidArgumentException('Format de signature invalide.');
    }

    $accord      = (bool) $data['validation_accord'];
    $motifRefus  = $accord ? '' : trim((string) ($data['refus_commentaire'] ?? ''));
    $commentaire = trim((string) ($data['commentaire_validation'] ?? ''));
    $previewUrl  = asset('storage/' . ltrim($path, '/'));

    DB::transaction(function () use ($demande, $actor, $path, $accord, $motifRefus, $commentaire, $previewUrl, $applyRefusClosure): void {
      Validation::query()->create([
        'demande_id'      => $demande->id,
        'intervention_id' => null,
        'type_validation' => 'client',
        'utilisateur_id'  => $actor->id,
        'nom_externe'     => $demande->client?->nom,
        'signature_data'  => null,
        'signature_path'  => $path,
        'commentaire'     => $accord ? ($commentaire !== '' ? $commentaire : null) : ($motifRefus !== '' ? $motifRefus : null),
      ]);

      $meta                                 = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
      $meta['validation_accord']            = $accord;
      $meta['refus_commentaire']            = $motifRefus;
      $meta['commentaire_validation']       = $commentaire;
      $meta['client_signature_status']      = 'signee';
      $meta['client_signature_signed_at']   = now()->toIso8601String();
      $meta['client_signature_data']        = null;
      $meta['client_signature_preview_url'] = $previewUrl;
      $meta['refus_motif_attente_dv']       = !$accord && $motifRefus === '';

      $demande->wizard_metadata         = $meta;
      $demande->date_acceptation_client = now();
      $demande->save();

      if ($applyRefusClosure && !$accord && $motifRefus !== '') {
        app(DemandeRefusClientService::class)->applyClosure($demande->fresh(), $actor, $motifRefus);
      }
    });
  }

  /**
   * Si le client a refusé sans motif puis ADV/Admin complète le motif dans wizard_metadata,
   * applique la clôture « Refus client » (statut, désaffectation, rapport rejet).
   */
  private function maybeApplyRefusClientApresMotifDv(Demande $demande, User $actor): void {
    $demande->refresh();
    $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];

    if (($meta['client_signature_status'] ?? '') !== 'signee') {
      return;
    }

    if (!Demande::wizardMetadataIndiqueRefusClient($meta)) {
      return;
    }

    $motif = trim((string) ($meta['refus_commentaire'] ?? ''));
    if ($motif === '') {
      return;
    }

    if (!$demande->validations()->where('type_validation', 'client')->exists()) {
      return;
    }

    if (in_array($demande->statut, ['rejetee', 'validee', 'annulee'], true)) {
      return;
    }

    app(DemandeRefusClientService::class)->applyClosure($demande, $actor, $motif);
  }
  public function update(UpdateDemandeRequest $request, Demande $demande): DemandeResource | \Illuminate\Http\JsonResponse {
    $actor                                = $request->user();
    $lockConflict                         = app(\App\Services\DemandeEditLockService::class)->conflictFor($demande, $actor);
    if ($lockConflict !== null) {
      return response()->json(['message' => $lockConflict], 423);
    }
    $data                                 = $request->validated();
    $beforeAdministrativeSnapshot         = null;
    $shouldRecordAdministrativeCorrection = $actor && $actor->hasRole(['admin', 'dv']);

    if ($shouldRecordAdministrativeCorrection) {
      $demande->loadMissing(['client', 'vehicule', 'chronotachygraphe']);
      $beforeAdministrativeSnapshot = $this->captureAdministrativeDemandSnapshot($demande);
    }

    /* On garde le wizard_metadata « brut » envoyé par le client : sert ensuite à savoir
     * si la requête courante a EXPLICITEMENT fourni un bloc chronotachygraphe (cas où l’on
     * doit créer un boîtier manquant et le rattacher à la demande). */
    $rawWizardInput = $request->input('wizard_metadata');
    $rawWizardInput = is_array($rawWizardInput) ? $rawWizardInput : [];

    if (array_key_exists('wizard_metadata', $data) && is_array($data['wizard_metadata'])) {
      $existing                = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
      $data['wizard_metadata'] = array_replace_recursive($existing, $data['wizard_metadata']);
    }

    if (isset($data['type_demande_id'])) {
      $type             = DemandeType::query()->findOrFail($data['type_demande_id']);
      $chronoId         = $data['chronotachygraphe_id'] ?? $demande->chronotachygraphe_id;
      $chronoSentInline = $this->chronotachygraphePayloadIsComplete(
        $this->normalizeWizardChronoBlock($rawWizardInput['chronotachygraphe'] ?? null),
      );
      if ($type->code === 'installation' && empty($chronoId) && !$chronoSentInline) {
        return response()->json([
          'message' => 'Le chronotachygraphe est obligatoire pour une demande d’installation.',
        ], 422);
      }
    } else {
      $type             = $demande->demandeType;
      $chronoId         = $data['chronotachygraphe_id'] ?? $demande->chronotachygraphe_id;
      $chronoSentInline = $this->chronotachygraphePayloadIsComplete(
        $this->normalizeWizardChronoBlock($rawWizardInput['chronotachygraphe'] ?? null),
      );
      if ($type->code === 'installation' && empty($chronoId) && array_key_exists('chronotachygraphe_id', $data) && !$chronoSentInline) {
        return response()->json([
          'message' => 'Le chronotachygraphe est obligatoire pour une demande d’installation.',
        ], 422);
      }
    }

    $claimFail = $this->claimDemandeOnKilometrageCorrection($request, $demande);
    if ($claimFail !== null) {
      return $claimFail;
    }

    $wasForSignatureOnly = (bool) (($demande->wizard_metadata['for_signature_only'] ?? false) || $request->boolean('finaliser_creation'));

    $demande->update($data);
    $demande->refresh();
    $this->syncLinkedEntitiesFromWizardMetadata($demande, $rawWizardInput);

    if ($wasForSignatureOnly) {
      $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
      unset($meta['for_signature_only']);
      $demande->wizard_metadata = $meta;

      $accord = $meta['validation_accord'] ?? null;
      $isRefusal = $accord === false || Demande::wizardMetadataIndiqueRefusClient($meta);

      if ($isRefusal) {
        $demande->statut = 'rejetee';
        $demande->rejet_categorie = 'refus_client';
        $motif = trim((string) ($meta['refus_commentaire'] ?? 'Refus client'));
        RejetDemande::query()->firstOrCreate(
          ['demande_id' => $demande->id],
          [
            'workflow_affectation_id' => null,
            'cause_id' => null,
            'description' => $motif !== '' ? $motif : 'Refus client',
            'peut_etre_ressoumis' => false,
            'rejete_par' => $actor->id,
          ]
        );
        $this->recordHistorique($demande, 'brouillon', 'rejetee', $actor->id, 'Demande rejetée : refus client à la validation finale.');
      } else {
        $assigneeId = $request->input('assigned_to')
          ?? ($meta['pending_assigned_to'] ?? null)
          ?? ($existing['pending_assigned_to'] ?? null);

        if ($assigneeId) {
          $assignee = User::query()->find((int) $assigneeId);
          if ($assignee && $assignee->active) {
            $this->applyTechnicianAssignment($demande, $assignee, $actor);
            $this->createNotification($assignee, 'assignment', $demande, $actor);
          }
        } elseif (AppSetting::autoRoutingEnabled()) {
          $this->autoAssignDemandeOnCreation($demande, $actor);
        } else {
          $demande->statut = 'en_attente_affectation';
        }
        $this->notifyRole('admin', 'new_demande', $demande);
        $this->notifyRole('dv', 'new_demande', $demande);
        $this->recordHistorique($demande, 'brouillon', (string) $demande->statut, $actor->id, 'Création et validation finale de la demande (Étape 7).');
      }
      $demande->save();
    }

    if ($actor && $actor->hasRole(['admin', 'dv'])) {
      $this->maybeApplyRefusClientApresMotifDv($demande->fresh(), $actor);
      $demande->refresh();

      if ($beforeAdministrativeSnapshot !== null) {
        $afterAdministrativeSnapshot = $this->captureAdministrativeDemandSnapshot($demande->fresh());
        $changes                     = $this->diffFlatSnapshots($beforeAdministrativeSnapshot, $afterAdministrativeSnapshot);
        if ($changes !== []) {
          $this->recordAdministrativeDemandHistory($demande, $request, $changes);
        }
      }
    }

    app(InterventionReportCacheService::class)->invalidateDemande($demande);

    $demande->load(['demandeType', 'client', 'vehicule', 'chronotachygraphe', 'creator', 'assignedUser']);

    return new DemandeResource($demande->fresh()->load([
      'demandeType', 'client', 'vehicule', 'chronotachygraphe', 'creator', 'assignedUser',
    ]));
  }

  private function claimDemandeOnKilometrageCorrection(Request $request, Demande $demande): ?\Illuminate\Http\JsonResponse {
    $user = $request->user();
    if ($user === null) {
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

    $kilometrage = $request->input('wizard_metadata.distance_parcourue');
    if ($kilometrage === null || $kilometrage === '') {
      return null;
    }

    if (!$demande->isClaimableByRole($role)) {
      return response()->json([
        'message' => 'Cette demande vient d\'être prise par un collègue. La liste va se rafraîchir.',
      ], 422);
    }

    $result = $this->prendre($request, $demande);
    if ($result instanceof \Illuminate\Http\JsonResponse) {
      return $result;
    }

    $demande->refresh();
    return null;
  }

  /**
   * Recopie les sections client / véhicule / chrono du wizard_metadata vers les tables liées
   * (même logique métier qu’à la création ADV, pour cohérence liste et PDF).
   *
   * @param  array<string, mixed>  $rawWizardInput  Bloc wizard_metadata exact reçu dans la
   *                                                requête courante (avant fusion). Sert à savoir
   *                                                si l’utilisateur a explicitement fourni un
   *                                                bloc chronotachygraphe : on autorise alors la
   *                                                création d’un boîtier quand la demande n’en
   *                                                avait pas (cas correction admin / ADV après
   *                                                validation RTC).
   */
  private function syncLinkedEntitiesFromWizardMetadata(Demande $demande, array $rawWizardInput = []): void {
    $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
    if ($meta === []) {
      return;
    }

    $demande->loadMissing(['client', 'vehicule', 'chronotachygraphe']);

    if ($demande->client_id && isset($meta['client']) && is_array($meta['client'])) {
      $wc     = $meta['client'];
      $client = Client::query()->find($demande->client_id);
      if ($client !== null) {
        $nom = isset($wc['nom']) ? trim((string) $wc['nom']) : '';
        if ($nom !== '') {
          $map = ['nom' => $nom];
          foreach (['cin', 'adresse', 'telephone', 'email'] as $k) {
            if (!array_key_exists($k, $wc)) {
              continue;
            }
            $v = $wc[$k];
            if ($v === null) {
              continue;
            }
            $t       = is_string($v) ? trim($v) : (string) $v;
            $map[$k] = strtoupper($t) === 'RAS' ? null : $t;
          }
          $pc = $wc['personne_contact'] ?? $wc['contact_personne'] ?? null;
          if ($pc !== null) {
            $t                       = trim((string) $pc);
            $map['contact_personne'] = strtoupper($t) === 'RAS' ? null : $t;
          }
          $client->fill($map);
          $client->save();
        }
      }
    }

    if ($demande->vehicule_id && isset($meta['vehicule']) && is_array($meta['vehicule'])) {
      $wv  = $meta['vehicule'];
      $veh = Vehicule::query()->find($demande->vehicule_id);
      if ($veh !== null) {
        $map = [];
        foreach (['immatriculation', 'numero_chassis', 'marque', 'proprietaire'] as $k) {
          if (!array_key_exists($k, $wv)) {
            continue;
          }
          $t = trim((string) ($wv[$k] ?? ''));
          if ($t !== '') {
            $map[$k] = $t;
          }
        }
        if (array_key_exists('type_vehicule', $wv)) {
          $tv                   = trim((string) ($wv['type_vehicule'] ?? ''));
          $map['type_vehicule'] = ($tv === '' || strtoupper($tv) === 'RAS') ? 'RAS' : strtolower($tv);
        }
        if (array_key_exists('date_mec', $wv) && $wv['date_mec'] !== null && $wv['date_mec'] !== '') {
          $map['date_mec'] = $wv['date_mec'];
        }
        /* Kilométrage : source de vérité = vehicules.kilometrage_actuel.
         * Priorité sync:
         *  1) wizard_metadata.distance_parcourue (champ utilisé dans la correction demande)
         *  2) wizard_metadata.vehicule.kilometrage_actuel (si présent)
         */
        $kmFromDistance = $meta['distance_parcourue'] ?? null;
        $kmFromVehicule = $wv['kilometrage_actuel'] ?? null;
        $kmDistance     = $this->normalizeKilometrageDecimal($kmFromDistance);
        $kmVehicule     = $this->normalizeKilometrageDecimal($kmFromVehicule);
        if ($kmDistance !== null) {
          $map['kilometrage_actuel'] = $kmDistance;
        } elseif ($kmVehicule !== null) {
          $map['kilometrage_actuel'] = $kmVehicule;
        }
        if ($map !== []) {
          $veh->fill($map);
          $veh->save();
        }
      }
    }

    if ($demande->chronotachygraphe_id && isset($meta['chronotachygraphe']) && is_array($meta['chronotachygraphe'])) {
      $mc = $meta['chronotachygraphe'];
      $ch = Chronotachygraphe::query()->find($demande->chronotachygraphe_id);
      if ($ch !== null) {
        $map = [];
        if (isset($mc['marque'])) {
          $map['marque'] = trim((string) $mc['marque']);
        }
        $type = $mc['type'] ?? $mc['type_modele'] ?? null;
        if ($type !== null && trim((string) $type) !== '') {
          $map['type_modele'] = trim((string) $type);
        }
        if (isset($mc['numero_serie'])) {
          $map['numero_serie'] = trim((string) $mc['numero_serie']);
        }
        if (isset($mc['numero_homologation'])) {
          $map['numero_homologation'] = trim((string) $mc['numero_homologation']);
        }
        if (array_key_exists('annee_fabrication', $mc) && $mc['annee_fabrication'] !== null && $mc['annee_fabrication'] !== '') {
          $map['annee_fabrication'] = (int) $mc['annee_fabrication'];
        }
        if (array_key_exists('v_max', $mc) && $mc['v_max'] !== null && $mc['v_max'] !== '') {
          $map['v_max'] = (int) $mc['v_max'];
        }
        if ($map !== []) {
          $ch->fill($map);
          $ch->save();
        }
      }
    } elseif (
      empty($demande->chronotachygraphe_id)
      && isset($rawWizardInput['chronotachygraphe'])
      && is_array($rawWizardInput['chronotachygraphe'])
    ) {
      /* Demande sans chronotachygraphe lié (ex. dossier ADV incomplet, validé sans
       * saisie complète) : si la requête courante fournit un bloc chrono complet,
       * on crée un nouveau boîtier et on le rattache à la demande pour persister
       * réellement la correction admin / ADV en base. */
      $candidate = $this->normalizeWizardChronoBlock($rawWizardInput['chronotachygraphe']);
      if ($this->chronotachygraphePayloadIsComplete($candidate)) {
        $ch = Chronotachygraphe::query()->create([
          'created_by'          => $demande->created_by ?? auth()->id(),
          'marque'              => $candidate['marque'],
          'type_modele'         => $candidate['type_modele'],
          'numero_serie'        => $candidate['numero_serie'],
          'annee_fabrication'   => is_numeric($candidate['annee_fabrication']) ? (int) $candidate['annee_fabrication'] : null,
          'v_max'               => is_numeric($candidate['v_max']) ? (int) $candidate['v_max'] : null,
          'numero_homologation' => $candidate['numero_homologation'],
        ]);
        $demande->chronotachygraphe_id = $ch->id;
        $demande->save();
      }
    }
  }

  /**
   * Normalise le bloc chrono envoyé dans wizard_metadata (clé `type` ou `type_modele`,
   * valeurs string vs null) vers la forme attendue par chronotachygraphePayloadIsComplete()
   * et par la création du modèle Chronotachygraphe.
   *
   * @param  mixed  $raw
   * @return array<string, mixed>|null
   */
  private function normalizeWizardChronoBlock($raw): ?array {
    if (!is_array($raw)) {
      return null;
    }

    $marque = isset($raw['marque']) ? trim((string) $raw['marque']) : '';
    $type   = $raw['type_modele'] ?? $raw['type'] ?? null;
    $type   = $type !== null ? trim((string) $type) : '';
    $serie  = isset($raw['numero_serie']) ? trim((string) $raw['numero_serie']) : '';
    $homo   = isset($raw['numero_homologation']) ? trim((string) $raw['numero_homologation']) : '';

    return [
      'marque'              => $marque !== '' ? $marque : null,
      'type_modele'         => $type !== '' ? $type : null,
      'numero_serie'        => $serie !== '' ? $serie : null,
      'annee_fabrication'   => $raw['annee_fabrication'] ?? null,
      'v_max'               => $raw['v_max'] ?? null,
      'numero_homologation' => $homo !== '' ? $homo : null,
    ];
  }

  public function destroy(Request $request, Demande $demande): \Illuminate\Http\JsonResponse {
    $this->authorize('delete', $demande);

    $demande->delete();

    return response()->json(['message' => 'Demande supprimée.']);
  }

  public function assigner(Request $request, Demande $demande): DemandeResource | \Illuminate\Http\JsonResponse {
    $this->authorize('assign', $demande);

    $data = $request->validate([
      'assigned_to' => ['required', 'exists:users,id'],
    ]);

    $assignee = User::query()->findOrFail($data['assigned_to']);
    if (!$assignee->active) {
      return response()->json(['message' => 'Utilisateur inactif.'], 422);
    }
    $requiredRole = $this->assignmentRoleConstraint($demande);
    $allowedRoles = $requiredRole === null
      ? []
      : (in_array($requiredRole, ['rts', 'sous_rts'], true) ? ['rts', 'sous_rts'] : [$requiredRole]);
    if ($requiredRole !== null && !in_array(strtolower((string) $assignee->role), $allowedRoles, true)) {
      $requiredLabel = in_array($requiredRole, ['rts', 'sous_rts'], true) ? 'RTC / S-RTC' : $requiredRole;
      return response()->json([
        'message' => "Après annulation d'affectation, la réaffectation doit rester sur le rôle « {$requiredLabel} ».",
      ], 422);
    }
    if ($demande->statut === 'en_cours' && (int) ($demande->assigned_to ?? 0) > 0
      && (int) $demande->assigned_to !== (int) $assignee->id) {
      return response()->json([
        'message' => "La demande est déjà en cours de traitement. Annulez d'abord l'affectation en cours pour réassigner.",
      ], 422);
    }

    $this->applyTechnicianAssignment($demande, $assignee, $request->user());

    $this->syncDefaultMessengerParticipants($demande);

    $demande->load(['demandeType', 'client', 'vehicule', 'chronotachygraphe', 'creator', 'assignedUser']);

    return new DemandeResource($demande->fresh());
  }

  /**
   * Routage automatique : préemption atomique d'une demande par un technicien / RTC
   * connecté du rôle attendu. Désactivé quand le toggle « routage automatique » est OFF.
   */
  public function prendre(Request $request, Demande $demande): DemandeResource | \Illuminate\Http\JsonResponse {
            if (!AppSetting::autoRoutingEnabled()) {
            return response()->json([
                'message' => 'Le routage automatique est désactivé. Utilisez l\'affectation manuelle.',
                'code' => 'AUTO_ROUTING_DISABLED',
            ], 422);
        }

    /** @var User $user */
    $user = $request->user();
    $role = strtolower((string) $user->role);

    $outcome = DB::transaction(function () use ($demande, $user, $role) {
      /** @var Demande|null $locked */
      $locked = Demande::query()->lockForUpdate()->find($demande->id);

      if ($locked === null) {
        return ['ok' => false, 'message' => 'Demande introuvable.', 'code' => 422];
      }

      if (!$locked->isClaimableByRole($role)) {
        return [
          'ok'      => false,
          'message' => 'Cette demande a été prise par un collègue ou n\'est pas réclamable par votre rôle.',
          'code'    => 422,
        ];
      }

      if ($locked->assigned_to !== null && (int) $locked->assigned_to !== (int) $user->id) {
        return [
          'ok'      => false,
          'message' => 'Cette demande vient d\'être prise par un collègue. La liste va se rafraîchir.',
          'code'    => 422,
        ];
      }

      $user->forceFill(['last_seen_at' => now()])->save();

      $old   = $locked->statut;
      $isRtc = in_array($role, ['rts', 'sous_rts'], true);

      $locked->assigned_to = $user->id;
      $this->setAssignmentRoleConstraint($locked, null);
      $locked->signalement_reaffectation_at    = null;
      $locked->signalement_reaffectation_par   = null;
      $locked->signalement_reaffectation_motif = null;

      if ($isRtc) {
        /* Le RTC verrouille la demande sans changer le statut : la validation
         * (validee / rejetee) reste pilotée par valider() / rejeter(). */
        $locked->save();
      } else {
        $locked->statut = 'en_cours';
        if (!$locked->date_debut_traitement) {
          $locked->date_debut_traitement = now();
        }
        $locked->save();

        WorkflowAffectation::query()->create([
          'demande_id'  => $locked->id,
          'etape'       => 'assignation',
          'role_cible'  => $role,
          'assigne_a'   => $user->id,
          'assigne_par' => $user->id,
          'date_debut'  => now(),
          'statut'      => 'en_cours',
          'commentaire' => 'Prise en charge automatique (routage auto).',
        ]);

        $this->recordHistorique($locked, $old, $locked->statut, $user->id, 'Prise en charge automatique (routage auto)');

        $locked->refresh();
        $locked->ensureInterventionPhases($user->id);
        $this->syncInterventionTechnicienForRole($locked, $user);
      }

      return ['ok' => true, 'demande' => $locked];
    });

    if (!$outcome['ok']) {
      return response()->json(['message' => $outcome['message']], $outcome['code']);
    }

    /** @var Demande $claimed */
    $claimed = $outcome['demande'];

    $this->syncDefaultMessengerParticipants($claimed);

    $claimed->load(['demandeType', 'client', 'vehicule', 'chronotachygraphe', 'creator', 'assignedUser']);

    $this->clearDemandeNotifications($claimed);
    $this->createNotification($user, 'assignment', $claimed, $user);
    $this->notifyRole('admin', 'demande_claimed', $claimed, $user);
    $this->notifyRole('dv', 'demande_claimed', $claimed, $user);

    /* La demande quitte la file réclamable : purge du cache pour que les collègues
     * connectés la voient retirée de la liste dès le prochain rafraîchissement. */
    Cache::forget('auto_routing_claimable:' . $role);

    return new DemandeResource($claimed->fresh());
  }

  /**
   * Auto-routage : identifiants des demandes réclamables par le rôle de l'utilisateur
   * (non encore verrouillées). Vide si le routage automatique est désactivé.
   *
   * @return list<int>
   */
  private function autoRoutingClaimableDemandeIds(User $user): array {
    if (!AppSetting::autoRoutingEnabled()) {
      return [];
    }

    $role = strtolower((string) $user->role);
    if (!in_array($role, ['installateur', 'verificateur', 'rts', 'sous_rts'], true)) {
      return [];
    }

    $eligibleStates = in_array($role, ['rts', 'sous_rts'], true)
    ? ['en_attente_validation_rts']
    : ['brouillon', 'en_attente_affectation', 'terminee_technicien'];

    return Cache::remember("auto_routing_claimable:{$role}", 5, function () use ($role, $eligibleStates) {
      return Demande::query()
        ->whereNull('assigned_to')
        ->whereIn('statut', $eligibleStates)
        ->select(['id', 'statut', 'assigned_to', 'wizard_metadata', 'date_acceptation_client'])
        ->limit(500)
        ->get()
        ->filter(fn(Demande $d) => $d->isClaimableByRole($role))
        ->pluck('id')
        ->map(fn($id) => (int) $id)
        ->all();
    });
  }

  /**
   * Routage auto push : à la création, si le routage automatique est activé et qu'aucun
   * technicien n'a été choisi, affecte la demande au prochain rôle attendu (installateur
   * pour Installation/Installation+VAI, vérificateur pour VP) dès qu'un compte actif est
   * disponible — pour que le workflow démarre automatiquement.
   */
  private function autoAssignDemandeOnCreation(Demande $demande, User $actor): void {
    if (!AppSetting::autoRoutingEnabled()) {
      return;
    }

    if ((int) ($demande->assigned_to ?? 0) > 0) {
      return;
    }

    if ($demande->isAwaitingClientSignatureOnTablet()) {
      return;
    }

    $role = $demande->nextAutoRole();
    if (!in_array($role, ['installateur', 'verificateur'], true)) {
      return;
    }

    $online = User::query()
      ->onlineForRole($role)
      ->orderByDesc('last_seen_at')
      ->orderBy('id')
      ->get();

    /* Répartition « premier kilométrage enregistré gagne » : plusieurs comptes du rôle
     * en ligne simultanément → pas de pré-affectation, la demande reste réclamable
     * tant qu'aucun technicien n'a enregistré le kilométrage. */
    if ($online->count() >= 2) {
      $this->notifyRole($role, 'new_demande', $demande, $actor);
      return;
    }

    $assignee = $online->first();

    if (!$assignee) {
      $assignee = User::query()
        ->where('role', $role)
        ->where('active', true)
        ->orderBy('id')
        ->first();
    }

    if (!$assignee) {
      return;
    }

    $this->applyTechnicianAssignment($demande, $assignee, $actor);
  }

  public function applyTechnicianAssignment(Demande $demande, User $assignee, User $actor): void {
    $oldStatut            = $demande->statut;
    $demande->assigned_to = $assignee->id;
    $this->setAssignmentRoleConstraint($demande, null);
    $demande->signalement_reaffectation_at    = null;
    $demande->signalement_reaffectation_par   = null;
    $demande->signalement_reaffectation_motif = null;

    if (in_array($demande->statut, ['brouillon', 'en_attente_affectation'], true)) {
      $demande->statut = 'en_cours';
      if (!$demande->date_debut_traitement) {
        $demande->date_debut_traitement = now();
      }
    } elseif ($demande->statut === 'terminee_technicien' && $assignee->role === 'verificateur') {
      /* Installation + VAI : après l’installateur, réaffectation au vérificateur → reprise du traitement */
      $demande->statut = 'en_cours';
    }

    $demande->save();

    WorkflowAffectation::query()->create([
      'demande_id'  => $demande->id,
      'etape'       => 'assignation',
      'role_cible'  => $assignee->role,
      'assigne_a'   => $assignee->id,
      'assigne_par' => $actor->id,
      'date_debut'  => now(),
      'statut'      => 'en_cours',
      'commentaire' => null,
    ]);

    $this->recordHistorique($demande, $oldStatut, $demande->statut, $actor->id, 'Affectation technicien');

    $this->clearDemandeNotifications($demande);
    $this->createNotification($assignee, 'assignment', $demande, $actor);

    $demande->refresh();
    $demande->ensureInterventionPhases($actor->id);
    $this->syncInterventionTechnicienForRole($demande, $assignee);
  }

  /**
   * Attribue les interventions du stade correspondant au rôle du technicien affecté :
   * installateur -> type « installation », vérificateur -> types « vai » / « vp ».
   * Sans cela, les interventions créées lors de la première affectation conservent
   * indéfiniment le premier technicien, même après passage au rôle suivant.
   */
  private function syncInterventionTechnicienForRole(Demande $demande, User $assignee): void {
    $types = match (strtolower((string) $assignee->role)) {
      'installateur' => ['installation'],
      'verificateur' => ['vai', 'vp'],
      default        => [],
    };

    if ($types === []) {
      return;
    }

    Intervention::query()
      ->where('demande_id', $demande->id)
      ->whereIn('type_intervention', $types)
      ->update(['technicien_id' => $assignee->id]);
  }

  /**
   * Le technicien affecté renonce à traiter la demande : retour en attente d’affectation, signalement visible par ADV / administrateur.
   */
  public function declinerAffectationTechnicien(Request $request, Demande $demande): DemandeResource | \Illuminate\Http\JsonResponse {
    $this->authorize('declinerAffectationTechnicien', $demande);

    $data = $request->validate([
      'motif' => ['nullable', 'string', 'max:2000'],
    ]);

    DB::transaction(function () use ($demande, $request, $data): void {
      $old    = $demande->statut;
      $userId = $request->user()->id;

      $open = WorkflowAffectation::query()
        ->where('demande_id', $demande->id)
        ->where('statut', 'en_cours')
        ->get();

      foreach ($open as $wf) {
        $prefix = trim((string) ($wf->commentaire ?? ''));
        $note   = 'Annulé : technicien a libéré la demande (réaffectation ADV).';
        $wf->update([
          'statut'      => 'annulee',
          'date_fin'    => now(),
          'commentaire' => $prefix !== '' ? $prefix . "\n" . $note : $note,
        ]);
      }

      Intervention::query()->where('demande_id', $demande->id)->delete();

      $motif = isset($data['motif']) ? trim($data['motif']) : null;
      $motif = $motif !== '' ? $motif : null;

      $demande->assigned_to   = null;
      $demande->statut        = 'en_attente_affectation';
      $demande->current_phase = 1;
      $this->setAssignmentRoleConstraint($demande, strtolower((string) ($request->user()->role ?? '')));
      $demande->signalement_reaffectation_at    = now();
      $demande->signalement_reaffectation_par   = $userId;
      $demande->signalement_reaffectation_motif = $motif;
      $demande->save();

      $this->recordHistorique(
        $demande,
        $old,
        $demande->statut,
        $userId,
        'Refus de prise en charge par le technicien — signalement ADV / administrateur pour réaffectation.'
        . ($motif ? ' Motif : ' . $motif : '')
      );
    });

    $this->syncDefaultMessengerParticipants($demande->fresh());

    $demande->load(['demandeType', 'client', 'vehicule', 'chronotachygraphe', 'creator', 'assignedUser']);

    return new DemandeResource($demande->fresh());
  }

  /**
   * ADV / administrateur : annule l'affectation en cours pour permettre une nouvelle affectation du même rôle.
   */
  public function annulerAffectationManager(Request $request, Demande $demande): DemandeResource | \Illuminate\Http\JsonResponse {
    $this->authorize('annulerAffectationManager', $demande);

    $data = $request->validate([
      'motif' => ['nullable', 'string', 'max:2000'],
    ]);

    $demande->loadMissing('assignedUser');
    $assigneeRole            = strtolower((string) ($demande->assignedUser?->role ?? ''));
    $wouldResetInterventions = $demande->statut === 'en_cours'
    && in_array($assigneeRole, ['installateur', 'verificateur'], true);

    // Verrou : si le technicien a déjà enregistré des données d'intervention,
    // l'annulation d'affectation est refusée pour ne jamais détruire ces saisies.
    if ($wouldResetInterventions && $this->demandeHasRecordedInterventionSaisies($demande)) {
      return response()->json([
        'message' => "Annulation impossible : le technicien a déjà enregistré des données d'intervention "
        . 'sur cette demande (contrôles, essais, photos ou questionnaire). '
        . 'Une réaffectation les supprimerait définitivement.',
      ], 422);
    }

    DB::transaction(function () use ($demande, $request, $data): void {
      $old    = $demande->statut;
      $userId = $request->user()->id;
      $demande->loadMissing('assignedUser');
      $assigneeRole = strtolower((string) ($demande->assignedUser?->role ?? ''));

      $open = WorkflowAffectation::query()
        ->where('demande_id', $demande->id)
        ->where('statut', 'en_cours')
        ->get();

      foreach ($open as $wf) {
        $prefix = trim((string) ($wf->commentaire ?? ''));
        $note   = 'Annulée par ADV/administrateur : réaffectation à un autre technicien.';
        $wf->update([
          'statut'      => 'annulee',
          'date_fin'    => now(),
          'commentaire' => $prefix !== '' ? $prefix . "\n" . $note : $note,
        ]);
      }

      $resetInterventions = $old === 'en_cours' && in_array($assigneeRole, ['installateur', 'verificateur'], true);
      if ($resetInterventions) {
        // Cas traitement terrain en cours : on purge les saisies incomplètes avant réaffectation.
        Intervention::query()->where('demande_id', $demande->id)->delete();
      }

      $motif = isset($data['motif']) ? trim($data['motif']) : null;
      $motif = $motif !== '' ? $motif : null;

      $demande->assigned_to = null;
      // Conserve l'état métier déjà atteint (ex: en_attente_validation_rts) :
      // on annule seulement l'affectation, sans "reculer" les étapes déjà terminées.
      $demande->statut = $resetInterventions ? 'en_attente_affectation' : $old;
      if ($resetInterventions) {
        $demande->current_phase = 1;
      }
      $this->setAssignmentRoleConstraint($demande, $assigneeRole);
      $demande->signalement_reaffectation_at    = null;
      $demande->signalement_reaffectation_par   = null;
      $demande->signalement_reaffectation_motif = null;
      $demande->save();

      $this->recordHistorique(
        $demande,
        $old,
        $demande->statut,
        $userId,
        'Annulation de l’affectation par ADV/administrateur pour réaffectation.'
        . ($resetInterventions ? ' Les saisies d’intervention en cours ont été supprimées.' : '')
        . ($motif ? ' Motif : ' . $motif : '')
      );
    });

    $this->syncDefaultMessengerParticipants($demande->fresh());

    $demande->load(['demandeType', 'client', 'vehicule', 'chronotachygraphe', 'creator', 'assignedUser']);

    return new DemandeResource($demande->fresh());
  }

  /**
   * RTC / S-RTC affecté : libère sa propre affectation. La demande reste en attente de validation RTC,
   * sans affectation, pour qu'ADV / administrateur la réaffecte à un autre RTC / S-RTC.
   */
  public function annulerAffectationRtc(Request $request, Demande $demande): DemandeResource | \Illuminate\Http\JsonResponse
  {
    $this->authorize('annulerAffectationRtc', $demande);

    $data = $request->validate([
      'motif' => ['nullable', 'string', 'max:2000'],
    ]);

    $roleLabel = $request->user()->hasRole('sous_rts') ? 'S-RTC' : 'RTC';

    DB::transaction(function () use ($demande, $request, $data, $roleLabel): void {
      $old    = $demande->statut;
      $userId = $request->user()->id;

      $open = WorkflowAffectation::query()
        ->where('demande_id', $demande->id)
        ->where('statut', 'en_cours')
        ->get();

      foreach ($open as $wf) {
        $prefix = trim((string) ($wf->commentaire ?? ''));
        $note   = 'Annulée par ' . $roleLabel . ' : demande libérée pour réaffectation ADV.';
        $wf->update([
          'statut'      => 'annulee',
          'date_fin'    => now(),
          'commentaire' => $prefix !== '' ? $prefix . "\n" . $note : $note,
        ]);
      }

      $motif = isset($data['motif']) ? trim($data['motif']) : null;
      $motif = $motif !== '' ? $motif : null;

      $demande->assigned_to = null;
      $this->setAssignmentRoleConstraint($demande, null);
      $demande->save();

      $this->recordHistorique(
        $demande,
        $old,
        $demande->statut,
        $userId,
        'Annulation de l’affectation par ' . $roleLabel . ' — demande libérée pour réaffectation ADV / administrateur.'
        . ($motif ? ' Motif : ' . $motif : '')
      );
    });

    $demande->refresh();
    $this->clearDemandeNotifications($demande);
    $this->notifyRole('admin', 'rtc_released', $demande, $request->user());
    $this->notifyRole('dv', 'rtc_released', $demande, $request->user());

    $this->syncDefaultMessengerParticipants($demande);

    $demande->load(['demandeType', 'client', 'vehicule', 'chronotachygraphe', 'creator', 'assignedUser']);

    return new DemandeResource($demande->fresh());
  }

  /**
   * Changement de type de demande (admin uniquement).
   *
   * Met à jour type_demande_id + wizard_metadata.prestation_codes.
   * Conserve les interventions existantes (traçabilité) et crée celles manquantes.
   * Régénère les numéros de documents (CERT, RV, fiche) selon le nouveau type.
   * Ne modifie aucune donnée déjà saisie (interventions, photos, mesures, etc.).
   */
  public function changeType(Request $request, Demande $demande): DemandeResource | \Illuminate\Http\JsonResponse {
    /** @var User|null $actor */
    $actor = $request->user();
    if (!$actor || !$actor->hasRole('admin')) {
      return response()->json(['message' => 'Accès réservé aux administrateurs.'], 403);
    }

    $data = $request->validate([
      'type_demande_id' => ['required', 'exists:demande_types,id'],
    ]);

    $newType = DemandeType::query()->findOrFail($data['type_demande_id']);
    $oldType = $demande->demandeType;

    if ($oldType && $newType->id === $oldType->id) {
      return response()->json(['message' => 'Le nouveau type est identique à l\'actuel.'], 422);
    }

    $oldCode = strtolower(trim((string) ($oldType?->code ?? '')));
    $newCode = strtolower(trim((string) $newType->code));

    // Règle de changement de type :
    // - Installation+VAI → VP : toujours accepté, quel que soit la situation de la demande.
    // - VP → Installation+VAI : uniquement si la demande n'a pas encore été validée, afin de
    //   forcer l'application du workflow de traitement du type Installation+VAI.
    if ($oldCode === 'vp' && $newCode === 'installation' && $demande->statut === 'validee') {
      return response()->json([
        'message' => 'Impossible de passer une demande VP validée en Installation + VAI : le changement n\'est autorisé qu\'avant la validation de la demande.',
      ], 422);
    }

    // Règle « même jour » : le type ne peut être changé que le jour de création de la demande,
    // sauf si aucune demande n'a encore été validée (séquences de numéros non figées).
    $createdSameDay = (bool) ($demande->date_demande?->isSameDay(now()) ?? $demande->created_at?->isSameDay(now()));
    $hasAnyValidee  = Demande::query()->where('statut', 'validee')->exists();

    if (!$createdSameDay && $hasAnyValidee) {
      return response()->json([
        'message' => 'Le type d\'une demande ne peut être changé que le jour de sa création (même jour), sauf si aucune demande n\'a encore été validée.',
      ], 422);
    }

    // Codes prestation correspondant au nouveau type
    $newCodes = match ($newType->code) {
      'installation' => ['installation', 'vai'],
      'vp'           => ['vp'],
      default        => [$newType->code],
    };

    // Notification admin/ADV : un type changé sur une demande déjà validée régénère les numéros
    // (certificat / fiche), le client doit être contacté pour récupérer le nouveau certificat.
    $wasAlreadyValidee = (string) $demande->statut === 'validee';

    DB::transaction(function () use ($demande, $newType, $newCodes, $actor, $wasAlreadyValidee): void {
      $oldTypeCode         = $demande->demandeType?->code ?? '—';
      $oldTypeKey          = strtolower(trim((string) $oldTypeCode));
      $newTypeKey          = strtolower(trim((string) $newType->code));
      $oldNumeroCertificat = $demande->numero_certificat;
      $oldNumeroFiche      = $demande->numero_fiche_intervention;

      // 1) Mettre à jour type_demande_id
      $demande->type_demande_id = $newType->id;

      // 2) Mettre à jour wizard_metadata.prestation_codes
      $meta                     = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
      $meta['prestation_codes'] = $newCodes;
      // prestation_choice pour compatibilité frontend
      $meta['prestation_choice'] = count($newCodes) === 2 ? 'installation_vai' : ($newCodes[0] ?? 'vp');
      // procédure appliquée cohérente avec le nouveau type (ordre de service, signaux frontend)
      $meta['conditions_contractuelles'] = array_merge(
        is_array($meta['conditions_contractuelles'] ?? null) ? $meta['conditions_contractuelles'] : [],
        ['procedure_appliquee' => $newType->code === 'installation' ? 'Inst+VAI' : 'VP'],
      );
      // Mémorise les numéros du type que l'on quitte pour les restaurer si on y revient :
      // un numéro une fois alloué à une demande ne doit jamais être perdu.
      $numerosParType              = is_array($meta['numeros_par_type'] ?? null) ? $meta['numeros_par_type'] : [];
      $numerosParType[$oldTypeKey] = [
        'certificat'         => $oldNumeroCertificat,
        'fiche_intervention' => $oldNumeroFiche,
      ];
      $meta['numeros_par_type'] = $numerosParType;
      $demande->wizard_metadata = $meta;

      // 2b) Recompasser les numéros du type quitté : réaffecter le numéro libéré au plus petit
      //     numéro encore en utilisation supérieur à lui (cascader), afin de ne jamais laisser
      //     de trou dans la séquence du type quitté.
      $yearDemande = (int) ($demande->date_demande?->format('Y') ?: now()->format('Y'));
      $oldBucket   = $oldTypeKey === 'vp' ? 'vp_seul' : 'vai_et_installation';

      if ($oldNumeroCertificat) {
        $this->recompactSequence(
          $oldTypeKey === 'vp'
          ? DocumentNumeroSequenceService::TYPE_CERTIFICAT_VP
          : DocumentNumeroSequenceService::TYPE_CERTIFICAT_INSTALLATION,
          $yearDemande,
          $oldNumeroCertificat,
          'numero_certificat',
          $oldBucket,
          $demande->id,
        );
      }

      if ($oldNumeroFiche) {
        $this->recompactSequence(
          $oldTypeKey === 'vp'
          ? DocumentNumeroSequenceService::TYPE_FICHE_INTERVENTION_VP
          : DocumentNumeroSequenceService::TYPE_FICHE_INTERVENTION_VAI,
          $yearDemande,
          $oldNumeroFiche,
          'numero_fiche_intervention',
          $oldBucket,
          $demande->id,
        );
      }

      // 3) Restaurer si possible les numéros déjà portés par cette même demande pour le nouveau type
      //    (reverse du changement) ; sinon les effacer pour régénération selon le nouveau type.
      //    numero_rapport_verification est conservé : la séquence rapport vérification (EN-VER-01)
      //    est partagée entre Installation+VAI et VP, sa régénération brûlerait un numéro inutilement.
      $storedNew                  = is_array($numerosParType[$newTypeKey] ?? null) ? $numerosParType[$newTypeKey] : [];
      $demande->numero_certificat = $this->numeroRestaurablePour(
        'numero_certificat',
        $storedNew['certificat'] ?? null,
        $demande->id,
      );
      $demande->numero_fiche_intervention = $this->numeroRestaurablePour(
        'numero_fiche_intervention',
        $storedNew['fiche_intervention'] ?? null,
        $demande->id,
      );
      $demande->save();

      // 4) Régénérer les numéros manquants (nouveau type) ; les numéros restaurés ci-dessus sont conservés.
      $demande->ensureNumerosDocumentsALaCreation();

      // 5) Notification admin/ADV : demande déjà validée dont le type (et donc les numéros) a changé.
      //    Le client doit être contacté pour récupérer le nouveau certificat (nouveau numéro).
      if ($wasAlreadyValidee) {
        $meta['type_change_notification'] = [
          'old_type_code'                 => $oldTypeCode,
          'new_type_code'                 => $newType->code,
          'old_numero_certificat'         => $oldNumeroCertificat,
          'new_numero_certificat'         => $demande->numero_certificat,
          'old_numero_fiche_intervention' => $oldNumeroFiche,
          'new_numero_fiche_intervention' => $demande->numero_fiche_intervention,
          'changed_at'                    => now()->toIso8601String(),
          'treated'                       => false,
        ];
        $demande->wizard_metadata = $meta;
        $demande->save();
      }

      // 6) Créer les interventions manquantes pour le nouveau type (ne pas supprimer les existantes)
      $this->ensureInterventionsForNewType($demande, $newCodes, $actor->id);

      // 7) Traçabilité dans historique_demandes
      $this->recordHistorique(
        $demande,
        $demande->statut,
        $demande->statut,
        $actor->id,
        "Type de demande changé de « {$oldTypeCode} » vers « {$newType->code} » par administrateur. Documents régénérés."
      );
    });

    $demande = $demande->fresh();
    $demande->load(['demandeType', 'client', 'vehicule', 'chronotachygraphe', 'creator', 'assignedUser']);

    return new DemandeResource($demande);
  }

  /**
   * Notifications admin/ADV : demandes déjà validées dont le type a changé (numéros documents
   * régénérés). Le client doit être recontacté pour récupérer le nouveau certificat (nouveau numéro).
   */
  public function typeChangeNotifications(Request $request): JsonResponse {
    $user = $request->user();

    if (empty($user) || !$user->hasRole(['admin', 'dv'])) {
      return response()->json(['message' => 'Accès réservé aux administrateurs / ADV.'], 403);
    }

    $demandes = Demande::query()
      ->where('statut', 'validee')
      ->where(function (Builder $q) {
        $q->where('wizard_metadata->type_change_notification', '!=', null)
          ->where('wizard_metadata->type_change_notification->treated', false);
      })
      ->with(['client', 'demandeType', 'vehicule'])
      ->orderByDesc('updated_at')
      ->get();

    $items = $demandes->map(fn(Demande $d): array=> [
      'id'                       => $d->id,
      'numero_demande'           => $d->numero_demande,
      'numero_certificat'        => $d->numero_certificat ?? $d->numero_certificat_provisoire ?? null,
      'statut'                   => $d->statut,
      'vehicule'                 => $d->vehicule ? [
        'immatriculation' => $d->vehicule->immatriculation,
        'marque'          => $d->vehicule->marque,
      ] : null,
      'client'                   => $d->client ? [
        'nom'       => $d->client->nom,
        'telephone' => $d->client->telephone,
        'email'     => $d->client->email,
      ] : null,
      'demande_type'             => $d->demandeType ? [
        'code'    => $d->demandeType->code,
        'libelle' => $d->demandeType->libelle,
      ] : null,
      'type_change_notification' => $d->wizard_metadata['type_change_notification'] ?? null,
    ])->values();

    return response()->json([
      'data'  => $items,
      'count' => $items->count(),
    ]);
  }

  /**
   * Marque une notification de changement de type comme traitée (le client a été recontacté).
   */
  public function markTypeChangeNotificationTreated(Request $request, Demande $demande): JsonResponse {
    $user = $request->user();

    if (empty($user) || !$user->hasRole('admin')) {
      return response()->json(['message' => 'Seul l\'administrateur peut supprimer ou marquer cette notification comme traitée.'], 403);
    }

    $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
    if (isset($meta['type_change_notification']) && is_array($meta['type_change_notification'])) {
      $meta['type_change_notification']['treated'] = true;
      $demande->wizard_metadata                    = $meta;
      $demande->save();
    }

    return response()->json(['message' => 'Notification marquée comme traitée.']);
  }

  /**
   * Restaure le numéro de document déjà porté par cette même demande s'il est libre, sinon null
   * (régénération). Garantit qu'un numéro alloué n'est jamais perdu lors d'un aller-retour de type.
   */
  private function numeroRestaurablePour(string $column, mixed $stored, int $demandeId): ?string {
    $value = is_string($stored) || is_numeric($stored) ? trim((string) $stored) : '';
    if ($value === '' || $value === '—') {
      return null;
    }

    $alreadyUsedElsewhere = Demande::query()
      ->where('id', '!=', $demandeId)
      ->where($column, $value)
      ->exists();

    return $alreadyUsedElsewhere ? null : $value;
  }

  /**
   * Crée les interventions manquantes pour les types de prestation donnés.
   * Ne supprime jamais les interventions existantes (traçabilité).
   */
  private function ensureInterventionsForNewType(Demande $demande, array $codes, int $userId): void {
    $typesToEnsure = [];
    if (in_array('installation', $codes, true)) {
      $typesToEnsure[] = 'installation';
    }
    if (in_array('vai', $codes, true)) {
      $typesToEnsure[] = 'vai';
    }
    if (in_array('vp', $codes, true)) {
      $typesToEnsure[] = 'vp';
    }
    if ($typesToEnsure === []) {
      $typesToEnsure = ['vp'];
    }

    $technicienId = $demande->assigned_to;

    foreach ($typesToEnsure as $typeIntervention) {
      $hasType = $demande->interventions()
                         ->where('type_intervention', $typeIntervention)
                         ->exists();
      if ($hasType) {
        continue;
      }

      for ($phase = 1; $phase <= 3; $phase++) {
        Intervention::query()->create([
          'demande_id'        => $demande->id,
          'phase'             => $phase,
          'type_intervention' => $typeIntervention,
          'technicien_id'     => $technicienId,
          'date_intervention' => now()->toDateString(),
          'created_by'        => $userId,
        ]);
      }
    }
  }

  /**
   * Recompasser une séquence après libération d'un numéro :
   * réaffecte le numéro libéré ($freedValue) au plus petit numéro encore en utilisation
   * supérieur à lui, puis cascade jusqu'à ce qu'il n'y ait plus de trous.
   * Met à jour le last_num de la séquence pour que la prochaine allocation reprenne
   * juste au-dessus du max en utilisation restant.
   */
  private function recompactSequence(
    string $sequenceType,
    int $year,
    string $freedValue,
    string $column,
    string $prestationBucket,
    int $excludeDemandeId,
  ): void {
    $isCert = str_starts_with($freedValue, 'CERT');
    $freed  = (int) ($isCert
      ? DocumentNumeroSequenceService::sequenceFromCertificatStyleNumero($freedValue, $year)
      : DocumentNumeroSequenceService::sequenceFromRapportStyleNumero($freedValue, $year));

    if ($freed <= 0) {
      return;
    }

    // Récupérer toutes les demandes de même type (bucket) ayant un numéro supérieur au numéro libéré
    $candidates = Demande::query()
      ->where($column, '!=', '')
      ->whereNotNull($column)
      ->where('id', '!=', $excludeDemandeId)
      ->get()
      ->filter(fn(Demande $d) => $d->prestationBucket() === $prestationBucket)
      ->map(fn(Demande $d) => [
        'id'  => $d->id,
        'seq' => (int) ($isCert
          ? DocumentNumeroSequenceService::sequenceFromCertificatStyleNumero((string) $d->{$column}, $year)
          : DocumentNumeroSequenceService::sequenceFromRapportStyleNumero((string) $d->{$column}, $year)),
      ])
      ->filter(fn(array $r) => $r['seq'] > $freed)
      ->sortBy('seq')
      ->values();

    if ($candidates->isEmpty()) {
      // Aucun numéro supérieur en utilisation : rien à réaffecter.
      // Ajuster le last_num pour que le prochain reprenne juste au-dessus du max en utilisation.
      $maxInUse = Demande::query()
        ->where($column, '!=', '')
        ->whereNotNull($column)
        ->get()
        ->filter(fn(Demande $d) => $d->prestationBucket() === $prestationBucket)
        ->map(fn(Demande $d) => (int) ($isCert
          ? DocumentNumeroSequenceService::sequenceFromCertificatStyleNumero((string) $d->{$column}, $year)
          : DocumentNumeroSequenceService::sequenceFromRapportStyleNumero((string) $d->{$column}, $year)))
        ->max() ?? 0;

      DocumentNumeroSequenceService::setLastNum($sequenceType, $year, $maxInUse);

      return;
    }

    // Cascade : le plus bas au-dessus de freed descend dans le trou.
    // Sa valeur d'origine devient le nouveau freed ; on boucle jusqu'à épuisement.
    $currentFreed = $freed;

    foreach ($candidates as $candidate) {
      $donneurSeq = $candidate['seq'];

      if ($donneurSeq <= $currentFreed) {
        // Ce candidat a déjà été réaffecté (valeur ≤ freed courant), on saute.
        continue;
      }

      $donorDemande = Demande::findOrFail($candidate['id']);
      $yearAn       = $year;

      if ($column === 'numero_certificat') {
        $donorDemande->numero_certificat = sprintf('CERT- %04d /%d', $currentFreed, $yearAn);
      } else {
        $donorDemande->numero_fiche_intervention = sprintf('RV- %04d /%d', $currentFreed, $yearAn);
      }
      $donorDemande->save();

      $currentFreed = $donneurSeq;
    }

    // currentFreed = le numéro libéré tout en haut (le plus grand + 1)
    // Ajuster le last_num pour que la prochaine allocation reprenne à currentFreed
    DocumentNumeroSequenceService::setLastNum($sequenceType, $year, $currentFreed - 1);
  }

  /**
   * Vrai si au moins une intervention de la demande contient des saisies enregistrées
   * (contrôles, essais, questionnaire, photos ou champs terrain).
   */
  private function demandeHasRecordedInterventionSaisies(Demande $demande): bool {
    $interventions = Intervention::query()
      ->where('demande_id', $demande->id)
      ->with([
        'conditionsPrealable',
        'plombagesControle',
        'controleDisque',
        'essaisMetrologique',
        'test1000m',
        'reponsesQuestions',
        'photosVehicule',
      ])
      ->get();

    foreach ($interventions as $iv) {
      if ($this->interventionHasFichePayloadData($iv, (string) $iv->type_intervention)) {
        return true;
      }

      if ($iv->photosVehicule->isNotEmpty()) {
        return true;
      }

      if ($iv->heure_debut !== null
        || $iv->heure_fin !== null
        || $iv->temperature_controle !== null
        || filled($iv->lieu_controle)
        || filled($iv->observations_generales)
      ) {
        return true;
      }
    }

    return false;
  }

  private function generateNextOrdreService(): string {
    $year = (int) now()->format('Y');
    $next = \App\Services\DocumentNumeroSequenceService::allocateNext(
      \App\Services\DocumentNumeroSequenceService::TYPE_ORDRE_SERVICE,
      $year,
    );

    return sprintf('%04d/%d', $next, $year);
  }

  public function soumettreRts(Request $request, Demande $demande): DemandeResource {
    $this->authorize('submitToRts', $demande);

    $old             = $demande->statut;
    $demande->statut = 'en_attente_validation_rts';
    $demande->save();

    $this->recordHistorique($demande, $old, $demande->statut, $request->user()->id, 'Soumission au RTC');

    $this->notifyRole('rts', 'submitted_to_rts', $demande);

    $this->syncDefaultMessengerParticipants($demande);

    $demande->load(['demandeType', 'client', 'vehicule', 'chronotachygraphe', 'creator', 'assignedUser']);

    return new DemandeResource($demande->fresh());
  }

  public function valider(Request $request, Demande $demande): DemandeResource {
    $this->authorize('validateRts', $demande);

    $demande->markAsValideeByRts($request->user()->id, 'Validation RTC');

    $this->clearDemandeNotifications($demande);
    $this->notifyUser($demande->creator, 'validated', $demande);
    $this->notifyUser($demande->assignedUser, 'validated', $demande);

    $this->syncDefaultMessengerParticipants($demande);

    $demande->load(['demandeType', 'client', 'vehicule', 'chronotachygraphe', 'creator', 'assignedUser']);

    return new DemandeResource($demande->fresh());
  }

  public function rejeter(Request $request, Demande $demande): DemandeResource | \Illuminate\Http\JsonResponse {
    $this->authorize('rejectRts', $demande);

    $data = $request->validate([
      'description'          => ['required', 'string'],
      'cause_id'             => ['nullable', 'exists:causes_rejet,id'],
      'commentaire_rejeteur' => ['nullable', 'string'],
      'peut_etre_ressoumis'  => ['sometimes', 'boolean'],
    ]);

    $old                      = $demande->statut;
    $demande->statut          = 'rejetee';
    $demande->rejet_categorie = 'non_conforme';
    $demande->save();

    RejetDemande::query()->create([
      'demande_id'              => $demande->id,
      'workflow_affectation_id' => null,
      'cause_id'                => $data['cause_id'] ?? null,
      'description'             => $data['description'],
      'commentaire_rejeteur'    => $data['commentaire_rejeteur'] ?? null,
      'peut_etre_ressoumis'     => $data['peut_etre_ressoumis'] ?? false,
      'rejete_par'              => $request->user()->id,
    ]);

    $this->recordHistorique($demande, $old, $demande->statut, $request->user()->id, 'Rejet RTC');

    $this->clearDemandeNotifications($demande);
    $this->notifyUser($demande->creator, 'rejected', $demande);
    $this->notifyUser($demande->assignedUser, 'rejected', $demande);

    $this->syncDefaultMessengerParticipants($demande);

    $demande->load(['demandeType', 'client', 'vehicule', 'chronotachygraphe', 'creator', 'assignedUser']);

    return new DemandeResource($demande->fresh());
  }

  /**
   * Marquage non conforme depuis le terrain (installateur / vérificateur) lorsque les données
   * véhicule / chronotachygraphe ressaisies ne correspondent pas à la création de la demande.
   */
  public function marquerNonConformeTerrain(Request $request, Demande $demande): DemandeResource | \Illuminate\Http\JsonResponse {
    $this->authorize('marquerNonConformeTerrain', $demande);

    $data = $request->validate([
      'description' => ['nullable', 'string'],
    ]);

    $demande->refresh();

    if (!in_array($demande->statut, ['en_cours', 'en_attente_affectation'], true)) {
      return response()->json(['message' => 'Cette demande ne peut plus être marquée non conforme depuis le terrain.'], 422);
    }

    $old                      = $demande->statut;
    $demande->statut          = 'rejetee';
    $demande->rejet_categorie = 'nok';
    $demande->assigned_to     = null;
    $demande->save();

    \App\Models\RejetDemande::query()->create([
      'demande_id'              => $demande->id,
      'workflow_affectation_id' => null,
      'cause_id'                => null,
      'description'             => $data['description'] ?? 'Données véhicule / chronotachygraphe non conformes à la création de la demande.',
      'commentaire_rejeteur'    => null,
      'peut_etre_ressoumis'     => false,
      'rejete_par'              => $request->user()->id,
    ]);

    $this->recordHistorique($demande, $old, $demande->statut, $request->user()->id, 'Marqué NOK (terrain)');
    $this->clearDemandeNotifications($demande);

    return response()->json([
      'data' => [
        'id' => $demande->id,
        'statut' => $demande->statut,
        'rejet_categorie' => $demande->rejet_categorie,
      ],
    ]);
  }

  public function reaffecter(Request $request, Demande $demande): DemandeResource | \Illuminate\Http\JsonResponse {
    $this->authorize('reaffecterApresRejet', $demande);

    $data = $request->validate([
      'assigned_to' => ['nullable', 'exists:users,id'],
    ]);

    $old                      = $demande->statut;
    $demande->statut          = 'en_attente_affectation';
    $demande->rejet_categorie = null;
    if (!empty($data['assigned_to'])) {
      $assignee = User::query()->findOrFail($data['assigned_to']);
      if (!$assignee->active) {
        return response()->json(['message' => 'Utilisateur inactif.'], 422);
      }
      $demande->assigned_to = $assignee->id;
      $demande->statut      = 'en_cours';
    }
    $demande->save();

    $this->recordHistorique($demande, $old, $demande->statut, $request->user()->id, 'Réaffectation après rejet');

    if (!empty($data['assigned_to'])) {
      $assignee = User::query()->findOrFail($data['assigned_to']);
      $this->clearDemandeNotifications($demande);
      $this->createNotification($assignee, 'assignment', $demande, $request->user());
      $this->syncInterventionTechnicienForRole($demande->refresh(), $assignee);
    }

    $this->syncDefaultMessengerParticipants($demande);

    $demande->load(['demandeType', 'client', 'vehicule', 'chronotachygraphe', 'creator', 'assignedUser']);

    return new DemandeResource($demande->fresh());
  }

  /**
   * @param  array<string, mixed>|null  $c
   */
  private function chronotachygraphePayloadIsComplete(?array $c): bool {
    if ($c === null || $c === []) {
      return false;
    }
    foreach (['marque', 'type_modele', 'numero_serie', 'annee_fabrication', 'v_max', 'numero_homologation'] as $key) {
      $val = $c[$key] ?? null;
      if ($val === null || $val === '') {
        return false;
      }
    }

    return true;
  }

  private function assignmentRoleConstraint(Demande $demande): ?string {
    $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
    $role = strtolower(trim((string) ($meta['reaffect_role_cible'] ?? '')));

    return in_array($role, ['installateur', 'verificateur', 'rts', 'sous_rts'], true) ? $role : null;
  }

  private function setAssignmentRoleConstraint(Demande $demande, ?string $role): void {
    $meta       = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
    $normalized = strtolower(trim((string) ($role ?? '')));
    if (in_array($normalized, ['installateur', 'verificateur', 'rts', 'sous_rts'], true)) {
      $meta['reaffect_role_cible'] = $normalized;
    } else {
      unset($meta['reaffect_role_cible']);
    }

    $demande->wizard_metadata = $meta === [] ? null : $meta;
  }

  private function recordHistorique(Demande $demande, ?string $ancien, string $nouveau, int $userId, ?string $commentaire): void {
    HistoriqueDemande::query()->create([
      'demande_id'     => $demande->id,
      'ancien_statut'  => $ancien,
      'nouveau_statut' => $nouveau,
      'utilisateur_id' => $userId,
      'commentaire'    => $commentaire,
    ]);
  }

  /**
   * @return array<string, string>
   */
  private function captureAdministrativeDemandSnapshot(Demande $demande): array {
    $demande->loadMissing(['client', 'vehicule', 'chronotachygraphe']);

    $meta         = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
    $clientMeta   = is_array($meta['client'] ?? null) ? $meta['client'] : [];
    $vehiculeMeta = is_array($meta['vehicule'] ?? null) ? $meta['vehicule'] : [];
    $chronoMeta   = is_array($meta['chronotachygraphe'] ?? null) ? $meta['chronotachygraphe'] : [];

    return [
      'demande.numero_demande'                => $this->historyValueToString($demande->numero_demande ?? null),
      'demande.numero_ordre_service'          => $this->historyValueToString($demande->numero_ordre_service ?? null),
      'demande.type_demande_id'               => $this->historyValueToString($demande->type_demande_id ?? null),
      'demande.assigned_to'                   => $this->historyValueToString($demande->assigned_to ?? null),
      'client.nom'                            => $this->historyValueToString($demande->client?->nom ?? ($clientMeta['nom'] ?? null)),
      'client.cin'                            => $this->historyValueToString($demande->client?->cin ?? ($clientMeta['cin'] ?? null)),
      'client.adresse'                        => $this->historyValueToString($demande->client?->adresse ?? ($clientMeta['adresse'] ?? null)),
      'client.telephone'                      => $this->historyValueToString($demande->client?->telephone ?? ($clientMeta['telephone'] ?? null)),
      'client.email'                          => $this->historyValueToString($demande->client?->email ?? ($clientMeta['email'] ?? null)),
      'vehicule.immatriculation'              => $this->historyValueToString($demande->vehicule?->immatriculation ?? ($vehiculeMeta['immatriculation'] ?? null)),
      'vehicule.numero_chassis'               => $this->historyValueToString($demande->vehicule?->numero_chassis ?? ($vehiculeMeta['numero_chassis'] ?? null)),
      'vehicule.marque'                       => $this->historyValueToString($demande->vehicule?->marque ?? ($vehiculeMeta['marque'] ?? null)),
      'vehicule.proprietaire'                 => $this->historyValueToString($demande->vehicule?->proprietaire ?? ($vehiculeMeta['proprietaire'] ?? null)),
      'vehicule.type_vehicule'                => $this->historyValueToString($demande->vehicule?->type_vehicule ?? ($vehiculeMeta['type_vehicule'] ?? null)),
      'vehicule.date_mec'                     => $this->historyValueToString($demande->vehicule?->date_mec?->format('Y-m-d') ?? ($vehiculeMeta['date_mec'] ?? null)),
      'vehicule.kilometrage_actuel'           => $this->historyValueToString($demande->vehicule?->kilometrage_actuel ?? ($vehiculeMeta['kilometrage_actuel'] ?? null)),
      'chronotachygraphe.marque'              => $this->historyValueToString($demande->chronotachygraphe?->marque ?? ($chronoMeta['marque'] ?? null)),
      'chronotachygraphe.type_modele'         => $this->historyValueToString($demande->chronotachygraphe?->type_modele ?? ($chronoMeta['type_modele'] ?? $chronoMeta['type'] ?? null)),
      'chronotachygraphe.numero_serie'        => $this->historyValueToString($demande->chronotachygraphe?->numero_serie ?? ($chronoMeta['numero_serie'] ?? null)),
      'chronotachygraphe.numero_homologation' => $this->historyValueToString($demande->chronotachygraphe?->numero_homologation ?? ($chronoMeta['numero_homologation'] ?? null)),
      'chronotachygraphe.v_max'               => $this->historyValueToString($demande->chronotachygraphe?->v_max ?? ($chronoMeta['v_max'] ?? null)),
      'chronotachygraphe.voltage'             => $this->historyValueToString($demande->chronotachygraphe?->voltage ?? ($chronoMeta['voltage'] ?? null)),
      'wizard_metadata.conflit_interet'       => $this->historyValueToString($meta['conflit_interet'] ?? null),
      'wizard_metadata.distance_parcourue'    => $this->historyValueToString($meta['distance_parcourue'] ?? null),
    ];
  }

  /**
   * @param  array<string, string>  $before
   * @param  array<string, string>  $after
   * @return array<string, array{old: string, new: string}>
   */
  private function diffFlatSnapshots(array $before, array $after): array {
    $changes = [];
    foreach (array_unique(array_merge(array_keys($before), array_keys($after))) as $field) {
      $old = (string) ($before[$field] ?? '');
      $new = (string) ($after[$field] ?? '');
      if ($old !== $new) {
        $changes[$field] = ['old' => $old, 'new' => $new];
      }
    }

    return $changes;
  }

  /**
   * @param  array<string, array{old: string, new: string}>  $changes
   */
  private function recordAdministrativeDemandHistory(Demande $demande, Request $request, array $changes): void {
    $parts = [];
    foreach ($changes as $field => $change) {
      $parts[] = $field . ': ' . $this->historyValueToString($change['old']) . ' -> ' . $this->historyValueToString($change['new']);
    }

    $commentaire = sprintf(
      'Correction admin demande #%d: %s',
      (int) $demande->id,
      implode('; ', $parts),
    );

    if (strlen($commentaire) > 60000) {
      $commentaire = substr($commentaire, 0, 59980) . '...';
    }

    HistoriqueDemande::query()->create([
      'demande_id'     => $demande->id,
      'ancien_statut'  => null,
      'nouveau_statut' => null,
      'utilisateur_id' => $request->user()?->id,
      'commentaire'    => $commentaire,
    ]);
  }

  private function historyValueToString(mixed $value): string {
    if ($value === null) {
      return 'null';
    }

    if ($value instanceof \DateTimeInterface) {
      return $value->format('Y-m-d H:i:s');
    }

    if (is_bool($value)) {
      return $value ? 'true' : 'false';
    }

    if (is_array($value) || is_object($value)) {
      return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: 'null';
    }

    $text = trim((string) $value);

    return $text === '' ? 'null' : $text;
  }

  /**
   * Numéro au format 0001/2026, incrémenté par année civile (séquence verrouillée en transaction).
   */
  private function generateUniqueNumero(): string {
    $year = (int) now()->year;
    $seq  = $this->allocateNextDemandeSequence($year);

    return sprintf('%04d/%d', $seq, $year);
  }

  private function allocateNextDemandeSequence(int $year): int {
    return DB::transaction(function () use ($year) {
      DocumentNumeroSequenceService::ensureDemandeRow($year);

      $row = DB::table('demande_numero_sequences')
        ->where('annee', $year)
        ->lockForUpdate()
        ->first();

      if ($row === null) {
        throw new \RuntimeException('Impossible d’allouer un numéro de demande.');
      }

      $dbMax = DocumentNumeroSequenceService::maxDemandeSequenceFromDb($year);
      $next  = max((int) $row->last_num, $dbMax) + 1;

      DB::table('demande_numero_sequences')
        ->where('annee', $year)
        ->update([
          'last_num'   => $next,
          'updated_at' => now(),
        ]);

      return $next;
    });
  }

  private function syncDefaultMessengerParticipants(Demande $demande): void {
    app(DemandeDefaultConversationSyncService::class)->syncForDemande($demande);
  }

  /**
   * DomPDF ne gère pas le bidi arabe : ar-php façonne toute la phrase (nom latin inclus) en ordre visuel LTR.
   * Afficher avec direction:ltr + text-align:right et police Amiri (ArabicPdf).
   */
  private function shapeArabicForPdf(string $text, int $maxChars = 400): string {
    if (trim($text) === '') {
      return '';
    }

    try {
      $arabic = new Arabic();

      return $arabic->utf8Glyphs($text, $maxChars, false, false);
    } catch (\Throwable $e) {
      \Log::warning('ar-php utf8Glyphs: ' . $e->getMessage());

      return $text;
    }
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
      'validated' => "Votre {$label} a été validée par le RTC",
      'rejected' => "Votre {$label} a été rejetée par le RTC",
      'demande_completed' => "{$label} terminée par {$actorName} — Veuillez l'assigner",
      'demande_claimed' => "{$label} prise en charge par {$actorName} — Propriétaire {$proprietaire}",
      'rtc_released' => "{$label} libérée par {$actorName} — Veuillez la réaffecter au RTC / S-RTC",
      'new_demande' => "Nouvelle demande de type {$label} à traiter — Propriétaire {$proprietaire}",
      default => "{$label} — Propriétaire {$proprietaire}",
    };
  }

  private function createNotification(User $user, string $type, ?Demande $demande, ?User $actor = null): void {
    if (!$demande) {
      return;
    }

    UserNotification::create([
      'user_id'    => $user->id,
      'type'       => $type,
      'demande_id' => $demande->id,
      'message'    => $this->buildNotificationMessage($type, $demande, $actor),
      'created_at' => now(),
    ]);
  }

  private function notifyRole(string $role, string $type, ?Demande $demande, ?User $actor = null): void {
    if (!$demande) {
      return;
    }

    User::query()->where('role', $role)->where('active', true)->each(function (User $user) use ($type, $demande, $actor) {
      $this->createNotification($user, $type, $demande, $actor);
    });
  }

  private function notifyUser(?User $user, string $type, ?Demande $demande, ?User $actor = null): void {
    if ($user && $demande) {
      $this->createNotification($user, $type, $demande, $actor);
    }
  }

  private function clearDemandeNotifications(Demande $demande): void {
    UserNotification::query()
      ->where('demande_id', $demande->id)
      ->delete();
  }
}
