<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DemandeResource;
use App\Models\Client;
use App\Models\Demande;
use App\Models\User;
use App\Models\Vehicule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class StatistiquesController extends Controller
{
    /** @var list<int>|null */
    private ?array $dashboardEligibleDemandeIds = null;

    /** @var list<string> */
    private const STATUTS = [
        'brouillon',
        'en_attente_affectation',
        'en_cours',
        'terminee_technicien',
        'en_attente_validation_rts',
        'validee',
        'rejetee',
        'annulee',
    ];

    public function dv(Request $request): JsonResponse
    {
        /* RTC / S-RTC : même tableau de bord que l'ADV (demande métier explicite). */
        if (! $request->user()->hasRole(['admin', 'dv', 'rts', 'sous_rts'])) {
            abort(403);
        }

        $parStatut = [];
        foreach (self::STATUTS as $s) {
            $parStatut[$s] = 0;
        }

        $counts = $this->dvDemandeQuery()
            ->selectRaw('statut, COUNT(*) as total')
            ->groupBy('statut')
            ->pluck('total', 'statut');

        foreach ($parStatut as $k => $_) {
            $parStatut[$k] = (int) ($counts[$k] ?? 0);
        }

        $totalDemandes = array_sum($parStatut);

        $enTraitement = $this->dvDemandeQuery()
            ->whereNotIn('statut', ['validee', 'rejetee', 'annulee'])
            ->count();

        $refusClientDemandes = $this->dvDemandeQuery()->whereRejetRefusClient()->count();
        $refusDemandes = $this->dvDemandeQuery()->whereRejetNonConforme()->count();
        $nonConformeDemandes = $this->dvDemandeQuery()->whereRejetNok()->count();

        $clientsTotal = Client::query()->count();
        $clientsAvecRefusClient = $this->dvDemandeQuery()
            ->whereRejetRefusClient()
            ->selectRaw('COUNT(DISTINCT client_id) as c')
            ->value('c');
        $clientsAvecRefusClient = (int) $clientsAvecRefusClient;

        $tauxClientsAvecRefusPct = $clientsTotal > 0
            ? round(100 * $clientsAvecRefusClient / $clientsTotal, 1)
            : null;

        $tauxRefusClientSurDemandesPct = $totalDemandes > 0
            ? round(100 * $refusClientDemandes / $totalDemandes, 1)
            : null;

        $bucketsPrestation = [
            'vp' => 0,
            'installation_vai' => 0,
        ];

        $this->dvDemandeQuery()
            ->select(['id', 'wizard_metadata', 'type_demande_id'])
            ->with(['demandeType:id,code'])
            ->chunkById(500, function ($demandes) use (&$bucketsPrestation): void {
                foreach ($demandes as $demande) {
                    $k = $demande->dashboardPrestationKey();
                    if ($k !== null) {
                        $bucketsPrestation[$k]++;
                    }
                }
            });

        $debutMois = now()->startOfMonth();
        $demandesMoisCourant = $this->dvDemandeQuery()
            ->where('created_at', '>=', $debutMois)
            ->count();

        $driver = DB::connection()->getDriverName();
        $dateExpr = $driver === 'sqlite' ? "strftime('%Y-%m-%d', created_at)" : 'DATE(created_at)';

        $moisFiltre = $request->query('mois'); // format YYYY-MM ou null
        $evolutionQuery = $this->dvDemandeQuery();

        if ($moisFiltre && preg_match('/^\d{4}-\d{2}$/', $moisFiltre)) {
            [$annee, $mois] = explode('-', $moisFiltre);
            $startDate = \Carbon\Carbon::createFromDate((int) $annee, (int) $mois, 1)->startOfMonth();
            $endDate = (clone $startDate)->endOfMonth();
            $evolutionQuery->whereBetween('created_at', [$startDate, $endDate]);
        } else {
            $from = now()->subDays(30)->startOfDay();
            $evolutionQuery->where('created_at', '>=', $from);
        }

        $evolutionRaw = $evolutionQuery
            ->selectRaw($dateExpr.' as day, COUNT(*) as total')
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->pluck('total', 'day');

        // Générer la liste complète des jours pour un graphique continu et sans trou
        $evolution = [];
        if ($moisFiltre && preg_match('/^\d{4}-\d{2}$/', $moisFiltre)) {
            [$annee, $mois] = explode('-', $moisFiltre);
            $cursor = \Carbon\Carbon::createFromDate((int) $annee, (int) $mois, 1)->startOfDay();
            $lastDay = (clone $cursor)->endOfMonth()->startOfDay();
            while ($cursor->lte($lastDay)) {
                $dayStr = $cursor->format('Y-m-d');
                $evolution[] = [
                    'date' => $dayStr,
                    'total' => (int) ($evolutionRaw[$dayStr] ?? 0),
                ];
                $cursor->addDay();
            }
        } else {
            $cursor = now()->subDays(29)->startOfDay();
            $today = now()->startOfDay();
            while ($cursor->lte($today)) {
                $dayStr = $cursor->format('Y-m-d');
                $evolution[] = [
                    'date' => $dayStr,
                    'total' => (int) ($evolutionRaw[$dayStr] ?? 0),
                ];
                $cursor->addDay();
            }
        }

        $premiereDemandeDate = $this->dvDemandeQuery()
            ->orderBy('created_at')
            ->value('created_at');
        $premiereDemandeDateStr = $premiereDemandeDate
            ? \Carbon\Carbon::parse($premiereDemandeDate)->format('Y-m')
            : now()->format('Y-m');

        $dernieres = $this->dvDemandeQuery()
            ->with(['demandeType', 'client', 'vehicule', 'assignedUser'])
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return response()->json([
            'par_statut' => $parStatut,
            'en_cours_agrege' => $parStatut['en_cours'] + $parStatut['en_attente_affectation'],
            'totaux' => [
                'demandes' => $totalDemandes,
                'validees' => $parStatut['validee'],
                'en_traitement' => $enTraitement,
                'rejetees' => $parStatut['rejetee'],
                'annulees' => $parStatut['annulee'],
                'brouillons' => $parStatut['brouillon'],
            ],
            'prestations' => $bucketsPrestation,
            'rejets' => [
                'refus_client' => $refusClientDemandes,
                // "Refus" dashboard bucket (backend non_conforme/rejet_categorie=non_conforme)
                'refus' => $refusDemandes,
                'non_conforme' => $refusDemandes,
                // "Non conforme" (NOK) bucket (rejet_categorie=nok)
                'nok' => $nonConformeDemandes,
            ],
            'clients' => [
                'total' => $clientsTotal,
                'avec_refus_client' => $clientsAvecRefusClient,
                'taux_clients_avec_refus_pct' => $tauxClientsAvecRefusPct,
            ],
            'indicateurs' => [
                'taux_refus_client_sur_demandes_pct' => $tauxRefusClientSurDemandesPct,
                'taux_satisfaction_client_estime_pct' => $tauxClientsAvecRefusPct !== null
                    ? round(max(0, 100 - $tauxClientsAvecRefusPct), 1)
                    : null,
            ],
            'roles' => [
                'installateur' => $this->tauxReussiteTechniciens('installateur'),
                'verificateur' => $this->tauxReussiteTechniciens('verificateur'),
            ],
            'activite' => [
                'demandes_mois_courant' => $demandesMoisCourant,
            ],
            'premiere_demande_date' => $premiereDemandeDateStr,
            'evolution_30j' => $evolution,
            'dernieres' => DemandeResource::collection($dernieres),
        ]);
    }

    /**
     * @return array{validees: int, rejets: int, total_terminal: int, taux_pct: float|null}
     */
    private function tauxReussiteTechniciens(string $role): array
    {
        $ids = User::query()->where('role', $role)->pluck('id');
        if ($ids->isEmpty()) {
            return [
                'validees' => 0,
                'rejets' => 0,
                'total_terminal' => 0,
                'taux_pct' => null,
            ];
        }

        $validees = $this->dvDemandeQuery()
            ->whereIn('assigned_to', $ids)
            ->where('statut', 'validee')
            ->count();

        $rejets = $this->dvDemandeQuery()
            ->whereIn('assigned_to', $ids)
            ->where('statut', 'rejetee')
            ->count();

        $totalTerminal = $validees + $rejets;

        return [
            'validees' => $validees,
            'rejets' => $rejets,
            'total_terminal' => $totalTerminal,
            'taux_pct' => $totalTerminal > 0 ? round(100 * $validees / $totalTerminal, 1) : null,
        ];
    }

    public function admin(Request $request): JsonResponse
    {
        if (! $request->user()->hasRole('admin')) {
            abort(403);
        }

        if (DB::connection()->getDriverName() === 'sqlite') {
            $demandesParMois = Demande::query()
                ->selectRaw("strftime('%Y-%m', created_at) as mois, COUNT(*) as total")
                ->where('created_at', '>=', now()->subMonths(12))
                ->groupBy('mois')
                ->orderBy('mois')
                ->get();
        } else {
            $demandesParMois = Demande::query()
                ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as mois, COUNT(*) as total")
                ->where('created_at', '>=', now()->subMonths(12))
                ->groupBy('mois')
                ->orderBy('mois')
                ->get();
        }

        return response()->json([
            'utilisateurs' => User::query()->count(),
            'clients' => Client::query()->count(),
            'vehicules' => Vehicule::query()->count(),
            'demandes_par_mois' => $demandesParMois->map(fn ($row) => [
                'mois' => $row->mois,
                'total' => (int) $row->total,
            ]),
        ]);
    }

    public function technicien(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user->hasRole(['installateur', 'verificateur'])) {
            abort(403);
        }

        $demandes = Demande::query()
            ->with(['demandeType', 'client', 'vehicule'])
            ->where('assigned_to', $user->id)
            ->whereIn('statut', ['en_attente_affectation', 'en_cours', 'terminee_technicien'])
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return response()->json([
            'total' => $demandes->count(),
            'demandes' => DemandeResource::collection($demandes),
        ]);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<Demande>
     */
    private function dvDemandeQuery()
    {
        $ids = $this->dashboardEligibleDemandeIds();
        $query = Demande::query();
        if ($ids === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('id', $ids);
    }

    /**
     * @return list<int>
     */
    private function dashboardEligibleDemandeIds(): array
    {
        if ($this->dashboardEligibleDemandeIds !== null) {
            return $this->dashboardEligibleDemandeIds;
        }

        return $this->dashboardEligibleDemandeIds = Cache::remember('dashboard_eligible_demande_ids', 30, function (): array {
            $ids = [];
            Demande::query()
                ->select(['id', 'wizard_metadata', 'type_demande_id'])
                ->with(['demandeType:id,code'])
                ->chunkById(500, function ($demandes) use (&$ids): void {
                    foreach ($demandes as $demande) {
                        if ($demande->isEligibleForDashboard()) {
                            $ids[] = $demande->id;
                        }
                    }
                });

            return $ids;
        });
    }

    public function rts(Request $request): JsonResponse
    {
        if (! $request->user()->hasRole(['admin', 'rts', 'sous_rts'])) {
            abort(403);
        }

        $demandes = Demande::query()
            ->with(['demandeType', 'client', 'vehicule', 'assignedUser'])
            ->where('statut', 'en_attente_validation_rts')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return response()->json([
            'total' => $demandes->count(),
            'demandes' => DemandeResource::collection($demandes),
        ]);
    }

    /**
     * Statistiques de delais : temps moyen par etape, rejets par cause,
     * classement des techniciens.
     */
    public function delais(Request $request): JsonResponse
    {
        if (! $request->user()->hasRole(['admin', 'dv', 'rts', 'sous_rts'])) {
            abort(403);
        }

        $demandes = Demande::query()
            ->select(['id', 'created_at', 'date_debut_traitement', 'date_fin_traitement', 'assigned_to', 'statut', 'rejet_categorie'])
            ->get();

        $moyenne = static function (array $vals): ?float {
            $vals = array_values(array_filter($vals, static fn ($v) => $v !== null));

            return count($vals) > 0 ? round(array_sum($vals) / count($vals), 1) : null;
        };
        $heures = static function ($debut, $fin): ?float {
            if (! $debut || ! $fin || ! $fin->gt($debut)) {
                return null;
            }

            return $debut->diffInMinutes($fin) / 60;
        };

        $creationAffectation = [];
        $traitement = [];
        $total = [];
        foreach ($demandes as $d) {
            $creationAffectation[] = $heures($d->created_at, $d->date_debut_traitement);
            $traitement[] = $heures($d->date_debut_traitement, $d->date_fin_traitement);
            $total[] = $heures($d->created_at, $d->date_fin_traitement);
        }

        $rejetsParCause = DB::table('rejets_demande as r')
            ->leftJoin('causes_rejet as c', 'c.id', '=', 'r.cause_id')
            ->selectRaw("COALESCE(c.libelle, 'Sans cause') as cause, COUNT(*) as total")
            ->groupBy('cause')
            ->orderByDesc('total')
            ->limit(10)
            ->get()
            ->map(fn ($row) => ['cause' => (string) $row->cause, 'total' => (int) $row->total])
            ->all();

        $rejetsParCategorie = Demande::query()
            ->where('statut', 'rejetee')
            ->selectRaw("COALESCE(rejet_categorie, 'non_conforme') as categorie, COUNT(*) as total")
            ->groupBy('categorie')
            ->get()
            ->map(fn ($row) => ['categorie' => (string) $row->categorie, 'total' => (int) $row->total])
            ->all();

        $techniciens = User::query()
            ->whereIn('role', ['installateur', 'verificateur'])
            ->get(['id', 'nom', 'role'])
            ->map(function (User $u) use ($demandes): array {
                $mine = $demandes->where('assigned_to', $u->id);
                $durees = $mine->map(function (Demande $d): ?float {
                    if (! $d->date_debut_traitement || ! $d->date_fin_traitement || ! $d->date_fin_traitement->gt($d->date_debut_traitement)) {
                        return null;
                    }

                    return $d->date_debut_traitement->diffInMinutes($d->date_fin_traitement) / 60;
                })->filter(fn ($v) => $v !== null)->values()->all();

                return [
                    'id' => $u->id,
                    'nom' => $u->nom,
                    'role' => $u->role,
                    'total' => $mine->count(),
                    'validees' => $mine->where('statut', 'validee')->count(),
                    'rejets' => $mine->where('statut', 'rejetee')->count(),
                    'duree_moyenne_h' => count($durees) > 0 ? round(array_sum($durees) / count($durees), 1) : null,
                ];
            })
            ->sortByDesc('validees')
            ->values()
            ->all();

        return response()->json([
            'etapes' => [
                'creation_affectation_h' => $moyenne($creationAffectation),
                'traitement_h' => $moyenne($traitement),
                'total_h' => $moyenne($total),
            ],
            'rejets_par_cause' => $rejetsParCause,
            'rejets_par_categorie' => $rejetsParCategorie,
            'techniciens' => $techniciens,
        ]);
    }
}
