<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\VehiculeResource;
use App\Models\Vehicule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class VehiculeController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Vehicule::class);

        $query = Vehicule::query()->with('client')->orderByDesc('id');

        if ($clientId = $request->query('client_id')) {
            $query->where('client_id', (int) $clientId);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('immatriculation', 'like', '%'.$search.'%')
                    ->orWhere('numero_chassis', 'like', '%'.$search.'%');
            });
        }

        if (($proprietaire = trim((string) $request->query('proprietaire', ''))) !== '') {
            $query->where('proprietaire', 'like', '%'.$proprietaire.'%');
        }

        $perPage = min((int) $request->query('per_page', 15), 100);

        return VehiculeResource::collection($query->paginate($perPage));
    }

    /**
     * Liste des proprietaires distincts (noms saisis sur les vehicules) et des clients.
     * Utilisee par l'etape 2 du wizard pour proposer les proprietaires existants.
     */
    public function proprietaires(): \Illuminate\Http\JsonResponse
    {
        $this->authorize('viewAny', Vehicule::class);

        $vehicules = Vehicule::query()
            ->whereNotNull('proprietaire')
            ->where('proprietaire', '!=', '')
            ->distinct()
            ->orderBy('proprietaire')
            ->pluck('proprietaire')
            ->filter(fn ($v) => trim((string) $v) !== '')
            ->map(fn ($v) => trim((string) $v))
            ->unique(fn ($v) => mb_strtolower($v))
            ->values()
            ->all();

        $clients = \App\Models\Client::query()
            ->whereNotNull('nom')
            ->where('nom', '!=', '')
            ->orderBy('nom')
            ->pluck('nom')
            ->map(fn ($v) => trim((string) $v))
            ->filter(fn ($v) => $v !== '')
            ->values()
            ->all();

        $all = collect(array_merge($vehicules, $clients))
            ->unique(fn ($v) => mb_strtolower($v))
            ->sort(fn ($a, $b) => strcasecmp($a, $b))
            ->values()
            ->all();

        return response()->json(['data' => $all]);
    }

    /**
     * Pool léger des véhicules pour l'étape 2 du wizard (sélection du propriétaire).
     * Chargé une fois côté client pour remplir les immatriculations sans appel réseau à la sélection.
     */
    public function wizardPool(): \Illuminate\Http\JsonResponse
    {
        $this->authorize('viewAny', Vehicule::class);

        $rows = Vehicule::query()
            ->with(['client:id,nom,cin,adresse,contact_personne,telephone,email'])
            ->orderBy('proprietaire')
            ->orderBy('immatriculation')
            ->get()
            ->map(static fn (Vehicule $v) => [
                'id' => $v->id,
                'client_id' => $v->client_id,
                'immatriculation' => $v->immatriculation,
                'proprietaire' => $v->proprietaire,
                'marque' => $v->marque,
                'numero_chassis' => $v->numero_chassis,
                'date_mec' => $v->date_mec?->format('Y-m-d'),
                'type_vehicule' => $v->type_vehicule,
                'client' => $v->client ? [
                    'id' => $v->client->id,
                    'nom' => $v->client->nom,
                    'cin' => $v->client->cin,
                    'adresse' => $v->client->adresse,
                    'contact_personne' => $v->client->contact_personne,
                    'telephone' => $v->client->telephone,
                    'email' => $v->client->email,
                ] : null,
            ])
            ->values()
            ->all();

        return response()->json(['data' => $rows]);
    }

    public function store(Request $request): VehiculeResource
    {
        $this->authorize('create', Vehicule::class);

        $this->normalizeKilometrageRequest($request);

        $data = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'immatriculation' => ['required', 'string', 'max:20'],
            'numero_chassis' => ['required', 'string', 'max:50'],
            'marque' => ['required', 'string', 'max:50'],
            'type_vehicule' => ['required', 'string', 'max:50'],
            'date_mec' => ['nullable', 'date'],
            'kilometrage_actuel' => ['nullable', 'numeric', 'min:0'],
            'proprietaire' => ['nullable', 'string', 'max:100'],
        ]);

        $data['created_by'] = $request->user()->id;

        $vehicule = Vehicule::query()->create($data);
        $vehicule->load('client');

        return new VehiculeResource($vehicule);
    }

    public function show(Vehicule $vehicule): VehiculeResource
    {
        $this->authorize('view', $vehicule);

        $vehicule->load('client');

        return new VehiculeResource($vehicule);
    }

    public function update(Request $request, Vehicule $vehicule): VehiculeResource
    {
        $this->authorize('update', $vehicule);

        $this->normalizeKilometrageRequest($request);

        $data = $request->validate([
            'client_id' => ['sometimes', 'exists:clients,id'],
            'immatriculation' => ['sometimes', 'string', 'max:20'],
            'numero_chassis' => ['sometimes', 'string', 'max:50'],
            'marque' => ['sometimes', 'string', 'max:50'],
            'type_vehicule' => ['sometimes', 'string', 'max:50'],
            'date_mec' => ['nullable', 'date'],
            'kilometrage_actuel' => ['nullable', 'numeric', 'min:0'],
            'proprietaire' => ['nullable', 'string', 'max:100'],
        ]);

        $vehicule->update($data);
        $vehicule->load('client');

        return new VehiculeResource($vehicule->fresh());
    }

    public function destroy(Vehicule $vehicule): \Illuminate\Http\JsonResponse
    {
        $this->authorize('delete', $vehicule);

        $vehicule->delete();

        return response()->json(['message' => 'Véhicule supprimé.']);
    }

    private function normalizeKilometrageRequest(Request $request): void
    {
        if (! $request->has('kilometrage_actuel')) {
            return;
        }

        $value = $request->input('kilometrage_actuel');
        if (! is_string($value)) {
            return;
        }

        $request->merge([
            'kilometrage_actuel' => str_replace(',', '.', trim($value)),
        ]);
    }
}
