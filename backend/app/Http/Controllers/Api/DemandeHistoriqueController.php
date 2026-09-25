<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DemandeResource;
use App\Models\Demande;
use App\Models\HistoriqueDemande;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DemandeHistoriqueController extends Controller
{
    private const ALLOWED_EMAIL = 'a.elhaddad@uca.ac.ma';

    /** Critères acceptés par le sélecteur de la page « Historique demandes ». */
    public const CRITERES = [
        'auto',
        'id',
        'numero_demande',
        'numero_ordre_service',
        'numero_certificat',
        'numero_rapport_verification',
        'numero_fiche_intervention',
    ];

    /** Libellés renvoyés à l'interface pour les résultats multiples. */
    public const CRITERES_LABELS = [
        'id' => 'ID',
        'numero_demande' => 'N° demande',
        'numero_ordre_service' => 'N° ODS',
        'numero_certificat' => 'N° certificat',
        'numero_rapport_verification' => 'N° rapport',
        'numero_fiche_intervention' => 'N° fiche',
    ];

    /** Champs « 1234/2026 » : variantes d'année + préfixe numérique. */
    private const CHAMPS_NUMERO = ['numero_demande', 'numero_ordre_service'];

    /** Champs préfixés (« CERT- 0283 /2026 », « RV- 1464 /2026 ») : comparaison sans espaces. */
    private const CHAMPS_PREFIXE = ['numero_certificat', 'numero_rapport_verification', 'numero_fiche_intervention'];

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || strcasecmp((string) $user->email, self::ALLOWED_EMAIL) !== 0) {
            return response()->json(['message' => 'Acces non autorise.'], 403);
        }

        $data = $request->validate([
            'q' => ['required', 'string', 'max:80'],
            'critere' => ['sometimes', 'string', Rule::in(self::CRITERES)],
        ]);

        $critere  = (string) ($data['critere'] ?? 'auto');
        $query    = trim((string) $data['q']);
        $variants = $this->demandeNumeroVariants($query);
        $compact  = $this->compactKey($query);
        $digits   = preg_replace('/\D/', '', $query) ?? '';

        if ($critere === 'id' && ! ctype_digit($query)) {
            return response()->json([
                'message' => 'Le critere « ID » attend un identifiant numerique.',
                'searched' => $query,
                'critere' => $critere,
            ], 422);
        }

        $champs = $critere === 'auto'
            ? array_merge(self::CHAMPS_NUMERO, self::CHAMPS_PREFIXE)
            : [$critere];

        // Passe 1 — correspondance exacte (identifiant, variantes d'annee, comparaison sans espaces).
        $demande = Demande::query()
            ->withTrashed()
            ->where(function (Builder $q) use ($champs, $variants, $critere, $query, $compact) {
                if ($critere === 'id' || ($critere === 'auto' && ctype_digit($query))) {
                    if (ctype_digit($query)) {
                        $q->orWhere('id', (int) $query);
                    }
                }

                foreach ($champs as $champ) {
                    if ($champ === 'id') {
                        continue;
                    }
                    foreach ($variants as $variante) {
                        $q->orWhere($champ, $variante);
                    }
                    if ($compact !== '') {
                        $q->orWhereRaw($this->sqlSansSeparateur($champ).' = ?', [$compact]);
                    }
                }
            })
            ->orderBy('id')
            ->first();

        // Passe 2 — recherche partielle (numerotation « 1737 » ou « 1235 » seul, prefixe « CERT- » omis…).
        if (! $demande && $critere !== 'id') {
            $candidats = $this->recherchePartielle($champs, $query, $compact, $digits);

            if (count($candidats) === 1) {
                $demande = Demande::withTrashed()->find($candidats[0]['id']);
            } elseif (count($candidats) > 1) {
                return response()->json([
                    'message' => 'Plusieurs demandes correspondent : choisissez un critere de recherche.',
                    'searched' => $query,
                    'critere' => $critere,
                    'variants' => $variants,
                    'candidats' => $candidats,
                ], 409);
            }
        }

        if (! $demande) {
            return response()->json([
                'message' => 'Demande introuvable pour cette recherche.',
                'searched' => $query,
                'critere' => $critere,
                'variants' => $variants,
            ], 404);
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
            'interventions.creator',
            'interventions.conditionsPrealable',
            'interventions.plombagesControle',
            'interventions.controleDisque',
            'interventions.essaisMetrologique',
            'interventions.test1000m',
            'interventions.reponsesQuestions.question',
            'interventions.photosVehicule.prisePar',
            'interventions.lwkHistoriques.modificateur',
            'photosDocuments',
            'validations.utilisateur',
            'latestRejet',
        ]);

        return response()->json([
            'data' => (new DemandeResource($demande))->resolve($request),
            'meta' => [
                'searched' => $query,
                'critere' => $critere,
                'variants' => $variants,
                'historique_count' => $demande->historique->count(),
                'interventions_count' => $demande->interventions->count(),
            ],
        ]);
    }

    /**
     * Restaure une demande supprimée (suppression annulée). Réservé au compte superadmin.
     */
    public function restore(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (! $user || strcasecmp((string) $user->email, self::ALLOWED_EMAIL) !== 0) {
            return response()->json(['message' => 'Acces non autorise.'], 403);
        }

        $demande = Demande::withTrashed()->find($id);
        if (! $demande) {
            return response()->json(['message' => 'Demande introuvable.'], 404);
        }
        if (! $demande->trashed()) {
            return response()->json(['message' => 'Cette demande n’est pas supprimée.'], 422);
        }

        $demande->restore();

        // Trace pour traçabilité (cohérent avec le reste de l'historique).
        HistoriqueDemande::query()->create([
            'demande_id'     => $demande->id,
            'ancien_statut'  => $demande->statut,
            'nouveau_statut' => $demande->statut,
            'utilisateur_id' => $user->id,
            'commentaire'    => 'Suppression annulée : demande restaurée ('.$user->email.').',
        ]);

        return response()->json([
            'message' => 'Demande restaurée avec succès.',
            'id'      => $demande->id,
        ]);
    }

    /**
     * Recherche partielle : necessaire car les numeros saisis a la main sont souvent
     * « 1737 » (sans annee) ou « 1235 » (sans prefixe CERT-).
     *
     * @param  list<string>  $champs
     * @return list<array{id:int,numero_demande:?string,statut:?string,date_demande:?string,champs:list<string>}>
     */
    private function recherchePartielle(array $champs, string $query, string $compact, string $digits): array
    {
        $conds = [];
        foreach ($champs as $champ) {
            if (in_array($champ, self::CHAMPS_NUMERO, true) && $digits !== '' && strlen($digits) >= 4) {
                $conds[] = [$champ, 'like', $digits.'%'];
            }
            if (in_array($champ, self::CHAMPS_PREFIXE, true) && $compact !== '' && strlen($compact) >= 4) {
                $conds[] = [$this->sqlSansSeparateur($champ), 'like', '%'.$compact.'%'];
            }
        }

        if ($conds === []) {
            return [];
        }

        $colonnes = array_values(array_unique(array_merge(
            ['id', 'numero_demande', 'statut', 'date_demande'],
            $champs
        )));

        $lignes = Demande::query()
            ->withTrashed()
            ->where(function (Builder $q) use ($conds) {
                foreach ($conds as [$colonne, $operateur, $valeur]) {
                    if (str_contains($colonne, '(')) {
                        $q->orWhereRaw("{$colonne} {$operateur} ?", [$valeur]);
                    } else {
                        $q->orWhere($colonne, $operateur, $valeur);
                    }
                }
            })
            ->orderByDesc('date_demande')
            ->orderBy('id')
            ->limit(10)
            ->get($colonnes);

        return $lignes->map(function (Demande $demande) use ($champs, $query, $compact, $digits): array {
            $trouves = [];
            foreach ($champs as $champ) {
                $valeur = (string) $demande->getAttribute($champ);
                if ($valeur === '') {
                    continue;
                }
                $sansEspace = strtoupper(str_replace(' ', '', $valeur));
                $chiffres    = preg_replace('/\D/', '', $valeur) ?? '';
                if ($valeur === $query
                    || $sansEspace === $compact
                    || ($digits !== '' && strlen($digits) >= 3 && str_starts_with($chiffres, $digits))) {
                    $trouves[] = $champ;
                }
            }

            return [
                'id' => (int) $demande->id,
                'numero_demande' => $demande->numero_demande,
                'statut' => $demande->statut,
                'date_demande' => $demande->date_demande instanceof \DateTimeInterface
                    ? $demande->date_demande->format('Y-m-d H:i:s')
                    : (string) $demande->date_demande,
                'champs' => $trouves,
            ];
        })->all();
    }

    /**
     * Expression SQL de normalisation d'une colonne de numerotation :
     * « CERT- 0283 /2026 » et « cert02832026 » deviennent « CERT02832026 ».
     */
    private function sqlSansSeparateur(string $colonne): string
    {
        return "REPLACE(REPLACE(REPLACE(UPPER({$colonne}), ' ', ''), '-', ''), '/', '')";
    }

    /**
     * Cle de comparaison insensible aux espaces, a la casse et a la ponctuation.
     */
    private function compactKey(string $raw): string
    {
        return (string) preg_replace('/[^A-Z0-9]/', '', strtoupper($raw));
    }

    /**
     * @return list<string>
     */
    private function demandeNumeroVariants(string $raw): array
    {
        $normalized = preg_replace('/\s+/', '', trim($raw)) ?? '';
        $variants = [$raw, $normalized];

        if (preg_match('/^(\d{1,6})\/(\d{2}|\d{4})$/', $normalized, $m)) {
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

        return array_values(array_unique(array_filter(array_map('trim', $variants), static fn ($v) => $v !== '')));
    }
}
