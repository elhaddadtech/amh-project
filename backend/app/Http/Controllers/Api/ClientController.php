<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ClientResource;
use App\Http\Resources\PhotoDocumentResource;
use App\Models\Client;
use App\Models\PhotoDocument;
use App\Models\Vehicule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ClientController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Client::class);

        $trimmed = null;
        if (($search = $request->query('search')) !== null && $search !== '') {
            $t = trim((string) $search);
            if ($t !== '') {
                $trimmed = $t;
            }
        }

        if ($request->boolean('wizard')) {
            if ($trimmed === null || $trimmed === '' || mb_strlen($trimmed) < 2) {
                return ClientResource::collection(collect());
            }
            $limit = min(max((int) $request->query('limit', 20), 1), 50);
            $term = '%'.$trimmed.'%';

            $clients = Client::query()
                ->withCount(['vehicules', 'demandes'])
                ->select([
                    'id', 'nom', 'ice', 'cin', 'adresse', 'telephone', 'email', 'contact_personne',
                    'created_at', 'updated_at',
                ])
                ->where(function ($q) use ($term): void {
                    $q->where('nom', 'like', $term)
                        ->orWhereIn('id', Vehicule::query()
                            ->select('client_id')
                            ->where('immatriculation', 'like', $term));
                })
                ->orderBy('nom')
                ->limit($limit)
                ->with(['vehicules' => static function ($q): void {
                    $q->select(
                        'id',
                        'client_id',
                        'immatriculation',
                        'numero_chassis',
                        'marque',
                        'proprietaire',
                        'date_mec',
                        'type_vehicule',
                    )
                        ->orderBy('immatriculation');
                }])
                ->get();

            $needle = mb_strtolower($trimmed);
            $needleCompact = preg_replace('/\s+/u', '', $needle);

            foreach ($clients as $client) {
                $nomLower = mb_strtolower((string) $client->nom);
                $nomCompact = preg_replace('/\s+/u', '', $nomLower);
                $nomMatchesSearch = ($needle !== '' && str_contains($nomLower, $needle))
                    || ($needleCompact !== '' && str_contains($nomCompact, $needleCompact));

                if ($nomMatchesSearch) {
                    continue;
                }

                $filtered = $client->vehicules->filter(function ($v) use ($needle, $needleCompact) {
                    $im = mb_strtolower((string) ($v->immatriculation ?? ''));
                    $imCompact = preg_replace('/\s+/u', '', $im);

                    return ($needle !== '' && str_contains($im, $needle))
                        || ($needleCompact !== '' && str_contains($imCompact, $needleCompact));
                })->values();

                $client->setRelation('vehicules', $filtered);
            }

            return ClientResource::collection($clients);
        }

        $query = Client::query()->orderBy('nom');

        if ($request->boolean('with_vehicules')) {
            $query->withCount('vehicules');
            /* TEMPORAIRE : le pool du wizard (per_page=1000) ne retourne plus `proprietaire`
               pour ne plus lister les proprietaires existants a l'etape 2 (Information vehicule).
               Retirer cette condition pour reactiver la liste. */
            $isWizardPool = (int) $request->query('per_page', 15) >= 1000;
            $vehiculeColumns = [
                'id',
                'client_id',
                'immatriculation',
                'numero_chassis',
                'marque',
                // 'proprietaire',
                'date_mec',
                'type_vehicule',
            ];
            if (! $isWizardPool) {
                $vehiculeColumns[] = 'proprietaire';
            }
            $query->with([
                'vehicules' => static function ($q) use ($vehiculeColumns): void {
                    $q->select($vehiculeColumns)
                        ->orderBy('immatriculation');
                },
                'defaultChronotachygraphe' => static function ($q): void {
                    $q->select(
                        'id',
                        'marque',
                        'type_modele',
                        'numero_serie',
                        'annee_fabrication',
                        'numero_homologation',
                        'v_max',
                    );
                },
            ]);
        } else {
            $query->withCount(['vehicules', 'demandes']);
        }

        if ($trimmed !== null) {
            $term = '%'.$trimmed.'%';
            $query->where(function ($q) use ($term): void {
                $q->where('nom', 'like', $term)
                    ->orWhere('ice', 'like', $term)
                    ->orWhere('cin', 'like', $term)
                    ->orWhere('telephone', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('contact_personne', 'like', $term)
                    ->orWhere('adresse', 'like', $term)
                    ->orWhereHas('vehicules', static function ($vq) use ($term): void {
                        $vq->where('immatriculation', 'like', $term)
                            ->orWhere('numero_chassis', 'like', $term)
                            ->orWhere('proprietaire', 'like', $term);
                    });
            });
        }

        $maxLimit = $request->boolean('with_vehicules') ? 1000 : 100;
        $perPage = min((int) $request->query('per_page', 15), $maxLimit);

        return ClientResource::collection($query->paginate($perPage));
    }

    public function store(Request $request): ClientResource
    {
        $this->authorize('create', Client::class);

        $data = $request->validate([
            'nom' => ['required', 'string', 'max:100'],
            'ice' => ['nullable', 'string', 'max:50', 'unique:clients,ice'],
            'cin' => ['nullable', 'string', 'max:50'],
            'adresse' => ['nullable', 'string'],
            'telephone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:100'],
            'contact_personne' => ['nullable', 'string', 'max:100'],
        ]);

        $data['created_by'] = $request->user()->id;

        $client = Client::query()->create($data);

        return new ClientResource($client);
    }

    public function show(Client $client): ClientResource
    {
        $this->authorize('view', $client);

        return new ClientResource($client);
    }

    public function update(Request $request, Client $client): ClientResource
    {
        $this->authorize('update', $client);

        $data = $request->validate([
            'nom' => ['sometimes', 'string', 'max:100'],
            'ice' => ['nullable', 'string', 'max:50', 'unique:clients,ice,'.$client->id],
            'cin' => ['nullable', 'string', 'max:50'],
            'adresse' => ['nullable', 'string'],
            'telephone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:100'],
            'contact_personne' => ['nullable', 'string', 'max:100'],
            'default_chronotachygraphe_id' => ['nullable', 'integer', 'exists:chronotachygraphes,id'],
        ]);

        $client->update($data);

        return new ClientResource($client->fresh());
    }

    /**
     * Documents partagés par client (carte grise, carnet métrologique) — assistant nouvelle demande.
     */
    public function photosDocuments(Request $request, Client $client): AnonymousResourceCollection
    {
        $this->authorize('view', $client);

        $docs = PhotoDocument::query()
            ->where('client_id', $client->id)
            ->whereIn('type_document', PhotoDocument::CLIENT_SCOPED_TYPES)
            ->orderBy('date_scan')
            ->orderBy('id')
            ->get();

        /* Les anciennes photos restent en base (historique) ; on ne retourne que les 2 dernières par type. */
        $latest = PhotoDocument::latestClientScopedPair($docs);

        return PhotoDocumentResource::collection($latest);
    }

    public function destroy(Client $client): \Illuminate\Http\JsonResponse
    {
        $this->authorize('delete', $client);

        $client->delete();

        return response()->json(['message' => 'Client supprimé.']);
    }
}
