<?php

namespace App\Http\Controllers\Api;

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
use App\Models\ReponseQuestion;
use App\Models\RejetDemande;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\Validation;
use App\Models\Vehicule;
use App\Models\WorkflowAffectation;
use App\Services\DemandeDefaultConversationSyncService;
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
use App\Services\DemandeListExportService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DemandeController extends Controller
{
    private function centreConfiguration(): CentreConfiguration
    {
        return CentreConfiguration::current();
    }

    private function centreAssetLocalPath(string $assetKey): ?string
    {
        return CentreAsset::currentForKey($assetKey)->resolvedLocalPath();
    }

    /**
     * @return array{path: string|null, ok: bool, url: string, key: string}
     */
    private function centreAssetPayload(string $assetKey): array
    {
        $asset = CentreAsset::currentForKey($assetKey);
        $path = $asset->resolvedLocalPath();

        return [
            'path' => $path !== null ? str_replace('\\', '/', $path) : null,
            'ok' => $path !== null && is_readable($path),
            'url' => $asset->publicUrl(),
            'key' => $assetKey,
        ];
    }

    /**
     * @return array{ligne1: string, ligne2: string, ligne3: string, ligne4: string}
     */
    private function centreFooterPayload(): array
    {
        $centre = $this->centreConfiguration();

        $line1Parts = array_filter([
            trim((string) $centre->centre_nom),
            trim((string) $centre->adresse),
        ]);
        if (filled($centre->ville)) {
            $line1Parts[] = trim((string) $centre->ville).' - Maroc';
        }
        $line2Parts = [];
        if (filled($centre->telephone)) {
            $line2Parts[] = 'Tél: '.trim((string) $centre->telephone);
        }
        if (filled($centre->email)) {
            $line2Parts[] = 'Email: '.trim((string) $centre->email);
        }

        $line3Parts = [];
        foreach (['ICE' => 'ice', 'RC' => 'rc', 'Patente' => 'patente'] as $label => $field) {
            if (filled($centre->{$field})) {
                $line3Parts[] = $label.': '.trim((string) $centre->{$field});
            }
        }

        $line4Parts = [];
        foreach (['IF' => 'if_fiscal', 'CNSS' => 'cnss'] as $label => $field) {
            if (filled($centre->{$field})) {
                $line4Parts[] = $label.': '.trim((string) $centre->{$field});
            }
        }

        return [
            'ligne1' => implode(', ', $line1Parts),
            'ligne2' => implode(' / ', $line2Parts),
            'ligne3' => implode(' - ', $line3Parts),
            'ligne4' => implode(' - ', $line4Parts),
        ];
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Demande::class);

        $user = $request->user();
        $fifoRoles = ['installateur', 'verificateur', 'rts', 'sous_rts'];
        $useFifoOrdering = $user->hasRole($fifoRoles)
            && ! $user->hasRole(['admin', 'dv']);

        $query = Demande::query()
            ->with(['demandeType', 'client', 'vehicule', 'assignedUser', 'latestRejet', 'interventions.technicien', 'validations.utilisateur'])
            /* Ordre des onglets :
             *   1. Demandes NON validées d'abord (à traiter), la plus ancienne affectation en tête ;
             *   2. Puis les clôturées (validées / rejetées), les plus récentes en premier. */
            ->orderByRaw("CASE WHEN statut IN ('validee', 'rejetee') THEN 1 ELSE 0 END ASC")
            ->orderByRaw("CASE WHEN statut IN ('validee', 'rejetee') THEN NULL ELSE COALESCE(date_demande, created_at) END ASC")
            ->orderByRaw('COALESCE(date_demande, created_at) DESC')
            ->orderByDesc('id');

        $this->applyDemandeIndexFilters($query, $request);

        $perPage = min((int) $request->query('per_page', 15), 100);
        $paginator = $query->paginate($perPage);

        $isTechOnly = $user->hasRole(['installateur', 'verificateur'])
            && ! $user->hasRole(['admin', 'dv', 'rts', 'sous_rts', 'rc', 'dr', 'rq']);

        $canVoirSignalees = $user->hasRole(['admin', 'dv']);

        $additional = $this->demandeIndexTabCountsPayload($request, $user, $isTechOnly, $canVoirSignalees);

        return DemandeResource::collection($paginator)->additional($additional);
    }

    /**
     * Export Excel (.xlsx) des demandes selon les mêmes filtres que la liste (traitement par chunks).
     */
    public function exportExcel(Request $request, DemandeListExportService $exportService): StreamedResponse
    {
        $this->authorize('viewAny', Demande::class);

        $user = $request->user();
        $fifoRoles = ['installateur', 'verificateur', 'rts', 'sous_rts'];
        $useFifoOrdering = $user->hasRole($fifoRoles)
            && ! $user->hasRole(['admin', 'dv']);

        $query = Demande::query()->with([
            'demandeType',
            'client',
            'vehicule',
            'assignedUser',
            'latestRejet',
            'validations.utilisateur',
        ]);

        $this->applyDemandeIndexFilters($query, $request);

        return $exportService->streamXlsx($query, $user, $useFifoOrdering);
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
    private function demandeIndexTabCountsPayload(Request $request, User $user, bool $isTechOnly, bool $canVoirSignalees): array
    {
        $ttl = (int) env('DEMANDE_INDEX_COUNTS_CACHE_TTL', 20);
        if ($ttl <= 0) {
            return $this->computeDemandeIndexTabCounts($request, $user, $isTechOnly, $canVoirSignalees);
        }

        $facet = $request->only(['q', 'statut', 'date_from', 'date_to', 'scope']);
        ksort($facet);
        $cacheKey = 'demande_index_tab_counts:v1:'.$user->id.':'.hash('sha256', json_encode($facet, JSON_THROW_ON_ERROR));

        return Cache::remember($cacheKey, $ttl, fn () => $this->computeDemandeIndexTabCounts($request, $user, $isTechOnly, $canVoirSignalees));
    }

    /**
     * @return array{
     *     rejetees_count: int,
     *     non_conformes_count: int,
     *     signalees_reaffectation_count: int,
     *     attente_action_dv_count: int
     * }
     */
    private function computeDemandeIndexTabCounts(Request $request, User $user, bool $isTechOnly, bool $canVoirSignalees): array
    {
        $countBase = array_merge($request->query(), [
            'statut' => null,
            'page' => 1,
            'per_page' => 1,
        ]);
        $countRefusRequest = Request::create($request->path(), 'GET', array_merge($countBase, ['tab' => 'rejetees']));
        $countRefusRequest->setUserResolver(fn () => $request->user());
        $countNcRequest = Request::create($request->path(), 'GET', array_merge($countBase, ['tab' => 'non_conformes']));
        $countNcRequest->setUserResolver(fn () => $request->user());

        $countRefusQuery = Demande::query();
        $this->applyDemandeIndexFilters($countRefusQuery, $countRefusRequest);
        $countNcQuery = Demande::query();
        $this->applyDemandeIndexFilters($countNcQuery, $countNcRequest);

        $countSignaleesRequest = Request::create($request->path(), 'GET', array_merge($countBase, ['tab' => 'signalees_reaffectation']));
        $countSignaleesRequest->setUserResolver(fn () => $request->user());
        $countSignaleesQuery = Demande::query();
        $this->applyDemandeIndexFilters($countSignaleesQuery, $countSignaleesRequest);

        $countAttenteDvRequest = Request::create($request->path(), 'GET', array_merge($countBase, ['tab' => 'attente_action_dv']));
        $countAttenteDvRequest->setUserResolver(fn () => $request->user());
        $countAttenteDvQuery = Demande::query();
        $this->applyDemandeIndexFilters($countAttenteDvQuery, $countAttenteDvRequest);

        return [
            /* Onglet « Refus client » masqué pour les techniciens : ne pas confondre avec leurs rejets terrain. */
            'rejetees_count' => $isTechOnly ? 0 : $countRefusQuery->count(),
            'non_conformes_count' => $countNcQuery->count(),
            'signalees_reaffectation_count' => ($isTechOnly || ! $canVoirSignalees) ? 0 : $countSignaleesQuery->count(),
            'attente_action_dv_count' => ($isTechOnly || ! $canVoirSignalees) ? 0 : $countAttenteDvQuery->count(),
        ];
    }

    private function applyDemandeIndexFilters(Builder $query, Request $request): void
    {
        $user = $request->user();
        $tab = (string) $request->query('tab', 'toutes');
        $scope = (string) $request->query('scope', '');
        $isTechOnly = $user->hasRole(['installateur', 'verificateur'])
            && ! $user->hasRole(['admin', 'dv', 'rts', 'sous_rts', 'rc', 'dr', 'rq']);

        if ($isTechOnly) {
            if (in_array($tab, ['rejetees', 'non_conformes'], true)) {
                $query->whereRejetNonConforme()
                    ->whereHas('interventions', function ($q) use ($user) {
                        $q->where('technicien_id', $user->id);
                    });
            } elseif ($scope === 'technicien_non_traitees') {
                $query->where('assigned_to', $user->id)
                    ->whereIn('statut', ['brouillon', 'en_attente_affectation', 'en_cours']);
            } elseif (in_array($scope, ['verificateur_traitees', 'technicien_traitees'], true)) {
                $query->whereHas('interventions', function ($q) use ($user) {
                    $q->where('technicien_id', $user->id);
                })
                    ->whereIn('statut', ['terminee_technicien', 'en_attente_validation_rts', 'validee', 'rejetee']);
            } else {
                $query->where('assigned_to', $user->id);
            }
        }

        if ($user->hasRole('verificateur') && ! in_array($tab, ['rejetees', 'non_conformes'], true)) {
            if ($scope === 'verificateur_non_traitees') {
                $query->whereIn('statut', ['brouillon', 'en_attente_affectation', 'en_cours']);
            } elseif (in_array($scope, ['verificateur_traitees', 'technicien_traitees'], true)) {
                $query->whereIn('statut', ['terminee_technicien', 'en_attente_validation_rts', 'validee', 'rejetee']);
            }
        }

        /* RTC / S-RTC : uniquement les demandes qui leur sont assignées
         * (l'ADV/administrateur affecte le RTC avant la soumission à validation).
         * L'onglet « Toutes » liste donc leurs propres demandes, pas tout le parc. */
        if ($user->hasRole(['rts', 'sous_rts']) && ! $user->hasRole(['admin', 'dv'])) {
            $query->where('assigned_to', $user->id);
        }

        /* Rejetées : visibles dans « Toutes » (et onglet dédié) ; exclues des onglets par type de prestation. */
        $excludeRejeteeFromMix = in_array($tab, ['installation_vai', 'vp'], true)
            || ($user->hasRole('verificateur') && ! in_array($tab, ['rejetees', 'non_conformes'], true) && $scope === 'verificateur_non_traitees');
        if ($excludeRejeteeFromMix) {
            $query->where('statut', '!=', 'rejetee');
        }

        if ($tab === 'rejetees' && ! $isTechOnly) {
            $query->whereRejetRefusClient();
        }

        if ($tab === 'non_conformes' && ! $isTechOnly) {
            $query->whereRejetNonConforme();
        }

        if ($tab === 'signalees_reaffectation') {
            if ($isTechOnly || ! $user->hasRole(['admin', 'dv'])) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereNotNull('signalement_reaffectation_at')
                    ->where('statut', 'en_attente_affectation');
            }
        }

        /* Terminée par le technicien : suite à traiter par ADV / administrateur (réaffectation VAI ou envoi RTC). */
        if ($tab === 'attente_action_dv') {
            if ($isTechOnly || ! $user->hasRole(['admin', 'dv'])) {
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
                        $q->whereHas('demandeType', fn (Builder $t) => $t->where('code', 'installation'))
                            ->whereHas('interventions', fn (Builder $iv) => $iv->where('type_intervention', 'vai'));
                    });
            });
        }

        if ($tab === 'vp') {
            $query->whereHas('demandeType', fn ($q) => $q->where('code', $tab));
        }

        $statut = $request->query('statut');
        if ($statut && $excludeRejeteeFromMix && $statut === 'rejetee') {
            $statut = null;
        }
        if ($statut) {
            $query->where('statut', $statut);
        }

        $hasDateFilter = $request->filled('date_from') || $request->filled('date_to');
        $hasSearchFilter = trim((string) $request->query('q', '')) !== '';
        $hasStatusFilter = filled($statut);
        $shouldApplyTodayDefault = $tab === 'toutes'
            && $scope === ''
            && ! $hasDateFilter
            && ! $hasSearchFilter
            && ! $hasStatusFilter
            // RTC : l'onglet « Toutes » doit lister tout l'historique, pas seulement aujourd'hui.
            && ! $user->hasRole(['rts', 'sous_rts']);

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
                $like = '%'.$raw.'%';
                $patterns = $this->demandeNumeroSearchPatterns($raw);
                $query->where(function ($qq) use ($like, $patterns) {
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
                        ->orWhereHas('vehicule', function ($v) use ($like) {
                            $v->where('immatriculation', 'like', $like)
                                ->orWhere('numero_chassis', 'like', $like)
                                ->orWhere('marque', 'like', $like)
                                ->orWhere('proprietaire', 'like', $like);
                        })
                        ->orWhereHas('assignedUser', fn ($u) => $u->where('nom', 'like', $like))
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
    private function applyDemandeNumeroTolerantSearch(Builder $qq, array $patterns): void
    {
        $columns = ['numero_demande', 'numero_certificat', 'numero_rapport_verification', 'numero_ordre_service'];

        $qq->orWhere(function ($sub) use ($patterns, $columns): void {
            foreach ($columns as $column) {
                $expr = DB::raw("REPLACE(`$column`, ' ', '')");
                foreach ($patterns as $pattern) {
                    $sub->orWhere($expr, 'like', '%'.$pattern.'%');
                }
            }
        });
    }

    /**
     * Variantes d’un numéro pour la recherche : sans espaces, sans préfixe
     * (ODS / RV / CERT), année 2 ↔ 4 chiffres. Ex. "RV- 1043 /2026" → "1043/2026", "1043/26".
     *
     * @return list<string>
     */
    private function demandeNumeroSearchPatterns(string $raw): array
    {
        $normalized = preg_replace('/\s+/u', '', trim($raw)) ?? '';
        if ($normalized === '') {
            return [];
        }

        $core = preg_replace('/^(ODS|RV|CERT|N°|N)[\s\-_:.#]*/iu', '', $normalized) ?? $normalized;
        $variants = [$core];

        if (preg_match('/^(\d{1,6})\/(\d{2}|\d{4})$/', $core, $m)) {
            $numero = str_pad($m[1], 4, '0', STR_PAD_LEFT);
            $year = $m[2];
            if (strlen($year) === 2) {
                $variants[] = $numero.'/'.$year;
                $variants[] = $numero.'/20'.$year;
            } else {
                $variants[] = $numero.'/'.$year;
                $variants[] = $numero.'/'.substr($year, -2);
            }
        }

        return array_values(array_unique(array_filter($variants, static fn ($v) => $v !== '')));
    }

    public function store(StoreDemandeRequest $request): DemandeResource|\Illuminate\Http\JsonResponse
    {
        $validated = $request->validated();
        $type = DemandeType::query()->findOrFail($validated['type_demande_id']);

        if ($type->code === 'installation' && empty($validated['chronotachygraphe_id'])) {
            return response()->json([
                'message' => 'Le chronotachygraphe est obligatoire pour une demande d’installation.',
            ], 422);
        }

        $assignedToId = $validated['assigned_to'] ?? null;
        /* Ne pas utiliser $validated['wizard_metadata'] : avec des règles « wizard_metadata.* »,
         * Laravel ne retourne dans validated() que ces sous-clés, ce qui efface étude de faisabilité,
         * conflit d’intérêt, etc. La validation des champs déclarés s’applique toujours au corps brut. */
        $wizardMetadata = $request->input('wizard_metadata');
        $dateDemande = $validated['date_demande'] ?? null;
        $numeroOrdreService = $validated['numero_ordre_service'] ?? null;

        unset($validated['assigned_to'], $validated['wizard_metadata'], $validated['date_demande'], $validated['numero_ordre_service']);

        return DB::transaction(function () use ($request, $validated, $assignedToId, $wizardMetadata, $dateDemande, $numeroOrdreService) {
            $numero = $this->generateUniqueNumero();
            $os = $numeroOrdreService;
            if (! filled($os)) {
                $os = $this->generateNextOrdreService();
            }

            $demande = Demande::query()->create([
                ...$validated,
                'numero_demande' => $numero,
                'numero_ordre_service' => $os,
                'statut' => 'brouillon',
                'created_by' => $request->user()->id,
                'date_demande' => $dateDemande ? \Carbon\Carbon::parse($dateDemande) : now(),
                'wizard_metadata' => $wizardMetadata,
            ]);

            HistoriqueDemande::query()->create([
                'demande_id' => $demande->id,
                'ancien_statut' => null,
                'nouveau_statut' => 'brouillon',
                'utilisateur_id' => $request->user()->id,
                'commentaire' => 'Création de la demande',
            ]);

            if ($assignedToId) {
                $assignee = User::query()->findOrFail((int) $assignedToId);
                if (! $assignee->active) {
                    throw ValidationException::withMessages([
                        'assigned_to' => ['Utilisateur inactif.'],
                    ]);
                }
                $this->applyTechnicianAssignment($demande, $assignee, $request->user());
                $demande->refresh();
            }

            $demande->ensureNumerosDocumentsALaCreation();
            $demande->refresh();

            $demande->load(['demandeType', 'client', 'vehicule', 'chronotachygraphe', 'creator', 'assignedUser']);

            $this->notifyRole('admin', 'new_demande', $demande);
            $this->notifyRole('adv', 'new_demande', $demande);

            return new DemandeResource($demande);
        });
    }

    /**
     * Création atomique : client, véhicule, chronotachygraphe (si besoin) et demande dans une seule transaction.
     */
    public function storeTransactionnel(StoreDemandeTransactionnelleRequest $request): DemandeResource
    {
        return DB::transaction(function () use ($request) {
            $d = $request->validated();
            $user = $request->user();

            if (! empty($d['client_id'])) {
                $client = Client::query()->findOrFail((int) $d['client_id']);
                $this->authorize('view', $client);
                $clientId = $client->id;
            } else {
                $this->authorize('create', Client::class);
                $clientIn = $d['client'];
                $nomClient = trim((string) ($clientIn['nom'] ?? ''));
                if ($nomClient === '') {
                    $nomClient = trim((string) ($d['vehicule']['proprietaire'] ?? ''));
                }
                if ($nomClient === '') {
                    $nomClient = 'RAS';
                }
                $clientId = Client::query()->create([
                    'nom' => $nomClient,
                    'ice' => $clientIn['ice'] ?? null,
                    'cin' => $clientIn['cin'] ?? null,
                    'adresse' => $clientIn['adresse'] ?? null,
                    'telephone' => $clientIn['telephone'] ?? null,
                    'email' => $clientIn['email'] ?? null,
                    'contact_personne' => $clientIn['contact_personne'] ?? null,
                    'created_by' => $user->id,
                ])->id;
            }

            if (! empty($d['vehicule_id'])) {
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
                $vIn = $d['vehicule'];
                $vehiculeId = Vehicule::query()->create([
                    'client_id' => $clientId,
                    'immatriculation' => $vIn['immatriculation'],
                    'numero_chassis' => $vIn['numero_chassis'],
                    'marque' => $vIn['marque'],
                    'type_vehicule' => $vIn['type_vehicule'],
                    'date_mec' => $vIn['date_mec'] ?? null,
                    'proprietaire' => $vIn['proprietaire'] ?? null,
                    'kilometrage_actuel' => $vIn['kilometrage_actuel'] ?? null,
                    'created_by' => $user->id,
                ])->id;
            }

            $type = DemandeType::query()->findOrFail($d['type_demande_id']);
            $chronoId = $d['chronotachygraphe_id'] ?? null;

            if ($chronoId) {
                $chrono = Chronotachygraphe::query()->findOrFail((int) $chronoId);
                $this->authorize('view', $chrono);
            } elseif ($this->chronotachygraphePayloadIsComplete($d['chronotachygraphe'] ?? null)) {
                $this->authorize('create', Chronotachygraphe::class);
                $cIn = $d['chronotachygraphe'];
                $chronoId = Chronotachygraphe::query()->create([
                    'marque' => $cIn['marque'],
                    'type_modele' => $cIn['type_modele'] ?? null,
                    'numero_serie' => $cIn['numero_serie'],
                    'annee_fabrication' => $cIn['annee_fabrication'] ?? null,
                    'numero_homologation' => $cIn['numero_homologation'] ?? null,
                    'v_max' => $cIn['v_max'] ?? null,
                    'voltage' => $cIn['voltage'] ?? null,
                    'created_by' => $user->id,
                ])->id;
            } else {
                $chronoId = null;
            }

            if ($type->code === 'installation' && empty($chronoId)) {
                throw ValidationException::withMessages([
                    'chronotachygraphe' => ['Le chronotachygraphe est obligatoire pour une demande d’installation.'],
                ]);
            }

            $assignedToId = $d['assigned_to'] ?? null;
            $wizardMetadata = $request->input('wizard_metadata');
            $metaArr = is_array($wizardMetadata) ? $wizardMetadata : [];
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
            if (! filled($numeroOrdreService)) {
                $numeroOrdreService = $this->generateNextOrdreService();
            }

            $demandeCreatedAt = now();

            $initialStatut = $isClientRefusal ? 'rejetee' : 'brouillon';

            $demande = Demande::query()->create([
                'type_demande_id' => $d['type_demande_id'],
                'client_id' => $clientId,
                'vehicule_id' => $vehiculeId,
                'chronotachygraphe_id' => $chronoId,
                'chauffeur_nom' => $d['chauffeur_nom'] ?? null,
                'chauffeur_cin' => $d['chauffeur_cin'] ?? null,
                'chauffeur_tel' => $d['chauffeur_tel'] ?? null,
                'numero_demande' => $numero,
                'numero_ordre_service' => $numeroOrdreService,
                'statut' => $initialStatut,
                'rejet_categorie' => $isClientRefusal ? 'refus_client' : null,
                'created_by' => $user->id,
                'date_demande' => $demandeCreatedAt,
                'wizard_metadata' => $this->wizardMetadataWithDemandeDate($wizardMetadata, $demandeCreatedAt),
            ]);

            HistoriqueDemande::query()->create([
                'demande_id' => $demande->id,
                'ancien_statut' => null,
                'nouveau_statut' => $initialStatut,
                'utilisateur_id' => $user->id,
                'commentaire' => $isClientRefusal
                    ? 'Demande rejetée : refus client à la création'
                    : 'Création de la demande',
            ]);

            if ($isClientRefusal) {
                RejetDemande::query()->create([
                    'demande_id' => $demande->id,
                    'workflow_affectation_id' => null,
                    'cause_id' => null,
                    'description' => $motif,
                    'commentaire_rejeteur' => null,
                    'peut_etre_ressoumis' => false,
                    'rejete_par' => $user->id,
                ]);
            } elseif ($assignedToId) {
                $assignee = User::query()->findOrFail((int) $assignedToId);
                if (! $assignee->active) {
                    throw ValidationException::withMessages([
                        'assigned_to' => ['Utilisateur inactif.'],
                    ]);
                }
                $this->applyTechnicianAssignment($demande, $assignee, $user);
                $demande->refresh();
            }

            $demande->ensureNumerosDocumentsALaCreation();
            $demande->refresh();

            $sigRaw = trim((string) ($metaArr['client_signature_data'] ?? ''));
            $accordRaw = $metaArr['validation_accord'] ?? null;
            $hasAccordChoice = $accordRaw === true || $accordRaw === false
                || $accordRaw === 1 || $accordRaw === 0
                || $accordRaw === '1' || $accordRaw === '0'
                || $accordRaw === 'true' || $accordRaw === 'false';
            if ($sigRaw !== '' && $hasAccordChoice) {
                $accord = $accordRaw === true || $accordRaw === 1 || $accordRaw === '1' || $accordRaw === 'true';
                try {
                    $this->applyClientSignatureFromPayload($demande, $user, [
                        'validation_accord' => $accord,
                        'refus_commentaire' => trim((string) ($metaArr['refus_commentaire'] ?? '')),
                        'commentaire_validation' => trim((string) ($metaArr['commentaire_validation'] ?? '')),
                        'signature_data' => $sigRaw,
                    ], applyRefusClosure: ! $isClientRefusal);
                } catch (\InvalidArgumentException $e) {
                    throw ValidationException::withMessages([
                        'wizard_metadata.client_signature_data' => [$e->getMessage()],
                    ]);
                }
                $demande->refresh();
            }

            $demande->load(['demandeType', 'client', 'vehicule', 'chronotachygraphe', 'creator', 'assignedUser', 'photosDocuments']);

            if (! $isClientRefusal) {
                $this->notifyRole('admin', 'new_demande', $demande);
                $this->notifyRole('adv', 'new_demande', $demande);
                if ($assignedToId) {
                    $this->createNotification($assignee, 'assignment', $demande, $user);
                }
            }

            return new DemandeResource($demande);
        });
    }

    public function show(Request $request, Demande $demande): DemandeResource
    {
        $this->authorize('view', $demande);

        $demande->ensureInterventionPhases($request->user()?->id);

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

    public function resetClientSignature(Request $request, Demande $demande): JsonResponse
    {
        $this->authorize('resetClientSignature', $demande);

        $actorId = (int) $request->user()->id;

        $signaturePaths = Validation::query()
            ->where('demande_id', $demande->id)
            ->where('type_validation', 'client')
            ->pluck('signature_path')
            ->filter()
            ->map(fn ($p) => ltrim((string) $p, '/'))
            ->values()
            ->all();

        $reopenForSignatureQueue = $demande->statut === 'rejetee'
            && trim((string) ($demande->rejet_categorie ?? '')) === 'refus_client';

        DB::transaction(function () use ($demande, $reopenForSignatureQueue, $actorId): void {
            Validation::query()
                ->where('demande_id', $demande->id)
                ->where('type_validation', 'client')
                ->delete();

            $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
            $meta['validation_accord'] = null;
            $meta['refus_commentaire'] = '';
            $meta['commentaire_validation'] = '';
            $meta['client_signature_data'] = null;
            $meta['client_signature_status'] = 'a_signer';
            $meta['client_signature_signed_at'] = null;
            $meta['client_signature_preview_url'] = '';
            $meta['refus_motif_attente_dv'] = false;

            $demande->wizard_metadata = $meta;
            $demande->date_acceptation_client = null;

            if ($reopenForSignatureQueue) {
                $ancien = (string) $demande->statut;
                $demande->statut = 'brouillon';
                $demande->rejet_categorie = null;
                $demande->date_fin_traitement = null;
                $latestRejetId = RejetDemande::query()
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
            'message' => 'Validation et signature client réinitialisées. La demande repasse en file pour le compte signature (signature@amh.ma).',
            'signature_status' => 'a_signer',
            'statut' => $demande->statut,
            'reopened_for_signature' => $reopenForSignatureQueue,
        ]);
    }

    public function resetClientSignatureOnly(Request $request, Demande $demande): JsonResponse
    {
        $this->authorize('resetClientSignatureOnly', $demande);

        $actorId = (int) $request->user()->id;

        $signaturePaths = Validation::query()
            ->where('demande_id', $demande->id)
            ->where('type_validation', 'client')
            ->pluck('signature_path')
            ->filter()
            ->map(fn ($p) => ltrim((string) $p, '/'))
            ->values()
            ->all();

        DB::transaction(function () use ($demande, $actorId): void {
            Validation::query()
                ->where('demande_id', $demande->id)
                ->where('type_validation', 'client')
                ->delete();

            $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];

            $meta['client_signature_data'] = null;
            $meta['client_signature_status'] = 'a_signer';
            $meta['client_signature_signed_at'] = null;
            $meta['client_signature_preview_url'] = '';

            $ancien = (string) $demande->statut;
            $requeueForSignature = in_array($ancien, ['validee', 'rejetee'], true);

            $demande->wizard_metadata = $meta;
            $demande->date_acceptation_client = null;

            if ($requeueForSignature) {
                // Mémorise la décision d'origine pour la restaurer après re-signature client.
                $meta['statut_avant_renvoi_signature'] = $ancien;
                $demande->statut = 'brouillon';
                $demande->rejet_categorie = null;
                $demande->date_fin_traitement = null;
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
            'message' => 'Demande renvoyée pour signature. La décision (acceptation/refus) est conservée.',
            'signature_status' => 'a_signer',
            'statut' => $demande->statut,
        ]);
    }

    /**
     * Enregistre le choix + signature client depuis le wizard ADV/admin (session courante).
     * Remplace l’ancien flux fragile (re-login signature@amh.ma / password côté frontend).
     */
    public function storeClientSignature(Request $request, Demande $demande): JsonResponse
    {
        $this->authorize('storeClientSignature', $demande);

        $data = $request->validate([
            'validation_accord' => ['required', 'boolean'],
            'refus_commentaire' => ['nullable', 'string', 'max:2000'],
            'commentaire_validation' => ['nullable', 'string', 'max:4000'],
            'signature_data' => ['required', 'string'],
        ]);

        if ($demande->validations()->where('type_validation', 'client')->exists()) {
            return response()->json([
                'message' => 'Signature client déjà enregistrée.',
                'signature_status' => 'signee',
                'statut' => $demande->statut,
            ]);
        }

        try {
            $this->applyClientSignatureFromPayload($demande, $request->user(), $data, applyRefusClosure: true);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $demande->refresh();

        $motifRefus = ! $data['validation_accord'] ? trim((string) ($data['refus_commentaire'] ?? '')) : '';

        return response()->json([
            'message' => $data['validation_accord']
                ? 'Signature client enregistrée.'
                : ($motifRefus !== ''
                    ? 'Refus client enregistré — demande classée (Refus client).'
                    : 'Refus client enregistré. Le motif doit être complété par ADV/Admin à la validation finale.'),
            'validation_accord' => (bool) $data['validation_accord'],
            'signature_status' => 'signee',
            'statut' => $demande->statut,
            'rejet_categorie' => $demande->rejet_categorie,
            'refus_motif_attente_dv' => ! $data['validation_accord'] && $motifRefus === '',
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
            'signatures/validations/'.$demande->id,
            (string) $data['signature_data']
        );
        if ($path === null) {
            throw new \InvalidArgumentException('Format de signature invalide.');
        }

        $accord = (bool) $data['validation_accord'];
        $motifRefus = $accord ? '' : trim((string) ($data['refus_commentaire'] ?? ''));
        $commentaire = trim((string) ($data['commentaire_validation'] ?? ''));
        $previewUrl = asset('storage/'.ltrim($path, '/'));

        DB::transaction(function () use ($demande, $actor, $path, $accord, $motifRefus, $commentaire, $previewUrl, $applyRefusClosure): void {
            Validation::query()->create([
                'demande_id' => $demande->id,
                'intervention_id' => null,
                'type_validation' => 'client',
                'utilisateur_id' => $actor->id,
                'nom_externe' => $demande->client?->nom,
                'signature_data' => null,
                'signature_path' => $path,
                'commentaire' => $accord ? ($commentaire !== '' ? $commentaire : null) : ($motifRefus !== '' ? $motifRefus : null),
            ]);

            $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
            $meta['validation_accord'] = $accord;
            $meta['refus_commentaire'] = $motifRefus;
            $meta['commentaire_validation'] = $commentaire;
            $meta['client_signature_status'] = 'signee';
            $meta['client_signature_signed_at'] = now()->toIso8601String();
            $meta['client_signature_data'] = null;
            $meta['client_signature_preview_url'] = $previewUrl;
            $meta['refus_motif_attente_dv'] = ! $accord && $motifRefus === '';

            $demande->wizard_metadata = $meta;
            $demande->date_acceptation_client = now();
            $demande->save();

            if ($applyRefusClosure && ! $accord && $motifRefus !== '') {
                app(DemandeRefusClientService::class)->applyClosure($demande->fresh(), $actor, $motifRefus);
            }
        });
    }

    /**
     * Si le client a refusé sans motif puis ADV/Admin complète le motif dans wizard_metadata,
     * applique la clôture « Refus client » (statut, désaffectation, rapport rejet).
     */
    private function maybeApplyRefusClientApresMotifDv(Demande $demande, User $actor): void
    {
        $demande->refresh();
        $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];

        if (($meta['client_signature_status'] ?? '') !== 'signee') {
            return;
        }

        if (! Demande::wizardMetadataIndiqueRefusClient($meta)) {
            return;
        }

        $motif = trim((string) ($meta['refus_commentaire'] ?? ''));
        if ($motif === '') {
            return;
        }

        if (! $demande->validations()->where('type_validation', 'client')->exists()) {
            return;
        }

        if (in_array($demande->statut, ['rejetee', 'validee', 'annulee'], true)) {
            return;
        }

        app(DemandeRefusClientService::class)->applyClosure($demande, $actor, $motif);
    }

    /**
     * Données structurées pour l’ordre de service (document EN-VER-02).
     */
    public function ordreService(Request $request, Demande $demande): JsonResponse
    {
        $user = $request->user();
        if ($user && $user->hasRole(['signature_client'])) {
            abort_unless($demande->isAwaitingClientSignatureOnTablet(), 403, 'Cette demande n’est pas disponible pour la signature sur ce poste.');
        } else {
            $this->authorize('viewOrdreService', $demande);
        }

        return response()->json($this->loadOrdreServicePayload($demande, $request));
    }

    /**
     * Données structurées pour le rapport de vérification (EN-VER-01) — VAI / VP uniquement (pas installation seule).
     */
    public function rapportVerification(Request $request, Demande $demande): JsonResponse
    {
        $this->authorize('viewOrdreService', $demande);

        if (! $demande->supportsRapportVerification()) {
            abort(403, 'Ce rapport ne concerne que les demandes VAI ou VP.');
        }

        if ($demande->statut !== 'validee') {
            abort(403, 'Le rapport de vérification n’est disponible qu’après validation finale de la demande.');
        }

        $demande->ensureNumeroRapportVerificationAllocated($demande->yearForDocumentNumerotation());
        $demande->ensureNumeroFicheInterventionAllocated($demande->yearForDocumentNumerotation());
        $demande->refresh();

        $forceFresh = $request->has('_') || $request->boolean('fresh');
        $iv = $this->pickRapportIntervention($demande);
        $payload = null;
        if (! $forceFresh && $iv !== null) {
            $payload = app(InterventionReportCacheService::class)->getValidCachedJson(
                $demande,
                $iv,
                InterventionReportCacheService::KEY_RAPPORT_VERIFICATION,
            );
        }

        if ($payload === null) {
            $payload = $this->loadRapportVerificationPayloadForDisplay($demande, $request);
        } else {
            $payload = $this->applyRapportVerificationLiveEnteteOverlay($demande, $iv, $payload);
        }

        return response()
            ->json($payload)
            ->header('Cache-Control', 'private, max-age=60, stale-while-revalidate=60');
    }

    /**
     * Données structurées pour la fiche d’installation (EN-VER-14) — prestation installation uniquement.
     */
    public function ficheInstallation(Request $request, Demande $demande): JsonResponse
    {
        $this->authorize('viewOrdreService', $demande);

        if (! $demande->supportsFicheInstallation()) {
            abort(403, 'Cette fiche ne concerne que les demandes incluant une installation.');
        }

        if ($demande->statut !== 'validee') {
            abort(403, 'La fiche d’installation n’est disponible qu’après validation finale de la demande par le RTC.');
        }

        $forceFresh = $request->has('_') || $request->boolean('fresh');
        $iv = $this->pickInstallationIntervention($demande);
        if (! $forceFresh && $iv !== null) {
            $cached = app(InterventionReportCacheService::class)->getValidCachedJson(
                $demande,
                $iv,
                InterventionReportCacheService::KEY_FICHE_INSTALLATION,
            );
            if ($cached !== null) {
                return response()
                    ->json($this->applyFicheInstallationLiveEnteteOverlay($demande, $iv, $cached))
                    ->header('Cache-Control', 'private, max-age=60, stale-while-revalidate=60');
            }
        }

        return response()->json($this->loadFicheInstallationPayload($demande, $request));
    }

    /**
     * PDF A4 — même contenu que l’aperçu, sans interface du navigateur (URL, en-têtes système à désactiver dans la boîte d’impression si besoin).
     */
    public function ordreServicePdf(Request $request, Demande $demande)
    {
        $this->authorize('viewOrdreService', $demande);

        $payload = $this->loadOrdreServicePayload($demande, $request);
        if (isset($payload['signatures']) && is_array($payload['signatures'])) {
            $payload['signatures']['responsable_adv'] = $this->toPdfSignatureSrc($payload['signatures']['responsable_adv'] ?? null);
            $payload['signatures']['client'] = $this->toPdfSignatureSrc($payload['signatures']['client'] ?? null);
        }

        $clientName = trim((string) ($payload['client']['nom'] ?? ''));
        if ($clientName === '') {
            $clientName = '…………';
        }

        $arPdf = [
            'validation_intro_line' => $this->shapeArabicForPdf(
                'أقرّ أنا الموقّع(ة) أسفله '.$clientName.' بأنني اطّلعت على نتائج الفحص و(أوافق/أرفض) الخدمة المقترحة.'
            ),
            'label_accord' => $this->shapeArabicForPdf('الموافقة على إنجاز الطلب'),
            'label_refus' => $this->shapeArabicForPdf('رفض إنجاز الطلب'),
            'label_note' => $this->shapeArabicForPdf('ملاحظة'),
        ];

        $chroot = realpath(base_path()) ?: base_path();
        $pdf = Pdf::loadView('pdf.ordre-service', ['o' => $payload, 'arPdf' => $arPdf])
            ->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', true)
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('chroot', $chroot);

        $rawNum = (string) ($payload['ordre_service'] ?? $demande->id);
        $filename = 'ordre-service-'.preg_replace('/[^a-zA-Z0-9_.-]+/', '-', $rawNum).'.pdf';

        return $pdf->download($filename);
    }

    /**
     * PDF A4 — Fiche d'installation (EN-VER-14).
     */
    public function ficheInstallationPdf(Request $request, Demande $demande)
    {
        $this->authorize('viewOrdreService', $demande);

        if (! $demande->supportsFicheInstallation()) {
            abort(403, 'Cette fiche ne concerne que les demandes incluant une installation.');
        }

        if ($demande->statut !== 'validee') {
            abort(403, 'La fiche d’installation n’est disponible qu’après validation finale de la demande par le RTC.');
        }

        $forceFreshPdf = $request->has('_') || $request->boolean('fresh');
        $iv = $this->pickInstallationIntervention($demande);
        if (! $forceFreshPdf && $iv !== null) {
            $cachedPdf = app(InterventionReportCacheService::class)->getValidCachedPdfBinary(
                $demande,
                $iv,
                InterventionReportCacheService::KEY_FICHE_INSTALLATION,
            );
            if ($cachedPdf !== null) {
                $rawNum = (string) ($demande->numero_ordre_service ?? $demande->id);
                $filename = 'fiche-installation-'.preg_replace('/[^a-zA-Z0-9_.-]+/', '-', $rawNum).'.pdf';

                return $this->pdfDownloadResponse($cachedPdf, $filename);
            }
        }

        $payload = $this->loadFicheInstallationPayload($demande, $request);
        $rawNum = (string) ($payload['entete']['numero_ordre_service'] ?? $demande->id);
        $filename = 'fiche-installation-'.preg_replace('/[^a-zA-Z0-9_.-]+/', '-', $rawNum).'.pdf';

        if (isset($payload['validation']) && is_array($payload['validation'])) {
            $payload['validation']['visa_installateur_signature'] = $this->toPdfSignatureSrc($payload['validation']['visa_installateur_signature'] ?? null);
        }

        try {
            $binary = $this->runHeavyPdf(fn () => $this->renderFicheInstallationPdfBinary($payload));
        } catch (\Throwable $e) {
            Log::warning('ficheInstallationPdf failed', [
                'demande_id' => $demande->id,
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Génération du PDF impossible pour le moment (timeout ou ressources). Réessayez dans quelques instants ou régénérez le cache des rapports.',
            ], 503);
        }

        return $this->pdfDownloadResponse($binary, $filename);
    }

    /**
     * Fiche intervention VP/VAI : validée RTC ou rejet non-conformité terrain (données partielles affichées).
     */
    private function assertFicheInterventionDocumentAccessible(Demande $demande, string $kind): void
    {
        if ($kind === 'vp') {
            if (! $demande->isVpPrestationSeule()) {
                abort(403, 'Cette fiche ne concerne que les demandes à prestation VP seule.');
            }
        } elseif ($kind === 'vai') {
            if (! $demande->isInstallationPlusVaiPrestation()) {
                abort(403, 'Cette fiche ne concerne que les demandes installation + VAI.');
            }
        }

        if ($demande->statut !== 'validee' && ! $demande->isRejetNonConforme()) {
            abort(403, 'La fiche d’intervention n’est disponible qu’après validation RTC ou en cas de non-conformité terrain.');
        }
    }

    /**
     * Données structurées pour la fiche d'intervention VP (EN-VER-12) — prestation VP seule.
     */
    public function ficheInterventionVp(Request $request, Demande $demande): JsonResponse
    {
        $this->authorize('viewOrdreService', $demande);
        $this->assertFicheInterventionDocumentAccessible($demande, 'vp');

        $forceFresh = $request->has('_') || $request->boolean('fresh');
        $iv = $this->pickRapportIntervention($demande);
        $payload = null;
        if (! $forceFresh && $iv !== null) {
            $cached = app(InterventionReportCacheService::class)->getValidCachedJson(
                $demande,
                $iv,
                InterventionReportCacheService::KEY_FICHE_INTERVENTION_VP,
            );
            if ($cached !== null) {
                $payload = $cached;
            }
        }

        if ($payload === null) {
            $payload = $this->loadFicheInterventionVpPayload($demande, $request);
        } else {
            $payload = $this->applyFicheInterventionLiveEnteteOverlay($demande, $iv, $payload);
        }

        return response()
            ->json($this->applyFicheVpLivePneusOverlay($demande, $payload))
            ->header('Cache-Control', 'private, max-age=60, stale-while-revalidate=60');
    }

    /**
     * PDF A4 — Fiche d'intervention VP (EN-VER-12), 2 pages.
     */
    public function ficheInterventionVpPdf(Request $request, Demande $demande)
    {
        $this->authorize('viewOrdreService', $demande);
        $this->assertFicheInterventionDocumentAccessible($demande, 'vp');

        $forceFreshPdf = $request->has('_') || $request->boolean('fresh');
        $iv = $this->pickRapportIntervention($demande);
        if (! $forceFreshPdf && $iv !== null) {
            $cachedPdf = app(InterventionReportCacheService::class)->getValidCachedPdfBinary(
                $demande,
                $iv,
                InterventionReportCacheService::KEY_FICHE_INTERVENTION_VP,
            );
            if ($cachedPdf !== null) {
                $rawNum = (string) ($demande->numero_ordre_service ?? $demande->id);
                $filename = 'fiche-intervention-vp-'.preg_replace('/[^a-zA-Z0-9_.-]+/', '-', $rawNum).'.pdf';

                return $this->pdfDownloadResponse($cachedPdf, $filename);
            }
        }

        $payload = $this->loadFicheInterventionVpPayload($demande, $request);
        $rawNum = (string) ($payload['entete']['numero_ordre_service'] ?? $demande->id);
        $filename = 'fiche-intervention-vp-'.preg_replace('/[^a-zA-Z0-9_.-]+/', '-', $rawNum).'.pdf';

        if (isset($payload['validation']) && is_array($payload['validation'])) {
            $payload['validation']['visa_verificateur_signature'] = $this->toPdfSignatureSrc($payload['validation']['visa_verificateur_signature'] ?? null);
        }

        try {
            $binary = $this->runHeavyPdf(fn () => $this->renderFicheInterventionVpPdfBinary($payload));
        } catch (\Throwable $e) {
            Log::warning('ficheInterventionVpPdf failed', [
                'demande_id' => $demande->id,
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Génération du PDF impossible pour le moment (timeout ou ressources). Réessayez dans quelques instants ou régénérez le cache des rapports.',
            ], 503);
        }

        return $this->pdfDownloadResponse($binary, $filename);
    }

    /**
     * Données structurées pour la fiche d'intervention VAI (EN-VER-03) — installation + VAI.
     */
    public function ficheInterventionVai(Request $request, Demande $demande): JsonResponse
    {
        $this->authorize('viewOrdreService', $demande);
        $this->assertFicheInterventionDocumentAccessible($demande, 'vai');

        $forceFresh = $request->has('_') || $request->boolean('fresh');
        $iv = $this->pickRapportIntervention($demande);
        $payload = null;
        if (! $forceFresh && $iv !== null) {
            $cached = app(InterventionReportCacheService::class)->getValidCachedJson(
                $demande,
                $iv,
                InterventionReportCacheService::KEY_FICHE_INTERVENTION_VAI,
            );
            if ($cached !== null) {
                $payload = $cached;
            }
        }

        if ($payload === null) {
            $payload = $this->loadFicheInterventionVaiPayload($demande, $request);
        } else {
            $payload = $this->applyFicheInterventionLiveEnteteOverlay($demande, $iv, $payload);
        }

        return response()
            ->json($this->applyFicheLivePneusOverlay($demande, $payload, false))
            ->header('Cache-Control', 'private, max-age=60, stale-while-revalidate=60');
    }

    /**
     * PDF A4 — Fiche d'intervention VAI (EN-VER-03), 2 pages.
     */
    public function ficheInterventionVaiPdf(Request $request, Demande $demande)
    {
        $this->authorize('viewOrdreService', $demande);
        $this->assertFicheInterventionDocumentAccessible($demande, 'vai');

        $forceFreshPdf = $request->has('_') || $request->boolean('fresh');
        $iv = $this->pickRapportIntervention($demande);
        if (! $forceFreshPdf && $iv !== null) {
            $cachedPdf = app(InterventionReportCacheService::class)->getValidCachedPdfBinary(
                $demande,
                $iv,
                InterventionReportCacheService::KEY_FICHE_INTERVENTION_VAI,
            );
            if ($cachedPdf !== null) {
                $rawNum = (string) ($demande->numero_ordre_service ?? $demande->id);
                $filename = 'fiche-intervention-vai-'.preg_replace('/[^a-zA-Z0-9_.-]+/', '-', $rawNum).'.pdf';

                return $this->pdfDownloadResponse($cachedPdf, $filename);
            }
        }

        $payload = $this->loadFicheInterventionVaiPayload($demande, $request);
        $rawNum = (string) ($payload['entete']['numero_ordre_service'] ?? $demande->id);
        $filename = 'fiche-intervention-vai-'.preg_replace('/[^a-zA-Z0-9_.-]+/', '-', $rawNum).'.pdf';

        if (isset($payload['validation']) && is_array($payload['validation'])) {
            $payload['validation']['visa_verificateur_signature'] = $this->toPdfSignatureSrc($payload['validation']['visa_verificateur_signature'] ?? null);
        }

        try {
            $binary = $this->runHeavyPdf(fn () => $this->renderFicheInterventionVaiPdfBinary($payload));
        } catch (\Throwable $e) {
            Log::warning('ficheInterventionVaiPdf failed', [
                'demande_id' => $demande->id,
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Génération du PDF impossible pour le moment (timeout ou ressources). Réessayez dans quelques instants ou régénérez le cache des rapports.',
            ], 503);
        }

        return $this->pdfDownloadResponse($binary, $filename);
    }

    /**
     * Données pour le certificat provisoire d’installation (chronotachygraphe) — installation seule, après validation RTC.
     */
    public function certificatInstallationProvisoire(Request $request, Demande $demande): JsonResponse
    {
        $this->authorize('viewOrdreService', $demande);

        if (! $demande->supportsCertificatInstallationProvisoire()) {
            abort(403, 'Ce certificat provisoire concerne uniquement les demandes à prestation installation seule, après validation par le RTC.');
        }

        if (! $demande->hasCertificatProvisoireKeyPhoto()) {
            abort(403, 'Une photo du véhicule doit être téléversée sur l’intervention d’installation par un administrateur ou un ADV avant d’accéder au certificat provisoire.');
        }

        $demande->ensureNumeroCertificatInstallationSeule();
        $demande->refresh();

        /* Même conversion que pour le PDF : data URI lisible par <img> sans en-tête Authorization. */
        return response()->json($this->loadCertificatInstallationProvisoirePayloadForDisplay($demande, $request));
    }

    /**
     * PDF A4 — Certificat provisoire d’installation du chronotachygraphe.
     */
    public function certificatInstallationProvisoirePdf(Request $request, Demande $demande)
    {
        $this->authorize('viewOrdreService', $demande);

        if (! $demande->supportsCertificatInstallationProvisoire()) {
            abort(403, 'Ce certificat provisoire concerne uniquement les demandes à prestation installation seule, après validation par le RTC.');
        }

        if (! $demande->hasCertificatProvisoireKeyPhoto()) {
            abort(403, 'Une photo du véhicule doit être téléversée sur l’intervention d’installation par un administrateur ou un ADV avant d’imprimer le certificat provisoire.');
        }

        $demande->ensureNumeroCertificatInstallationSeule();
        $demande->refresh();
        $payload = $this->loadCertificatInstallationProvisoirePayloadForDisplay($demande, $request);

        $chroot = realpath(base_path()) ?: base_path();
        $pdf = Pdf::loadView('pdf.certificat-installation-provisoire', ['c' => $payload])
            ->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', true)
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('chroot', $chroot);

        $rawNum = (string) ($payload['entete']['numero_certificat'] ?? $demande->id);
        $filename = 'certificat-installation-provisoire-'.preg_replace('/[^a-zA-Z0-9_.-]+/', '-', $rawNum).'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Données pour le certificat d’installation (EN-VER-04) — VAI seule ou installation + VAI, après validation RTC.
     */
    public function certificatInstallation(Request $request, Demande $demande): JsonResponse
    {
        $this->authorize('viewOrdreService', $demande);

        if (! $demande->supportsCertificatInstallation()) {
            abort(403, 'Ce certificat concerne uniquement les demandes incluant une VAI (seule ou avec installation), après validation par le RTC.');
        }

        $demande->ensureNumeroCertificatForEmission();
        $demande->refresh();

        return response()->json($this->loadCertificatInstallationPayloadForDisplay($demande, $request));
    }

    /**
     * PDF A4 — Certificat d’installation du chronotachygraphe (EN-VER-04).
     */
    public function certificatInstallationPdf(Request $request, Demande $demande)
    {
        $this->authorize('viewOrdreService', $demande);

        if (! $demande->supportsCertificatInstallation()) {
            abort(403, 'Ce certificat concerne uniquement les demandes incluant une VAI (seule ou avec installation), après validation par le RTC.');
        }

        $demande->ensureNumeroCertificatForEmission();
        $demande->refresh();
        $payload = $this->loadCertificatInstallationPayload($demande, $request);
        if (isset($payload['signatures']) && is_array($payload['signatures'])) {
            $payload['signatures']['installateur'] = $this->toDompdfSignatureImageSrc($payload['signatures']['installateur'] ?? null);
            $payload['signatures']['service'] = $this->toDompdfSignatureImageSrc($payload['signatures']['service'] ?? null);
        }

        $chroot = realpath(base_path()) ?: base_path();
        $pdf = Pdf::loadView('pdf.certificat-installation', ['cert' => $payload])
            ->setPaper([0, 0, 612, 792], 'portrait')
            ->setOption('isRemoteEnabled', true)
            ->setOption('defaultFont', 'Arial')
            ->setOption('dpi', 72)
            ->setOption('enable-smart-shrinking', false)
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('margin-top', 0)
            ->setOption('margin-right', 0)
            ->setOption('margin-bottom', 0)
            ->setOption('margin-left', 0)
            ->setOption('chroot', $chroot);

        $rawNum = (string) ($payload['entete']['numero_certificat'] ?? $demande->id);
        $filename = 'certificat-installation-'.preg_replace('/[^a-zA-Z0-9_.-]+/', '-', $rawNum).'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Données pour le certificat de vérification périodique — VP seule, après validation RTC.
     */
    public function certificatVerificationPeriodique(Request $request, Demande $demande): JsonResponse
    {
        $this->authorize('viewOrdreService', $demande);

        if (! $demande->supportsCertificatVerificationPeriodique()) {
            abort(403, 'Ce certificat concerne uniquement les demandes à prestation VP seule, après validation par le RTC.');
        }

        $demande->ensureNumeroCertificatForEmission();
        $demande->refresh();

        return response()->json($this->loadCertificatVerificationPeriodiquePayloadForDisplay($demande, $request));
    }

    /**
     * PDF A4 — Certificat de vérification périodique du chronotachygraphe.
     */
    public function certificatVerificationPeriodiquePdf(Request $request, Demande $demande)
    {
        $this->authorize('viewOrdreService', $demande);

        if (! $demande->supportsCertificatVerificationPeriodique()) {
            abort(403, 'Ce certificat concerne uniquement les demandes à prestation VP seule, après validation par le RTC.');
        }

        $demande->ensureNumeroCertificatForEmission();
        $demande->refresh();
        $payload = $this->loadCertificatVerificationPeriodiquePayload($demande, $request);
        if (isset($payload['signatures']) && is_array($payload['signatures'])) {
            $payload['signatures']['verificateur'] = $this->toDompdfSignatureImageSrc($payload['signatures']['verificateur'] ?? null);
            $payload['signatures']['service'] = $this->toDompdfSignatureImageSrc($payload['signatures']['service'] ?? null);
        }

        $chroot = realpath(base_path()) ?: base_path();
        $pdf = Pdf::loadView('pdf.certificat-verification-periodique', ['cvp' => $payload])
            ->setPaper([0, 0, 595.28, 841.89], 'portrait')
            ->setOption('isRemoteEnabled', true)
            ->setOption('defaultFont', 'Helvetica')
            ->setOption('dpi', 72)
            ->setOption('enable-smart-shrinking', false)
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('margin-top', 0)
            ->setOption('margin-right', 0)
            ->setOption('margin-bottom', 0)
            ->setOption('margin-left', 0)
            ->setOption('chroot', $chroot);

        $rawNum = (string) ($payload['entete']['numero_certificat'] ?? $demande->id);
        $filename = 'certificat-verification-periodique-'.preg_replace('/[^a-zA-Z0-9_.-]+/', '-', $rawNum).'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Données structurées pour la plaquette de contrôle VP (modèle blanc type étiquette physique).
     */
    public function plaquetteControleVp(Request $request, Demande $demande): JsonResponse
    {
        $this->authorize('viewOrdreService', $demande);

        if (! $demande->isVpPrestationSeule()) {
            abort(403, 'Cette plaquette concerne uniquement les demandes à prestation VP seule.');
        }

        $cvp = $this->loadCertificatVerificationPeriodiquePayloadForDisplay($demande, $request);

        return response()->json($this->buildPlaquetteControleVpViewData($demande, $cvp));
    }

    /**
     * Page HTML imprimable — plaquette VP fond blanc (34×56 mm), texte noir, modèle aligné sur l’étiquette physique.
     */
    public function plaquetteControleVpHtml(Request $request, Demande $demande)
    {
        $this->authorize('viewOrdreService', $demande);

        if (! $demande->isVpPrestationSeule()) {
            abort(403, 'Cette plaquette concerne uniquement les demandes à prestation VP seule.');
        }

        $cvp = $this->loadCertificatVerificationPeriodiquePayloadForDisplay($demande, $request);
        $data = $this->buildPlaquetteControleVpViewData($demande, $cvp);
        $data['embed'] = $request->boolean('embed');

        return response()
            ->view('pdf.plaquette-controle-vp', $data)
            ->header('Content-Type', 'text/html; charset=UTF-8');
    }

    /**
     * Données structurées pour la plaquette d’installation (70×60 mm) — installation / VAI.
     */
    public function plaquetteInstallation(Request $request, Demande $demande): JsonResponse
    {
        $this->authorize('viewOrdreService', $demande);

        if (! $demande->supportsPlaquetteInstallation()) {
            abort(403, 'Plaquette d’installation : réservée aux parcours installation et/ou VAI. Pour installation + VAI, la phase VAI doit être réalisée (date d’intervention renseignée).');
        }

        return response()->json($this->buildPlaquetteInstallationViewData($demande));
    }

    /**
     * Page HTML imprimable — plaquette d’installation 70 mm × 60 mm (≥ 40 cm²).
     */
    public function plaquetteInstallationHtml(Request $request, Demande $demande)
    {
        $this->authorize('viewOrdreService', $demande);

        if (! $demande->supportsPlaquetteInstallation()) {
            abort(403, 'Plaquette d’installation : réservée aux parcours installation et/ou VAI. Pour installation + VAI, la phase VAI doit être réalisée (date d’intervention renseignée).');
        }

        $data = $this->buildPlaquetteInstallationViewData($demande);
        $data['embed'] = $request->boolean('embed');

        return response()
            ->view('pdf.plaquette-installation', $data)
            ->header('Content-Type', 'text/html; charset=UTF-8');
    }

    /**
     * Données pour le rapport de demande rejetée (EN-VER-REJ) — archivage / client.
     */
    public function rapportDemandeRejetee(Request $request, Demande $demande): JsonResponse
    {
        $this->authorize('viewOrdreService', $demande);

        if (! $demande->supportsRapportDemandeRejetee()) {
            abort(403, 'Ce rapport concerne uniquement les demandes au statut Rejetée.');
        }

        $payload = $this->loadRapportDemandeRejeteePayloadForDisplay($demande, $request);
        $this->warmRapportDemandeRejeteePdfCache($demande, $request);

        return response()
            ->json($payload)
            ->header('Cache-Control', 'private, max-age=60, stale-while-revalidate=60');
    }

    /**
     * PDF A4 — Rapport de demande rejetée (EN-VER-REJ).
     */
    public function rapportDemandeRejeteePdf(Request $request, Demande $demande)
    {
        $this->authorize('viewOrdreService', $demande);

        if (! $demande->supportsRapportDemandeRejetee()) {
            abort(403, 'Ce rapport concerne uniquement les demandes au statut Rejetée.');
        }

        $base = $this->loadRapportDemandeRejeteePayload($demande, $request);
        $pdfPayload = $this->buildRapportDemandeRejeteePdfViewPayload($base);
        $rawNum = (string) ($pdfPayload['entete']['numero_demande'] ?? $demande->id);
        $filename = 'rapport-demande-rejetee-'.preg_replace('/[^a-zA-Z0-9_.-]+/', '-', $rawNum).'.pdf';

        $forceFreshPdf = $request->has('_') || $request->boolean('fresh');
        $cacheKey = $this->rapportPdfCacheKey('rejetee', $demande);
        $pdfBinary = null;
        try {
            $pdfBinary = $forceFreshPdf
                ? $this->runHeavyPdf(fn () => $this->renderRapportDemandeRejeteePdfBinary($pdfPayload))
                : $this->rememberRapportPdfBinary(
                    $cacheKey,
                    fn () => $this->runHeavyPdf(fn () => $this->renderRapportDemandeRejeteePdfBinary($pdfPayload)),
                );
        } catch (\Throwable $e) {
            Log::warning('rapport_demande_rejetee_pdf cache-or-render failed, retrying uncached render', [
                'demande_id' => $demande->id,
                'message' => $e->getMessage(),
            ]);
            Cache::forget($cacheKey);
            try {
                $pdfBinary = $this->runHeavyPdf(fn () => $this->renderRapportDemandeRejeteePdfBinary($pdfPayload));
            } catch (\Throwable $inner) {
                Log::error('rapport_demande_rejetee_pdf_failed', [
                    'demande_id' => $demande->id,
                    'message' => $inner->getMessage(),
                ]);

                abort(500, config('app.debug') ? $inner->getMessage() : 'Échec de la génération du PDF.');
            }
        }

        return $this->pdfDownloadResponse($pdfBinary, $filename);
    }

    /**
     * PDF A4 — Rapport de vérification (EN-VER-01).
     */
    public function rapportVerificationPdf(Request $request, Demande $demande)
    {
        $this->authorize('viewOrdreService', $demande);

        if (! $demande->supportsRapportVerification()) {
            abort(403, 'Ce rapport ne concerne que les demandes VAI ou VP.');
        }

        if ($demande->statut !== 'validee') {
            abort(403, 'Le rapport de vérification n’est disponible qu’après validation finale de la demande.');
        }

        $demande->ensureNumeroRapportVerificationAllocated($demande->yearForDocumentNumerotation());
        $demande->ensureNumeroFicheInterventionAllocated($demande->yearForDocumentNumerotation());
        $demande->refresh();

        $forceFreshPdf = $request->has('_') || $request->boolean('fresh');
        $iv = $this->pickRapportIntervention($demande);
        if (! $forceFreshPdf && $iv !== null) {
            $cachedPdf = app(InterventionReportCacheService::class)->getValidCachedPdfBinary(
                $demande,
                $iv,
                InterventionReportCacheService::KEY_RAPPORT_VERIFICATION,
            );
            if ($cachedPdf !== null) {
                $rawNum = (string) ($demande->numero_rapport_verification ?? $demande->id);
                $filename = 'rapport-verification-'.preg_replace('/[^a-zA-Z0-9_.-]+/', '-', $rawNum).'.pdf';

                return $this->pdfDownloadResponse($cachedPdf, $filename);
            }
        }

        $payload = $this->loadRapportVerificationPayloadForDisplay($demande, $request);
        $rawNum = (string) ($payload['entete']['rapport_verification_numero'] ?? $demande->id);
        $filename = 'rapport-verification-'.preg_replace('/[^a-zA-Z0-9_.-]+/', '-', $rawNum).'.pdf';

        $cacheKey = $this->rapportPdfCacheKey('verification', $demande);
        $pdfBinary = null;
        try {
            $pdfBinary = $forceFreshPdf
                ? $this->runHeavyPdf(fn () => $this->renderRapportVerificationPdfBinary($payload))
                : $this->rememberRapportPdfBinary(
                    $cacheKey,
                    fn () => $this->runHeavyPdf(fn () => $this->renderRapportVerificationPdfBinary($payload)),
                );
        } catch (\Throwable $e) {
            Log::warning('rapportVerificationPdf cache-or-render failed, retrying uncached render', [
                'demande_id' => $demande->id,
                'message' => $e->getMessage(),
            ]);
            try {
                // Fallback ciblé : certains dossiers (ex. installation+VAI) échouent lors du
                // passage cache; on tente un rendu direct sans cache avant de renvoyer 503.
                $pdfBinary = $this->runHeavyPdf(fn () => $this->renderRapportVerificationPdfBinary($payload));
            } catch (\Throwable $inner) {
                Log::warning('rapportVerificationPdf uncached fallback failed', [
                    'demande_id' => $demande->id,
                    'message' => $inner->getMessage(),
                ]);

                return response()->json([
                    'message' => 'Génération du PDF impossible pour le moment (timeout ou ressources). Réessayez dans quelques instants ou régénérez le cache des rapports.',
                ], 503);
            }
        }

        if ($iv !== null && $pdfBinary !== null && $pdfBinary !== '') {
            try {
                app(InterventionReportCacheService::class)->storeRapportVerificationPdf(
                    $demande,
                    $iv,
                    $payload,
                    $pdfBinary,
                );
            } catch (\Throwable $e) {
                Log::warning('storeRapportVerificationPdf failed', [
                    'demande_id' => $demande->id,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return $this->pdfDownloadResponse($pdfBinary, $filename);
    }

    /**
     * @return array<string, mixed>
     */
    private function loadRapportVerificationPayloadForDisplay(Demande $demande, ?Request $request = null): array
    {
        $payload = $this->loadRapportVerificationPayload($demande, $request);
        if (isset($payload['validation']) && is_array($payload['validation'])) {
            $payload['validation']['visa_rtc_signature'] = $this->toPdfSignatureSrc($payload['validation']['visa_rtc_signature'] ?? null);
        }

        return $this->applyRapportVerificationLiveEnteteOverlay($demande, null, $payload);
    }

    /**
     * Numéros d'en-tête toujours recalculés (cache JSON/PDF) :
     * - Fiche d'intervention N° = N° fiche ({@see Demande::$numero_fiche_intervention})
     * - Rapport de vérification N° = N° rapport ({@see Demande::$numero_rapport_verification})
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function applyRapportVerificationLiveEnteteOverlay(Demande $demande, ?Intervention $intervention, array $payload): array
    {
        $demande->refresh();
        $iv = $intervention ?? $this->pickRapportIntervention($demande);

        if (! isset($payload['entete']) || ! is_array($payload['entete'])) {
            $payload['entete'] = [];
        }

        $marks = $this->documentCorrectionMarks($demande, [
            'rapport_verification' => [$iv?->id],
            'fiche_intervention' => [$iv?->id],
            'certificat_installation' => [$iv?->id],
            'certificat_vp' => [$iv?->id],
        ]);
        $certificatMarkKey = $demande->supportsCertificatVerificationPeriodique()
            ? 'certificat_vp'
            : 'certificat_installation';

        $payload['correction_marks'] = $marks;
        $payload['entete']['numero_intervention'] = $this->appendCorrectionAsterisk(
            $this->resolveNumeroFicheInterventionAffichage($demande, $iv),
            false,
        );
        $payload['entete']['rapport_verification_numero'] = $this->appendCorrectionAsterisk(
            $this->resolveNumeroRapportVerificationAffichage($demande, $iv),
            $marks['rapport_verification'] ?? false,
        );
        if (isset($payload['entete']['certificat_numero'])) {
            $payload['entete']['certificat_numero'] = $this->appendCorrectionAsterisk(
                $payload['entete']['certificat_numero'],
                false,
            );
        }

        return $payload;
    }

    /**
     * N° fiche (EN-VER-03 / EN-VER-12) — {@see Demande::$numero_fiche_intervention}.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function applyFicheInterventionLiveEnteteOverlay(Demande $demande, ?Intervention $intervention, array $payload): array
    {
        $demande->refresh();
        $iv = $intervention ?? $this->pickRapportIntervention($demande);

        if (! isset($payload['entete']) || ! is_array($payload['entete'])) {
            $payload['entete'] = [];
        }

        $hasCorrection = $this->documentHasVisibleCorrection($demande, 'fiche_intervention', [$iv?->id]);
        $payload['correction_marks']['fiche_intervention'] = $hasCorrection;
        $payload['entete']['numero'] = $this->appendCorrectionAsterisk(
            $this->resolveNumeroFicheInterventionAffichage($demande, $iv),
            $hasCorrection,
        );
        if (isset($payload['entete']['numero_ordre_service'])) {
            $payload['entete']['numero_ordre_service'] = $this->appendCorrectionAsterisk(
                $payload['entete']['numero_ordre_service'],
                $hasCorrection,
            );
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function applyFicheInstallationLiveEnteteOverlay(Demande $demande, ?Intervention $intervention, array $payload): array
    {
        $demande->refresh();

        if (! isset($payload['entete']) || ! is_array($payload['entete'])) {
            $payload['entete'] = [];
        }

        $hasCorrection = $this->documentHasVisibleCorrection($demande, 'fiche_installation', [$intervention?->id]);
        $payload['correction_marks']['fiche_installation'] = $hasCorrection;
        $payload['entete']['numero_ordre_service'] = $this->appendCorrectionAsterisk(
            Demande::formatNumeroAnneeCourtePourAffichage($demande->numero_ordre_service ?? $demande->numero_demande),
            $hasCorrection,
        );

        return $payload;
    }

    /**
     * @param  array<string, list<int|null>>  $documentInterventionIds
     * @return array<string, bool>
     */
    private function documentCorrectionMarks(Demande $demande, array $documentInterventionIds = []): array
    {
        $keys = [
            'ordre_service',
            'rapport_verification',
            'rapport_rejetee',
            'fiche_installation',
            'fiche_intervention',
            'certificat_installation',
            'certificat_vp',
        ];

        $marks = [];
        foreach ($keys as $key) {
            $marks[$key] = $this->documentHasVisibleCorrection(
                $demande,
                $key,
                $documentInterventionIds[$key] ?? [],
            );
        }

        return $marks;
    }

    /**
     * @param  list<int|null>  $visibleInterventionIds
     */
    private function documentHasVisibleCorrection(Demande $demande, string $documentKey, array $visibleInterventionIds = []): bool
    {
        if ($demande->statut !== 'validee') {
            return false;
        }

        $visibleInterventionIds = array_values(array_filter(
            array_map(static fn ($id) => $id !== null ? (int) $id : null, $visibleInterventionIds),
            static fn ($id) => $id !== null && $id > 0,
        ));

        foreach ($this->administrativeCorrectionChanges($demande) as $change) {
            $changeInterventionId = $change['intervention_id'];
            if ($visibleInterventionIds !== [] && $changeInterventionId !== null && ! in_array($changeInterventionId, $visibleInterventionIds, true)) {
                continue;
            }

            if ($this->correctionFieldVisibleInDocument($change['field'], $documentKey)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<array{intervention_id: int|null, field: string}>
     */
    private function administrativeCorrectionChanges(Demande $demande): array
    {
        static $cache = [];

        $demandeId = (int) $demande->id;
        if (array_key_exists($demandeId, $cache)) {
            return $cache[$demandeId];
        }

        $comments = HistoriqueDemande::query()
            ->where('demande_id', $demandeId)
            ->whereNotNull('commentaire')
            ->where('commentaire', 'like', '%->%')
            ->pluck('commentaire');

        $changes = [];
        foreach ($comments as $commentaire) {
            $commentaire = trim((string) $commentaire);
            if ($commentaire === '') {
                continue;
            }

            $interventionId = null;
            $details = $commentaire;
            if (preg_match('/^Correction admin (?:intervention|demande) #([0-9]+)(?:\s*\([^)]+\))?:\s*(.+)$/u', $commentaire, $matches) === 1) {
                $interventionId = (int) $matches[1];
                $details = $matches[2];
            }

            foreach (preg_split('/;\s*/u', $details) ?: [] as $part) {
                if (preg_match('/^(.+?):\s*(.*?)\s*->\s*(.*)$/u', trim((string) $part), $fieldMatches) !== 1) {
                    continue;
                }

                $field = trim($fieldMatches[1]);
                if ($field !== '') {
                    $changes[] = [
                        'intervention_id' => $interventionId,
                        'field' => $field,
                    ];
                }
            }
        }

        $cache[$demandeId] = $changes;

        return $changes;
    }

    private function correctionFieldVisibleInDocument(string $field, string $documentKey): bool
    {
        $field = trim($field);
        if ($field === '') {
            return false;
        }

        $prefix = explode('.', $field, 2)[0];
        $rootFieldGroups = [
            'temperature_controle' => ['fiche_installation', 'fiche_intervention'],
            'lieu_controle' => ['rapport_verification', 'fiche_installation', 'fiche_intervention'],
            'observations_generales' => [],
            'metadata_vai' => ['rapport_verification', 'fiche_installation', 'fiche_intervention', 'certificat_installation', 'certificat_vp'],
        ];
        if (isset($rootFieldGroups[$field])) {
            return in_array($documentKey, $rootFieldGroups[$field], true);
        }

        $documentGroups = [
            'ordre_service' => ['client', 'vehicule', 'chronotachygraphe', 'wizard_metadata'],
            'rapport_verification' => [
                'vehicule',
                'chronotachygraphe',
                'conditions_prealable',
                'controle_disque',
                'essais_metrologique',
                'test_1000m',
                'reponses_questions',
                'metadata_vai',
            ],
            'rapport_rejetee' => [
                'client',
                'vehicule',
                'chronotachygraphe',
                'conditions_prealable',
                'controle_disque',
                'essais_metrologique',
                'test_1000m',
                'reponses_questions',
                'metadata_vai',
                'plombages_controle',
            ],
            'fiche_installation' => [
                'vehicule',
                'chronotachygraphe',
                'conditions_prealable',
                'controle_disque',
                'essais_metrologique',
                'test_1000m',
                'reponses_questions',
                'metadata_vai',
                'plombages_controle',
            ],
            'fiche_intervention' => [
                'vehicule',
                'chronotachygraphe',
                'conditions_prealable',
                'controle_disque',
                'essais_metrologique',
                'test_1000m',
                'reponses_questions',
                'metadata_vai',
            ],
            'certificat_installation' => [
                'client',
                'vehicule',
                'chronotachygraphe',
                'conditions_prealable',
                'essais_metrologique',
                'metadata_vai',
            ],
            'certificat_vp' => [
                'client',
                'vehicule',
                'chronotachygraphe',
                'conditions_prealable',
                'essais_metrologique',
                'plombages_controle',
                'metadata_vai',
            ],
        ];

        return in_array($prefix, $documentGroups[$documentKey] ?? [], true);
    }

    private function appendCorrectionAsterisk(mixed $value, bool $shouldMark): string
    {
        $display = trim((string) ($value ?? ''));
        if ($display === '') {
            return '—';
        }

        $display = trim((string) preg_replace('/\s*\*\s*$/u', '', $display));
        if ($display === '' || $display === '—' || ! $shouldMark) {
            return $display !== '' ? $display : '—';
        }

        return $display.' *';
    }

    private function warmRapportDemandeRejeteePdfCache(Demande $demande, ?Request $request = null): void
    {
        $ttl = $this->rapportPdfCacheTtl();
        if ($ttl <= 0) {
            return;
        }

        $cacheKey = $this->rapportPdfCacheKey('rejetee', $demande);
        if (Cache::has($cacheKey)) {
            return;
        }
        $warmingKey = $cacheKey.':warming';
        if (! Cache::add($warmingKey, 1, 30)) {
            return;
        }

        app()->terminating(function () use ($cacheKey, $warmingKey, $ttl, $demande, $request): void {
            try {
                if (! Cache::has($cacheKey)) {
                    $base = $this->loadRapportDemandeRejeteePayload($demande, $request);
                    $pdfPayload = $this->buildRapportDemandeRejeteePdfViewPayload($base);
                    Cache::put(
                        $cacheKey,
                        $this->runHeavyPdf(fn () => $this->renderRapportDemandeRejeteePdfBinary($pdfPayload)),
                        $ttl
                    );
                }
            } catch (\Throwable) {
                // Best-effort warmup: ne jamais impacter la réponse principale.
            } finally {
                Cache::forget($warmingKey);
            }
        });
    }

    private function warmRapportVerificationPdfCache(Demande $demande, array $payload): void
    {
        $ttl = $this->rapportPdfCacheTtl();
        if ($ttl <= 0) {
            return;
        }

        $cacheKey = $this->rapportPdfCacheKey('verification', $demande);
        if (Cache::has($cacheKey)) {
            return;
        }
        $warmingKey = $cacheKey.':warming';
        if (! Cache::add($warmingKey, 1, 30)) {
            return;
        }

        app()->terminating(function () use ($cacheKey, $warmingKey, $ttl, $payload): void {
            try {
                if (! Cache::has($cacheKey)) {
                    Cache::put($cacheKey, $this->renderRapportVerificationPdfBinary($payload), $ttl);
                }
            } catch (\Throwable) {
                // Best-effort warmup: ne jamais impacter la réponse principale.
            } finally {
                Cache::forget($warmingKey);
            }
        });
    }

    private function rapportPdfCacheTtl(): int
    {
        $ttl = (int) env('RAPPORT_PDF_CACHE_TTL', 300);

        return max(0, $ttl);
    }

    private function rapportPdfCacheKey(string $kind, Demande $demande): string
    {
        $demande->loadMissing('interventions');
        $interventionsMaxTs = (int) ($demande->interventions->max(fn (Intervention $iv) => $iv->updated_at?->getTimestamp() ?? 0) ?? 0);

        $parts = [
            'pdf',
            'rapport',
            $kind,
            (string) $demande->id,
            (string) ($demande->updated_at?->getTimestamp() ?? 0),
            (string) $interventionsMaxTs,
        ];
        if ($kind === 'rejetee') {
            $parts[] = 'dompdf-v2';
        }
        if ($kind === 'verification') {
            $parts[] = 'rv-tpl-'.InterventionReportCacheService::RAPPORT_VERIFICATION_TEMPLATE_REV;
        }

        return implode(':', $parts);
    }

    private function rememberRapportPdfBinary(string $cacheKey, callable $resolver): string
    {
        $ttl = $this->rapportPdfCacheTtl();
        if ($ttl <= 0) {
            return (string) $resolver();
        }

        return (string) Cache::remember($cacheKey, $ttl, fn (): string => (string) $resolver());
    }

    private function renderRapportDemandeRejeteePdfBinary(array $payload): string
    {
        $chroot = realpath(base_path()) ?: base_path();

        return Pdf::loadView('pdf.rapport-demande-rejetee', ['r' => $payload])
            ->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', true)
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('chroot', $chroot)
            ->output();
    }

    private function renderRapportVerificationPdfBinary(array $payload): string
    {
        $chroot = realpath(base_path()) ?: base_path();

        return Pdf::loadView('pdf.rapport-verification', ['p' => $payload])
            ->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', true)
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('chroot', $chroot)
            ->output();
    }

    private function renderFicheInstallationPdfBinary(array $payload): string
    {
        $chroot = realpath(base_path()) ?: base_path();

        return Pdf::loadView('pdf.fiche-installation', ['p' => $payload])
            ->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', true)
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('chroot', $chroot)
            ->output();
    }

    private function renderFicheInterventionVpPdfBinary(array $payload): string
    {
        $chroot = realpath(base_path()) ?: base_path();

        return Pdf::loadView('pdf.fiche-intervention-vp', ['p' => $payload])
            ->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', true)
            ->setOption('defaultFont', 'Calibri')
            ->setOption('chroot', $chroot)
            ->output();
    }

    private function renderFicheInterventionVaiPdfBinary(array $payload): string
    {
        $chroot = realpath(base_path()) ?: base_path();

        return Pdf::loadView('pdf.fiche-intervention-vai', ['p' => $payload])
            ->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', true)
            ->setOption('defaultFont', 'Calibri')
            ->setOption('chroot', $chroot)
            ->output();
    }

    /**
     * @template T
     *
     * @param  callable(): T  $resolver
     * @return T
     */
    private function runHeavyPdf(callable $resolver): mixed
    {
        $cfg = config('reports.pdf', []);
        if (! empty($cfg['memory_limit'])) {
            @ini_set('memory_limit', (string) $cfg['memory_limit']);
        }
        if (isset($cfg['time_limit'])) {
            @set_time_limit((int) $cfg['time_limit']);
        }

        return $resolver();
    }

    private function pdfDownloadResponse(string $pdfBinary, string $filename)
    {
        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, max-age=120, stale-while-revalidate=120',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function loadOrdreServicePayload(Demande $demande, ?Request $request = null): array
    {
        $demande->load([
            'demandeType',
            'client',
            'vehicule',
            'chronotachygraphe',
            'creator',
            'validations.utilisateur',
        ]);

        $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
        /* Signatures toujours sous storage/app/public (users, validations) — ne pas utiliser le disque « local » (private). */
        $signatureDisk = 'public';

        $c = $demande->client;
        $wc = is_array($meta['client'] ?? null) ? $meta['client'] : [];

        $cinIceParts = array_filter([$c?->cin, $c?->ice]);
        $cinIce = $cinIceParts !== [] ? implode(' / ', $cinIceParts) : null;
        if ($cinIce === null || $cinIce === '') {
            $cinFromWizard = isset($wc['cin']) ? trim((string) $wc['cin']) : '';
            $cinIce = $cinFromWizard !== '' && strtoupper($cinFromWizard) !== 'RAS' ? $cinFromWizard : ($cinIce ?? '—');
        }
        if ($cinIce === null || $cinIce === '') {
            $cinIce = '—';
        }

        $clientOut = [
            'nom' => $c?->nom ?? ($wc['nom'] ?? '') ?: '—',
            'cin_ice' => $cinIce,
            'adresse' => $c?->adresse ?? ($wc['adresse'] ?? '') ?: '—',
            'contact' => $c?->contact_personne ?? ($wc['personne_contact'] ?? $wc['contact'] ?? '') ?: '—',
            'telephone' => $c?->telephone ?? ($wc['telephone'] ?? '') ?: '—',
            'email' => $c?->email ?? ($wc['email'] ?? '') ?: '—',
        ];

        $v = $demande->vehicule;
        $metaDemande = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
        $wizardVehicule = is_array($metaDemande['vehicule'] ?? null) ? $metaDemande['vehicule'] : [];
        $wv = is_array($meta['vehicule'] ?? null) ? $meta['vehicule'] : [];
        $marque = $v?->marque ?? ($wv['marque'] ?? '');
        $typeVeh = $v?->type_vehicule ?? ($wv['type_vehicule'] ?? '');
        $typeVeh = $typeVeh !== '' && strtoupper((string) $typeVeh) !== 'RAS' ? (string) $typeVeh : '';
        $marqueModele = trim($marque.($typeVeh !== '' ? ' / '.$typeVeh : ''));
        if ($marqueModele === '') {
            $marqueModele = '—';
        }
        $dateMec = $v?->date_mec ?? ($wv['date_mec'] ?? null);
        $dateMecStr = $dateMec ? \Carbon\Carbon::parse($dateMec)->format('Y-m-d') : '—';

        $vehiculeOut = [
            'marque' => $marque ?: '—',
            'type' => $typeVeh !== '' ? $typeVeh : '—',
            'marque_modele' => $marqueModele,
            'proprietaire' => $v?->proprietaire ?? ($wv['proprietaire'] ?? '') ?: '—',
            'immatriculation' => $v?->immatriculation ?? ($wv['immatriculation'] ?? '') ?: '—',
            'numero_chassis' => $v?->numero_chassis ?? ($wv['numero_chassis'] ?? '') ?: '—',
            'date_mec' => $dateMecStr,
            'kilometrage' => ($v?->kilometrage_actuel !== null && $v?->kilometrage_actuel !== '')
                ? $this->formatKilometragePayload($v->kilometrage_actuel)
                : 'RAS',
        ];

        $typeCode = $demande->demandeType?->code ?? '';
        $prestationLabel = match ($typeCode) {
            'installation' => 'Installation',
            'vai' => 'VAI',
            'vp' => 'VP',
            default => $demande->demandeType?->libelle ?? '—',
        };
        $prestationFromMeta = isset($meta['prestation']) ? (string) $meta['prestation'] : null;
        if ($prestationFromMeta) {
            $prestationLabel = $prestationFromMeta;
        }

        $exigences = isset($meta['exigences_client']) ? trim((string) $meta['exigences_client']) : '';
        if ($exigences === '' || strtoupper($exigences) === 'RAS') {
            $exigences = 'RAS';
        }

        $efMeta = is_array($meta['etude_faisabilite'] ?? null) ? $meta['etude_faisabilite'] : [];
        $fileAttente = array_key_exists('file_attente', $efMeta) ? (bool) $efMeta['file_attente'] : null;
        $nombreAttente = null;
        if ($fileAttente === true && isset($efMeta['file_attente_nombre']) && $efMeta['file_attente_nombre'] !== '' && $efMeta['file_attente_nombre'] !== null) {
            $nombreAttente = (int) $efMeta['file_attente_nombre'];
            if ($nombreAttente < 1) {
                $nombreAttente = null;
            }
        }
        $etudeFaisabilite = [
            'ressources_disponibles' => array_key_exists('ressources_disponibles', $efMeta)
                ? (bool) $efMeta['ressources_disponibles']
                : null,
            'file_attente' => $fileAttente,
            'file_attente_detail' => isset($efMeta['file_attente_detail']) ? (string) $efMeta['file_attente_detail'] : '',
            'file_attente_nombre' => $nombreAttente,
            'mode_paiement' => isset($efMeta['mode_paiement']) ? (string) $efMeta['mode_paiement'] : '—',
            'modalites_paiement' => isset($efMeta['modalites_paiement']) ? (string) $efMeta['modalites_paiement'] : '—',
        ];

        $ccMeta = is_array($meta['conditions_contractuelles'] ?? null) ? $meta['conditions_contractuelles'] : [];
        $procedure = isset($ccMeta['procedure_appliquee']) ? (string) $ccMeta['procedure_appliquee'] : null;
        if (! in_array($procedure, ['Inst', 'VAI', 'VP', 'Inst+VAI'], true)) {
            $procedure = match ($typeCode) {
                'installation' => 'Inst',
                'vai' => 'VAI',
                'vp' => 'VP',
                default => 'Inst',
            };
        }

        $prestationCodesFromMeta = $meta['prestation_codes'] ?? null;
        $prestationCodes = [];
        if (is_array($prestationCodesFromMeta) && $prestationCodesFromMeta !== []) {
            foreach ($prestationCodesFromMeta as $c) {
                $c = is_string($c) ? strtolower(trim($c)) : '';
                if (in_array($c, ['installation', 'vai', 'vp'], true)) {
                    $prestationCodes[] = $c;
                }
            }
            $prestationCodes = array_values(array_unique($prestationCodes));
        }
        if ($prestationCodes === [] && $typeCode !== '') {
            $prestationCodes = [$typeCode];
        }
        $conditionsContractuelles = [
            'procedure_appliquee' => $procedure,
            'transmission_rapport' => array_key_exists('transmission_rapport', $ccMeta)
                ? (bool) $ccMeta['transmission_rapport']
                : null,
        ];

        $conflitInteret = array_key_exists('conflit_interet', $meta) ? (bool) $meta['conflit_interet'] : null;

        $ch = $demande->chronotachygraphe;
        $mc = is_array($meta['chronotachygraphe'] ?? null) ? $meta['chronotachygraphe'] : [];
        $chronoOut = null;
        if ($ch !== null || ($mc !== [] && array_filter($mc, fn ($v) => $v !== null && $v !== ''))) {
            $anneeFab = $ch?->annee_fabrication ?? ($mc['annee_fabrication'] ?? null);
            $chronoOut = [
                'marque' => $ch?->marque ?? ($mc['marque'] ?? '') ?: '—',
                'type' => $ch?->type_modele ?? ($mc['type'] ?? '') ?: '—',
                'numero_serie' => $ch?->numero_serie ?? ($mc['numero_serie'] ?? '') ?: '—',
                'annee_fabrication' => $anneeFab !== null ? (string) $anneeFab : '—',
                'voltage' => $ch?->voltage ?? ($mc['voltage'] ?? null),
                'v_max' => $ch?->v_max ?? ($mc['v_max'] ?? null),
                'numero_homologation' => $ch?->numero_homologation ?? ($mc['numero_homologation'] ?? '') ?: '—',
            ];
        }

        $validations = $demande->validations->sortByDesc(fn ($x) => $x->date_validation?->timestamp ?? 0)->values();
        $clientVal = $validations->firstWhere('type_validation', 'client');

        /* Date « document » de la demande (chaque demande, même client existant). */
        $advDocDate = $demande->date_demande?->format('Y-m-d') ?? $demande->created_at?->format('Y-m-d');

        /* Visa « Responsable ADV » : signature de l’ADV créateur de la demande (priorité). */
        $createdByUser = $demande->creator;
        if ($createdByUser === null && $demande->created_by) {
            $createdByUser = User::query()->find($demande->created_by);
        }
        if ($createdByUser === null) {
            $createdByUser = $validations
                ->first(function ($val) {
                    $role = strtolower((string) ($val->utilisateur?->role ?? ''));

                    return in_array($role, ['dv', 'admin'], true);
                })?->utilisateur;
        }
        $creatorValidationSig = null;
        if ($createdByUser !== null) {
            $creatorValidation = $validations->first(function ($val) use ($createdByUser) {
                return (int) ($val->utilisateur_id ?? 0) === (int) $createdByUser->id
                    && (filled($val->signature_path) || filled($val->signature_data));
            });
            if ($creatorValidation instanceof Validation) {
                $creatorValidationSig = $this->resolveValidationSignatureUrl($creatorValidation, $signatureDisk, $request);
            }
        }
        $advSigUrl = $createdByUser !== null
            ? ($this->resolveUserProfileSignatureUrl($createdByUser, $signatureDisk, $request) ?? $creatorValidationSig)
            : null;
        $advSigDate = $advSigUrl !== null ? $advDocDate : null;

        $clientSigUrl = $clientVal ? $this->resolveValidationSignatureUrl($clientVal, $signatureDisk, $request) : null;

        /* Tri-état strict : ne pas caster null/'' en false (sinon « Refus » apparaît coché par défaut sur l’ODS). */
        $rawAccord = $meta['validation_accord'] ?? null;
        $accord = null;
        if ($rawAccord === true || $rawAccord === 1 || $rawAccord === '1' || $rawAccord === 'true') {
            $accord = true;
        } elseif ($rawAccord === false || $rawAccord === 0 || $rawAccord === '0' || $rawAccord === 'false') {
            $accord = false;
        }
        $refusCommentaire = isset($meta['refus_commentaire']) ? $meta['refus_commentaire'] : null;
        $validationDate = $clientVal?->date_validation?->format('Y-m-d')
            ?? ($demande->date_demande?->format('Y-m-d'))
            ?? $demande->created_at?->format('Y-m-d');

        $ordreServiceNumber = $this->appendCorrectionAsterisk(
            Demande::formatNumeroAnneeCourtePourAffichage($demande->numero_ordre_service ?? $demande->numero_demande),
            $this->documentHasVisibleCorrection($demande, 'ordre_service'),
        );
        $centre = $this->centreConfiguration();

        return [
            'document' => $centre->documentPayload('ordre_service', [
                'page' => 'Page 1 sur 1',
            ]),
            'ordre_service' => $ordreServiceNumber,
            'correction_marks' => [
                'ordre_service' => preg_match('/\*\s*$/u', $ordreServiceNumber) === 1,
            ],
            'date' => $demande->date_demande?->format('Y-m-d') ?? $demande->created_at?->format('Y-m-d'),
            'client' => $clientOut,
            'vehicule' => $vehiculeOut,
            'prestation' => $prestationLabel,
            'prestation_code' => $typeCode,
            'prestation_codes' => $prestationCodes,
            'exigences_client' => $exigences,
            'etude_faisabilite' => $etudeFaisabilite,
            'conditions_contractuelles' => $conditionsContractuelles,
            'conflit_interet' => $conflitInteret,
            'chronotachygraphe' => $chronoOut,
            'validation' => [
                'accord' => $accord,
                'commentaire' => $refusCommentaire,
                'date_validation' => $validationDate,
            ],
            'signatures' => [
                'responsable_adv' => $advSigUrl,
                'responsable_adv_date' => $advSigDate,
                'client' => $clientSigUrl,
                'client_date' => $clientVal?->date_validation?->format('Y-m-d'),
            ],
            'logo_centre' => $this->centreAssetPayload(CentreAsset::KEY_APP_LOGO),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    /** Libellé colonne lieu (rapport vérification) : L < 2400 mm → Piste/Banc, sinon Banc. */
    private function rapportPisteBancColumnLabel(?float $lMm): string
    {
        return $lMm !== null && $lMm >= 2400 ? 'Banc' : 'Piste/Banc';
    }

    /** Colonne EMT active (VAI ou VP) selon le type réel de la demande / intervention. */
    private function resolveRapportPrestationEmtActive(Demande $demande, ?Intervention $intervention, array $prestationCodes): string
    {
        $demande->loadMissing('demandeType');
        $typeCode = strtolower(trim((string) ($demande->demandeType?->code ?? '')));
        $ivType = strtolower(trim((string) ($intervention?->type_intervention ?? '')));

        if ($typeCode === 'vp' || $ivType === 'vp') {
            return 'vp';
        }
        if ($typeCode === 'vai' || $ivType === 'vai') {
            return 'vai';
        }
        if (in_array('vp', $prestationCodes, true) && ! in_array('vai', $prestationCodes, true)) {
            return 'vp';
        }
        if (count($prestationCodes) === 1 && ($prestationCodes[0] ?? '') === 'vp') {
            return 'vp';
        }

        return in_array('vai', $prestationCodes, true) ? 'vai' : 'vp';
    }

    /** Bloc chrono du rapport : au moins une donnée exploitable (pas uniquement des tirets). */
    private function rapportChronotachygrapheHasData(?array $chrono): bool
    {
        if ($chrono === null || $chrono === []) {
            return false;
        }
        foreach (['marque', 'type', 'numero_serie', 'annee_fabrication', 'numero_homologation'] as $field) {
            $v = trim((string) ($chrono[$field] ?? ''));
            if ($v !== '' && $v !== '—') {
                return true;
            }
        }
        if (($chrono['v_max'] ?? null) !== null && (string) $chrono['v_max'] !== '') {
            return true;
        }

        return ! empty($chrono['voltage']);
    }

    /**
     * N° affiché sur la fiche VP/VAI (EN-VER-12 / EN-VER-03).
     * Format RV- nnnn /aaaa ({@see Demande::$numero_fiche_intervention}).
     */
    private function resolveNumeroFicheInterventionAffichage(Demande $demande, ?Intervention $intervention): string
    {
        $ficheRaw = trim((string) ($demande->numero_fiche_intervention ?? ''));
        if ($ficheRaw !== '') {
            return Demande::formatNumeroAnneeCourtePourAffichage($ficheRaw);
        }
        $rvRaw = trim((string) ($demande->numero_rapport_verification ?? ''));
        if ($rvRaw !== '') {
            return Demande::formatNumeroAnneeCourtePourAffichage($rvRaw);
        }
        if ($intervention !== null) {
            return (string) $intervention->id;
        }

        return (string) $demande->id;
    }

    /**
     * N° affiché sur « Rapport de vérification N° » du rapport EN-VER-01.
     * Format RV- nnnn /aaaa ({@see Demande::$numero_rapport_verification}).
     */
    private function resolveNumeroRapportVerificationAffichage(Demande $demande, ?Intervention $intervention): string
    {
        $rapportRaw = trim((string) ($demande->numero_rapport_verification ?? ''));
        if ($rapportRaw !== '') {
            return Demande::formatNumeroAnneeCourtePourAffichage($rapportRaw);
        }
        if ($intervention !== null) {
            return (string) $intervention->id;
        }

        return (string) $demande->id;
    }

    /**
     * Lm (mm) = (Ld + Lg) / 2 arrondi à l'entier le plus proche.
     */
    private function resolveLmAfficheMm(?float $ld, ?float $lg): ?int
    {
        if ($ld === null || $lg === null) {
            return null;
        }

        return (int) round(($ld + $lg) / 2);
    }

    /**
     * w, l, k sur certificats : entier sans décimales (ex. 7777.00 → 7777).
     */
    private function formatCertificatMetrologieEntier(mixed $v): string
    {
        if ($v === null || $v === '' || $v === '—') {
            return '—';
        }
        if (is_numeric($v)) {
            return (string) (int) round((float) $v);
        }
        $s = trim(str_replace(',', '.', (string) $v));
        if ($s === '') {
            return '—';
        }
        if (is_numeric($s)) {
            return (string) (int) round((float) $s);
        }

        return (string) $v;
    }

    private function normalizeKilometrageDecimal(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        $normalized = is_string($value) ? str_replace(',', '.', trim($value)) : $value;
        if (! is_numeric($normalized)) {
            return null;
        }

        return round(max(0, (float) $normalized), 2);
    }

    private function formatKilometragePayload(mixed $value): ?string
    {
        $n = $this->normalizeKilometrageDecimal($value);
        if ($n === null) {
            return null;
        }

        $formatted = rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');

        return $formatted === '' ? '0' : $formatted;
    }

    private function loadRapportVerificationPayload(Demande $demande, ?Request $request = null): array
    {
        $signatureDisk = 'public';

        $demande->load([
            'demandeType',
            'vehicule',
            'chronotachygraphe',
            'historique.utilisateur',
        ]);

        $intervention = $this->pickRapportIntervention($demande);
        if ($intervention !== null) {
            $intervention->load([
                'conditionsPrealable',
                'plombagesControle',
                'controleDisque',
                'essaisMetrologique',
                'test1000m',
                'reponsesQuestions',
            ]);
        }

        $v = $demande->vehicule;
        $metaDemande = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
        $wizardVehicule = is_array($metaDemande['vehicule'] ?? null) ? $metaDemande['vehicule'] : [];
        $ch = $demande->chronotachygraphe;
        $installationIntervention = $this->pickInstallationIntervention($demande);
        $installationEm = $installationIntervention?->essaisMetrologique;
        $cp = $intervention?->conditionsPrealable;
        $pl = $intervention?->plombagesControle;
        $cd = $intervention?->controleDisque;
        $em = $intervention?->essaisMetrologique;
        $t1 = $intervention?->test1000m;
        $ivMeta = is_array($intervention?->metadata_vai) ? $intervention->metadata_vai : [];
        $prestationCodes = $demande->effectivePrestationCodes();
        $isInstallationVai = in_array('installation', $prestationCodes, true) && in_array('vai', $prestationCodes, true);

        if ($isInstallationVai) {
            // Installation + VAI : « ins » depuis l'installateur, « cor » depuis le vérificateur.
            $lIns = $installationEm?->l_ins_mm !== null
                ? (float) $installationEm->l_ins_mm
                : ($installationEm?->l_moyen_mm !== null
                    ? (float) $installationEm->l_moyen_mm
                    : ($installationEm?->l_cor_mm !== null ? (float) $installationEm->l_cor_mm : null));
            $wIns = $installationEm?->w_ins !== null
                ? (float) $installationEm->w_ins
                : ($installationEm?->w_moyen !== null
                    ? (float) $installationEm->w_moyen
                    : ($installationEm?->w_cor !== null ? (float) $installationEm->w_cor : null));
            $kIns = $installationEm?->k_ins !== null
                ? (float) $installationEm->k_ins
                : ($installationEm?->k_cor !== null ? (float) $installationEm->k_cor : null);

            $lCor = $em?->l_cor_mm !== null
                ? (float) $em->l_cor_mm
                : ($em?->l_moyen_mm !== null
                    ? (float) $em->l_moyen_mm
                    : ($em?->l_ins_mm !== null ? (float) $em->l_ins_mm : null));
            $wCor = $em?->w_cor !== null
                ? (float) $em->w_cor
                : ($em?->w_moyen !== null
                    ? (float) $em->w_moyen
                    : ($em?->w_ins !== null ? (float) $em->w_ins : null));
            $kCor = $em?->k_cor !== null
                ? (float) $em->k_cor
                : ($em?->k_ins !== null ? (float) $em->k_ins : null);
        } else {
            // VAI seul ou VP : pas de pose installateur — L ins non applicable (affiché « — ») ;
            // L cor = circonférence L de référence (saisie L / chrono), pas la seule mesure l_cor_mm piste.
            $lIns = null;
            $lMeta = null;
            if (isset($ivMeta['metrologie_l']) && is_numeric($ivMeta['metrologie_l'])) {
                $lMeta = (float) $ivMeta['metrologie_l'];
            } elseif (isset($ivMeta['installation_l_mm']) && is_numeric($ivMeta['installation_l_mm'])) {
                $lMeta = (float) $ivMeta['installation_l_mm'];
            }
            $lChrono = null;
            if ($ch !== null) {
                if ($ch->circonference_installee !== null) {
                    $lChrono = (float) $ch->circonference_installee;
                } elseif ($ch->circonference_corrigee !== null) {
                    $lChrono = (float) $ch->circonference_corrigee;
                }
            }
            $lCor = $lMeta
                ?? $lChrono
                ?? ($em?->l_cor_mm !== null ? (float) $em->l_cor_mm : null)
                ?? ($em?->l_moyen_mm !== null ? (float) $em->l_moyen_mm : null)
                ?? ($em?->l_ins_mm !== null ? (float) $em->l_ins_mm : null);
            $wIns = $em?->w_ins !== null ? (float) $em->w_ins : null;
            $wCor = $em?->w_cor !== null
                ? (float) $em->w_cor
                : ($em?->w_moyen !== null ? (float) $em->w_moyen : ($em?->w_ins !== null ? (float) $em->w_ins : null));
            // Sans pose : pas de constante K « installation » ; une seule saisie vérificateur
            // doit aller en K cor uniquement (évite doublon quand k_ins est recopié = k_cor en base).
            $kIns = null;
            $kCor = $em?->k_cor !== null
                ? (float) $em->k_cor
                : ($em?->k_ins !== null ? (float) $em->k_ins : null);
        }

        $kmAvant = $cd?->kilometrage_avant;
        $kmApres = $cd?->kilometrage_apres;
        // Rapport EN-VER-01 — « Distance parcourue » : cycle disque (après − avant).
        // Priorité au calcul depuis km avant/après (cohérent avec l’affichage audit RTC).
        $distanceParcourueRapport = null;
        if ($kmAvant !== null && $kmApres !== null) {
            $ka = is_numeric((string) $kmAvant) ? (float) $kmAvant : null;
            $kb = is_numeric((string) $kmApres) ? (float) $kmApres : null;
            if ($ka !== null && $kb !== null && $kb > $ka) {
                $distanceParcourueRapport = round($kb - $ka, 2);
            }
        }
        if ($distanceParcourueRapport === null && $cd?->distance_valeur !== null && $cd->distance_valeur !== '') {
            $distanceParcourueRapport = round((float) $cd->distance_valeur, 2);
        }

        // Source unique des rapports: vehicules.kilometrage_actuel.
        // Les relevés contrôle disque restent des données de test; on les utilise en repli uniquement
        // si le kilométrage véhicule est absent.
        if ($v?->kilometrage_actuel !== null) {
            $kilometrageRapportAffiche = $this->formatKilometragePayload($v->kilometrage_actuel);
        } elseif ($kmApres !== null) {
            $kilometrageRapportAffiche = $this->formatKilometragePayload($kmApres);
        } else {
            $kilometrageRapportAffiche = $kmAvant !== null ? $this->formatKilometragePayload($kmAvant) : null;
        }

        $pisteBancAffichage = $this->rapportPisteBancColumnLabel($lCor ?? $lIns);

        $rapportNum = $this->resolveNumeroRapportVerificationAffichage($demande, $intervention);

        $histValidee = HistoriqueDemande::query()
            ->where('demande_id', $demande->id)
            ->where('nouveau_statut', 'validee')
            ->orderByDesc('id')
            ->with('utilisateur')
            ->first();

        $rtcValidation = Validation::query()
            ->where('demande_id', $demande->id)
            ->whereHas('utilisateur', function ($q) {
                $q->whereIn('role', ['rts', 'sous_rts']);
            })
            ->with('utilisateur')
            ->orderByDesc('date_validation')
            ->orderByDesc('id')
            ->first();

        $rtsSigner = $this->resolveRtcSignerForRapport($demande, $histValidee?->utilisateur, $rtcValidation?->utilisateur);
        $rtsSig = $rtcValidation instanceof Validation
            ? ($this->resolveValidationSignatureUrl($rtcValidation, $signatureDisk, $request)
                ?? $this->resolveUserProfileSignatureUrl($rtsSigner, $signatureDisk, $request))
            : $this->resolveUserProfileSignatureUrl($rtsSigner, $signatureDisk, $request);
        $rtsDate = $rtcValidation?->date_validation?->format('Y-m-d')
            ?? $demande->date_fin_traitement?->format('Y-m-d')
            ?? $histValidee?->date_changement?->format('Y-m-d')
            ?? null;

        $normalizeVoltage = static function ($value): ?string {
            $raw = strtoupper(str_replace(' ', '', trim((string) ($value ?? ''))));
            if ($raw === '') {
                return null;
            }
            if (in_array($raw, ['12', '12V'], true)) {
                return '12V';
            }
            if (in_array($raw, ['24', '24V'], true)) {
                return '24V';
            }

            return null;
        };
        $verifierVoltage = $normalizeVoltage($ivMeta['voltage'] ?? null);
        $chronoVoltage = $normalizeVoltage($ch?->voltage);

        $chronoOut = $ch === null ? null : [
            'marque' => $ch->marque ?: '—',
            'type' => $ch->type_modele ?: '—',
            'numero_serie' => $ch->numero_serie ?: '—',
            'annee_fabrication' => $ch->annee_fabrication !== null ? (string) $ch->annee_fabrication : '—',
            // Priorité à la saisie vérificateur (metadata VAI), puis repli chrono.
            'voltage' => $verifierVoltage ?? $chronoVoltage,
            'numero_homologation' => $ch->numero_homologation ?: '—',
            'v_max' => $ch->v_max !== null ? (string) $ch->v_max : null,
        ];
        if (! $this->rapportChronotachygrapheHasData($chronoOut)) {
            $chronoOut = null;
        }

        $demande->loadMissing('demandeType');
        $demandeTypeCode = strtolower(trim((string) ($demande->demandeType?->code ?? '')));
        $interventionType = strtolower(trim((string) ($intervention?->type_intervention ?? '')));
        $prestationEmtActive = $this->resolveRapportPrestationEmtActive($demande, $intervention, $prestationCodes);
        $centre = $this->centreConfiguration();

        return [
            'document' => $centre->documentPayload('rapport_verification', [
                'page' => 'Page 1 sur 1',
            ]),
            'date_emission' => now()->format('Y-m-d'),
            'prestation_emt_active' => $prestationEmtActive,
            'prestation_code' => $demandeTypeCode !== '' ? $demandeTypeCode : ($prestationCodes[0] ?? ''),
            'demande_type_code' => $demandeTypeCode,
            'intervention_type' => $interventionType,
            'prestation_codes' => $prestationCodes,
            'entete' => [
                'numero_intervention' => $this->resolveNumeroFicheInterventionAffichage($demande, $intervention),
                'rapport_verification_numero' => $rapportNum,
                'certificat_numero' => filled($demande->numero_certificat)
                    ? Demande::formatCertificatNumeroPourAffichage($demande->numero_certificat)
                    : '—',
                'date_inspection' => $intervention?->date_intervention?->format('Y-m-d'),
                'lieu_controle' => $pisteBancAffichage,
                'lieu_controle_label' => $pisteBancAffichage,
            ],
            'vehicule' => [
                'marque' => $v?->marque ?: '—',
                'type' => $v?->type_vehicule ?: '—',
                'immatriculation' => $v?->immatriculation ?: '—',
                'date_mec' => $v?->date_mec?->format('Y-m-d'),
                'numero_chassis' => $v?->numero_chassis ?: '—',
                'kilometrage' => $kilometrageRapportAffiche,
            ],
            'chronotachygraphe' => $chronoOut,
            'pneus' => [
                'marque' => $cp?->marque_pneu ?: '—',
                'dimension' => $cp?->reference_pneu ?: '—',
            ],
            'controles' => [
                'rtc_slots' => $this->buildRapportRtcControlSlots($demande),
                'horloge' => [
                    'ecart_sec' => $this->resolveRapportHorlogeEcartSec($demande, $cd, $ivMeta),
                    'valeur_sec' => $this->resolveRapportHorlogeEcartSec($demande, $cd, $ivMeta),
                    'emt_vai' => '2min/j',
                    'emt_vp' => '10min/7j',
                    'conforme' => $this->normalizeRapportConformeBool($cd?->horloge_conforme),
                ],
                'km_depart' => $this->formatKilometragePayload($kmAvant),
                'km_arrivee' => $this->formatKilometragePayload($kmApres),
                'distance_parcourue' => [
                    'km' => $distanceParcourueRapport,
                    'conforme' => $this->normalizeRapportConformeBool($cd?->distance_conforme),
                ],
                'distance_1000m' => [
                    'distance_banc_m' => $t1?->distance_banc_m !== null ? (float) $t1->distance_banc_m : null,
                    'distance_chrono_m' => $t1?->distance_chrono_m !== null ? (float) $t1->distance_chrono_m : null,
                    'ecart_pct' => $this->resolveRapportDistance1000mEcartPct($t1),
                    'emt_vai' => '±2%',
                    'emt_vp' => '±4%',
                    'conforme' => $this->normalizeRapportConformeBool($t1?->conforme),
                ],
                'tests_vitesse' => [
                    'vitesse_banc_kmh' => $t1?->vitesse_banc_kmh !== null ? (float) $t1->vitesse_banc_kmh : null,
                    'vitesse_chrono_kmh' => $t1?->vitesse_chrono_kmh !== null ? (float) $t1->vitesse_chrono_kmh : null,
                    'ecart_kmh' => $this->resolveRapportTestsVitesseEcartKmh($t1),
                    'emt_vai' => '±4km/h',
                    'emt_vp' => '±6km/h',
                    'conforme' => $this->normalizeRapportConformeBool($t1?->conforme),
                ],
                'test_activite' => $this->formatRapportActiviteDisque($cd),
                'circonference' => [
                    'l_ins' => $lIns,
                    'l_cor' => $lCor,
                ],
                'coefficient_w' => [
                    'w_ins' => $wIns,
                    'w_cor' => $wCor,
                ],
                'constante_k' => [
                    'k_ins' => $kIns,
                    'k_cor' => $kCor,
                ],
            ],
            'validation' => [
                'visa_rtc_signature' => $rtsSig,
                'visa_rtc_date' => $rtsDate,
                'visa_rtc_nom' => $rtsSigner?->nom,
            ],
            'logo_centre' => $this->centreAssetPayload(CentreAsset::KEY_APP_LOGO),
            'semac' => $this->rapportSemacPayload($centre, $ivMeta),
            'pied_page' => $this->centreFooterPayload(),
        ];
    }

    /**
     * Le logo SEMAC s'affiche si et seulement si :
     * 1) l'affichage est activé dans la configuration centre (email a.elhaddad@uca.ac.ma) ;
     * 2) le vérificateur a répondu « Oui » (inspection_sous_accreditation = true) à l'onglet
     *    Équipements & compatibilité de la fiche d'intervention VAI.
     *
     * @param  array<string, mixed>  $ivMeta
     * @return array{enabled: bool, text: string, text_color: string, logo: array{path: string|null, ok: bool, url: string, key: string}}
     */
    private function rapportSemacPayload(CentreConfiguration $centre, array $ivMeta = []): array
    {
        $configEnabled = (bool) ($centre->rapport_verification_semac_enabled ?? false);
        $inspectionSousAccreditation = (bool) ($ivMeta['inspection_sous_accreditation'] ?? false);

        return [
            'enabled' => $configEnabled && $inspectionSousAccreditation,
            'text' => CentreConfiguration::normalizeRapportSemacText($centre->rapport_verification_semac_text ?? null),
            'text_color' => CentreConfiguration::normalizeRapportSemacColor($centre->rapport_verification_semac_text_color ?? null),
            'logo' => $this->centreAssetPayload(CentreAsset::KEY_SEMAC_LOGO),
        ];
    }

    private function pickRapportIntervention(Demande $demande): ?Intervention
    {
        $rows = Intervention::query()
            ->where('demande_id', $demande->id)
            ->orderByDesc('phase')
            ->orderByDesc('id')
            ->get();

        if ($rows->isEmpty()) {
            return null;
        }

        $codes = $demande->effectivePrestationCodes();
        $demande->loadMissing('demandeType');
        $typeCode = strtolower(trim((string) ($demande->demandeType?->code ?? '')));
        $vpSeul = ($typeCode === 'vp')
            || (in_array('vp', $codes, true) && ! in_array('vai', $codes, true));

        if ($vpSeul) {
            $vp = $rows->first(fn (Intervention $iv) => $iv->type_intervention === 'vp');

            return $vp ?? $rows->first();
        }

        $vai = $rows->first(fn (Intervention $iv) => $iv->type_intervention === 'vai');
        if ($vai !== null) {
            return $vai;
        }

        $vp = $rows->first(fn (Intervention $iv) => $iv->type_intervention === 'vp');

        return $vp ?? $rows->first();
    }

    private function pickInstallationIntervention(Demande $demande): ?Intervention
    {
        return $this->pickInterventionForFiche($demande, 'installation', [
            'conditionsPrealable',
            'plombagesControle',
            'controleDisque',
            'essaisMetrologique',
            'technicien',
        ]);
    }

    private function pickVerificationPeriodiqueIntervention(Demande $demande): ?Intervention
    {
        return $this->pickInterventionForFiche($demande, 'vp', [
            'conditionsPrealable',
            'plombagesControle',
            'essaisMetrologique',
            'technicien',
        ]);
    }

    /**
     * Intervention vérificateur pour fiche VAI (ou VP si VAI absente).
     */
    private function pickVerifierInterventionForFiche(Demande $demande): ?Intervention
    {
        $with = [
            'conditionsPrealable',
            'controleDisque',
            'essaisMetrologique',
            'test1000m',
            'technicien',
            'reponsesQuestions.question',
        ];

        $vai = $this->pickInterventionForFiche($demande, 'vai', $with);
        if ($vai !== null) {
            return $vai;
        }

        return $this->pickInterventionForFiche($demande, 'vp', $with);
    }

    /**
     * @param  list<string>  $with
     */
    private function pickInterventionForFiche(Demande $demande, string $typeIntervention, array $with = []): ?Intervention
    {
        $rows = Intervention::query()
            ->where('demande_id', $demande->id)
            ->where('type_intervention', $typeIntervention)
            ->when($with !== [], fn ($q) => $q->with($with))
            ->orderByDesc('phase')
            ->orderByDesc('id')
            ->get();

        if ($rows->isEmpty()) {
            return null;
        }

        foreach ($rows as $row) {
            if ($this->interventionHasFichePayloadData($row, $typeIntervention)) {
                return $row;
            }
        }

        return $rows->first();
    }

    private function interventionHasFichePayloadData(Intervention $iv, string $typeIntervention): bool
    {
        $iv->loadMissing([
            'conditionsPrealable',
            'plombagesControle',
            'controleDisque',
            'essaisMetrologique',
            'test1000m',
            'reponsesQuestions',
        ]);

        $meta = is_array($iv->metadata_vai) ? $iv->metadata_vai : [];

        if ($typeIntervention === 'installation') {
            foreach (['installation_l_mm', 'controle_disque_horloge_ecart', 'horloge_ecart', 'controle_disque_distance_ecart'] as $key) {
                if (isset($meta[$key]) && $meta[$key] !== null && $meta[$key] !== '') {
                    return true;
                }
            }
            if (array_key_exists('conflit_interet', $meta) && $meta['conflit_interet'] !== null) {
                return true;
            }
        } else {
            foreach (['metrologie_l', 'horloge_ecart', 'distance_ecart', 'depose_echange_standard', 'inspection_sous_accreditation'] as $key) {
                if (isset($meta[$key]) && $meta[$key] !== null && $meta[$key] !== '') {
                    return true;
                }
            }
            if (! empty($meta['equipements_codes']) && is_array($meta['equipements_codes'])) {
                return true;
            }
            if ($iv->reponsesQuestions->isNotEmpty()) {
                return true;
            }
            if ($iv->temperature_controle !== null) {
                return true;
            }
            if ($iv->test1000m !== null) {
                return true;
            }
        }

        $cd = $iv->controleDisque;
        if ($cd !== null) {
            foreach (['kilometrage_avant', 'kilometrage_apres', 'horloge_valeur', 'distance_valeur'] as $field) {
                if ($cd->{$field} !== null && $cd->{$field} !== '') {
                    return true;
                }
            }
            if (is_array($cd->tests_activite) && $cd->tests_activite !== []) {
                return true;
            }
        }

        $em = $iv->essaisMetrologique;
        if ($em !== null) {
            foreach (['l_ins_mm', 'l_cor_mm', 'l_moyen_mm', 'w1', 'w2', 'w3', 'w_moyen', 'w_ins', 'w_cor', 'k_ins', 'k_cor', 'compatible_etalonnage', 'refus_incompatibilite'] as $field) {
                if ($em->{$field} !== null && $em->{$field} !== '') {
                    return true;
                }
            }
        }

        if ($typeIntervention === 'installation' && $iv->plombagesControle !== null) {
            return true;
        }

        $cp = $iv->conditionsPrealable;
        if ($cp !== null) {
            if ($typeIntervention === 'installation') {
                if (filled($cp->marque_pneu) || filled($cp->reference_pneu)) {
                    return true;
                }
            } else {
                foreach (['pression_ag', 'pression_ad', 'pression_arg', 'pression_ard', 'usure_ag', 'usure_ad', 'usure_arg', 'usure_ard', 'marque_pneu', 'reference_pneu'] as $field) {
                    if ($cp->{$field} !== null && $cp->{$field} !== '') {
                        return true;
                    }
                }
                $rawUsure = $cp->usure_pneus;
                if (is_array($rawUsure) && $rawUsure !== []) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Logo AMH pour certificats : logo_AMH_vai.png (installation / VAI) ou logo_AMH_vp.png (VP).
     *
     * @return array{path: string, ok: bool, variant: string}
     */
    private function logoCentrePayloadForCertificat(string $variant): array
    {
        $assetKey = match ($variant) {
            'vp' => CentreAsset::KEY_CERTIFICATE_VP_LOGO,
            'installation' => CentreAsset::KEY_CERTIFICATE_INSTALLATION_LOGO,
            default => CentreAsset::KEY_APP_LOGO,
        };
        $payload = $this->centreAssetPayload($assetKey);
        $payload['variant'] = in_array($variant, ['vp', 'installation'], true) ? $variant : 'vai';

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function loadCertificatInstallationProvisoirePayload(Demande $demande, ?Request $request = null): array
    {
        $signatureDisk = 'public';
        $demande->loadMissing(['client', 'vehicule', 'chronotachygraphe']);
        $intervention = $this->pickInstallationIntervention($demande);
        $cp = $intervention?->conditionsPrealable;
        $em = $intervention?->essaisMetrologique;
        $tech = $intervention?->technicien;

        $w = $em?->w_moyen ?? $em?->w_cor ?? $em?->w_ins;
        $ivMeta = is_array($intervention?->metadata_vai) ? $intervention->metadata_vai : [];
        $l = (isset($ivMeta['installation_l_mm']) && is_numeric($ivMeta['installation_l_mm']))
            ? (float) $ivMeta['installation_l_mm']
            : ($em?->l_ins_mm ?? $em?->l_moyen_mm ?? $em?->l_cor_mm);

        $installSig = $this->resolveUserProfileSignatureUrl($tech, $signatureDisk, $request);

        $histValidee = HistoriqueDemande::query()
            ->where('demande_id', $demande->id)
            ->where('nouveau_statut', 'validee')
            ->orderByDesc('id')
            ->with('utilisateur')
            ->first();

        $rtcValidation = Validation::query()
            ->where('demande_id', $demande->id)
            ->whereHas('utilisateur', function ($q) {
                $q->whereIn('role', ['rts', 'sous_rts']);
            })
            ->with('utilisateur')
            ->orderByDesc('date_validation')
            ->orderByDesc('id')
            ->first();

        $rtsSigner = $this->resolveRtcSignerForRapport($demande, $histValidee?->utilisateur, $rtcValidation?->utilisateur);
        $rtsSig = $rtcValidation instanceof Validation
            ? ($this->resolveValidationSignatureUrl($rtcValidation, $signatureDisk, $request)
                ?? $this->resolveUserProfileSignatureUrl($rtsSigner, $signatureDisk, $request))
            : $this->resolveUserProfileSignatureUrl($rtsSigner, $signatureDisk, $request);

        $cl = $demande->client;
        $vh = $demande->vehicule;
        $ch = $demande->chronotachygraphe;

        $logoCentre = $this->logoCentrePayloadForCertificat('vai');
        $centre = $this->centreConfiguration();

        return [
            'document' => [
                'agrement' => $centre->agrementFull(),
                'marque_installateur' => $centre->marqueInstallateurLine(),
            ],
            'entete' => [
                'numero_certificat' => filled($demande->numero_certificat_provisoire)
                    ? Demande::formatCertificatNumeroPourAffichage($demande->numero_certificat_provisoire)
                    : (filled($demande->numero_certificat)
                        ? Demande::formatCertificatNumeroPourAffichage($demande->numero_certificat)
                        : '—'),
            ],
            'date_emission' => now()->format('d/m/Y'),
            'lieu_emission' => $centre->ville,
            'texte_arrete' => "Les essais de cette installation ont été effectués conformément aux dispositions de l'arrêté du Ministre de l'Industrie, du commerce, de l'Économie Verte et Numérique n° 2399-20 du 6 safar 1442 (24 septembre 2020) relatif aux chronotachygraphes.",
            'validite' => "Ce certificat provisoire est valide jusqu'à immatriculation du véhicule.",
            'client' => [
                'nom' => $this->resolveCertificatProprietaireVehiculeNom($cl, $vh, $demande),
            ],
            'vehicule' => [
                'immatriculation' => $vh?->immatriculation ?: '—',
                'numero_chassis' => $vh?->numero_chassis ?: '—',
                'coefficient_w' => $w !== null ? (string) $w : '—',
                'circonference_l_mm' => $l !== null ? (string) $l : '—',
                'pneus_dimensions' => $cp?->reference_pneu ? (string) $cp->reference_pneu : '—',
            ],
            'chronotachygraphe' => $ch === null ? null : [
                'numero_homologation' => $ch->numero_homologation ?: '—',
                'type_modele' => $ch->type_modele ?: '—',
                'marque' => $ch->marque ?: '—',
                'numero_serie' => $ch->numero_serie ?: '—',
            ],
            'signatures' => [
                'installateur' => $installSig,
                'service' => $rtsSig,
            ],
            'logo_centre' => $logoCentre,
        ];
    }

    /**
     * Certificat provisoire : signatures en data URI pour aperçu navigateur et DomPDF (les URL API /signatures/fichier ne sont pas chargées par une balise img sans jeton).
     *
     * @return array<string, mixed>
     */
    private function loadCertificatInstallationProvisoirePayloadForDisplay(Demande $demande, ?Request $request = null): array
    {
        $payload = $this->loadCertificatInstallationProvisoirePayload($demande, $request);
        if (isset($payload['signatures']) && is_array($payload['signatures'])) {
            $payload['signatures']['installateur'] = $this->toPdfSignatureSrc($payload['signatures']['installateur'] ?? null);
            $payload['signatures']['service'] = $this->toPdfSignatureSrc($payload['signatures']['service'] ?? null);
        }

        return $payload;
    }

    /**
     * Certificat d’installation définitif (EN-VER-04) — essais / pneus depuis l’intervention VAI (ou VP) retenue pour le rapport.
     *
     * @return array<string, mixed>
     */
    private function loadCertificatInstallationPayload(Demande $demande, ?Request $request = null): array
    {
        $signatureDisk = 'public';
        $demande->loadMissing(['client', 'vehicule', 'chronotachygraphe']);

        $interventionRapport = $this->pickRapportIntervention($demande);
        if ($interventionRapport !== null) {
            $interventionRapport->loadMissing(['conditionsPrealable', 'essaisMetrologique', 'technicien']);
        }
        $interventionInstall = $this->pickInstallationIntervention($demande);
        if ($interventionInstall !== null) {
            $interventionInstall->loadMissing(['conditionsPrealable', 'technicien', 'essaisMetrologique']);
        }

        /* Règle retraitement L/W/K : les valeurs de référence dans les documents sont les
         * DERNIÈRES valeurs saisies par l'Installateur (après TEST 1000 m conforme),
         * avec repli sur les essais du rapport/vérificateur si l'installateur n'en a pas. */
        $emInstall = $interventionInstall?->essaisMetrologique;
        $em = $interventionRapport?->essaisMetrologique;
        $cp = $interventionRapport?->conditionsPrealable ?? $interventionInstall?->conditionsPrealable;

        $w = $emInstall?->w_moyen ?? $emInstall?->w_cor ?? $emInstall?->w_ins
            ?? $em?->w_moyen ?? $em?->w_cor ?? $em?->w_ins;
        $l = $emInstall?->l_cor_mm ?? $emInstall?->l_moyen_mm ?? $emInstall?->l_ins_mm
            ?? $em?->l_cor_mm ?? $em?->l_moyen_mm ?? $em?->l_ins_mm;
        $k = $emInstall?->k_cor ?? $emInstall?->k_ins
            ?? $em?->k_cor ?? $em?->k_ins;

        $tech = $this->resolveInstallateurForFiche($demande, $interventionInstall);
        if (! $tech?->hasRole('installateur')) {
            $tech = null;
        }
        $installSig = $this->resolveUserProfileSignatureUrl($tech, $signatureDisk, $request);

        $histValidee = HistoriqueDemande::query()
            ->where('demande_id', $demande->id)
            ->where('nouveau_statut', 'validee')
            ->orderByDesc('id')
            ->with('utilisateur')
            ->first();

        $rtcValidation = Validation::query()
            ->where('demande_id', $demande->id)
            ->whereHas('utilisateur', function ($q) {
                $q->whereIn('role', ['rts', 'sous_rts']);
            })
            ->with('utilisateur')
            ->orderByDesc('date_validation')
            ->orderByDesc('id')
            ->first();

        $rtsSigner = $this->resolveRtcSignerForRapport($demande, $histValidee?->utilisateur, $rtcValidation?->utilisateur);
        $rtsSig = $rtcValidation instanceof Validation
            ? ($this->resolveValidationSignatureUrl($rtcValidation, $signatureDisk, $request)
                ?? $this->resolveUserProfileSignatureUrl($rtsSigner, $signatureDisk, $request))
            : $this->resolveUserProfileSignatureUrl($rtsSigner, $signatureDisk, $request);

        $cl = $demande->client;
        $vh = $demande->vehicule;
        $ch = $demande->chronotachygraphe;
        $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
        $mc = is_array($meta['chronotachygraphe'] ?? null) ? $meta['chronotachygraphe'] : [];

        $logoCentre = $this->logoCentrePayloadForCertificat('installation');
        $centre = $this->centreConfiguration();

        $vmax = $ch?->v_max ?? ($mc['v_max'] ?? null);
        $chronoOut = null;
        if ($ch !== null || ($mc !== [] && array_filter($mc, fn ($v) => $v !== null && $v !== ''))) {
            $chronoOut = [
                'numero_homologation' => $ch?->numero_homologation ?? ($mc['numero_homologation'] ?? '') ?: '—',
                'type_modele' => $ch?->type_modele ?? ($mc['type_modele'] ?? $mc['type'] ?? '') ?: '—',
                'marque' => $ch?->marque ?? ($mc['marque'] ?? '') ?: '—',
                'numero_serie' => $ch?->numero_serie ?? ($mc['numero_serie'] ?? '') ?: '—',
                'constante_k' => $k !== null ? (string) $k : (isset($mc['constante_k']) ? (string) $mc['constante_k'] : '—'),
                'voltage' => $ch?->voltage ?? ($mc['voltage'] ?? null),
                'v_max_kmh' => $vmax !== null ? (string) $vmax : '—',
            ];
        }

        $agrementFull = $centre->agrementFull();
        $agrementShort = $centre->agrement_numero;
        if (preg_match('/(?:^|\s)N[^A-Z0-9]*([A-Z0-9.]+)/ui', $agrementFull, $m)) {
            $agrementShort = $m[1];
        }
        $agreeParEtat = $centre->agreeParEtat();

        $prestationCodes = $demande->effectivePrestationCodes();
        $certificatInstallationHasCorrection = $this->documentHasVisibleCorrection($demande, 'certificat_installation', [$interventionInstall?->id, $interventionRapport?->id]);
        $numeroCertificat = $this->appendCorrectionAsterisk(
            filled($demande->numero_certificat)
                ? Demande::formatCertificatNumeroPourAffichage($demande->numero_certificat)
                : '—',
            $certificatInstallationHasCorrection,
        );

        return [
            'document' => $centre->documentPayload('certificat_installation', [
                'agrement' => $agrementFull,
                'marque_installateur' => $centre->marqueInstallateurLine(),
                'agree_par_etat' => $agreeParEtat,
                'titre' => $centre->doc_certificat_installation_titre,
            ]),
            'prestation_codes' => $prestationCodes,
            'entete' => [
                'numero_certificat' => $numeroCertificat,
            ],
            'date_emission' => $this->certificatDateEmission($demande, $rtcValidation),
            'lieu_emission' => $centre->ville,
            'texte_arrete' => "Les essais de cette installation ont été effectués conformément aux dispositions de l'arrêté du Ministre de l'Industrie, du Commerce , de l'Economie Verte et Numérique n°2399-20 du 6 safar 1442(24 septembre 2020) relatif aux chronotachygraphes.",
            'validite' => "Ce certificat n'a plus d'effet après chaque bris des scellés.",
            'client' => [
                'nom' => $this->resolveCertificatProprietaireVehiculeNom($cl, $vh, $demande),
            ],
            'vehicule' => [
                'immatriculation' => $vh?->immatriculation ?: '—',
                'numero_chassis' => $vh?->numero_chassis ?: '—',
                'coefficient_w' => $w !== null ? (string) $w : '—',
                'circonference_l_mm' => $l !== null ? (string) $l : '—',
                'pneus_dimensions' => $cp?->reference_pneu ? (string) $cp->reference_pneu : '—',
            ],
            'chronotachygraphe' => $chronoOut,
            'signatures' => [
                'installateur' => $installSig,
                'service' => $rtsSig,
            ],
            'logo_centre' => $logoCentre,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function loadCertificatInstallationPayloadForDisplay(Demande $demande, ?Request $request = null): array
    {
        $payload = $this->loadCertificatInstallationPayload($demande, $request);
        if (isset($payload['signatures']) && is_array($payload['signatures'])) {
            $payload['signatures']['installateur'] = $this->toPdfSignatureSrc($payload['signatures']['installateur'] ?? null);
            $payload['signatures']['service'] = $this->toPdfSignatureSrc($payload['signatures']['service'] ?? null);
        }

        return $payload;
    }

    /**
     * Certificat de vérification périodique (VP seule) — contrôles issus de l’intervention VP retenue pour le rapport.
     *
     * @return array<string, mixed>
     */
    private function loadCertificatVerificationPeriodiquePayload(Demande $demande, ?Request $request = null): array
    {
        $signatureDisk = 'public';
        $demande->loadMissing(['client', 'vehicule', 'chronotachygraphe']);

        $intervention = $this->pickVerificationPeriodiqueIntervention($demande);
        if ($intervention !== null) {
            $intervention->loadMissing(['conditionsPrealable', 'plombagesControle', 'essaisMetrologique', 'technicien']);
        }

        $em = $intervention?->essaisMetrologique;
        $cp = $intervention?->conditionsPrealable;
        $pl = $intervention?->plombagesControle;

        $w = $em?->w_moyen ?? $em?->w_cor ?? $em?->w_ins;
        $l = $em?->l_cor_mm ?? $em?->l_moyen_mm ?? $em?->l_ins_mm;
        $k = $em?->k_cor ?? $em?->k_ins;

        $tech = $this->resolveVerificateurForFiche($demande, $intervention);
        if (! $tech?->hasRole('verificateur')) {
            $tech = null;
        }
        $verifSig = $this->resolveUserProfileSignatureUrl($tech, $signatureDisk, $request);

        $histValidee = HistoriqueDemande::query()
            ->where('demande_id', $demande->id)
            ->where('nouveau_statut', 'validee')
            ->orderByDesc('id')
            ->with('utilisateur')
            ->first();

        $rtcValidation = Validation::query()
            ->where('demande_id', $demande->id)
            ->whereHas('utilisateur', function ($q) {
                $q->whereIn('role', ['rts', 'sous_rts']);
            })
            ->with('utilisateur')
            ->orderByDesc('date_validation')
            ->orderByDesc('id')
            ->first();

        $rtsSigner = $this->resolveRtcSignerForRapport($demande, $histValidee?->utilisateur, $rtcValidation?->utilisateur);
        $rtsSig = $rtcValidation instanceof Validation
            ? ($this->resolveValidationSignatureUrl($rtcValidation, $signatureDisk, $request)
                ?? $this->resolveUserProfileSignatureUrl($rtsSigner, $signatureDisk, $request))
            : $this->resolveUserProfileSignatureUrl($rtsSigner, $signatureDisk, $request);

        $cl = $demande->client;
        $vh = $demande->vehicule;
        $ch = $demande->chronotachygraphe;

        $logoCentre = $this->logoCentrePayloadForCertificat('vp');
        $centre = $this->centreConfiguration();

        $vmax = $ch?->v_max;

        $agrementFull = $centre->agrementFull();
        $agrementShort = $centre->agrement_numero;
        if (preg_match('/(?:^|\s)N[^A-Z0-9]*([A-Z0-9.]+)/ui', $agrementFull, $m)) {
            $agrementShort = $m[1];
        }
        $agreeParEtat = $centre->agreeParEtat();
        $certificatVpHasCorrection = $this->documentHasVisibleCorrection($demande, 'certificat_vp', [$intervention?->id]);
        $numeroCertificat = $this->appendCorrectionAsterisk(
            filled($demande->numero_certificat)
                ? Demande::formatCertificatNumeroPourAffichage($demande->numero_certificat)
                : '—',
            $certificatVpHasCorrection,
        );

        $chronoCertVp = $ch === null
            ? [
                'numero_homologation' => '—',
                'type_modele' => '—',
                'marque' => '—',
                'numero_serie' => '—',
                'constante_k' => '—',
                'voltage' => null,
                'v_max_kmh' => '—',
            ]
            : [
                'numero_homologation' => $ch->numero_homologation ?: '—',
                'type_modele' => $ch->type_modele ?: '—',
                'marque' => $ch->marque ?: '—',
                'numero_serie' => $ch->numero_serie ?: '—',
                'constante_k' => $k !== null ? $this->formatCertificatMetrologieEntier($k) : '—',
                'voltage' => $ch->voltage ?: null,
                'v_max_kmh' => $vmax !== null ? (string) $vmax : '—',
            ];

        return [
            'document' => $centre->documentPayload('certificat_vp', [
                'titre' => $centre->doc_certificat_vp_titre,
                'agrement' => $agrementFull,
                'marque_identification' => $centre->marqueIdentificationLine(),
                'agree_par_etat' => $agreeParEtat,
            ]),
            'entete' => [
                'numero_certificat' => $numeroCertificat,
            ],
            'date_emission' => $this->certificatDateEmission($demande, $rtcValidation),
            'lieu_emission' => $centre->ville,
            'texte_arrete' => "Les essais de cette vérification ont été effectués conformément aux dispositions de l'arrêté du Ministre de l'Industrie, du Commerce, de l'Economie Verte et Numérique n°2399-20 du 6 safar 1442(24 septembre 2020) relatif aux chronotachygraphes.",
            'validite' => "Ce certificat n'a plus d'effet après chaque bris des scellés.",
            'client' => [
                'nom' => $this->resolveCertificatProprietaireVehiculeNom($cl, $vh, $demande),
            ],
            'vehicule' => [
                'immatriculation' => $vh?->immatriculation ?: '—',
                'numero_chassis' => $vh?->numero_chassis ?: '—',
                'coefficient_w' => $w !== null ? $this->formatCertificatMetrologieEntier($w) : '—',
                'circonference_l_mm' => $l !== null ? $this->formatCertificatMetrologieEntier($l) : '—',
                'pneus_dimensions' => $cp?->reference_pneu ? (string) $cp->reference_pneu : '—',
            ],
            'chronotachygraphe' => $chronoCertVp,
            'controles' => $this->buildCertificatVpControleLabels($demande, $pl, $em),
            'signatures' => [
                'verificateur' => $verifSig,
                'service' => $rtsSig,
            ],
            'logo_centre' => $logoCentre,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function loadCertificatVerificationPeriodiquePayloadForDisplay(Demande $demande, ?Request $request = null): array
    {
        $payload = $this->loadCertificatVerificationPeriodiquePayload($demande, $request);
        if (isset($payload['signatures']) && is_array($payload['signatures'])) {
            $payload['signatures']['verificateur'] = $this->toPdfSignatureSrc($payload['signatures']['verificateur'] ?? null);
            $payload['signatures']['service'] = $this->toPdfSignatureSrc($payload['signatures']['service'] ?? null);
        }

        return $payload;
    }

    /**
     * Date affichée sur les certificats (installation, vérification périodique) :
     * date à laquelle le rôle RTC a validé la demande (et non la date de consultation).
     */
    private function certificatDateEmission(Demande $demande, ?Validation $rtcValidation): string
    {
        if ($rtcValidation?->date_validation instanceof \DateTimeInterface) {
            return $rtcValidation->date_validation->format('d/m/Y');
        }

        $historique = HistoriqueDemande::query()
            ->where('demande_id', $demande->id)
            ->where('nouveau_statut', 'validee')
            ->orderByDesc('id')
            ->first();

        if ($historique?->date_changement instanceof \DateTimeInterface) {
            return $historique->date_changement->format('d/m/Y');
        }

        return now()->format('d/m/Y');
    }

    /**
     * @param  array<string, mixed>  $cvp
     * @return array<string, mixed>
     */
    private function buildPlaquetteControleVpViewData(Demande $demande, array $cvp): array
    {
        $doc = $cvp['document'] ?? [];
        $ent = $cvp['entete'] ?? [];
        $veh = $cvp['vehicule'] ?? [];

        $agrementFull = (string) ($doc['agrement'] ?? '');
        $agrementShort = $this->centreConfiguration()->agrement_numero;
        if (preg_match('/(?:^|\s)N[^A-Z0-9]*([A-Z0-9.]+)/ui', $agrementFull, $m)) {
            $agrementShort = $m[1];
        }

        /* Date expiration plaquette : (date de création de la demande − 1 jour) + 2 ans — ex. créée le 23/04/2026 → 22/04/2028. */
        $base = $demande->created_at !== null
            ? \Illuminate\Support\Carbon::instance($demande->created_at)
            : now();
        $expiration = $base->copy()->subDay()->addYears(2)->format('d/m/Y');

        return [
            'centre_nom' => $this->centreConfiguration()->centre_nom,
            'agrement' => $agrementShort,
            'date_expiration' => $expiration,
            'numero_vp' => filled($ent['numero_certificat'] ?? null) ? (string) $ent['numero_certificat'] : ('VP-'.$demande->id),
            'immatriculation' => (string) ($veh['immatriculation'] ?? '—'),
            'numero_chassis' => (string) ($veh['numero_chassis'] ?? '—'),
        ];
    }

    /**
     * Données pour la plaquette d’installation (étiquette 70×60 mm).
     * W / K / L : exclusivement saisie vérificateur (VAI ou VP), jamais installation.
     *
     * @return array<string, string>
     */
    private function buildPlaquetteInstallationViewData(Demande $demande): array
    {
        $demande->loadMissing(['vehicule', 'chronotachygraphe']);

        $instIv = $this->pickInstallationIntervention($demande);
        $verifIv = $this->pickVerifierInterventionForFiche($demande);

        if ($instIv !== null) {
            $instIv->loadMissing(['conditionsPrealable', 'essaisMetrologique']);
        }
        if ($verifIv !== null) {
            $verifIv->loadMissing(['conditionsPrealable', 'essaisMetrologique']);
        }

        $v = $demande->vehicule;
        $ch = $demande->chronotachygraphe;

        /* Règle retraitement L/W/K : priorité aux DERNIÈRES valeurs de l'Installateur
         * (installation), repli sur les essais du Vérificateur puis la méta. */
        $emVerif = $verifIv?->essaisMetrologique;
        $emInst = $instIv?->essaisMetrologique;
        $verifMeta = is_array($verifIv?->metadata_vai) ? $verifIv->metadata_vai : [];

        // W / K : champs corrigés / moyens — Installateur d'abord, puis Vérificateur.
        $w = $emInst?->w_moyen ?? $emInst?->w_cor ?? $emInst?->w_ins
            ?? $emVerif?->w_moyen ?? $emVerif?->w_cor;
        $k = $emInst?->k_cor ?? $emInst?->k_ins
            ?? $emVerif?->k_cor ?? $emVerif?->k_ins;

        // L : Installateur d'abord (cor/moyen/ins), puis méta vérificateur, puis essais vérificateur.
        $l = $emInst?->l_cor_mm ?? $emInst?->l_moyen_mm ?? $emInst?->l_ins_mm;
        if ($l === null && isset($verifMeta['metrologie_l']) && is_numeric($verifMeta['metrologie_l'])) {
            $l = (float) $verifMeta['metrologie_l'];
        } elseif ($l === null && $emVerif?->l_moyen_mm !== null) {
            $l = (float) $emVerif->l_moyen_mm;
        } elseif ($l === null) {
            $ld = $emVerif?->l_ins_mm !== null ? (float) $emVerif->l_ins_mm : null;
            $lg = $emVerif?->l_cor_mm !== null ? (float) $emVerif->l_cor_mm : null;
            $l = $this->resolveLmAfficheMm($ld, $lg);
        }

        $cp = $verifIv?->conditionsPrealable ?? $instIv?->conditionsPrealable;

        $s = function ($val): string {
            if ($val === null) {
                return '';
            }
            $t = trim((string) $val);

            return $t !== '' ? $t : '';
        };

        $marquePneu = $s($cp?->marque_pneu);
        $refPneu = $s($cp?->reference_pneu);
        $pneusLigne = match (true) {
            $refPneu !== '' && $marquePneu !== '' && $refPneu !== $marquePneu => $marquePneu.' '.$refPneu,
            $refPneu !== '' => $refPneu,
            default => $marquePneu,
        };

        $marqueVeh = $s($v?->marque);
        $centre = $this->centreConfiguration();

        return [
            'date_installation' => $instIv?->date_intervention?->format('d/m/Y') ?? '',
            'date_verification' => $verifIv?->date_intervention?->format('d/m/Y') ?? '',
            'marque_vehicule' => $marqueVeh,
            'marque_ligne' => $s($centre->marque_identification) ?: 'AMH',
            'centre_nom' => $centre->centre_nom,
            'centre_adresse' => $centre->adresse,
            'centre_ville' => $centre->ville,
            'centre_telephone' => $centre->telephone,
            'centre_email' => $centre->email,
            'immatriculation' => $s($v?->immatriculation),
            'numero_chassis' => $s($v?->numero_chassis),
            'agrement' => $centre->agrement_numero,
            'marque_tachygraphe' => $s($ch?->marque),
            'type_tachygraphe' => $s($ch?->type_modele),
            'numero_serie' => $s($ch?->numero_serie),
            'type_pneu' => $marquePneu,
            'dimension_pneu' => $refPneu,
            'pneus_ligne' => $pneusLigne,
            'w_imp_km' => $w !== null ? $this->formatCertificatMetrologieEntier($w) : '',
            'l_mm' => $l !== null ? $this->formatCertificatMetrologieEntier($l) : '',
            'k_imp_km' => $k !== null ? $this->formatCertificatMetrologieEntier($k) : '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function loadRapportDemandeRejeteePayload(Demande $demande, ?Request $request = null): array
    {
        $signatureDisk = 'public';
        $demande->load([
            'demandeType',
            'client',
            'vehicule',
            'chronotachygraphe',
        ]);
        $demande->loadMissing('latestRejet.rejetePar');

        $rejet = $demande->latestRejet;
        if ($rejet === null) {
            $rejet = RejetDemande::query()
                ->where('demande_id', $demande->id)
                ->with('rejetePar')
                ->orderByDesc('id')
                ->first();
        } elseif ($rejet->relationLoaded('rejetePar') === false) {
            $rejet->loadMissing('rejetePar');
        }

        $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
        $c = $demande->client;
        $wc = is_array($meta['client'] ?? null) ? $meta['client'] : [];

        $cinIceParts = array_filter([$c?->cin, $c?->ice]);
        $cinIce = $cinIceParts !== [] ? implode(' / ', $cinIceParts) : null;
        if ($cinIce === null || $cinIce === '') {
            $cinFromWizard = isset($wc['cin']) ? trim((string) $wc['cin']) : '';
            $cinIce = $cinFromWizard !== '' && strtoupper($cinFromWizard) !== 'RAS' ? $cinFromWizard : ($cinIce ?? '—');
        }
        if ($cinIce === null || $cinIce === '') {
            $cinIce = '—';
        }

        $v = $demande->vehicule;
        $wv = is_array($meta['vehicule'] ?? null) ? $meta['vehicule'] : [];
        $marque = $v?->marque ?? ($wv['marque'] ?? '');
        $typeVeh = $v?->type_vehicule ?? ($wv['type_vehicule'] ?? '');
        $typeVeh = $typeVeh !== '' && strtoupper((string) $typeVeh) !== 'RAS' ? (string) $typeVeh : '';
        $dateMec = $v?->date_mec ?? ($wv['date_mec'] ?? null);
        $dateMecFr = $dateMec ? \Carbon\Carbon::parse($dateMec)->format('d/m/Y') : '—';
        $km = $v?->kilometrage_actuel;

        $ch = $demande->chronotachygraphe;
        $mc = is_array($meta['chronotachygraphe'] ?? null) ? $meta['chronotachygraphe'] : [];

        $refusClient = $demande->isRejetRefusClient();
        $elementsNc = $refusClient
            ? []
            : $this->collectNonConformiteLabelsFromDemande($demande, onlyInstallateurOuVerificateur: true);
        $rejeteur = $rejet?->rejetePar;

        $sigResp = null;
        if ($rejeteur !== null) {
            $rejeteurValidation = Validation::query()
                ->where('demande_id', $demande->id)
                ->where('utilisateur_id', (int) $rejeteur->id)
                ->where(function ($q) {
                    $q->whereNotNull('signature_path')->orWhereNotNull('signature_data');
                })
                ->orderByDesc('id')
                ->first();
            if ($rejeteurValidation instanceof Validation) {
                $sigResp = $this->resolveValidationSignatureUrl($rejeteurValidation, $signatureDisk, $request);
            }
            if ($sigResp === null || trim((string) $sigResp) === '') {
                $sigResp = $this->resolveUserProfileSignatureUrl($rejeteur, $signatureDisk, $request);
            }
        }

        $clientValidation = Validation::query()
            ->where('demande_id', $demande->id)
            ->where('type_validation', 'client')
            ->orderByDesc('id')
            ->first();
        $sigClient = $clientValidation !== null
            ? $this->resolveValidationSignatureUrl($clientValidation, $signatureDisk, $request)
            : null;
        if ($sigClient === null || trim((string) $sigClient) === '') {
            $preview = isset($meta['client_signature_preview_url']) ? trim((string) $meta['client_signature_preview_url']) : '';
            $rawWizardSig = $meta['client_signature_data'] ?? null;
            $normWizard = $this->normalizeInlineSignatureForImg($rawWizardSig);
            if ($normWizard === null && $preview !== '') {
                if (str_starts_with(strtolower($preview), 'http://')
                    || str_starts_with(strtolower($preview), 'https://')
                    || str_starts_with(strtolower($preview), 'data:')
                    || str_starts_with($preview, '/')) {
                    $normWizard = $preview;
                } else {
                    $normWizard = $this->normalizeInlineSignatureForImg($preview);
                }
            }
            if ($normWizard !== null && trim((string) $normWizard) !== '') {
                $sigClient = $normWizard;
            }
        }
        $nomClientSignature = trim((string) ($clientValidation?->nom_externe ?? $c?->nom ?? ''));
        if ($nomClientSignature === '') {
            $nomClientSignature = trim((string) ($wc['nom'] ?? ''));
        }
        if ($nomClientSignature === '') {
            $nomClientSignature = '—';
        }

        $dateRejet = $rejet?->date_rejet;
        $hasCorrection = $this->documentHasVisibleCorrection($demande, 'rapport_rejetee');
        $centre = $this->centreConfiguration();

        return [
            'document' => $centre->documentPayload('rapport_rejet', [
                'page' => 'Page 1 sur 1',
            ]),
            'entete' => [
                'numero_demande' => $this->appendCorrectionAsterisk(
                    Demande::formatNumeroAnneeCourtePourAffichage($demande->numero_demande ?: '?'),
                    $hasCorrection,
                ),
                'date_demande' => $demande->date_demande?->format('d/m/Y') ?? '?',
                'type_demande' => $this->formatTypeDemandeLabelRejet($demande),
            ],
            'client' => [
                'nom' => $c?->nom ?? ($wc['nom'] ?? '') ?: '?',
                'cin_ice' => $cinIce,
                'adresse' => $c?->adresse ?? ($wc['adresse'] ?? '') ?: '?',
                'telephone' => $c?->telephone ?? ($wc['telephone'] ?? '') ?: '?',
                'email' => $c?->email ?? ($wc['email'] ?? '') ?: '?',
            ],
            'vehicule' => [
                'marque' => $marque !== '' ? $marque : '?',
                'type' => $typeVeh !== '' ? $typeVeh : '?',
                'immatriculation' => $v?->immatriculation ?? ($wv['immatriculation'] ?? '') ?: '?',
                'numero_chassis' => $v?->numero_chassis ?? ($wv['numero_chassis'] ?? '') ?: '?',
                'date_mec' => $dateMecFr,
                'kilometrage' => $this->formatKilometragePayload($km),
            ],
            'chronotachygraphe' => $ch === null && ($mc === [] || ! array_filter($mc, fn ($x) => $x !== null && $x !== ''))
                ? null
                : [
                    'marque' => $ch?->marque ?? ($mc['marque'] ?? '') ?: '?',
                    'type' => $ch?->type_modele ?? ($mc['type'] ?? $mc['type_modele'] ?? '') ?: '?',
                    'numero_serie' => $ch?->numero_serie ?? ($mc['numero_serie'] ?? '') ?: '?',
                    'annee' => $ch?->annee_fabrication !== null ? (string) $ch->annee_fabrication : (isset($mc['annee_fabrication']) ? (string) $mc['annee_fabrication'] : '?'),
                    'voltage' => $ch?->voltage ?? ($mc['voltage'] ?? null),
                    'numero_homologation' => $ch?->numero_homologation ?? ($mc['numero_homologation'] ?? '') ?: '?',
                    'v_max' => $ch?->v_max !== null ? (string) $ch->v_max : (isset($mc['v_max']) ? (string) $mc['v_max'] : '?'),
                ],
            'rejet' => [
                'type_libelle' => $this->resolveTypeRejetLibelle($demande, $rejet),
                'date_heure' => $dateRejet !== null ? $dateRejet->format('d/m/Y ? H:i') : '?',
                'rejete_par_nom' => $rejeteur?->nom ?: '?',
                'rejete_par_role' => $this->roleLibelleFrRejet($rejeteur?->role),
                'motif' => filled(trim((string) ($rejet?->description ?? ''))) ? trim((string) $rejet->description) : '?',
                'afficher_elements_nc' => ! $refusClient,
                'elements_non_conformes' => $elementsNc,
            ],
            'correction_marks' => [
                'rapport_rejetee' => $hasCorrection,
            ],
            'signatures' => [
                'responsable' => $sigResp,
                'client' => $sigClient,
                'client_nom' => $nomClientSignature,
            ],
            'logo_centre' => $this->centreAssetPayload(CentreAsset::KEY_APP_LOGO),
            'pied_page' => $this->centreFooterPayload(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function loadRapportDemandeRejeteePayloadForDisplay(Demande $demande, ?Request $request = null): array
    {
        $payload = $this->loadRapportDemandeRejeteePayload($demande, $request);
        if (isset($payload['signatures']) && is_array($payload['signatures'])) {
            $payload['signatures']['responsable'] = $this->finalizeSignatureSrcForClient(
                $payload['signatures']['responsable'] ?? null,
                $request
            );
            $payload['signatures']['client'] = $this->finalizeSignatureSrcForClient(
                $payload['signatures']['client'] ?? null,
                $request
            );
        }

        return $payload;
    }

    /**
     * Données vues par Dompdf (chemins fichiers locaux ou petits data URI) — ne pas exposer au JSON navigateur.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function buildRapportDemandeRejeteePdfViewPayload(array $payload): array
    {
        $p = $payload;
        if (isset($p['signatures']) && is_array($p['signatures'])) {
            /* Même principe que ordreServicePdf / certificat provisoire : data URI pour <img> Dompdf (pas d’URL /api/signatures/fichier). */
            $p['signatures']['responsable'] = $this->toPdfSignatureSrc($p['signatures']['responsable'] ?? null);
            $p['signatures']['client'] = $this->toPdfSignatureSrc($p['signatures']['client'] ?? null);
        }
        $logoPath = $p['logo_centre']['path'] ?? $this->centreAssetLocalPath(CentreAsset::KEY_APP_LOGO);
        $p['logo_centre'] = is_array($p['logo_centre'] ?? null) ? $p['logo_centre'] : [];
        if (is_string($logoPath) && is_readable($logoPath)) {
            $p['logo_centre']['path'] = str_replace('\\', '/', $logoPath);
            $p['logo_centre']['ok'] = true;
            $bin = @file_get_contents($logoPath);
            if ($bin !== false && $bin !== '') {
                $mime = $this->detectMimeFromBinary($bin) ?: 'image/png';
                if (str_starts_with((string) $mime, 'image/')) {
                    $p['logo_centre']['pdf_src'] = 'data:'.$mime.';base64,'.base64_encode($bin);
                }
            }
        }

        return $p;
    }

    /** Taille max d’une data URI inline dans le HTML PDF (évite plantages Dompdf / mémoire). */
    private const PDF_INLINE_DATA_URI_MAX_CHARS = 480000;

    /**
     * Image pour balise &lt;img&gt; Dompdf : préfère un chemin fichier **relatif au chroot** (storage public) ; sinon data URI courte.
     */
    private function toDompdfEmbeddedImageSrc(?string $src, string $disk = 'public'): ?string
    {
        if ($src === null || trim($src) === '') {
            return null;
        }
        $src = trim($src);
        if (str_starts_with(strtolower($src), 'data:')) {
            return strlen($src) > self::PDF_INLINE_DATA_URI_MAX_CHARS ? null : $src;
        }
        $rel = $this->extractSignatureStoragePathFromSrc($src);
        if ($rel !== null && $rel !== '') {
            $store = Storage::disk($disk);
            if ($store->exists($rel)) {
                $abs = $store->path($rel);
                $rp = realpath($abs);
                if ($rp !== false && is_readable($rp)) {
                    return $this->dompdfImageSrcUnderChroot(str_replace('\\', '/', $rp));
                }
            }
        }
        $dataUri = $this->toPdfSignatureSrc($src, $disk);
        if ($dataUri !== null && strlen($dataUri) > self::PDF_INLINE_DATA_URI_MAX_CHARS) {
            return null;
        }

        return $dataUri;
    }

    /**
     * Image signature pour Dompdf : teinte stylo bleu côté serveur + chemin fichier ou data URI adaptée au moteur PDF.
     */
    private function toDompdfSignatureImageSrc(?string $src, string $disk = 'public'): ?string
    {
        if ($src === null || trim($src) === '') {
            return null;
        }

        $pathEmbedded = $this->toDompdfEmbeddedImageSrc($src, $disk);
        if ($pathEmbedded !== null && ! str_starts_with(strtolower($pathEmbedded), 'data:')) {
            $abs = base_path($pathEmbedded);
            if (is_readable($abs)) {
                $raw = @file_get_contents($abs);
                if ($raw !== false && $raw !== '') {
                    $mime = $this->detectMimeFromBinary($raw) ?: 'image/png';
                    $dataUri = 'data:'.$mime.';base64,'.base64_encode($raw);

                    return $this->dompdfImageSrcFromInkBlueDataUri(
                        PdfSignatureInkBlue::dataUriToInkBlueOrSame($dataUri)
                    );
                }
            }
        }

        $inkBlue = $this->toPdfSignatureSrc($src, $disk);

        return $inkBlue !== null ? $this->dompdfImageSrcFromInkBlueDataUri($inkBlue) : null;
    }

    /**
     * @param  non-empty-string  $dataUri
     */
    private function dompdfImageSrcFromInkBlueDataUri(string $dataUri): ?string
    {
        $dataUri = trim($dataUri);
        if ($dataUri === '') {
            return null;
        }
        if (! str_starts_with(strtolower($dataUri), 'data:')) {
            return $dataUri;
        }
        if (strlen($dataUri) <= self::PDF_INLINE_DATA_URI_MAX_CHARS) {
            return $dataUri;
        }

        return $this->persistDataUriPngUnderChroot($dataUri);
    }

    /**
     * @param  non-empty-string  $dataUri
     */
    private function persistDataUriPngUnderChroot(string $dataUri): ?string
    {
        if (! preg_match('#^data:image/[^;]+;base64,#i', $dataUri)) {
            return null;
        }
        $comma = strpos($dataUri, ',');
        if ($comma === false) {
            return null;
        }
        $bin = base64_decode(substr($dataUri, $comma + 1), true);
        if ($bin === false || $bin === '') {
            return null;
        }

        $dir = storage_path('app/pdf-temp');
        if (! is_dir($dir) && ! @mkdir($dir, 0755, true) && ! is_dir($dir)) {
            return null;
        }

        $path = $dir.'/sig-'.sha1($bin).'.png';
        if (! is_file($path)) {
            if (@file_put_contents($path, $bin) === false) {
                return null;
            }
        }

        $rp = realpath($path);
        if ($rp === false || ! is_readable($rp)) {
            return null;
        }

        return $this->dompdfImageSrcUnderChroot(str_replace('\\', '/', $rp));
    }

    /**
     * Chemin d’image relatif au répertoire chroot Dompdf (base_path), plus fiable que le chemin absolu sous Windows.
     */
    private function dompdfImageSrcUnderChroot(string $absoluteForwardSlashedPath): string
    {
        $chroot = str_replace('\\', '/', realpath(base_path()) ?: base_path());
        $chroot = rtrim($chroot, '/');
        $norm = str_replace('\\', '/', $absoluteForwardSlashedPath);
        if (str_starts_with($norm, $chroot.'/')) {
            return substr($norm, strlen($chroot) + 1);
        }

        return $norm;
    }

    /**
     * Libellés NOK saisis sur les fiches d’intervention.
     *
     * @return list<string>
     */
    private function collectNonConformiteLabelsFromDemande(Demande $demande, bool $onlyInstallateurOuVerificateur = false): array
    {
        $labels = [];
        $query = Intervention::query()->where('demande_id', $demande->id);
        if ($onlyInstallateurOuVerificateur) {
            $query->whereHas('technicien', function (Builder $b): void {
                $b->whereIn('role', ['installateur', 'verificateur']);
            });
        }
        $rows = $query->orderByDesc('id')->get();

        foreach ($rows as $iv) {
            $this->appendNonConformiteLabelsFromIntervention($iv, $labels);
        }

        return array_values(array_unique(array_filter($labels)));
    }

    /**
     * @param  list<string>  $labels
     */
    private function appendNonConformiteLabelsFromIntervention(Intervention $iv, array &$labels): void
    {
        $iv->loadMissing([
            'conditionsPrealable',
            'plombagesControle',
            'controleDisque',
            'essaisMetrologique',
            'test1000m',
            'reponsesQuestions.question',
        ]);

        $cp = $iv->conditionsPrealable;
        if ($cp !== null) {
            if ($cp->vehicule_a_vide === false) {
                $labels[] = 'Véhicule à vide — Non conforme';
            }
            if ($cp->vehicule_en_bon_etat === false) {
                $labels[] = 'État général du véhicule (conditions préalables) — NOK';
            }
        }

        foreach ($iv->reponsesQuestions as $rep) {
            $q = $rep->question;
            if ($q === null) {
                continue;
            }
            $oblig = (bool) ($q->obligatoire ?? true);
            if ($oblig && $rep->reponse_ok_nok === false) {
                $t = trim((string) ($q->question_text ?? ''));
                $labels[] = $t !== '' ? $t.' — NOK' : 'Contrôle obligatoire — NOK';
            }
        }

        $pl = $iv->plombagesControle;
        if ($pl !== null) {
            $plMap = [
                'plombage_tachygraphe' => 'Plombage tachygraphe — Non conforme',
                'plombage_capteur' => 'Plombage capteur — Non conforme',
                'plombage_connexions' => 'Plombage connexions — Non conforme',
                'plaque_installation_presente' => 'Plaque d\'installation — Non conforme',
                'plaque_installation_plombee' => 'Plaque d\'installation plombée — Non conforme',
            ];
            foreach ($plMap as $k => $lbl) {
                if ($pl->{$k} === false) {
                    $labels[] = $lbl;
                }
            }
        }

        $cd = $iv->controleDisque;
        if ($cd !== null) {
            if ($cd->horloge_conforme === false) {
                $labels[] = 'Horloge (contrôle disque) — Non conforme';
            }
            if ($cd->distance_conforme === false) {
                $labels[] = 'Distance parcourue (contrôle disque) — Non conforme';
            }
            $tests = $cd->tests_activite;
            if (is_array($tests)) {
                foreach ($tests as $row) {
                    if (is_array($row) && array_key_exists('conforme', $row) && $row['conforme'] === false) {
                        $act = isset($row['activite']) ? trim((string) $row['activite']) : '';
                        $labels[] = $act !== '' ? 'Activité disque : '.$act.' — Non conforme' : 'Activité disque d\'essai — Non conforme';
                    }
                }
            }
        }

        $em = $iv->essaisMetrologique;
        if ($em !== null && $em->compatible_etalonnage === false) {
            $labels[] = 'État général du chronotachygraphe / compatibilité étalonnage — NOK';
        }

        $t1 = $iv->test1000m;
        if ($t1 !== null && $t1->conforme === false) {
            $labels[] = 'Test 1000 m — Non conforme';
        }
    }

    private function formatTypeDemandeLabelRejet(Demande $demande): string
    {
        $demande->loadMissing('demandeType');
        $codes = $demande->effectivePrestationCodes();
        $sorted = $codes;
        sort($sorted);
        if ($sorted === ['installation']) {
            return 'Installation';
        }
        if ($sorted === ['vai']) {
            return 'VAI';
        }
        if ($sorted === ['vp']) {
            return 'VP';
        }
        if (in_array('installation', $codes, true) && in_array('vai', $codes, true)) {
            return 'Installation + VAI';
        }

        return match (strtolower((string) ($demande->demandeType?->code ?? ''))) {
            'installation' => 'Installation',
            'vai' => 'VAI',
            'vp' => 'VP',
            default => $demande->demandeType?->libelle ?? '—',
        };
    }

    private function resolveTypeRejetLibelle(Demande $demande, ?RejetDemande $rejet): string
    {
        if ($demande->isRejetRefusClient()) {
            return 'Refus client';
        }
        $role = strtolower((string) ($rejet?->rejetePar?->role ?? ''));
        if (in_array($role, ['rts', 'sous_rts'], true)) {
            return 'Rejet RTS';
        }

        return 'Non-conformité technique';
    }

    private function roleLibelleFrRejet(?string $role): string
    {
        return match (strtolower((string) ($role ?? ''))) {
            'super_admin' => 'Super administrateur',
            'installateur' => 'Installateur',
            'verificateur' => 'Vérificateur',
            'rts' => 'RTC',
            'sous_rts' => 'S-RTC',
            'dv' => 'ADV',
            'admin' => 'Administrateur',
            'signature_client' => 'Signature client',
            'rc' => 'RC',
            'dr' => 'DR',
            'rq' => 'RQ',
            default => $role !== '' ? $role : '—',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function loadFicheInstallationPayload(Demande $demande, ?Request $request = null): array
    {
        $demande->loadMissing(['vehicule', 'chronotachygraphe']);
        $intervention = $this->pickInstallationIntervention($demande);

        if ($intervention !== null) {
            $intervention->loadMissing(['conditionsPrealable', 'plombagesControle', 'controleDisque', 'essaisMetrologique', 'technicien']);
        }

        $v = $demande->vehicule;
        $ch = $demande->chronotachygraphe;
        $cp = $intervention?->conditionsPrealable;
        $cd = $intervention?->controleDisque;
        $em = $intervention?->essaisMetrologique;
        $pl = $intervention?->plombagesControle;
        $ivMeta = is_array($intervention?->metadata_vai) ? $intervention->metadata_vai : [];

        // Fiche installation : uniquement la saisie installateur (intervention « installation »).
        $conflit = $ivMeta['conflit_interet'] ?? null;
        if (is_string($conflit)) {
            $t = strtolower(trim($conflit));
            $conflit = match ($t) {
                '1', 'true', 'oui', 'yes' => true,
                '0', 'false', 'non', 'no' => false,
                default => null,
            };
        } elseif ($conflit !== null && ! is_bool($conflit)) {
            $conflit = (bool) $conflit;
        }

        $chronoOut = $ch === null ? null : [
            'marque' => $ch->marque ?: '—',
            'type' => $ch->type_modele ?: '—',
            'numero_serie' => $ch->numero_serie ?: '—',
            'annee_fabrication' => $ch->annee_fabrication !== null ? (string) $ch->annee_fabrication : '—',
            'voltage' => $ch->voltage ?: null,
            'numero_homologation' => $ch->numero_homologation ?: '—',
            'v_max' => $ch->v_max !== null ? (string) $ch->v_max : null,
        ];

        $activityRows = [];
        if ($cd !== null && is_array($cd->tests_activite)) {
            foreach ($cd->tests_activite as $t) {
                if (! is_array($t)) {
                    continue;
                }
                $vitesseVal = $t['vitesse'] ?? null;
                $label = isset($t['vitesse_label']) ? (string) $t['vitesse_label'] : (is_numeric($vitesseVal) ? ((string) $vitesseVal).' km/h' : '—');
                $activityRows[] = [
                    'vitesse' => $label,
                    'duree_min' => $t['duree_min'] ?? $t['duree'] ?? null,
                    'activite' => $t['activite'] ?? null,
                    'valeur_mesuree' => $t['valeur_mesuree'] ?? null,
                    'ecart' => $t['ecart'] ?? null,
                    'conforme' => array_key_exists('conforme', $t) ? $t['conforme'] : null,
                ];
            }
        }

        $signatureDisk = 'public';

        $tech = $this->resolveInstallateurForFiche($demande, $intervention);
        $techValidationSig = null;
        if ($tech !== null) {
            $techValidation = Validation::query()
                ->where('demande_id', $demande->id)
                ->where('utilisateur_id', $tech->id)
                ->where(function ($q) {
                    $q->whereNotNull('signature_path')->orWhereNotNull('signature_data');
                })
                ->orderByDesc('date_validation')
                ->orderByDesc('id')
                ->first();
            if ($techValidation instanceof Validation) {
                $techValidationSig = $this->resolveValidationSignatureUrl($techValidation, $signatureDisk, $request);
            }
        }
        $sigInstall = $this->resolveUserProfileSignatureUrl($tech, $signatureDisk, $request) ?? $techValidationSig;

        $lMesure = $ivMeta['installation_l_mm'] ?? null;
        $lNum = is_numeric($lMesure) ? (float) $lMesure : null;

        $ld = $em?->l_ins_mm !== null ? (float) $em->l_ins_mm : null;
        $lg = $em?->l_cor_mm !== null ? (float) $em->l_cor_mm : null;
        $lmAffiche = $this->resolveLmAfficheMm($ld, $lg);
        $ficheInstallationHasCorrection = $this->documentHasVisibleCorrection($demande, 'fiche_installation', [$intervention?->id]);
        $centre = $this->centreConfiguration();

        return [
            'document' => $centre->documentPayload('fiche_installation', [
                'agrement' => $centre->agreeParEtat(),
                'page' => 'Page 1 sur 1',
            ]),
            'date_emission' => now()->format('Y-m-d'),
            'correction_marks' => [
                'fiche_installation' => $ficheInstallationHasCorrection,
            ],
            'entete' => [
                'numero_ordre_service' => $this->appendCorrectionAsterisk(
                    Demande::formatNumeroAnneeCourtePourAffichage($demande->numero_ordre_service ?? $demande->numero_demande),
                    $ficheInstallationHasCorrection,
                ),
                'intervenant' => $tech?->nom ?? '—',
                'conflit_interet' => $conflit,
            ],
            'vehicule' => [
                'marque' => $v?->marque ?: '—',
                'type' => $v?->type_vehicule ?: '—',
                'immatriculation' => $v?->immatriculation ?: '—',
                'date_mec' => $v?->date_mec?->format('Y-m-d'),
                'numero_chassis' => $v?->numero_chassis ?: '—',
                'kilometrage' => $this->formatKilometragePayload($v?->kilometrage_actuel),
            ],
            'chronotachygraphe' => $chronoOut,
            'pneus' => [
                'marque' => $cp?->marque_pneu ?: '—',
                'dimension' => $cp?->reference_pneu ?: '—',
            ],
            'controle_disque' => [
                'kilometrage_avant' => $this->formatKilometragePayload($cd?->kilometrage_avant),
                'kilometrage_apres' => $this->formatKilometragePayload($cd?->kilometrage_apres),
                'distance_parcourue' => $this->formatKilometragePayload($cd?->distance_parcourue),
                'horloge' => [
                    'valeur' => $cd?->horloge_valeur !== null ? (float) $cd->horloge_valeur : null,
                    'ecart' => $ivMeta['controle_disque_horloge_ecart'] ?? $ivMeta['horloge_ecart'] ?? null,
                    'conforme' => $cd?->horloge_conforme,
                ],
                'distance' => [
                    'valeur' => $cd?->distance_valeur !== null ? (float) $cd->distance_valeur : null,
                    'ecart' => $ivMeta['controle_disque_distance_ecart'] ?? $ivMeta['distance_ecart'] ?? null,
                    'conforme' => $cd?->distance_conforme,
                ],
                'tests_activite' => $activityRows,
            ],
            'essais' => [
                'l_mm' => $lMesure,
                'l_grand_ou_egal_2400' => $lNum !== null && $lNum >= 2400,
                'ld' => $ld,
                'lg' => $lg,
                'lm' => $lmAffiche,
                'w1' => $em?->w1 !== null ? (float) $em->w1 : null,
                'w2' => $em?->w2 !== null ? (float) $em->w2 : null,
                'w3' => $em?->w3 !== null ? (float) $em->w3 : null,
                'w' => $em?->w_moyen !== null
                    ? (float) $em->w_moyen
                    : ($em?->w_ins !== null ? (float) $em->w_ins : null),
                'k' => $em?->k_ins !== null ? (float) $em->k_ins : null,
                'scellements_apposes' => $pl?->plombage_tachygraphe,
                'observations' => $pl?->observations,
            ],
            'validation' => [
                'visa_installateur_signature' => $sigInstall,
                'visa_installateur_date' => $intervention?->date_intervention?->format('Y-m-d'),
                'visa_installateur_nom' => $tech?->nom,
            ],
            'logo_centre' => $this->centreAssetPayload(CentreAsset::KEY_APP_LOGO),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function loadFicheInterventionVpPayload(Demande $demande, ?Request $request = null): array
    {
        $demande->loadMissing(['vehicule', 'chronotachygraphe']);
        $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
        $intervention = $this->pickRapportIntervention($demande);

        if ($intervention !== null) {
            $intervention->loadMissing([
                'conditionsPrealable',
                'controleDisque',
                'essaisMetrologique',
                'test1000m',
                'technicien',
                'reponsesQuestions.question',
            ]);
        }

        $v = $demande->vehicule;
        $ch = $demande->chronotachygraphe;
        $cp = $intervention?->conditionsPrealable;
        $cd = $intervention?->controleDisque;
        $em = $intervention?->essaisMetrologique;
        $t1 = $intervention?->test1000m;
        $ivMeta = is_array($intervention?->metadata_vai) ? $intervention->metadata_vai : [];

        $conflit = $ivMeta['conflit_interet'] ?? null;
        if ($conflit === null) {
            $conflit = $meta['conflit_interet'] ?? null;
        }
        if (is_string($conflit)) {
            $t = strtolower(trim($conflit));
            $conflit = match ($t) {
                '1', 'true', 'oui', 'yes' => true,
                '0', 'false', 'non', 'no' => false,
                default => null,
            };
        } elseif ($conflit !== null && ! is_bool($conflit)) {
            $conflit = (bool) $conflit;
        }

        $reponsesByQuestionId = [];
        if ($intervention !== null) {
            foreach ($intervention->reponsesQuestions as $rep) {
                $reponsesByQuestionId[(int) $rep->question_id] = $rep;
            }
        }

        $questionCategorie = $this->resolveQuestionsControleCategorie($demande->effectivePrestationCodes());
        $criteresVp = $this->buildFicheVpCriteresRows($reponsesByQuestionId, $em, $questionCategorie);
        $conditionsEssai = $this->buildFicheConditionsEssaiRows($reponsesByQuestionId, $questionCategorie);
        $equipements = $this->buildFicheVpEquipementsGrid($ivMeta);
        $equipementsMatrix = $this->buildFicheVpEquipementsMatrix($ivMeta);

        $chronoK = $ch?->constante_k_corrige ?? $ch?->constante_k_installe;
        $chronoOut = $ch === null ? null : [
            'marque' => $ch->marque ?: '—',
            'type' => $ch->type_modele ?: '—',
            'numero_serie' => $ch->numero_serie ?: '—',
            'annee_fabrication' => $ch->annee_fabrication !== null ? (string) $ch->annee_fabrication : '—',
            'voltage' => $this->resolveFicheChronotachygrapheVoltage($ch, $ivMeta),
            'numero_homologation' => $ch->numero_homologation ?: '—',
            'v_max' => $ch->v_max !== null ? (string) $ch->v_max : null,
            'k' => $chronoK !== null ? (string) $chronoK : null,
        ];

        $vMaxInt = $ch?->v_max !== null ? (int) $ch->v_max : null;
        $activityRows = $this->buildFicheVpActivityMatrixRows($cd, $vMaxInt);

        $ld = $em?->l_ins_mm !== null ? (float) $em->l_ins_mm : null;
        $lg = $em?->l_cor_mm !== null ? (float) $em->l_cor_mm : null;
        $lmAffiche = $this->resolveLmAfficheMm($ld, $lg);

        $lRef = null;
        if (isset($ivMeta['metrologie_l']) && is_numeric($ivMeta['metrologie_l'])) {
            $lRef = (float) $ivMeta['metrologie_l'];
        } elseif ($ch?->circonference_corrigee !== null) {
            $lRef = (float) $ch->circonference_corrigee;
        } elseif ($ch?->circonference_installee !== null) {
            $lRef = (float) $ch->circonference_installee;
        }

        $signatureDisk = 'public';
        $tech = $intervention?->technicien;
        $techValidationSig = null;
        if ($tech !== null && $intervention !== null) {
            $techValidation = Validation::query()
                ->where('demande_id', $demande->id)
                ->where('utilisateur_id', $tech->id)
                ->where(function ($q) {
                    $q->whereNotNull('signature_path')->orWhereNotNull('signature_data');
                })
                ->orderByDesc('date_validation')
                ->orderByDesc('id')
                ->first();
            if ($techValidation instanceof Validation) {
                $techValidationSig = $this->resolveValidationSignatureUrl($techValidation, $signatureDisk, $request);
            }
        }
        $sigVerif = $this->resolveUserProfileSignatureUrl($tech, $signatureDisk, $request) ?? $techValidationSig;

        $numeroFiche = $this->resolveNumeroFicheInterventionAffichage($demande, $intervention);
        $ficheInterventionHasCorrection = $this->documentHasVisibleCorrection($demande, 'fiche_intervention', [$intervention?->id]);

        $horlogeEcart = $this->resolveRapportHorlogeEcartSec($demande, $cd, $ivMeta);
        $centre = $this->centreConfiguration();

        return [
            'document' => $centre->documentPayload('fiche_intervention_vp', [
                'agrement' => $centre->agreeParEtat(),
            ]),
            'date_emission' => now()->format('Y-m-d'),
            'correction_marks' => [
                'fiche_intervention' => $ficheInterventionHasCorrection,
            ],
            'entete' => [
                'numero' => $this->appendCorrectionAsterisk($numeroFiche, $ficheInterventionHasCorrection),
                'numero_ordre_service' => $this->appendCorrectionAsterisk(
                    Demande::formatNumeroAnneeCourtePourAffichage($demande->numero_ordre_service ?? $demande->numero_demande),
                    false,
                ),
                'intervenant' => $tech?->nom ?? '—',
                'conflit_interet' => $conflit,
            ],
            'criteres_vp' => $criteresVp,
            'equipements' => $equipements,
            'equipements_matrix' => $equipementsMatrix,
            'vehicule' => [
                'marque' => $v?->marque ?: '—',
                'type' => $v?->type_vehicule ?: '—',
                'immatriculation' => $v?->immatriculation ?: '—',
                'date_mec' => $v?->date_mec?->format('Y-m-d'),
                'numero_chassis' => $v?->numero_chassis ?: '—',
                'kilometrage' => $this->formatKilometragePayload($v?->kilometrage_actuel),
            ],
            'conditions_essai' => $conditionsEssai,
            'pneus' => $this->buildFichePneusPayload($cp, true),
            'temperature_controle' => $intervention?->temperature_controle !== null
                ? (float) $intervention->temperature_controle
                : null,
            'chronotachygraphe' => $chronoOut,
            'inspection_sous_accreditation' => $ivMeta['inspection_sous_accreditation'] ?? null,
            'controle_disque' => [
                'kilometrage_avant' => $this->formatKilometragePayload($cd?->kilometrage_avant),
                'kilometrage_apres' => $this->formatKilometragePayload($cd?->kilometrage_apres),
                'distance_parcourue' => $this->formatKilometragePayload($cd?->distance_parcourue),
                'horloge' => [
                    'valeur' => $horlogeEcart,
                    'ecart' => $horlogeEcart,
                    'conforme' => $cd?->horloge_conforme,
                ],
                'distance' => [
                    'valeur' => $cd?->distance_valeur !== null ? (float) $cd->distance_valeur : null,
                    'ecart' => $ivMeta['controle_disque_distance_ecart'] ?? null,
                    'conforme' => $cd?->distance_conforme,
                ],
                'tests_activite' => $activityRows,
            ],
            'circonference' => [
                'l' => $lRef,
                'ld' => $ld,
                'lg' => $lg,
                'lm' => $lmAffiche,
            ],
            'anciens_parametres' => [
                'w' => $ch?->coefficient_w_corrige ?? $ch?->coefficient_w_installe,
                'k' => $ch?->constante_k_corrige ?? $ch?->constante_k_installe,
                'l' => $ch?->circonference_corrigee ?? $ch?->circonference_installee,
            ],
            'test_1000m' => $this->buildFicheTest1000mPayload($t1, true),
            'validation' => [
                'visa_verificateur_signature' => $sigVerif,
                'visa_verificateur_date' => $intervention?->date_intervention?->format('Y-m-d'),
                'visa_verificateur_nom' => $tech?->nom,
            ],
            'logo_centre' => $this->centreAssetPayload(CentreAsset::KEY_APP_LOGO),
        ];
    }

    /**
     * Gabarit EN-VER-12 — critères VP (ordre et libellés du formulaire papier).
     *
     * @return list<array{label: string, keywords: list<string>, special: string|null}>
     */
    private function ficheVpCriteresTemplate(): array
    {
        return [
            ['label' => 'Carnet métrologique + certificat', 'keywords' => ['carnet', 'certificat'], 'special' => null],
            ['label' => 'Présence et lisibilité de la plaque installation', 'keywords' => ['plaque', 'installation'], 'special' => null],
            ['label' => 'Plaquette de contrôle', 'keywords' => ['plaquette', 'contrôle', 'controle'], 'special' => null],
            ['label' => 'Dimensions des pneus', 'keywords' => ['dimension', 'pneu'], 'special' => null],
            ['label' => 'Plombage générateur', 'keywords' => ['plombage', 'générateur', 'generateur'], 'special' => null],
            ['label' => 'PRESENCE DE MARQUE VP1', 'keywords' => ['marque', 'vp1'], 'special' => null],
            ['label' => 'Intégrité des scellements du chronotachygraphe', 'keywords' => ['scellement', 'intégrité', 'integrite'], 'special' => null],
            ['label' => 'Authenticité du N° de Série', 'keywords' => ['authenticité', 'authenticite', 'série', 'serie'], 'special' => null],
            ['label' => 'Concordance des informations du carnet avec la plaque signalétique du chronotachygraphe', 'keywords' => ['concordance', 'carnet', 'plaque', 'signalétique', 'signaletique'], 'special' => null],
            ['label' => 'Concordance w, k et L avec les valeurs du certificat et plaquette d\'installation', 'keywords' => ['concordance', 'certificat', 'plaquette'], 'special' => null],
            [
                'label' => 'Compatibilité avec plage d\'étalonnage',
                'keywords' => ['compatibilité', 'compatibilite', 'étalonnage', 'etalonnage', '2400', '35000'],
                'special' => 'compatibilite',
            ],
            [
                'label' => 'Refus pour incompatibilité métrologique',
                'keywords' => ['refus', 'incompatibilite', 'incompatibilité'],
                'special' => 'refus',
            ],
        ];
    }

    /**
     * Aligné sur le formulaire vérificateur : VAI (seul ou avec installation) → VAI ;
     * VP sans VAI → VP ; installation seule → INSTALLATION.
     *
     * @param  list<string>  $prestationCodes
     */
    private function resolveQuestionsControleCategorie(array $prestationCodes): string
    {
        $s = [];
        foreach ($prestationCodes as $c) {
            $c = is_string($c) ? strtolower(trim($c)) : '';
            if (in_array($c, ['installation', 'vai', 'vp'], true)) {
                $s[$c] = true;
            }
        }
        if (isset($s['vai'])) {
            return 'VAI';
        }
        if (isset($s['vp'])) {
            return 'VP';
        }
        if (isset($s['installation'])) {
            return 'INSTALLATION';
        }

        return 'VAI';
    }

    /**
     * @return \Illuminate\Support\Collection<int, QuestionControle>
     */
    private function fetchActiveQuestionsByCategorie(string $categorie): \Illuminate\Support\Collection
    {
        $questions = QuestionControle::query()
            ->where('categorie', $categorie)
            ->where('actif', true)
            ->orderBy('ordre')
            ->orderBy('id')
            ->get();

        if ($questions->isEmpty() && $categorie !== 'VAI') {
            return QuestionControle::query()
                ->where('categorie', 'VAI')
                ->where('actif', true)
                ->orderBy('ordre')
                ->orderBy('id')
                ->get();
        }

        return $questions;
    }

    /**
     * @param  array<int, ReponseQuestion>  $reponsesByQuestionId
     * @return list<array{libelle: string, conforme: bool|null, conforme_oui: bool, conforme_non: bool, observations: string|null}>
     */
    private function buildFicheConditionsEssaiRows(array $reponsesByQuestionId, string $questionCategorie): array
    {
        $questions = $this->fetchActiveQuestionsByCategorie($questionCategorie)->take(4);
        $rows = [];

        foreach ($questions as $q) {
            $rep = $reponsesByQuestionId[(int) $q->id] ?? null;
            $conf = $rep?->reponse_ok_nok;
            $label = trim((string) ($q->question_text ?? ''));
            $rows[] = [
                'libelle' => $label !== '' ? $label : '—',
                'conforme' => $conf === null ? null : (bool) $conf,
                'conforme_oui' => $conf === true,
                'conforme_non' => $conf === false,
                'observations' => filled($rep?->observation) ? (string) $rep->observation : null,
            ];
        }

        if ($rows === []) {
            foreach (['VEHICULE A VIDE', 'VEHICULE EN BON ETAT', 'PRESSION DES PNEUS', 'USURE DES PNEUS'] as $label) {
                $rows[] = [
                    'libelle' => $label,
                    'conforme' => null,
                    'conforme_oui' => false,
                    'conforme_non' => false,
                    'observations' => null,
                ];
            }
        }

        return $rows;
    }

    /**
     * @param  array<int, ReponseQuestion>  $reponsesByQuestionId
     * @return list<array{point_controle: string, conforme: bool|null, observations: string|null, refus_row: bool, refus_checked: bool}>
     */
    private function buildFicheVpCriteresRows(
        array $reponsesByQuestionId,
        ?\App\Models\EssaisMetrologique $em = null,
        string $questionCategorie = 'VP',
    ): array {
        $allQuestions = $this->fetchActiveQuestionsByCategorie($questionCategorie);
        $criteriaQuestions = $allQuestions->slice(4)->values();

        if ($criteriaQuestions->isNotEmpty()) {
            $rows = [];
            foreach ($criteriaQuestions as $q) {
                $rep = $reponsesByQuestionId[(int) $q->id] ?? null;
                $conf = $rep?->reponse_ok_nok;
                $label = trim((string) ($q->question_text ?? ''));
                $rows[] = [
                    'point_controle' => $label !== '' ? $label : '—',
                    'conforme' => $conf === null ? null : (bool) $conf,
                    'observations' => filled($rep?->observation) ? (string) $rep->observation : null,
                    'refus_row' => false,
                    'refus_checked' => false,
                ];
            }

            return array_merge($rows, $this->buildFicheVpCriteresMetrologieRows($em));
        }

        return $this->buildFicheVpCriteresRowsFromTemplate($reponsesByQuestionId, $em, $questionCategorie);
    }

    /**
     * @return list<array{point_controle: string, conforme: bool|null, observations: string|null, refus_row: bool, refus_checked: bool}>
     */
    private function buildFicheVpCriteresMetrologieRows(?\App\Models\EssaisMetrologique $em): array
    {
        $compat = $em?->compatible_etalonnage;

        return [
            [
                'point_controle' => 'Compatibilité avec plage d\'étalonnage',
                'conforme' => $compat === null ? null : (bool) $compat,
                'observations' => null,
                'refus_row' => false,
                'refus_checked' => false,
            ],
            [
                'point_controle' => 'Refus pour incompatibilité métrologique',
                'conforme' => null,
                'observations' => filled($em?->refus_incompatibilite) ? (string) $em->refus_incompatibilite : null,
                'refus_row' => true,
                'refus_checked' => filled($em?->refus_incompatibilite),
            ],
        ];
    }

    /**
     * @param  array<int, ReponseQuestion>  $reponsesByQuestionId
     * @return list<array{point_controle: string, conforme: bool|null, observations: string|null, refus_row: bool, refus_checked: bool}>
     */
    private function buildFicheVpCriteresRowsFromTemplate(
        array $reponsesByQuestionId,
        ?\App\Models\EssaisMetrologique $em,
        string $questionCategorie,
    ): array {
        $allQuestions = $this->fetchActiveQuestionsByCategorie($questionCategorie);

        $rows = [];
        foreach ($this->ficheVpCriteresTemplate() as $tpl) {
            $matched = null;
            $labelNorm = $this->normalizeFicheVpMatchText($tpl['label']);
            foreach ($allQuestions as $q) {
                $txt = $this->normalizeFicheVpMatchText((string) ($q->question_text ?? ''));
                if ($txt === '') {
                    continue;
                }
                $ok = false;
                foreach ($tpl['keywords'] as $kw) {
                    if (str_contains($txt, $this->normalizeFicheVpMatchText($kw))) {
                        $ok = true;
                        break;
                    }
                }
                if ($ok || similar_text($txt, $labelNorm) > max(strlen($txt), strlen($labelNorm)) * 0.55) {
                    $matched = $q;
                    break;
                }
            }

            if (($tpl['special'] ?? null) === 'compatibilite') {
                $compat = $em?->compatible_etalonnage;
                $rows[] = [
                    'point_controle' => $tpl['label'],
                    'conforme' => $compat === null ? null : (bool) $compat,
                    'observations' => null,
                    'refus_row' => false,
                    'refus_checked' => false,
                ];
                continue;
            }

            if (($tpl['special'] ?? null) === 'refus') {
                $rows[] = [
                    'point_controle' => $tpl['label'],
                    'conforme' => null,
                    'observations' => filled($em?->refus_incompatibilite) ? (string) $em->refus_incompatibilite : null,
                    'refus_row' => true,
                    'refus_checked' => filled($em?->refus_incompatibilite),
                ];
                continue;
            }

            $rep = $matched !== null ? ($reponsesByQuestionId[(int) $matched->id] ?? null) : null;
            $conf = $rep?->reponse_ok_nok;
            $rows[] = [
                'point_controle' => $tpl['label'],
                'conforme' => $conf === null ? null : (bool) $conf,
                'observations' => filled($rep?->observation) ? (string) $rep->observation : null,
                'refus_row' => false,
                'refus_checked' => false,
            ];
        }

        return $rows;
    }

    private function normalizeFicheVpMatchText(string $text): string
    {
        $t = mb_strtolower(trim($text));
        $t = str_replace(['°', '’', "'", 'é', 'è', 'ê', 'à', 'ù', 'ô', 'î', 'ï', 'ç'], ['', '', '', 'e', 'e', 'e', 'a', 'u', 'o', 'i', 'i', 'c'], $t);
        $t = preg_replace('/\s+/', ' ', $t) ?? $t;

        return $t;
    }

    /**
     * Matrice tests d'activité — gabarit EN-VER-12 (7 lignes, 3 colonnes vitesses sur la 1ère ligne du profil).
     *
     * @return list<array{
     *   vitesse_cols: array{0: string|null, 1: string|null, 2: string|null},
     *   vitesse_simple: string|null,
     *   duree_min: int|string,
     *   activite: string,
     *   valeur_mesuree: mixed,
     *   ecart: mixed,
     *   conforme: bool|null
     * }>
     */
    private function buildFicheVpActivityMatrixRows(?\App\Models\ControleDisque $cd, ?int $vMax): array
    {
        $profiles = [
            125 => [
                ['cols' => ['125', '140', '180'], 'simple' => null, 'duree' => 3, 'activite' => 'Conduite', 'slot' => 0],
                ['cols' => [null, null, null], 'simple' => '0', 'duree' => 3, 'activite' => 'Repos', 'slot' => 1],
                ['cols' => [null, null, null], 'simple' => '40', 'duree' => 3, 'activite' => 'Conduite', 'slot' => 2],
                ['cols' => ['70', '80', '100'], 'simple' => null, 'duree' => 3, 'activite' => 'Conduite', 'slot' => 3],
                ['cols' => ['100', '120', '160'], 'simple' => null, 'duree' => 3, 'activite' => 'Conduite', 'slot' => 4],
                ['cols' => [null, null, null], 'simple' => '0', 'duree' => 3, 'activite' => 'Repos', 'slot' => 5],
                ['cols' => [null, null, null], 'simple' => '0', 'duree' => 3, 'activite' => 'Repos', 'slot' => 6],
            ],
            140 => [
                ['cols' => ['125', '140', '180'], 'simple' => null, 'duree' => 3, 'activite' => 'Conduite', 'slot' => 0],
                ['cols' => [null, null, null], 'simple' => '0', 'duree' => 3, 'activite' => 'Repos', 'slot' => 1],
                ['cols' => [null, null, null], 'simple' => '40', 'duree' => 3, 'activite' => 'Conduite', 'slot' => 2],
                ['cols' => [null, null, null], 'simple' => '80', 'duree' => 3, 'activite' => 'Conduite', 'slot' => 3],
                ['cols' => [null, null, null], 'simple' => '120', 'duree' => 3, 'activite' => 'Conduite', 'slot' => 4],
                ['cols' => [null, null, null], 'simple' => '0', 'duree' => 3, 'activite' => 'Repos', 'slot' => 5],
                ['cols' => [null, null, null], 'simple' => '0', 'duree' => 3, 'activite' => 'Repos', 'slot' => 6],
            ],
            180 => [
                ['cols' => ['125', '140', '180'], 'simple' => null, 'duree' => 3, 'activite' => 'Conduite', 'slot' => 0],
                ['cols' => [null, null, null], 'simple' => '0', 'duree' => 3, 'activite' => 'Repos', 'slot' => 1],
                ['cols' => [null, null, null], 'simple' => '40', 'duree' => 3, 'activite' => 'Conduite', 'slot' => 2],
                ['cols' => [null, null, null], 'simple' => '100', 'duree' => 3, 'activite' => 'Conduite', 'slot' => 3],
                ['cols' => [null, null, null], 'simple' => '160', 'duree' => 3, 'activite' => 'Conduite', 'slot' => 4],
                ['cols' => [null, null, null], 'simple' => '0', 'duree' => 3, 'activite' => 'Repos', 'slot' => 5],
                ['cols' => [null, null, null], 'simple' => '0', 'duree' => 3, 'activite' => 'Repos', 'slot' => 6],
            ],
        ];

        $cible = in_array($vMax, [125, 140, 180], true) ? $vMax : 125;
        $template = $profiles[$cible];
        $profilePointsByCible = [
            125 => ['125', '0', '40', '70', '100', '0', '0'],
            140 => ['140', '0', '40', '80', '120', '0', '0'],
            180 => ['180', '0', '40', '100', '160', '0', '0'],
        ];
        $profilePoints = $profilePointsByCible[$cible];

        $bySlot = [];
        if ($cd !== null && is_array($cd->tests_activite)) {
            foreach ($cd->tests_activite as $t) {
                if (! is_array($t)) {
                    continue;
                }
                $slot = isset($t['matrix_slot']) ? (int) $t['matrix_slot'] : null;
                if ($slot === null) {
                    continue;
                }
                $bySlot[$slot] = $t;
            }
        }

        $rows = [];
        foreach ($template as $def) {
            $slot = (int) $def['slot'];
            $src = $bySlot[$slot] ?? null;
            $defCols = $def['cols'] ?? [null, null, null];
            $isTripleRow = $def['simple'] === null
                && ($defCols[0] ?? null) !== null
                && ($defCols[1] ?? null) !== null
                && ($defCols[2] ?? null) !== null;
            $cols = [null, null, null];
            if ($isTripleRow) {
                $cols = [(string) $defCols[0], (string) $defCols[1], (string) $defCols[2]];
            } elseif ($src !== null && isset($src['point_test']) && $src['point_test'] !== '') {
                $pt = (string) $src['point_test'];
                $idx = array_search($pt, ['125', '140', '180'], true);
                if ($idx !== false) {
                    $cols[$idx] = $pt;
                } elseif ($def['simple'] === null) {
                    $cols[0] = $pt;
                }
            } elseif ($def['simple'] !== null) {
                $cols[0] = $def['simple'];
            }
            $rows[] = [
                'vitesse_cols' => ['0' => $cols[0], '1' => $cols[1], '2' => $cols[2]],
                'vitesse_simple' => $isTripleRow ? null : $def['simple'],
                'vitesse_traitee' => $profilePoints[$slot] ?? null,
                'duree_min' => $src['duree_min'] ?? $src['duree'] ?? $def['duree'],
                'activite' => $def['activite'],
                'valeur_mesuree' => $src['valeur_mesuree'] ?? null,
                'ecart' => $src['ecart'] ?? null,
                'conforme' => is_array($src) && array_key_exists('conforme', $src) ? $src['conforme'] : null,
            ];
        }

        return $rows;
    }

    /**
     * Réinjecte les mesures pneus (usure 16 valeurs) depuis la base — évite un cache JSON périmé.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function applyFicheVpLivePneusOverlay(Demande $demande, array $payload): array
    {
        return $this->applyFicheLivePneusOverlay($demande, $payload, true, true);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function applyFicheLivePneusOverlay(Demande $demande, array $payload, bool $dashEmpty, bool $test1000VpPlage = false): array
    {
        $demande->loadMissing(['chronotachygraphe']);
        $ch = $demande->chronotachygraphe;
        $ivMeta = [];
        $iv = $this->pickRapportIntervention($demande);
        if ($iv !== null) {
            $iv->loadMissing(['conditionsPrealable', 'controleDisque', 'test1000m', 'essaisMetrologique', 'reponsesQuestions']);
            $ivMeta = is_array($iv->metadata_vai) ? $iv->metadata_vai : [];
            $payload['pneus'] = $this->buildFichePneusPayload($iv->conditionsPrealable, $dashEmpty);
            if (isset($payload['controle_disque']) && is_array($payload['controle_disque'])) {
                $vMaxInt = $ch?->v_max !== null ? (int) $ch->v_max : null;
                $payload['controle_disque']['tests_activite'] = $this->buildFicheVpActivityMatrixRows(
                    $iv->controleDisque,
                    $vMaxInt,
                );
            }
            $payload['test_1000m'] = $this->buildFicheTest1000mPayload($iv->test1000m, $test1000VpPlage);

            $reponsesByQuestionId = [];
            foreach ($iv->reponsesQuestions as $rep) {
                $reponsesByQuestionId[(int) $rep->question_id] = $rep;
            }
            $questionCategorie = $this->resolveQuestionsControleCategorie($demande->effectivePrestationCodes());
            if (array_key_exists('conditions_essai', $payload)) {
                $payload['conditions_essai'] = $this->buildFicheConditionsEssaiRows($reponsesByQuestionId, $questionCategorie);
            }
            if (array_key_exists('criteres_vp', $payload)) {
                $payload['criteres_vp'] = $this->buildFicheVpCriteresRows($reponsesByQuestionId, $iv->essaisMetrologique, $questionCategorie);
            }
            if (array_key_exists('controle_chronotachygraphe', $payload)) {
                $payload['controle_chronotachygraphe'] = $this->buildFicheVaiControleChronoRows($reponsesByQuestionId, $questionCategorie);
            }
        }
        $voltage = $this->resolveFicheChronotachygrapheVoltage($ch, $ivMeta);
        if (isset($payload['chronotachygraphe']) && is_array($payload['chronotachygraphe'])) {
            $payload['chronotachygraphe']['voltage'] = $voltage;
        }

        return $payload;
    }

    private function normalizeChronoVoltageLabel(mixed $value): ?string
    {
        $raw = strtoupper(str_replace(' ', '', trim((string) ($value ?? ''))));
        if ($raw === '') {
            return null;
        }
        if (in_array($raw, ['12', '12V'], true)) {
            return '12V';
        }
        if (in_array($raw, ['24', '24V'], true)) {
            return '24V';
        }

        return null;
    }

    /**
     * Priorité à la saisie vérificateur (metadata_vai), puis repli sur le chrono demande.
     */
    private function resolveFicheChronotachygrapheVoltage(?\App\Models\Chronotachygraphe $ch, array $ivMeta): ?string
    {
        return $this->normalizeChronoVoltageLabel($ivMeta['voltage'] ?? null)
            ?? $this->normalizeChronoVoltageLabel($ch?->voltage);
    }

    /**
     * Bloc pneus fiche VP/VAI — pression, usure 16 mesures (8 G + 8 D) et marque/réf.
     *
     * @return array{
     *     pression: array{ag: mixed, ad: mixed, arg: mixed, ard: mixed},
     *     usure: array{g: list<float|null>, d: list<float|null>, ag: float|null, ad: float|null, arg: float|null, ard: float|null},
     *     marque: string|null,
     *     reference: string|null
     * }
     */
    private function buildFichePneusPayload(?\App\Models\ConditionsPrealable $cp, bool $dashEmpty = true): array
    {
        $emptyLabel = $dashEmpty ? '—' : null;
        $g = array_fill(0, 8, null);
        $d = array_fill(0, 8, null);

        $raw = $cp?->usure_pneus;
        if (is_array($raw)) {
            $gArr = is_array($raw['g'] ?? null) ? $raw['g'] : [];
            $dArr = is_array($raw['d'] ?? null) ? $raw['d'] : [];
            for ($i = 0; $i < 8; $i++) {
                if (isset($gArr[$i]) && is_numeric($gArr[$i])) {
                    $g[$i] = (float) $gArr[$i];
                }
                if (isset($dArr[$i]) && is_numeric($dArr[$i])) {
                    $d[$i] = (float) $dArr[$i];
                }
            }
        }

        if ($g[0] === null && $cp?->usure_ag !== null) {
            $g[0] = (float) $cp->usure_ag;
        }
        if ($d[0] === null && $cp?->usure_ad !== null) {
            $d[0] = (float) $cp->usure_ad;
        }
        if ($g[4] === null && $cp?->usure_arg !== null) {
            $g[4] = (float) $cp->usure_arg;
        }
        if ($d[4] === null && $cp?->usure_ard !== null) {
            $d[4] = (float) $cp->usure_ard;
        }

        return [
            'pression' => [
                'ag' => $cp?->pression_ag,
                'ad' => $cp?->pression_ad,
                'arg' => $cp?->pression_arg,
                'ard' => $cp?->pression_ard,
            ],
            'usure' => [
                'g' => $g,
                'd' => $d,
                'ag' => $g[0],
                'ad' => $d[0],
                'arg' => $g[4],
                'ard' => $d[4],
            ],
            'marque' => $cp?->marque_pneu ?: $emptyLabel,
            'reference' => $cp?->reference_pneu ?: $emptyLabel,
        ];
    }

    /**
     * @param  array<string, mixed>  $ivMeta
     * @return list<array{code: string, designation: string, utilise: bool}>
     */
    private function buildFicheVpEquipementsGrid(array $ivMeta): array
    {
        $codesUsed = [];
        if (isset($ivMeta['equipements_codes']) && is_array($ivMeta['equipements_codes'])) {
            foreach ($ivMeta['equipements_codes'] as $c) {
                $codesUsed[(string) $c] = true;
            }
        }

        $rows = [];
        for ($i = 1; $i <= 13; $i++) {
            $code = sprintf('AMH:%03d', $i);
            $mat = MaterielControle::query()->where('code_amh', $code)->first();
            $rows[] = [
                'code' => $code,
                'designation' => $mat?->designation ?: '—',
                'utilise' => isset($codesUsed[$code]),
            ];
        }

        return $rows;
    }

    /**
     * Grille 4×4 équipements (ordre papier EN-VER-12).
     *
     * @param  array<string, mixed>  $ivMeta
     * @return list<list<array{code: string, utilise: bool}|null>>
     */
    private function buildFicheVpEquipementsMatrix(array $ivMeta): array
    {
        $byCode = [];
        foreach ($this->buildFicheVpEquipementsGrid($ivMeta) as $eq) {
            $byCode[$eq['code']] = $eq;
        }

        $layout = [
            [1, 5, 8, 11],
            [2, 6, 9, 12],
            [3, 7, 10, 13],
            [4, null, null, null],
        ];

        $matrix = [];
        foreach ($layout as $rowNums) {
            $row = [];
            foreach ($rowNums as $n) {
                if ($n === null) {
                    $row[] = null;
                    continue;
                }
                $code = sprintf('AMH:%03d', $n);
                $row[] = $byCode[$code] ?? ['code' => $code, 'utilise' => false];
            }
            $matrix[] = $row;
        }

        return $matrix;
    }

    /**
     * @return array<string, mixed>
     */
    private function loadFicheInterventionVaiPayload(Demande $demande, ?Request $request = null): array
    {
        $demande->loadMissing(['vehicule', 'chronotachygraphe']);
        $intervention = $this->pickVerifierInterventionForFiche($demande);

        if ($intervention !== null) {
            $intervention->loadMissing([
                'conditionsPrealable',
                'controleDisque',
                'essaisMetrologique',
                'test1000m',
                'technicien',
                'reponsesQuestions.question',
            ]);
        }

        $v = $demande->vehicule;
        $ch = $demande->chronotachygraphe;
        $cp = $intervention?->conditionsPrealable;
        $cd = $intervention?->controleDisque;
        $em = $intervention?->essaisMetrologique;
        $t1 = $intervention?->test1000m;
        $ivMeta = is_array($intervention?->metadata_vai) ? $intervention->metadata_vai : [];

        // Fiche VAI : uniquement la saisie vérificateur (intervention « vai » / « vp »).
        $conflit = $ivMeta['conflit_interet'] ?? null;
        if (is_string($conflit)) {
            $t = strtolower(trim($conflit));
            $conflit = match ($t) {
                '1', 'true', 'oui', 'yes' => true,
                '0', 'false', 'non', 'no' => false,
                default => null,
            };
        } elseif ($conflit !== null && ! is_bool($conflit)) {
            $conflit = (bool) $conflit;
        }

        $reponsesByQuestionId = [];
        if ($intervention !== null) {
            foreach ($intervention->reponsesQuestions as $rep) {
                $reponsesByQuestionId[(int) $rep->question_id] = $rep;
            }
        }

        $questionCategorie = $this->resolveQuestionsControleCategorie($demande->effectivePrestationCodes());
        $conditionsEssai = $this->buildFicheConditionsEssaiRows($reponsesByQuestionId, $questionCategorie);
        $controleChrono = $this->buildFicheVaiControleChronoRows($reponsesByQuestionId, $questionCategorie);
        $equipements = $this->buildFicheVaiEquipementsGrid($ivMeta);
        $equipementsMatrix = $this->buildFicheVaiEquipementsMatrix($ivMeta);

        $chronoOut = $ch === null ? null : [
            'marque' => $ch->marque ?: null,
            'type' => $ch->type_modele ?: null,
            'numero_serie' => $ch->numero_serie ?: null,
            'annee_fabrication' => $ch->annee_fabrication !== null ? (string) $ch->annee_fabrication : null,
            'voltage' => $this->resolveFicheChronotachygrapheVoltage($ch, $ivMeta),
            'numero_homologation' => $ch->numero_homologation ?: null,
            'v_max' => $ch->v_max !== null ? (string) $ch->v_max : null,
        ];

        $vMaxInt = $ch?->v_max !== null ? (int) $ch->v_max : null;
        $testsActivite = $this->buildFicheVpActivityMatrixRows($cd, $vMaxInt);

        $ld = $em?->l_ins_mm !== null ? (float) $em->l_ins_mm : null;
        $lg = $em?->l_cor_mm !== null ? (float) $em->l_cor_mm : null;
        $lmAffiche = $this->resolveLmAfficheMm($ld, $lg);

        $lRef = isset($ivMeta['metrologie_l']) && is_numeric($ivMeta['metrologie_l'])
            ? (float) $ivMeta['metrologie_l']
            : null;

        $signatureDisk = 'public';
        $tech = $this->resolveVerificateurForFiche($demande, $intervention);
        $techValidationSig = null;
        if ($tech !== null && $intervention !== null) {
            $techValidation = Validation::query()
                ->where('demande_id', $demande->id)
                ->where('utilisateur_id', $tech->id)
                ->where(function ($q) {
                    $q->whereNotNull('signature_path')->orWhereNotNull('signature_data');
                })
                ->orderByDesc('date_validation')
                ->orderByDesc('id')
                ->first();
            if ($techValidation instanceof Validation) {
                $techValidationSig = $this->resolveValidationSignatureUrl($techValidation, $signatureDisk, $request);
            }
        }
        $sigVerif = $this->resolveUserProfileSignatureUrl($tech, $signatureDisk, $request) ?? $techValidationSig;

        $numeroFiche = $this->resolveNumeroFicheInterventionAffichage($demande, $intervention);
        $ficheInterventionHasCorrection = $this->documentHasVisibleCorrection($demande, 'fiche_intervention', [$intervention?->id]);

        $horlogeEcart = $this->resolveFicheHorlogeEcartFromIntervention($cd, $ivMeta);
        $horlogeValeur = $cd?->horloge_valeur !== null ? (float) $cd->horloge_valeur : $horlogeEcart;

        $refusMotif = filled($em?->refus_incompatibilite) ? (string) $em->refus_incompatibilite : null;
        $centre = $this->centreConfiguration();

        return [
            'document' => $centre->documentPayload('fiche_intervention_vai', [
                'agrement' => $centre->agreeParEtat(),
                'page' => 'Page 1 sur 2',
            ]),
            'date_emission' => now()->format('Y-m-d'),
            'correction_marks' => [
                'fiche_intervention' => $ficheInterventionHasCorrection,
            ],
            'entete' => [
                'numero' => $this->appendCorrectionAsterisk($numeroFiche, $ficheInterventionHasCorrection),
                'numero_ordre_service' => $this->appendCorrectionAsterisk(
                    Demande::formatNumeroAnneeCourtePourAffichage($demande->numero_ordre_service ?? $demande->numero_demande),
                    false,
                ),
                'intervenant' => $tech?->nom,
                'conflit_interet' => $conflit,
            ],
            'vehicule' => [
                'marque' => $v?->marque,
                'type' => $v?->type_vehicule,
                'immatriculation' => $v?->immatriculation,
                'date_mec' => $v?->date_mec?->format('Y-m-d'),
                'numero_chassis' => $v?->numero_chassis,
                'kilometrage' => $this->formatKilometragePayload($v?->kilometrage_actuel),
            ],
            'conditions_essai' => $conditionsEssai,
            'pneus' => $this->buildFichePneusPayload($cp, false),
            'chronotachygraphe' => $chronoOut,
            'controle_chronotachygraphe' => $controleChrono,
            'temperature_controle' => $intervention?->temperature_controle !== null
                ? (float) $intervention->temperature_controle
                : null,
            'depose_echange_standard' => $ivMeta['depose_echange_standard'] ?? null,
            'equipements' => $equipements,
            'equipements_matrix' => $equipementsMatrix,
            'compatibilite_etalonnage' => $em?->compatible_etalonnage,
            'refus_incompatibilite' => $refusMotif,
            'refus_checked' => filled($refusMotif),
            'inspection_sous_accreditation' => $ivMeta['inspection_sous_accreditation'] ?? null,
            'controle_disque' => [
                'kilometrage_avant' => $this->formatKilometragePayload($cd?->kilometrage_avant),
                'kilometrage_apres' => $this->formatKilometragePayload($cd?->kilometrage_apres),
                'horloge' => [
                    'valeur' => $horlogeValeur,
                    'ecart' => $horlogeEcart,
                    'conforme' => $cd?->horloge_conforme,
                ],
                'distance' => [
                    'valeur' => $cd?->distance_valeur !== null ? (float) $cd->distance_valeur : null,
                    'ecart' => $ivMeta['controle_disque_distance_ecart'] ?? $ivMeta['distance_ecart'] ?? null,
                    'conforme' => $cd?->distance_conforme,
                ],
            ],
            'tests_activite' => $testsActivite,
            'essais_metrologiques' => [
                'l' => $lRef,
                'ld' => $ld,
                'lg' => $lg,
                'lm' => $lmAffiche,
                'w1' => $em?->w1 !== null ? (float) $em->w1 : null,
                'w2' => $em?->w2 !== null ? (float) $em->w2 : null,
                'w3' => $em?->w3 !== null ? (float) $em->w3 : null,
                'w' => $em?->w_moyen !== null
                    ? (float) $em->w_moyen
                    : ($em?->w_cor !== null ? (float) $em->w_cor : null),
                'k' => $em?->k_cor !== null ? (float) $em->k_cor : null,
            ],
            'test_1000m' => $this->buildFicheTest1000mPayload($t1, false),
            'validation' => [
                'visa_verificateur_signature' => $sigVerif,
                'visa_verificateur_date' => $intervention?->date_intervention?->format('Y-m-d'),
                'visa_verificateur_nom' => $tech?->nom,
            ],
            'logo_centre' => $this->centreAssetPayload(CentreAsset::KEY_APP_LOGO),
        ];
    }

    /**
     * Écart horloge pour fiches terrain : une seule intervention, sans repli sur d'autres rôles.
     */
    private function resolveFicheHorlogeEcartFromIntervention(?\App\Models\ControleDisque $cd, array $ivMeta): ?float
    {
        $fromMeta = $this->resolveHorlogeEcartFromMetadata($ivMeta);
        if ($fromMeta !== null) {
            return $fromMeta;
        }

        return $this->resolveHorlogeEcartFromControleDisqueMeasures($cd);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildFicheTest1000mPayload(?\App\Models\Test1000m $t1, bool $vpPlage): array
    {
        return [
            'vitesse_banc_kmh' => $t1?->vitesse_banc_kmh !== null ? (float) $t1->vitesse_banc_kmh : null,
            'vitesse_chrono_kmh' => $t1?->vitesse_chrono_kmh !== null ? (float) $t1->vitesse_chrono_kmh : null,
            'ecart_vitesse_kmh' => $this->resolveRapportTestsVitesseEcartKmh($t1),
            'distance_banc_m' => $t1?->distance_banc_m !== null ? (float) $t1->distance_banc_m : null,
            'distance_chrono_m' => $t1?->distance_chrono_m !== null ? (float) $t1->distance_chrono_m : null,
            'ecart_pct' => $this->resolveRapportDistance1000mEcartPct($t1),
            'conforme_vitesse' => $this->resolveTest1000mConformiteVitesse($t1, $vpPlage),
            'conforme_distance' => $this->resolveTest1000mConformiteDistance($t1, $vpPlage),
            'conforme' => $t1?->conforme,
        ];
    }

    private function resolveTest1000mConformiteVitesse(?\App\Models\Test1000m $t1, bool $vpPlage): ?bool
    {
        $ev = $this->resolveRapportTestsVitesseEcartKmh($t1);
        if ($ev === null) {
            return null;
        }
        $min = $vpPlage ? -6.0 : -4.0;
        $max = $vpPlage ? 6.0 : 4.0;

        return $ev >= $min && $ev <= $max;
    }

    private function resolveTest1000mConformiteDistance(?\App\Models\Test1000m $t1, bool $vpPlage): ?bool
    {
        $ed = $this->resolveRapportDistance1000mEcartPct($t1);
        if ($ed === null) {
            return null;
        }
        $min = $vpPlage ? -4.0 : -2.0;
        $max = $vpPlage ? 4.0 : 2.0;

        return $ed >= $min && $ed <= $max;
    }

    /**
     * @return list<array{label: string, ordre: int}>
     */
    private function ficheVaiControleChronoTemplate(): array
    {
        return [
            ['label' => 'ETAT GENERAL DU CHRONOTACHYGRAPHE', 'ordre' => 5],
            ['label' => 'CONCORDANCE DES INFOS CARNET/PLAQUE SIGNALETIQUE', 'ordre' => 6],
            ['label' => 'FONCTIONNEMENT DES TOUCHES', 'ordre' => 7],
            ['label' => 'AUTHENTICITE DU N° DE SERIE', 'ordre' => 8],
            ['label' => 'FAISCEAU ALIMENTATION ET VITESSE', 'ordre' => 9],
            ['label' => 'PRESENCE DE MARQUE VP1', 'ordre' => 10],
            ['label' => 'CONTROLE DES SCELLEMENTS', 'ordre' => 11],
            ['label' => 'ECRAN D\'AFFICHAGE DU CHRONOTACHYGRAPHE', 'ordre' => 12],
        ];
    }

    /**
     * @param  array<int, ReponseQuestion>  $reponsesByQuestionId
     * @return list<array{element: string, conforme_ok: bool|null}>
     */
    private function buildFicheVaiControleChronoRows(array $reponsesByQuestionId, string $questionCategorie = 'VAI'): array
    {
        $questions = $this->fetchActiveQuestionsByCategorie($questionCategorie)->slice(4)->values();

        if ($questions->isNotEmpty()) {
            $rows = [];
            foreach ($questions as $q) {
                $rep = $reponsesByQuestionId[(int) $q->id] ?? null;
                $conf = $rep?->reponse_ok_nok;
                $label = trim((string) ($q->question_text ?? ''));
                $rows[] = [
                    'element' => $label !== '' ? $label : '—',
                    'conforme_ok' => $conf === null ? null : (bool) $conf,
                ];
            }

            return $rows;
        }

        $questionsByOrdre = QuestionControle::query()
            ->where('categorie', $questionCategorie)
            ->where('actif', true)
            ->whereBetween('ordre', [5, 12])
            ->orderBy('ordre')
            ->get()
            ->keyBy('ordre');

        $rows = [];
        foreach ($this->ficheVaiControleChronoTemplate() as $tpl) {
            $q = $questionsByOrdre->get($tpl['ordre']);
            $rep = $q !== null ? ($reponsesByQuestionId[(int) $q->id] ?? null) : null;
            $conf = $rep?->reponse_ok_nok;
            $rows[] = [
                'element' => $tpl['label'],
                'conforme_ok' => $conf === null ? null : (bool) $conf,
            ];
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $ivMeta
     * @return list<array{code: string, utilise: bool}>
     */
    private function buildFicheVaiEquipementsGrid(array $ivMeta): array
    {
        $codesUsed = [];
        if (isset($ivMeta['equipements_codes']) && is_array($ivMeta['equipements_codes'])) {
            foreach ($ivMeta['equipements_codes'] as $c) {
                $codesUsed[(string) $c] = true;
            }
        }

        $rows = [];
        for ($i = 1; $i <= 15; $i++) {
            $code = sprintf('AMH:%03d', $i);
            $rows[] = [
                'code' => $code,
                'utilise' => isset($codesUsed[$code]),
            ];
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $ivMeta
     * @return list<list<array{code: string, utilise: bool}|null>>
     */
    private function buildFicheVaiEquipementsMatrix(array $ivMeta): array
    {
        $byCode = [];
        foreach ($this->buildFicheVaiEquipementsGrid($ivMeta) as $eq) {
            $byCode[$eq['code']] = $eq;
        }

        $layout = [
            [1, 5, 8, 12],
            [2, 6, 9, 13],
            [3, 7, 10, 14],
            [4, null, 11, 15],
        ];

        $matrix = [];
        foreach ($layout as $rowNums) {
            $row = [];
            foreach ($rowNums as $n) {
                if ($n === null) {
                    $row[] = null;
                    continue;
                }
                $code = sprintf('AMH:%03d', $n);
                $row[] = $byCode[$code] ?? ['code' => $code, 'utilise' => false];
            }
            $matrix[] = $row;
        }

        return $matrix;
    }

    /**
     * @return list<array{
     *   vitesse_label: string,
     *   duree_min: int|string,
     *   activite: string,
     *   conforme: bool|null
     * }>
     */
    private function buildFicheVaiTestsActiviteRows(?\App\Models\ControleDisque $cd, ?int $vMax): array
    {
        $matrix = $this->buildFicheVpActivityMatrixRows($cd, $vMax);
        $rows = [];
        foreach ($matrix as $row) {
            $simple = $row['vitesse_simple'] ?? null;
            $cols = $row['vitesse_cols'] ?? [];
            $parts = [];
            if ($simple !== null && $simple !== '') {
                $parts[] = (string) $simple;
            } else {
                foreach ([0, 1, 2] as $i) {
                    $v = $cols[(string) $i] ?? $cols[$i] ?? null;
                    if ($v !== null && $v !== '') {
                        $parts[] = (string) $v;
                    }
                }
            }
            $label = count($parts) > 1 ? implode(' / ', $parts) : ($parts[0] ?? '');
            $rows[] = [
                'vitesse_label' => $label,
                'duree_min' => $row['duree_min'] ?? 3,
                'activite' => $row['activite'] ?? '',
                'conforme' => $row['conforme'] ?? null,
            ];
        }

        return $rows;
    }

    /**
     * Quatre lignes « RTC » dans le tableau contrôles (ordre métier 1–4 : Prérequis, Examen adm., etc.) :
     * valeur = libellé question en base ; conformité depuis les réponses RTC (étape audit), toutes interventions.
     *
     * @return list<array{row_label: string, question_text: string, conforme: bool|null, question_id: int|null}>
     */
    private function buildRapportRtcControlSlots(Demande $demande): array
    {
        $rowLabelsByOrdre = [
            1 => 'Prérequis',
            2 => 'Examen administratif',
            3 => 'Plombages',
            4 => 'Plaque installation',
        ];

        /** @var array<int, array{id: int, text: string}> */
        $questionByOrdre = [];
        foreach (
            QuestionControle::query()
                ->where('categorie', 'RTC')
                ->where('actif', true)
                ->orderBy('ordre')
                ->orderBy('id')
                ->get(['id', 'ordre', 'question_text']) as $rq
        ) {
            $o = (int) $rq->ordre;
            if ($o < 1 || $o > 4 || isset($questionByOrdre[$o])) {
                continue;
            }
            $txt = trim((string) ($rq->question_text ?? ''));
            $questionByOrdre[$o] = [
                'id' => (int) $rq->id,
                'text' => $txt !== '' ? $txt : '—',
            ];
        }

        $repByQuestionId = $this->collectRtcReponsesByQuestionId($demande);

        /** @var list<array{row_label: string, question_text: string, conforme: bool|null, question_id: int|null}> $out */
        $out = [];
        foreach ([1, 2, 3, 4] as $ordre) {
            $meta = $questionByOrdre[$ordre] ?? null;
            $qid = $meta['id'] ?? null;
            $questionText = $meta['text'] ?? '—';
            $conforme = $qid !== null ? ($repByQuestionId[$qid] ?? null) : null;
            $out[] = [
                'row_label' => $rowLabelsByOrdre[$ordre],
                'question_text' => $questionText,
                'conforme' => $conforme,
                'question_id' => $qid,
            ];
        }

        return $out;
    }

    /**
     * Réponses RTC enregistrées lors de l’audit (étape 5) — priorité intervention phase/id la plus élevée.
     *
     * @return array<int, bool|null>
     */
    private function collectRtcReponsesByQuestionId(Demande $demande): array
    {
        $rtcQuestionIds = QuestionControle::query()
            ->where('categorie', 'RTC')
            ->where('actif', true)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($rtcQuestionIds === []) {
            return [];
        }

        /** @var array<int, bool|null> $out */
        $out = [];
        $interventions = Intervention::query()
            ->where('demande_id', $demande->id)
            ->orderByDesc('phase')
            ->orderByDesc('id')
            ->with(['reponsesQuestions' => function ($q) use ($rtcQuestionIds) {
                $q->whereIn('question_id', $rtcQuestionIds);
            }])
            ->get();

        foreach ($interventions as $iv) {
            foreach ($iv->reponsesQuestions as $r) {
                $qid = (int) $r->question_id;
                if (! array_key_exists($qid, $out)) {
                    $out[$qid] = $this->normalizeRapportConformeBool($r->reponse_ok_nok);
                }
            }
        }

        return $out;
    }

    private function normalizeRapportConformeBool(mixed $value): ?bool
    {
        if ($value === true || $value === false) {
            return $value;
        }
        if ($value === 1 || $value === '1' || $value === 'true' || $value === 'oui' || $value === 'yes') {
            return true;
        }
        if ($value === 0 || $value === '0' || $value === 'false' || $value === 'non' || $value === 'no') {
            return false;
        }

        return null;
    }

    /**
     * Écart distance (%) du test 1000 m : valeur saisie dans la fiche vérificateur uniquement.
     * Ne jamais calculer depuis distance banc / chrono.
     */
    private function resolveRapportDistance1000mEcartPct(?\App\Models\Test1000m $t1): ?float
    {
        if ($t1 === null || $t1->ecart_distance_pct === null) {
            return null;
        }

        return (float) $t1->ecart_distance_pct;
    }

    /**
     * Écart vitesse du test 1000 m : chrono − banc (valeur enregistrée ou recalculée).
     */
    private function resolveRapportTestsVitesseEcartKmh(?\App\Models\Test1000m $t1): ?float
    {
        if ($t1 === null) {
            return null;
        }

        if ($t1->ecart_vitesse_kmh !== null) {
            return (float) $t1->ecart_vitesse_kmh;
        }

        if ($t1->vitesse_banc_kmh !== null && $t1->vitesse_chrono_kmh !== null) {
            return round((float) $t1->vitesse_chrono_kmh - (float) $t1->vitesse_banc_kmh, 2);
        }

        return null;
    }

    /**
     * Écart horloge (s) pour le rapport EN-VER-01 : écart calculé en fiche (metadata),
     * jamais la seule valeur saisie dans horloge_valeur.
     */
    private function resolveRapportHorlogeEcartSec(Demande $demande, ?\App\Models\ControleDisque $cd, array $ivMeta): ?float
    {
        $fromMeta = $this->resolveHorlogeEcartFromMetadata($ivMeta);
        if ($fromMeta !== null) {
            return $fromMeta;
        }

        $interventions = Intervention::query()
            ->where('demande_id', $demande->id)
            ->orderByDesc('phase')
            ->orderByDesc('id')
            ->get(['metadata_vai']);

        foreach ($interventions as $iv) {
            $meta = is_array($iv->metadata_vai) ? $iv->metadata_vai : [];
            $fromMeta = $this->resolveHorlogeEcartFromMetadata($meta);
            if ($fromMeta !== null) {
                return $fromMeta;
            }
        }

        $fromMeasures = $this->resolveHorlogeEcartFromControleDisqueMeasures($cd);
        if ($fromMeasures !== null) {
            return $fromMeasures;
        }

        return null;
    }

    private function resolveHorlogeEcartFromControleDisqueMeasures(?\App\Models\ControleDisque $cd): ?float
    {
        if ($cd === null) {
            return null;
        }

        $v1 = $cd->horloge_valeur;
        $v2 = $cd->horloge_valeur_2;
        if (
            $v2 === null || $v2 === ''
            || $v1 === null || $v1 === ''
            || ! is_numeric((string) $v1)
            || ! is_numeric((string) $v2)
        ) {
            return null;
        }

        return round(abs((float) $v1 - (float) $v2), 2);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function resolveHorlogeEcartFromMetadata(array $meta): ?float
    {
        foreach (['horloge_ecart', 'controle_disque_horloge_ecart'] as $key) {
            if (isset($meta[$key]) && $meta[$key] !== '' && is_numeric($meta[$key])) {
                return round((float) $meta[$key], 2);
            }
        }

        return null;
    }

    /**
     * Valeur exploitable sur certificat (vide et « RAS » exclus).
     */
    private function certificatNomAffichable(mixed $value): ?string
    {
        $t = trim((string) ($value ?? ''));
        if ($t === '' || strtoupper($t) === 'RAS') {
            return null;
        }

        return $t;
    }

    /**
     * Nom affiché sur les certificats : propriétaire du véhicule si renseigné, sinon nom du client.
     */
    private function resolveCertificatProprietaireVehiculeNom(?Client $client, ?Vehicule $vehicule, ?Demande $demande = null): string
    {
        $proprio = $this->certificatNomAffichable($vehicule?->proprietaire);
        if ($proprio === null && $demande !== null) {
            $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
            $wv = is_array($meta['vehicule'] ?? null) ? $meta['vehicule'] : [];
            $proprio = $this->certificatNomAffichable($wv['proprietaire'] ?? null);
        }
        if ($proprio !== null) {
            return $proprio;
        }

        $clientNom = $this->certificatNomAffichable($client?->nom);

        return $clientNom ?? '—';
    }

    /**
     * @return array{plaque_ou_controle: string, etat_chronotachygraphe: string, integrite_scellements: string, circonference_pneus: string}
     */
    private function buildCertificatVpControleLabels(
        Demande $demande,
        ?\App\Models\PlombagesControle $pl,
        ?\App\Models\EssaisMetrologique $em
    ): array {
        $fallback = [
            'plaque_ou_controle' => $this->certificatVpPlaqueLabel($pl),
            'etat_chronotachygraphe' => $this->certificatVpEtatChronoLabel($em),
            'integrite_scellements' => $this->certificatVpScellementsLabel($pl),
            'circonference_pneus' => $this->certificatVpCirconferencePneusLabel($em),
        ];

        $rtc = $this->certificatVpRtcConformites($demande);
        $answered = array_filter($rtc, static fn ($value) => $value !== null);
        if (count($answered) === 4 && ! in_array(false, $answered, true)) {
            return array_fill_keys(array_keys($fallback), 'Conforme');
        }

        return [
            'plaque_ou_controle' => $this->certificatVpControleLabelFromRtc($rtc['plaque_installation'], $fallback['plaque_ou_controle']),
            'etat_chronotachygraphe' => $this->certificatVpControleLabelFromRtc($rtc['examen_administratif'], $fallback['etat_chronotachygraphe']),
            'integrite_scellements' => $this->certificatVpControleLabelFromRtc($rtc['plombages'], $fallback['integrite_scellements']),
            'circonference_pneus' => $this->certificatVpControleLabelFromRtc($rtc['prerequis'], $fallback['circonference_pneus']),
        ];
    }

    /**
     * @return array{prerequis: bool|null, examen_administratif: bool|null, plombages: bool|null, plaque_installation: bool|null}
     */
    private function certificatVpRtcConformites(Demande $demande): array
    {
        $slots = $this->buildRapportRtcControlSlots($demande);

        return [
            'prerequis' => $slots[0]['conforme'] ?? null,
            'examen_administratif' => $slots[1]['conforme'] ?? null,
            'plombages' => $slots[2]['conforme'] ?? null,
            'plaque_installation' => $slots[3]['conforme'] ?? null,
        ];
    }

    private function certificatVpControleLabelFromRtc(?bool $conforme, string $fallback): string
    {
        if ($conforme === true) {
            return 'Conforme';
        }
        if ($conforme === false) {
            return 'Non conforme';
        }

        return $fallback;
    }

    private function certificatVpPlaqueLabel(?\App\Models\PlombagesControle $p): string
    {
        if ($p === null) {
            return '—';
        }
        $a = $p->plaque_installation_presente;
        $b = $p->plaque_installation_plombee;
        if ($a === null && $b === null) {
            return '—';
        }
        if ($a === false || $b === false) {
            return 'Non conforme';
        }
        if ($a === true && $b === true) {
            return 'Conforme';
        }

        return '—';
    }

    private function certificatVpEtatChronoLabel(?\App\Models\EssaisMetrologique $em): string
    {
        if ($em === null) {
            return '—';
        }

        return $em->compatible_etalonnage === false ? 'Non conforme' : 'Conforme';
    }

    private function certificatVpScellementsLabel(?\App\Models\PlombagesControle $p): string
    {
        if ($p === null) {
            return '—';
        }
        $vals = [$p->plombage_tachygraphe, $p->plombage_capteur, $p->plombage_connexions];
        $hasAny = false;
        foreach ($vals as $v) {
            if ($v !== null) {
                $hasAny = true;
                break;
            }
        }
        if (! $hasAny) {
            return '—';
        }
        foreach ($vals as $v) {
            if ($v === false) {
                return 'Non conforme';
            }
        }
        foreach ($vals as $v) {
            if ($v === null) {
                return '—';
            }
        }

        return 'Conforme';
    }

    private function certificatVpCirconferencePneusLabel(?\App\Models\EssaisMetrologique $em): string
    {
        if ($em === null) {
            return '—';
        }
        $refus = $em->refus_incompatibilite;
        if (is_string($refus) && trim($refus) !== '') {
            return 'Non conforme';
        }

        return $em->compatible_etalonnage === false ? 'Non conforme' : 'Conforme';
    }

    private function formatRapportActiviteDisque(?\App\Models\ControleDisque $cd): string
    {
        if ($cd === null || empty($cd->tests_activite) || ! is_array($cd->tests_activite)) {
            return 'Contrôle activité disque d\'essai';
        }

        $lines = [];
        foreach ($cd->tests_activite as $row) {
            if (! is_array($row)) {
                continue;
            }
            $act = isset($row['activite']) ? trim((string) $row['activite']) : '';
            $conf = $row['conforme'] ?? null;
            $tag = $conf === null ? '—' : ($conf ? 'OK' : 'NOK');
            if ($act !== '') {
                $lines[] = $act.' ('.$tag.')';
            }
        }

        return $lines === [] ? 'Contrôle activité disque d\'essai' : 'Contrôle activité disque d\'essai — '.implode(' · ', $lines);
    }

    /**
     * @param  array<string, mixed>|null  $meta
     * @return array<string, mixed>|null
     */
    private function wizardMetadataWithDemandeDate(?array $meta, \Illuminate\Support\Carbon $demandeCreatedAt): ?array
    {
        if (! is_array($meta)) {
            return $meta;
        }
        $out = $meta;
        $out['date_demande'] = $demandeCreatedAt->format('Y-m-d');

        return $out;
    }

    private function resolveValidationSignatureUrl(Validation $validation, string $disk, ?Request $request = null): ?string
    {
        if (filled($validation->signature_path)) {
            $store = Storage::disk($disk);
            if ($store->exists((string) $validation->signature_path)) {
                return $this->signatureFileUrlForClient((string) $validation->signature_path, $request);
            }
        }
        $storedPath = $this->persistInlineSignatureToStorage(
            $disk,
            'signatures/validations/'.$validation->id,
            $validation->signature_data
        );
        if ($storedPath !== null) {
            if (! filled($validation->signature_path)) {
                try {
                    $validation->signature_path = $storedPath;
                    $validation->save();
                } catch (\Throwable $e) {
                    // no-op: l'affichage doit rester fonctionnel même si l'update DB échoue
                }
            }

            return $this->signatureFileUrlForClient($storedPath, $request);
        }

        $inline = $this->normalizeInlineSignatureForImg($validation->signature_data);
        if ($inline !== null && ! str_starts_with(strtolower($inline), 'data:')) {
            return $this->finalizeSignatureSrcForClient($inline, $request);
        }

        return null;
    }

    /** Signature profil utilisateur (fichier `public`, data URL, URL http(s), ou base64 image sans préfixe en base). */
    private function resolveUserProfileSignatureUrl(?User $user, string $disk, ?Request $request = null): ?string
    {
        if ($user === null) {
            return null;
        }
        if (filled($user->signature_image_path)) {
            $store = Storage::disk($disk);
            if ($store->exists((string) $user->signature_image_path)) {
                return $this->signatureFileUrlForClient((string) $user->signature_image_path, $request);
            }
        }

        $storedPath = $this->persistInlineSignatureToStorage(
            $disk,
            'signatures/users/'.$user->id,
            $user->signature_data
        );
        if ($storedPath !== null) {
            if (! filled($user->signature_image_path)) {
                try {
                    $user->signature_image_path = $storedPath;
                    $user->save();
                } catch (\Throwable $e) {
                    // no-op: l'affichage doit rester fonctionnel même si l'update DB échoue
                }
            }

            return $this->signatureFileUrlForClient($storedPath, $request);
        }

        $inline = $this->normalizeInlineSignatureForImg($user->signature_data);
        if ($inline !== null && ! str_starts_with(strtolower($inline), 'data:')) {
            return $this->finalizeSignatureSrcForClient($inline, $request);
        }

        return null;
    }

    /** Persist une signature inline (data/base64/json) en fichier image sur le disque demandé. */
    private function persistInlineSignatureToStorage(string $disk, string $targetDir, mixed $raw): ?string
    {
        $decoded = $this->decodeInlineSignatureImage($raw);
        if (! is_array($decoded)) {
            return null;
        }
        $mime = $decoded['mime'];
        $bin = $decoded['bin'];

        $ext = match ($mime) {
            'image/png' => 'png',
            'image/jpeg', 'image/jpg' => 'jpg',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'image/svg+xml' => 'svg',
            default => 'png',
        };

        $safeDir = trim(str_replace('\\', '/', $targetDir), '/');
        if ($safeDir === '' || str_contains($safeDir, '..')) {
            return null;
        }
        $path = $safeDir.'/'.sha1($bin).'.'.$ext;

        try {
            $store = Storage::disk($disk);
            if (! $store->exists($path)) {
                $store->put($path, $bin);
            }

            return $path;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * @return array{mime:string,bin:string}|null
     */
    private function decodeInlineSignatureImage(mixed $raw): ?array
    {
        $img = $this->normalizeInlineSignatureForImg($raw);
        if ($img === null) {
            return null;
        }

        if (preg_match('/^data:(image\/[a-z0-9.+-]+);base64,(.+)$/i', $img, $m)) {
            $declaredMime = strtolower((string) ($m[1] ?? ''));
            $b64 = $this->normalizeBase64Chunk((string) ($m[2] ?? ''));
            if ($b64 === null) {
                return null;
            }
            $bin = @base64_decode($b64, true);
            if ($bin === false || $bin === '') {
                return null;
            }
            $mime = $this->detectMimeFromBinary($bin);
            if ($mime === null) {
                return null;
            }

            return ['mime' => $mime ?: $declaredMime, 'bin' => $bin];
        }

        return null;
    }

    private function normalizeBase64Chunk(string $raw): ?string
    {
        $b64 = preg_replace('/\s+/', '', $raw) ?? '';
        if ($b64 === '') {
            return null;
        }
        $b64 = strtr($b64, '-_', '+/');
        $pad = strlen($b64) % 4;
        if ($pad > 0) {
            $b64 .= str_repeat('=', 4 - $pad);
        }

        return $b64;
    }

    private function detectMimeFromBinary(string $bin): ?string
    {
        if (str_starts_with($bin, "\x89PNG\r\n\x1a\n")) {
            return 'image/png';
        }
        if (str_starts_with($bin, "\xFF\xD8\xFF")) {
            return 'image/jpeg';
        }
        if (str_starts_with($bin, 'GIF87a') || str_starts_with($bin, 'GIF89a')) {
            return 'image/gif';
        }
        if (str_starts_with($bin, 'RIFF') && str_contains($bin, 'WEBP')) {
            return 'image/webp';
        }
        if (stripos($bin, '<svg') !== false && stripos($bin, '</svg>') !== false) {
            return 'image/svg+xml';
        }

        return null;
    }

    /** Convertit un fichier signature stocké en data URI (usage PDF). */
    private function storageImagePathToDataUri(string $disk, string $path): ?string
    {
        $path = trim(str_replace('\\', '/', $path), '/');
        if ($path === '' || str_contains($path, '..')) {
            return null;
        }

        $store = Storage::disk($disk);
        if (! $store->exists($path)) {
            return null;
        }

        try {
            $content = $store->get($path);
            if ($content === '' || $content === null) {
                return null;
            }
            $mime = $store->mimeType($path) ?: null;
            if ($mime === null || ! str_starts_with($mime, 'image/')) {
                $mime = $this->detectMimeFromBinary($content);
            }
            if ($mime === null || ! str_starts_with($mime, 'image/')) {
                return null;
            }

            return 'data:'.$mime.';base64,'.base64_encode($content);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Extrait un path signatures/* à partir d'une source d'image (URL /storage, API, ou path direct). */
    private function extractSignatureStoragePathFromSrc(string $src): ?string
    {
        $s = trim($src);
        if ($s === '') {
            return null;
        }
        if (str_starts_with($s, 'signatures/')) {
            return $s;
        }

        $parts = parse_url($s);
        if (is_array($parts)) {
            $pathPart = (string) ($parts['path'] ?? '');
            if ($pathPart !== '' && str_contains($pathPart, '/signatures/fichier')) {
                $query = [];
                parse_str((string) ($parts['query'] ?? ''), $query);
                $qPath = isset($query['path']) ? trim((string) $query['path']) : '';
                if ($qPath !== '' && str_starts_with($qPath, 'signatures/')) {
                    return $qPath;
                }
            }
        }

        $i = strpos($s, '/storage/');
        if ($i !== false) {
            $rest = ltrim(substr($s, $i + strlen('/storage/')), '/');
            if ($rest !== '' && str_starts_with($rest, 'signatures/')) {
                return $rest;
            }
        }

        return null;
    }

    /** Pour PDF uniquement : remplace URL/path de signature par data URI lorsque possible. */
    private function toPdfSignatureSrc(?string $src, string $disk = 'public'): ?string
    {
        if ($src === null || $src === '') {
            return null;
        }
        if (str_starts_with(strtolower($src), 'data:')) {
            return PdfSignatureInkBlue::dataUriToInkBlueOrSame($src);
        }
        $path = $this->extractSignatureStoragePathFromSrc($src);
        if ($path === null) {
            return $src;
        }

        $dataUri = $this->storageImagePathToDataUri($disk, $path);
        if ($dataUri === null) {
            return $src;
        }

        return PdfSignatureInkBlue::dataUriToInkBlueOrSame($dataUri);
    }

    /** URL API protégée pour servir une signature (`/api/signatures/fichier?path=...`). */
    private function signatureFileUrlForClient(string $path, ?Request $request): string
    {
        $safePath = trim(str_replace('\\', '/', $path), '/');
        $base = $request?->getSchemeAndHttpHost() ?? rtrim((string) config('app.url'), '/');

        if ($base === '') {
            return '/api/signatures/fichier?path='.rawurlencode($safePath);
        }

        return rtrim($base, '/').'/api/signatures/fichier?path='.rawurlencode($safePath);
    }

    /** URL absolue pour chemins `/storage/...` (front sur autre origine que l’API). */
    private function finalizeSignatureSrcForClient(?string $url, ?Request $request): ?string
    {
        if ($url === null || $url === '') {
            return null;
        }
        if (str_starts_with(strtolower($url), 'data:')) {
            return $url;
        }
        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }
        $base = $request?->getSchemeAndHttpHost() ?? rtrim((string) config('app.url'), '/');
        if ($base === '') {
            return $url;
        }

        return $base.'/'.ltrim($url, '/');
    }

    /**
     * Valeur exploitable par une balise <img src> (aperçu rapport / fiche).
     * Beaucoup de signatures sont stockées en base64 nu dans users.signature_data (sans préfixe data:).
     */
    private function normalizeInlineSignatureForImg(mixed $raw, int $jsonDepth = 0): ?string
    {
        if ($raw === null) {
            return null;
        }
        $s = trim((string) $raw);
        $s = preg_replace('/^\xEF\xBB\xBF/', '', $s) ?? $s;
        if ($s === '') {
            return null;
        }
        if ($jsonDepth < 2 && (str_starts_with($s, '{') || str_starts_with($s, '['))) {
            $decoded = json_decode($s, true);
            if (is_array($decoded)) {
                foreach (['signature_data', 'image', 'data', 'dataUrl', 'url', 'src'] as $k) {
                    if (! empty($decoded[$k]) && is_string($decoded[$k])) {
                        $nested = $this->normalizeInlineSignatureForImg($decoded[$k], $jsonDepth + 1);
                        if ($nested !== null) {
                            return $nested;
                        }
                    }
                }
            }
        }
        if (stripos($s, '<svg') !== false && stripos($s, '</svg>') !== false) {
            return 'data:image/svg+xml;base64,'.base64_encode($s);
        }
        if (str_starts_with(strtolower($s), 'data:')) {
            return $s;
        }
        if (str_starts_with($s, 'http://') || str_starts_with($s, 'https://')) {
            return $s;
        }
        if (str_starts_with($s, '/')) {
            return $s;
        }

        $b64 = preg_replace('/\s+/', '', $s);
        if ($b64 === '') {
            return null;
        }

        $bin = @base64_decode($b64, true);
        if ($bin === false || strlen($bin) < 8) {
            return null;
        }

        if (str_starts_with($bin, "\x89PNG\r\n\x1a\n")) {
            return 'data:image/png;base64,'.$b64;
        }
        if (str_starts_with($bin, "\xFF\xD8\xFF")) {
            return 'data:image/jpeg;base64,'.$b64;
        }
        if (str_starts_with($bin, 'GIF87a') || str_starts_with($bin, 'GIF89a')) {
            return 'data:image/gif;base64,'.$b64;
        }
        if (str_starts_with($bin, 'RIFF') && str_contains($bin, 'WEBP')) {
            return 'data:image/webp;base64,'.$b64;
        }

        return null;
    }

    /** Utilisateur RTC / S-RTC ayant validé ou affecté pour validation (pas la signature d’un admin ADV). */
    private function resolveRtcSignerForRapport(Demande $demande, ?User $historiqueValideeUser, ?User $latestRtcValidator): ?User
    {
        if ($this->userIsRtcFamily($latestRtcValidator)) {
            return $latestRtcValidator;
        }

        if ($this->userIsRtcFamily($historiqueValideeUser)) {
            return $historiqueValideeUser;
        }

        $demande->loadMissing('assignedUser');
        if ($this->userIsRtcFamily($demande->assignedUser)) {
            return $demande->assignedUser;
        }

        $assigneeId = WorkflowAffectation::query()
            ->where('demande_id', $demande->id)
            ->whereIn('role_cible', ['rts', 'sous_rts'])
            ->orderByDesc('id')
            ->value('assigne_a');

        if ($assigneeId) {
            $u = User::query()->find($assigneeId);

            return $this->userIsRtcFamily($u) ? $u : null;
        }

        return null;
    }

    /** Installateur ayant traité la demande (intervention installation ou dernière affectation « installateur »). */
    private function resolveInstallateurForFiche(Demande $demande, ?Intervention $installationIntervention): ?User
    {
        $tech = null;
        if ($installationIntervention?->technicien_id) {
            $tech = User::query()->find($installationIntervention->technicien_id);
            if ($this->userIsInstallateur($tech)) {
                return $tech;
            }
        }

        $fromWorkflowId = WorkflowAffectation::query()
            ->where('demande_id', $demande->id)
            ->where('role_cible', 'installateur')
            ->orderByDesc('id')
            ->value('assigne_a');

        if ($fromWorkflowId) {
            $fromWf = User::query()->find($fromWorkflowId);
            if ($this->userIsInstallateur($fromWf)) {
                return $fromWf;
            }
        }

        $demande->loadMissing('assignedUser');

        return $this->userIsInstallateur($demande->assignedUser) ? $demande->assignedUser : null;
    }

    private function resolveVerificateurForFiche(Demande $demande, ?Intervention $verifierIntervention): ?User
    {
        $tech = null;
        if ($verifierIntervention?->technicien_id) {
            $tech = User::query()->find($verifierIntervention->technicien_id);
            if ($this->userIsVerificateur($tech)) {
                return $tech;
            }
        }

        $fromWorkflowId = WorkflowAffectation::query()
            ->where('demande_id', $demande->id)
            ->where('role_cible', 'verificateur')
            ->orderByDesc('id')
            ->value('assigne_a');

        if ($fromWorkflowId) {
            $fromWf = User::query()->find($fromWorkflowId);
            if ($this->userIsVerificateur($fromWf)) {
                return $fromWf;
            }
        }

        $demande->loadMissing('assignedUser');

        return $this->userIsVerificateur($demande->assignedUser) ? $demande->assignedUser : null;
    }

    private function userIsRtcFamily(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return in_array(strtolower((string) $user->role), ['rts', 'sous_rts'], true);
    }

    private function userIsInstallateur(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return strtolower((string) $user->role) === 'installateur';
    }

    private function userIsVerificateur(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return strtolower((string) $user->role) === 'verificateur';
    }

    public function update(UpdateDemandeRequest $request, Demande $demande): DemandeResource|\Illuminate\Http\JsonResponse
    {
        $data = $request->validated();
        $actor = $request->user();
        $beforeAdministrativeSnapshot = null;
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
            $existing = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
            $data['wizard_metadata'] = array_replace_recursive($existing, $data['wizard_metadata']);
        }

        if (isset($data['type_demande_id'])) {
            $type = DemandeType::query()->findOrFail($data['type_demande_id']);
            $chronoId = $data['chronotachygraphe_id'] ?? $demande->chronotachygraphe_id;
            $chronoSentInline = $this->chronotachygraphePayloadIsComplete(
                $this->normalizeWizardChronoBlock($rawWizardInput['chronotachygraphe'] ?? null),
            );
            if ($type->code === 'installation' && empty($chronoId) && ! $chronoSentInline) {
                return response()->json([
                    'message' => 'Le chronotachygraphe est obligatoire pour une demande d’installation.',
                ], 422);
            }
        } else {
            $type = $demande->demandeType;
            $chronoId = $data['chronotachygraphe_id'] ?? $demande->chronotachygraphe_id;
            $chronoSentInline = $this->chronotachygraphePayloadIsComplete(
                $this->normalizeWizardChronoBlock($rawWizardInput['chronotachygraphe'] ?? null),
            );
            if ($type->code === 'installation' && empty($chronoId) && array_key_exists('chronotachygraphe_id', $data) && ! $chronoSentInline) {
                return response()->json([
                    'message' => 'Le chronotachygraphe est obligatoire pour une demande d’installation.',
                ], 422);
            }
        }

        $demande->update($data);
        $demande->refresh();
        $this->syncLinkedEntitiesFromWizardMetadata($demande, $rawWizardInput);

        if ($actor && $actor->hasRole(['admin', 'dv'])) {
            $this->maybeApplyRefusClientApresMotifDv($demande->fresh(), $actor);
            $demande->refresh();

            if ($beforeAdministrativeSnapshot !== null) {
                $afterAdministrativeSnapshot = $this->captureAdministrativeDemandSnapshot($demande->fresh());
                $changes = $this->diffFlatSnapshots($beforeAdministrativeSnapshot, $afterAdministrativeSnapshot);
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
    private function syncLinkedEntitiesFromWizardMetadata(Demande $demande, array $rawWizardInput = []): void
    {
        $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
        if ($meta === []) {
            return;
        }

        $demande->loadMissing(['client', 'vehicule', 'chronotachygraphe']);

        if ($demande->client_id && isset($meta['client']) && is_array($meta['client'])) {
            $wc = $meta['client'];
            $client = Client::query()->find($demande->client_id);
            if ($client !== null) {
                $nom = isset($wc['nom']) ? trim((string) $wc['nom']) : '';
                if ($nom !== '') {
                    $map = ['nom' => $nom];
                    foreach (['cin', 'adresse', 'telephone', 'email'] as $k) {
                        if (! array_key_exists($k, $wc)) {
                            continue;
                        }
                        $v = $wc[$k];
                        if ($v === null) {
                            continue;
                        }
                        $t = is_string($v) ? trim($v) : (string) $v;
                        $map[$k] = strtoupper($t) === 'RAS' ? null : $t;
                    }
                    $pc = $wc['personne_contact'] ?? $wc['contact_personne'] ?? null;
                    if ($pc !== null) {
                        $t = trim((string) $pc);
                        $map['contact_personne'] = strtoupper($t) === 'RAS' ? null : $t;
                    }
                    $client->fill($map);
                    $client->save();
                }
            }
        }

        if ($demande->vehicule_id && isset($meta['vehicule']) && is_array($meta['vehicule'])) {
            $wv = $meta['vehicule'];
            $veh = Vehicule::query()->find($demande->vehicule_id);
            if ($veh !== null) {
                $map = [];
                foreach (['immatriculation', 'numero_chassis', 'marque', 'proprietaire'] as $k) {
                    if (! array_key_exists($k, $wv)) {
                        continue;
                    }
                    $t = trim((string) ($wv[$k] ?? ''));
                    if ($t !== '') {
                        $map[$k] = $t;
                    }
                }
                if (array_key_exists('type_vehicule', $wv)) {
                    $tv = trim((string) ($wv['type_vehicule'] ?? ''));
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
                $kmDistance = $this->normalizeKilometrageDecimal($kmFromDistance);
                $kmVehicule = $this->normalizeKilometrageDecimal($kmFromVehicule);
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
                    'created_by' => $demande->created_by ?? auth()->id(),
                    'marque' => $candidate['marque'],
                    'type_modele' => $candidate['type_modele'],
                    'numero_serie' => $candidate['numero_serie'],
                    'annee_fabrication' => is_numeric($candidate['annee_fabrication']) ? (int) $candidate['annee_fabrication'] : null,
                    'v_max' => is_numeric($candidate['v_max']) ? (int) $candidate['v_max'] : null,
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
    private function normalizeWizardChronoBlock($raw): ?array
    {
        if (! is_array($raw)) {
            return null;
        }

        $marque = isset($raw['marque']) ? trim((string) $raw['marque']) : '';
        $type = $raw['type_modele'] ?? $raw['type'] ?? null;
        $type = $type !== null ? trim((string) $type) : '';
        $serie = isset($raw['numero_serie']) ? trim((string) $raw['numero_serie']) : '';
        $homo = isset($raw['numero_homologation']) ? trim((string) $raw['numero_homologation']) : '';

        return [
            'marque' => $marque !== '' ? $marque : null,
            'type_modele' => $type !== '' ? $type : null,
            'numero_serie' => $serie !== '' ? $serie : null,
            'annee_fabrication' => $raw['annee_fabrication'] ?? null,
            'v_max' => $raw['v_max'] ?? null,
            'numero_homologation' => $homo !== '' ? $homo : null,
        ];
    }

    public function destroy(Request $request, Demande $demande): \Illuminate\Http\JsonResponse
    {
        $this->authorize('delete', $demande);

        $demande->delete();

        return response()->json(['message' => 'Demande supprimée.']);
    }

    public function assigner(Request $request, Demande $demande): DemandeResource|\Illuminate\Http\JsonResponse
    {
        $this->authorize('assign', $demande);

        $data = $request->validate([
            'assigned_to' => ['required', 'exists:users,id'],
        ]);

        $assignee = User::query()->findOrFail($data['assigned_to']);
        if (! $assignee->active) {
            return response()->json(['message' => 'Utilisateur inactif.'], 422);
        }
        $requiredRole = $this->assignmentRoleConstraint($demande);
        if ($requiredRole !== null && strtolower((string) $assignee->role) !== $requiredRole) {
            return response()->json([
                'message' => "Après annulation d'affectation, la réaffectation doit rester sur le rôle « {$requiredRole} ».",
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
    public function prendre(Request $request, Demande $demande): DemandeResource|\Illuminate\Http\JsonResponse
    {
        if (! AppSetting::autoRoutingEnabled()) {
            return response()->json([
                'message' => 'Le routage automatique est désactivé. Utilisez l\'affectation manuelle.',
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

            if (! $locked->isClaimableByRole($role)) {
                return [
                    'ok' => false,
                    'message' => 'Cette demande a été prise par un collègue ou n\'est pas réclamable par votre rôle.',
                    'code' => 422,
                ];
            }

            if ($locked->assigned_to !== null && (int) $locked->assigned_to !== (int) $user->id) {
                return [
                    'ok' => false,
                    'message' => 'Cette demande vient d\'être prise par un collègue. La liste va se rafraîchir.',
                    'code' => 422,
                ];
            }

            $user->forceFill(['last_seen_at' => now()])->save();

            $old = $locked->statut;
            $isRtc = in_array($role, ['rts', 'sous_rts'], true);

            $locked->assigned_to = $user->id;
            $this->setAssignmentRoleConstraint($locked, null);
            $locked->signalement_reaffectation_at = null;
            $locked->signalement_reaffectation_par = null;
            $locked->signalement_reaffectation_motif = null;

            if ($isRtc) {
                /* Le RTC verrouille la demande sans changer le statut : la validation
                 * (validee / rejetee) reste pilotée par valider() / rejeter(). */
                $locked->save();
            } else {
                $locked->statut = 'en_cours';
                if (! $locked->date_debut_traitement) {
                    $locked->date_debut_traitement = now();
                }
                $locked->save();

                WorkflowAffectation::query()->create([
                    'demande_id' => $locked->id,
                    'etape' => 'assignation',
                    'role_cible' => $role,
                    'assigne_a' => $user->id,
                    'assigne_par' => $user->id,
                    'date_debut' => now(),
                    'statut' => 'en_cours',
                    'commentaire' => 'Prise en charge automatique (routage auto).',
                ]);

                $this->recordHistorique($locked, $old, $locked->statut, $user->id, 'Prise en charge automatique (routage auto)');

                $locked->refresh();
                $locked->ensureInterventionPhases($user->id);
                $this->syncInterventionTechnicienForRole($locked, $user);
            }

            return ['ok' => true, 'demande' => $locked];
        });

        if (! $outcome['ok']) {
            return response()->json(['message' => $outcome['message']], $outcome['code']);
        }

        /** @var Demande $claimed */
        $claimed = $outcome['demande'];

        $this->syncDefaultMessengerParticipants($claimed);

        $claimed->load(['demandeType', 'client', 'vehicule', 'chronotachygraphe', 'creator', 'assignedUser']);

        $this->clearDemandeNotifications($claimed);
        $this->createNotification($user, 'assignment', $claimed, $user);
        $this->notifyRole('admin', 'demande_claimed', $claimed, $user);
        $this->notifyRole('adv', 'demande_claimed', $claimed, $user);

        return new DemandeResource($claimed->fresh());
    }

    /**
     * Auto-routage : identifiants des demandes réclamables par le rôle de l'utilisateur
     * (non encore verrouillées). Vide si le routage automatique est désactivé.
     *
     * @return list<int>
     */
    private function autoRoutingClaimableDemandeIds(User $user): array
    {
        if (! AppSetting::autoRoutingEnabled()) {
            return [];
        }

        $role = strtolower((string) $user->role);
        if (! in_array($role, ['installateur', 'verificateur', 'rts', 'sous_rts'], true)) {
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
                ->filter(fn (Demande $d) => $d->isClaimableByRole($role))
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        });
    }

    private function applyTechnicianAssignment(Demande $demande, User $assignee, User $actor): void
    {
        $oldStatut = $demande->statut;
        $demande->assigned_to = $assignee->id;
        $this->setAssignmentRoleConstraint($demande, null);
        $demande->signalement_reaffectation_at = null;
        $demande->signalement_reaffectation_par = null;
        $demande->signalement_reaffectation_motif = null;

        if (in_array($demande->statut, ['brouillon', 'en_attente_affectation'], true)) {
            $demande->statut = 'en_cours';
            if (! $demande->date_debut_traitement) {
                $demande->date_debut_traitement = now();
            }
        } elseif ($demande->statut === 'terminee_technicien' && $assignee->role === 'verificateur') {
            /* Installation + VAI : après l’installateur, réaffectation au vérificateur → reprise du traitement */
            $demande->statut = 'en_cours';
        }

        $demande->save();

        WorkflowAffectation::query()->create([
            'demande_id' => $demande->id,
            'etape' => 'assignation',
            'role_cible' => $assignee->role,
            'assigne_a' => $assignee->id,
            'assigne_par' => $actor->id,
            'date_debut' => now(),
            'statut' => 'en_cours',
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
    private function syncInterventionTechnicienForRole(Demande $demande, User $assignee): void
    {
        $types = match (strtolower((string) $assignee->role)) {
            'installateur' => ['installation'],
            'verificateur' => ['vai', 'vp'],
            default => [],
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
    public function declinerAffectationTechnicien(Request $request, Demande $demande): DemandeResource|\Illuminate\Http\JsonResponse
    {
        $this->authorize('declinerAffectationTechnicien', $demande);

        $data = $request->validate([
            'motif' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($demande, $request, $data): void {
            $old = $demande->statut;
            $userId = $request->user()->id;

            $open = WorkflowAffectation::query()
                ->where('demande_id', $demande->id)
                ->where('statut', 'en_cours')
                ->get();

            foreach ($open as $wf) {
                $prefix = trim((string) ($wf->commentaire ?? ''));
                $note = 'Annulé : technicien a libéré la demande (réaffectation ADV).';
                $wf->update([
                    'statut' => 'annulee',
                    'date_fin' => now(),
                    'commentaire' => $prefix !== '' ? $prefix."\n".$note : $note,
                ]);
            }

            Intervention::query()->where('demande_id', $demande->id)->delete();

            $motif = isset($data['motif']) ? trim($data['motif']) : null;
            $motif = $motif !== '' ? $motif : null;

            $demande->assigned_to = null;
            $demande->statut = 'en_attente_affectation';
            $demande->current_phase = 1;
            $this->setAssignmentRoleConstraint($demande, strtolower((string) ($request->user()->role ?? '')));
            $demande->signalement_reaffectation_at = now();
            $demande->signalement_reaffectation_par = $userId;
            $demande->signalement_reaffectation_motif = $motif;
            $demande->save();

            $this->recordHistorique(
                $demande,
                $old,
                $demande->statut,
                $userId,
                'Refus de prise en charge par le technicien — signalement ADV / administrateur pour réaffectation.'
                .($motif ? ' Motif : '.$motif : '')
            );
        });

        $this->syncDefaultMessengerParticipants($demande->fresh());

        $demande->load(['demandeType', 'client', 'vehicule', 'chronotachygraphe', 'creator', 'assignedUser']);

        return new DemandeResource($demande->fresh());
    }

    /**
     * ADV / administrateur : annule l'affectation en cours pour permettre une nouvelle affectation du même rôle.
     */
    public function annulerAffectationManager(Request $request, Demande $demande): DemandeResource|\Illuminate\Http\JsonResponse
    {
        $this->authorize('annulerAffectationManager', $demande);

        $data = $request->validate([
            'motif' => ['nullable', 'string', 'max:2000'],
        ]);

        $demande->loadMissing('assignedUser');
        $assigneeRole = strtolower((string) ($demande->assignedUser?->role ?? ''));
        $wouldResetInterventions = $demande->statut === 'en_cours'
            && in_array($assigneeRole, ['installateur', 'verificateur'], true);

        // Verrou : si le technicien a déjà enregistré des données d'intervention,
        // l'annulation d'affectation est refusée pour ne jamais détruire ces saisies.
        if ($wouldResetInterventions && $this->demandeHasRecordedInterventionSaisies($demande)) {
            return response()->json([
                'message' => "Annulation impossible : le technicien a déjà enregistré des données d'intervention "
                    .'sur cette demande (contrôles, essais, photos ou questionnaire). '
                    .'Une réaffectation les supprimerait définitivement.',
            ], 422);
        }

        DB::transaction(function () use ($demande, $request, $data): void {
            $old = $demande->statut;
            $userId = $request->user()->id;
            $demande->loadMissing('assignedUser');
            $assigneeRole = strtolower((string) ($demande->assignedUser?->role ?? ''));

            $open = WorkflowAffectation::query()
                ->where('demande_id', $demande->id)
                ->where('statut', 'en_cours')
                ->get();

            foreach ($open as $wf) {
                $prefix = trim((string) ($wf->commentaire ?? ''));
                $note = "Annulée par ADV/administrateur : réaffectation à un autre technicien.";
                $wf->update([
                    'statut' => 'annulee',
                    'date_fin' => now(),
                    'commentaire' => $prefix !== '' ? $prefix."\n".$note : $note,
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
            $demande->signalement_reaffectation_at = null;
            $demande->signalement_reaffectation_par = null;
            $demande->signalement_reaffectation_motif = null;
            $demande->save();

            $this->recordHistorique(
                $demande,
                $old,
                $demande->statut,
                $userId,
                'Annulation de l’affectation par ADV/administrateur pour réaffectation.'
                .($resetInterventions ? ' Les saisies d’intervention en cours ont été supprimées.' : '')
                .($motif ? ' Motif : '.$motif : '')
            );
        });

        $this->syncDefaultMessengerParticipants($demande->fresh());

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
    public function changeType(Request $request, Demande $demande): DemandeResource|\Illuminate\Http\JsonResponse
    {
        /** @var User|null $actor */
        $actor = $request->user();
        if (! $actor || ! $actor->hasRole('admin')) {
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
        $createdSameDay = (bool) ($demande->date_demande?->isSameDay(now())
            ?? $demande->created_at?->isSameDay(now()));
        $hasAnyValidee = Demande::query()->where('statut', 'validee')->exists();

        if (! $createdSameDay && $hasAnyValidee) {
            return response()->json([
                'message' => 'Le type d\'une demande ne peut être changé que le jour de sa création (même jour), sauf si aucune demande n\'a encore été validée.',
            ], 422);
        }

        // Codes prestation correspondant au nouveau type
        $newCodes = match ($newType->code) {
            'installation' => ['installation', 'vai'],
            'vp' => ['vp'],
            default => [$newType->code],
        };

        // Notification admin/ADV : un type changé sur une demande déjà validée régénère les numéros
        // (certificat / fiche), le client doit être contacté pour récupérer le nouveau certificat.
        $wasAlreadyValidee = (string) $demande->statut === 'validee';

        DB::transaction(function () use ($demande, $newType, $newCodes, $actor, $wasAlreadyValidee): void {
            $oldTypeCode = $demande->demandeType?->code ?? '—';
            $oldTypeKey = strtolower(trim((string) $oldTypeCode));
            $newTypeKey = strtolower(trim((string) $newType->code));
            $oldNumeroCertificat = $demande->numero_certificat;
            $oldNumeroFiche = $demande->numero_fiche_intervention;

            // 1) Mettre à jour type_demande_id
            $demande->type_demande_id = $newType->id;

            // 2) Mettre à jour wizard_metadata.prestation_codes
            $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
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
            $numerosParType = is_array($meta['numeros_par_type'] ?? null) ? $meta['numeros_par_type'] : [];
            $numerosParType[$oldTypeKey] = [
                'certificat' => $oldNumeroCertificat,
                'fiche_intervention' => $oldNumeroFiche,
            ];
            $meta['numeros_par_type'] = $numerosParType;
            $demande->wizard_metadata = $meta;

            // 2b) Recompasser les numéros du type quitté : réaffecter le numéro libéré au plus petit
            //     numéro encore en utilisation supérieur à lui (cascader), afin de ne jamais laisser
            //     de trou dans la séquence du type quitté.
            $yearDemande = (int) ($demande->date_demande?->format('Y') ?: now()->format('Y'));
            $oldBucket = $oldTypeKey === 'vp' ? 'vp_seul' : 'vai_et_installation';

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
            $storedNew = is_array($numerosParType[$newTypeKey] ?? null) ? $numerosParType[$newTypeKey] : [];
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
                    'old_type_code' => $oldTypeCode,
                    'new_type_code' => $newType->code,
                    'old_numero_certificat' => $oldNumeroCertificat,
                    'new_numero_certificat' => $demande->numero_certificat,
                    'old_numero_fiche_intervention' => $oldNumeroFiche,
                    'new_numero_fiche_intervention' => $demande->numero_fiche_intervention,
                    'changed_at' => now()->toIso8601String(),
                    'treated' => false,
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
    public function typeChangeNotifications(Request $request): JsonResponse
    {
        $user = $request->user();

        if (empty($user) || ! $user->hasRole(['admin', 'dv'])) {
            return response()->json(['message' => 'Accès réservé aux administrateurs / ADV.'], 403);
        }

        $demandes = Demande::query()
            ->where('statut', 'validee')
            ->where(function (Builder $q) {
                $q->where('wizard_metadata->type_change_notification', '!=', null)
                    ->where('wizard_metadata->type_change_notification->treated', false);
            })
            ->with(['client', 'demandeType'])
            ->orderByDesc('updated_at')
            ->get();

        $items = $demandes->map(fn (Demande $d): array => [
            'id' => $d->id,
            'numero_demande' => $d->numero_demande,
            'statut' => $d->statut,
            'client' => $d->client ? [
                'nom' => $d->client->nom,
                'telephone' => $d->client->telephone,
                'email' => $d->client->email,
            ] : null,
            'demande_type' => $d->demandeType ? [
                'code' => $d->demandeType->code,
                'libelle' => $d->demandeType->libelle,
            ] : null,
            'type_change_notification' => $d->wizard_metadata['type_change_notification'] ?? null,
        ])->values();

        return response()->json([
            'data' => $items,
            'count' => $items->count(),
        ]);
    }

    /**
     * Marque une notification de changement de type comme traitée (le client a été recontacté).
     */
    public function markTypeChangeNotificationTreated(Request $request, Demande $demande): JsonResponse
    {
        $user = $request->user();

        if (empty($user) || ! $user->hasRole(['admin', 'dv'])) {
            return response()->json(['message' => 'Accès réservé aux administrateurs / ADV.'], 403);
        }

        $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
        if (isset($meta['type_change_notification']) && is_array($meta['type_change_notification'])) {
            $meta['type_change_notification']['treated'] = true;
            $demande->wizard_metadata = $meta;
            $demande->save();
        }

        return response()->json(['message' => 'Notification marquée comme traitée.']);
    }

    /**
     * Restaure le numéro de document déjà porté par cette même demande s'il est libre, sinon null
     * (régénération). Garantit qu'un numéro alloué n'est jamais perdu lors d'un aller-retour de type.
     */
    private function numeroRestaurablePour(string $column, mixed $stored, int $demandeId): ?string
    {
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
    private function ensureInterventionsForNewType(Demande $demande, array $codes, int $userId): void
    {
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
                    'demande_id' => $demande->id,
                    'phase' => $phase,
                    'type_intervention' => $typeIntervention,
                    'technicien_id' => $technicienId,
                    'date_intervention' => now()->toDateString(),
                    'created_by' => $userId,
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
        $freed = (int) ($isCert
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
            ->filter(fn (Demande $d) => $d->prestationBucket() === $prestationBucket)
            ->map(fn (Demande $d) => [
                'id' => $d->id,
                'seq' => (int) ($isCert
                    ? DocumentNumeroSequenceService::sequenceFromCertificatStyleNumero((string) $d->{$column}, $year)
                    : DocumentNumeroSequenceService::sequenceFromRapportStyleNumero((string) $d->{$column}, $year)),
            ])
            ->filter(fn (array $r) => $r['seq'] > $freed)
            ->sortBy('seq')
            ->values();

        if ($candidates->isEmpty()) {
            // Aucun numéro supérieur en utilisation : rien à réaffecter.
            // Ajuster le last_num pour que le prochain reprenne juste au-dessus du max en utilisation.
            $maxInUse = Demande::query()
                ->where($column, '!=', '')
                ->whereNotNull($column)
                ->get()
                ->filter(fn (Demande $d) => $d->prestationBucket() === $prestationBucket)
                ->map(fn (Demande $d) => (int) ($isCert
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
            $yearAn = $year;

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
    private function demandeHasRecordedInterventionSaisies(Demande $demande): bool
    {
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

    private function generateNextOrdreService(): string
    {
        $year = (int) now()->format('Y');
        $next = \App\Services\DocumentNumeroSequenceService::allocateNext(
            \App\Services\DocumentNumeroSequenceService::TYPE_ORDRE_SERVICE,
            $year,
        );

        return sprintf('%04d/%d', $next, $year);
    }

    public function soumettreRts(Request $request, Demande $demande): DemandeResource
    {
        $this->authorize('submitToRts', $demande);

        $old = $demande->statut;
        $demande->statut = 'en_attente_validation_rts';
        $demande->save();

        $this->recordHistorique($demande, $old, $demande->statut, $request->user()->id, 'Soumission au RTC');

        $this->notifyRole('rts', 'submitted_to_rts', $demande);

        $this->syncDefaultMessengerParticipants($demande);

        $demande->load(['demandeType', 'client', 'vehicule', 'chronotachygraphe', 'creator', 'assignedUser']);

        return new DemandeResource($demande->fresh());
    }

    public function valider(Request $request, Demande $demande): DemandeResource
    {
        $this->authorize('validateRts', $demande);

        $demande->markAsValideeByRts($request->user()->id, 'Validation RTC');

        $this->clearDemandeNotifications($demande);
        $this->notifyUser($demande->creator, 'validated', $demande);
        $this->notifyUser($demande->assignedUser, 'validated', $demande);

        $this->syncDefaultMessengerParticipants($demande);

        $demande->load(['demandeType', 'client', 'vehicule', 'chronotachygraphe', 'creator', 'assignedUser']);

        return new DemandeResource($demande->fresh());
    }

    public function rejeter(Request $request, Demande $demande): DemandeResource|\Illuminate\Http\JsonResponse
    {
        $this->authorize('rejectRts', $demande);

        $data = $request->validate([
            'description' => ['required', 'string'],
            'cause_id' => ['nullable', 'exists:causes_rejet,id'],
            'commentaire_rejeteur' => ['nullable', 'string'],
            'peut_etre_ressoumis' => ['sometimes', 'boolean'],
        ]);

        $old = $demande->statut;
        $demande->statut = 'rejetee';
        $demande->rejet_categorie = 'non_conforme';
        $demande->save();

        RejetDemande::query()->create([
            'demande_id' => $demande->id,
            'workflow_affectation_id' => null,
            'cause_id' => $data['cause_id'] ?? null,
            'description' => $data['description'],
            'commentaire_rejeteur' => $data['commentaire_rejeteur'] ?? null,
            'peut_etre_ressoumis' => $data['peut_etre_ressoumis'] ?? false,
            'rejete_par' => $request->user()->id,
        ]);

        $this->recordHistorique($demande, $old, $demande->statut, $request->user()->id, 'Rejet RTC');

        $this->clearDemandeNotifications($demande);
        $this->notifyUser($demande->creator, 'rejected', $demande);
        $this->notifyUser($demande->assignedUser, 'rejected', $demande);

        $this->syncDefaultMessengerParticipants($demande);

        $demande->load(['demandeType', 'client', 'vehicule', 'chronotachygraphe', 'creator', 'assignedUser']);

        return new DemandeResource($demande->fresh());
    }

    public function reaffecter(Request $request, Demande $demande): DemandeResource|\Illuminate\Http\JsonResponse
    {
        $this->authorize('reaffecterApresRejet', $demande);

        $data = $request->validate([
            'assigned_to' => ['nullable', 'exists:users,id'],
        ]);

        $old = $demande->statut;
        $demande->statut = 'en_attente_affectation';
        $demande->rejet_categorie = null;
        if (! empty($data['assigned_to'])) {
            $assignee = User::query()->findOrFail($data['assigned_to']);
            if (! $assignee->active) {
                return response()->json(['message' => 'Utilisateur inactif.'], 422);
            }
            $demande->assigned_to = $assignee->id;
            $demande->statut = 'en_cours';
        }
        $demande->save();

        $this->recordHistorique($demande, $old, $demande->statut, $request->user()->id, 'Réaffectation après rejet');

        if (! empty($data['assigned_to'])) {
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
    private function chronotachygraphePayloadIsComplete(?array $c): bool
    {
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

    private function assignmentRoleConstraint(Demande $demande): ?string
    {
        $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
        $role = strtolower(trim((string) ($meta['reaffect_role_cible'] ?? '')));

        return in_array($role, ['installateur', 'verificateur', 'rts', 'sous_rts'], true) ? $role : null;
    }

    private function setAssignmentRoleConstraint(Demande $demande, ?string $role): void
    {
        $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
        $normalized = strtolower(trim((string) ($role ?? '')));
        if (in_array($normalized, ['installateur', 'verificateur', 'rts', 'sous_rts'], true)) {
            $meta['reaffect_role_cible'] = $normalized;
        } else {
            unset($meta['reaffect_role_cible']);
        }

        $demande->wizard_metadata = $meta === [] ? null : $meta;
    }

    private function recordHistorique(Demande $demande, ?string $ancien, string $nouveau, int $userId, ?string $commentaire): void
    {
        HistoriqueDemande::query()->create([
            'demande_id' => $demande->id,
            'ancien_statut' => $ancien,
            'nouveau_statut' => $nouveau,
            'utilisateur_id' => $userId,
            'commentaire' => $commentaire,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function captureAdministrativeDemandSnapshot(Demande $demande): array
    {
        $demande->loadMissing(['client', 'vehicule', 'chronotachygraphe']);

        $meta = is_array($demande->wizard_metadata) ? $demande->wizard_metadata : [];
        $clientMeta = is_array($meta['client'] ?? null) ? $meta['client'] : [];
        $vehiculeMeta = is_array($meta['vehicule'] ?? null) ? $meta['vehicule'] : [];
        $chronoMeta = is_array($meta['chronotachygraphe'] ?? null) ? $meta['chronotachygraphe'] : [];

        return [
            'demande.numero_demande' => $this->historyValueToString($demande->numero_demande ?? null),
            'demande.numero_ordre_service' => $this->historyValueToString($demande->numero_ordre_service ?? null),
            'demande.type_demande_id' => $this->historyValueToString($demande->type_demande_id ?? null),
            'demande.assigned_to' => $this->historyValueToString($demande->assigned_to ?? null),
            'client.nom' => $this->historyValueToString($demande->client?->nom ?? ($clientMeta['nom'] ?? null)),
            'client.cin' => $this->historyValueToString($demande->client?->cin ?? ($clientMeta['cin'] ?? null)),
            'client.adresse' => $this->historyValueToString($demande->client?->adresse ?? ($clientMeta['adresse'] ?? null)),
            'client.telephone' => $this->historyValueToString($demande->client?->telephone ?? ($clientMeta['telephone'] ?? null)),
            'client.email' => $this->historyValueToString($demande->client?->email ?? ($clientMeta['email'] ?? null)),
            'vehicule.immatriculation' => $this->historyValueToString($demande->vehicule?->immatriculation ?? ($vehiculeMeta['immatriculation'] ?? null)),
            'vehicule.numero_chassis' => $this->historyValueToString($demande->vehicule?->numero_chassis ?? ($vehiculeMeta['numero_chassis'] ?? null)),
            'vehicule.marque' => $this->historyValueToString($demande->vehicule?->marque ?? ($vehiculeMeta['marque'] ?? null)),
            'vehicule.proprietaire' => $this->historyValueToString($demande->vehicule?->proprietaire ?? ($vehiculeMeta['proprietaire'] ?? null)),
            'vehicule.type_vehicule' => $this->historyValueToString($demande->vehicule?->type_vehicule ?? ($vehiculeMeta['type_vehicule'] ?? null)),
            'vehicule.date_mec' => $this->historyValueToString($demande->vehicule?->date_mec?->format('Y-m-d') ?? ($vehiculeMeta['date_mec'] ?? null)),
            'vehicule.kilometrage_actuel' => $this->historyValueToString($demande->vehicule?->kilometrage_actuel ?? ($vehiculeMeta['kilometrage_actuel'] ?? null)),
            'chronotachygraphe.marque' => $this->historyValueToString($demande->chronotachygraphe?->marque ?? ($chronoMeta['marque'] ?? null)),
            'chronotachygraphe.type_modele' => $this->historyValueToString($demande->chronotachygraphe?->type_modele ?? ($chronoMeta['type_modele'] ?? $chronoMeta['type'] ?? null)),
            'chronotachygraphe.numero_serie' => $this->historyValueToString($demande->chronotachygraphe?->numero_serie ?? ($chronoMeta['numero_serie'] ?? null)),
            'chronotachygraphe.numero_homologation' => $this->historyValueToString($demande->chronotachygraphe?->numero_homologation ?? ($chronoMeta['numero_homologation'] ?? null)),
            'chronotachygraphe.v_max' => $this->historyValueToString($demande->chronotachygraphe?->v_max ?? ($chronoMeta['v_max'] ?? null)),
            'chronotachygraphe.voltage' => $this->historyValueToString($demande->chronotachygraphe?->voltage ?? ($chronoMeta['voltage'] ?? null)),
            'wizard_metadata.conflit_interet' => $this->historyValueToString($meta['conflit_interet'] ?? null),
            'wizard_metadata.distance_parcourue' => $this->historyValueToString($meta['distance_parcourue'] ?? null),
        ];
    }

    /**
     * @param  array<string, string>  $before
     * @param  array<string, string>  $after
     * @return array<string, array{old: string, new: string}>
     */
    private function diffFlatSnapshots(array $before, array $after): array
    {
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
    private function recordAdministrativeDemandHistory(Demande $demande, Request $request, array $changes): void
    {
        $parts = [];
        foreach ($changes as $field => $change) {
            $parts[] = $field.': '.$this->historyValueToString($change['old']).' -> '.$this->historyValueToString($change['new']);
        }

        $commentaire = sprintf(
            'Correction admin demande #%d: %s',
            (int) $demande->id,
            implode('; ', $parts),
        );

        if (strlen($commentaire) > 60000) {
            $commentaire = substr($commentaire, 0, 59980).'...';
        }

        HistoriqueDemande::query()->create([
            'demande_id' => $demande->id,
            'ancien_statut' => null,
            'nouveau_statut' => null,
            'utilisateur_id' => $request->user()?->id,
            'commentaire' => $commentaire,
        ]);
    }

    private function historyValueToString(mixed $value): string
    {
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
    private function generateUniqueNumero(): string
    {
        $year = (int) now()->year;
        $seq = $this->allocateNextDemandeSequence($year);

        return sprintf('%04d/%d', $seq, $year);
    }

    private function allocateNextDemandeSequence(int $year): int
    {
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
            $next = max((int) $row->last_num, $dbMax) + 1;

            DB::table('demande_numero_sequences')
                ->where('annee', $year)
                ->update([
                    'last_num' => $next,
                    'updated_at' => now(),
                ]);

            return $next;
        });
    }

    private function syncDefaultMessengerParticipants(Demande $demande): void
    {
        app(DemandeDefaultConversationSyncService::class)->syncForDemande($demande);
    }

    /**
     * DomPDF ne gère pas le bidi arabe : ar-php façonne toute la phrase (nom latin inclus) en ordre visuel LTR.
     * Afficher avec direction:ltr + text-align:right et police Amiri (ArabicPdf).
     */
    private function shapeArabicForPdf(string $text, int $maxChars = 400): string
    {
        if (trim($text) === '') {
            return '';
        }

        try {
            $arabic = new Arabic();

            return $arabic->utf8Glyphs($text, $maxChars, false, false);
        } catch (\Throwable $e) {
            \Log::warning('ar-php utf8Glyphs: '.$e->getMessage());

            return $text;
        }
    }

    private function formatDemandeLabel(Demande $demande): string
    {
        $demande->loadMissing(['demandeType', 'vehicule']);
        $type = $demande->demandeType?->libelle ?? 'Demande';
        $numero = $demande->numero_demande ?? '#'.$demande->id;

        return "{$type} n°{$numero}";
    }

    private function getProprietaire(Demande $demande): string
    {
        return $demande->vehicule?->proprietaire ?? 'inconnu';
    }

    private function buildNotificationMessage(string $type, Demande $demande, ?User $actor = null): string
    {
        $label = $this->formatDemandeLabel($demande);
        $proprietaire = $this->getProprietaire($demande);
        $actorName = $actor?->nom ?? 'un technicien';

        return match ($type) {
            'assignment' => "Nouvelle {$label} affectée à vous — Propriétaire {$proprietaire}",
            'submitted_to_rts' => "{$label} soumise pour validation RTC — Propriétaire {$proprietaire}",
            'validated' => "Votre {$label} a été validée par le RTC",
            'rejected' => "Votre {$label} a été rejetée par le RTC",
            'demande_completed' => "{$label} terminée par {$actorName} — Veuillez l'assigner",
            'demande_claimed' => "{$label} prise en charge par {$actorName} — Propriétaire {$proprietaire}",
            'new_demande' => "Nouvelle {$label} à traiter — Propriétaire {$proprietaire}",
            default => "{$label} — Propriétaire {$proprietaire}",
        };
    }

    private function createNotification(User $user, string $type, ?Demande $demande, ?User $actor = null): void
    {
        if (! $demande) {
            return;
        }

        UserNotification::create([
            'user_id' => $user->id,
            'type' => $type,
            'demande_id' => $demande->id,
            'message' => $this->buildNotificationMessage($type, $demande, $actor),
            'created_at' => now(),
        ]);
    }

    private function notifyRole(string $role, string $type, ?Demande $demande, ?User $actor = null): void
    {
        if (! $demande) {
            return;
        }

        User::query()->where('role', $role)->where('active', true)->each(function (User $user) use ($type, $demande, $actor) {
            $this->createNotification($user, $type, $demande, $actor);
        });
    }

    private function notifyUser(?User $user, string $type, ?Demande $demande, ?User $actor = null): void
    {
        if ($user && $demande) {
            $this->createNotification($user, $type, $demande, $actor);
        }
    }

    private function clearDemandeNotifications(Demande $demande): void
    {
        UserNotification::query()
            ->where('demande_id', $demande->id)
            ->delete();
    }
}
