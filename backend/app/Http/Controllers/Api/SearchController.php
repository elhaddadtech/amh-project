<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Demande;
use App\Models\Vehicule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Recherche globale (Ctrl+K) : demandes, clients, vehicules / immatriculations.
 */
class SearchController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        $q = trim((string) $request->query('q', ''));
        $empty = ['demandes' => [], 'clients' => [], 'vehicules' => []];
        if ($user->hasRole('signature_client') || mb_strlen($q) < 2) {
            return response()->json($empty);
        }

        $term = '%'.$q.'%';
        $isTech = $user->hasRole(['installateur', 'verificateur']);

        // Abréviation d'année : « 2431/26 » = « 2431/2026 ».
        $searchTerms = [$q];
        $expanded = preg_replace('/(\d+)\/(\d{2})(?!\d)/', '$1/20$2', $q);
        if (is_string($expanded) && $expanded !== $q) {
            $searchTerms[] = $expanded;
        }
        $searchTerms = array_values(array_unique($searchTerms));

        $demandesQuery = Demande::query()
            ->with(['client:id,nom', 'vehicule:id,immatriculation,proprietaire', 'demandeType:id,code,libelle'])
            ->where(function ($w) use ($searchTerms): void {
                foreach ($searchTerms as $t) {
                    $like = '%'.$t.'%';
                    $w->orWhere(function ($q2) use ($like): void {
                        $q2->where('numero_demande', 'like', $like)
                            ->orWhere('numero_ordre_service', 'like', $like)
                            ->orWhere('numero_certificat', 'like', $like)
                            ->orWhere('numero_rapport_verification', 'like', $like)
                            ->orWhereHas('client', fn ($c) => $c->where('nom', 'like', $like))
                            ->orWhereHas('vehicule', fn ($v) => $v->where('immatriculation', 'like', $like)
                                ->orWhere('numero_chassis', 'like', $like));
                    });
                }
            });
        if ($isTech) {
            $demandesQuery->where('assigned_to', $user->id);
        }
        $demandes = $demandesQuery->orderByDesc('id')->limit(10)->get()->map(fn (Demande $d) => [
            'id' => $d->id,
            'numero_demande' => $d->numero_demande,
            'numero_ordre_service' => $d->numero_ordre_service,
            'statut' => $d->statut,
            'client_nom' => $d->client?->nom,
            'proprietaire' => $d->vehicule?->proprietaire,
            'immatriculation' => $d->vehicule?->immatriculation,
            'type' => $d->demandeType?->code,
        ])->values()->all();

        $clients = [];
        $vehicules = [];
        if (! $isTech) {
            $clients = Client::query()
                ->where(function ($w) use ($term): void {
                    $w->where('nom', 'like', $term)
                        ->orWhere('cin', 'like', $term)
                        ->orWhere('ice', 'like', $term)
                        ->orWhere('telephone', 'like', $term)
                        ->orWhere('email', 'like', $term);
                })
                ->orderBy('nom')
                ->limit(10)
                ->get(['id', 'nom', 'cin', 'telephone'])
                ->map(fn (Client $c) => [
                    'id' => $c->id,
                    'nom' => $c->nom,
                    'cin' => $c->cin,
                    'telephone' => $c->telephone,
                ])->all();

            $vehicules = Vehicule::query()
                ->with('client:id,nom')
                ->where(function ($w) use ($term): void {
                    $w->where('immatriculation', 'like', $term)
                        ->orWhere('numero_chassis', 'like', $term)
                        ->orWhere('proprietaire', 'like', $term);
                })
                ->orderBy('immatriculation')
                ->limit(10)
                ->get(['id', 'client_id', 'immatriculation', 'marque', 'numero_chassis', 'proprietaire'])
                ->map(fn (Vehicule $v) => [
                    'id' => $v->id,
                    'immatriculation' => $v->immatriculation,
                    'marque' => $v->marque,
                    'numero_chassis' => $v->numero_chassis,
                    'proprietaire' => $v->proprietaire,
                    'client_nom' => $v->client?->nom,
                ])->all();
        }

        return response()->json([
            'demandes' => $demandes,
            'clients' => $clients,
            'vehicules' => $vehicules,
        ]);
    }
}
