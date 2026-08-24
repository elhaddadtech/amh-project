<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PhotoDocumentResource;
use App\Models\Client;
use App\Models\Demande;
use App\Models\PhotoDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PhotoDocumentController extends Controller
{
    /**
     * Fichier servi via l’API (comme photos-vehicule) : évite /storage + APP_URL + lien symbolique.
     */
    public function showFile(Request $request, PhotoDocument $photoDocument): BinaryFileResponse
    {
        $this->authorizePhotoDocumentAccess($request, $photoDocument);

        abort_unless($photoDocument->chemin_fichier, 404);
        abort_unless(Storage::disk('public')->exists($photoDocument->chemin_fichier), 404);

        return response()->file(
            Storage::disk('public')->path($photoDocument->chemin_fichier),
            [
                'Content-Type' => (string) Storage::disk('public')->mimeType($photoDocument->chemin_fichier),
                'Cache-Control' => 'public, max-age=86400',
            ]
        );
    }

    public function store(Request $request, Demande $demande): PhotoDocumentResource
    {
        $this->authorize('view', $demande);

        $data = $request->validate([
            'type_document' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:255'],
            'file' => ['required', 'file', 'max:20480'],
        ]);

        $clientId = (int) $demande->client_id;
        $isClientScoped = PhotoDocument::isClientScopedType($data['type_document']);

        if ($isClientScoped) {
            $this->enforceMaxClientScopedSlots($clientId, $data['type_document']);
            $path = $request->file('file')->store('photos/documents/clients/'.$clientId, 'public');
            $doc = PhotoDocument::query()->create([
                'client_id' => $clientId,
                'demande_id' => $demande->id,
                'type_document' => $data['type_document'],
                'chemin_fichier' => $path,
                'description' => $data['description'] ?? null,
                'scan_par' => $request->user()->id,
            ]);
        } else {
            $path = $request->file('file')->store('photos/documents/'.$demande->id, 'public');
            $doc = PhotoDocument::query()->create([
                'client_id' => $clientId,
                'demande_id' => $demande->id,
                'type_document' => $data['type_document'],
                'chemin_fichier' => $path,
                'description' => $data['description'] ?? null,
                'scan_par' => $request->user()->id,
            ]);
        }

        return new PhotoDocumentResource($doc);
    }

    /**
     * Téléversement direct sur le dossier client (sans demande) : ADV / admin.
     * Carte grise, carnet métrologique — même quotas que {@see store()}.
     */
    public function storeForClient(Request $request, Client $client): PhotoDocumentResource
    {
        $this->authorize('update', $client);

        $data = $request->validate([
            'type_document' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:255'],
            'file' => ['required', 'file', 'max:20480'],
        ]);

        if (! PhotoDocument::isClientScopedType($data['type_document'])) {
            abort(422, 'Type de document non pris en charge pour le dossier client.');
        }

        $clientId = (int) $client->id;
        $this->enforceMaxClientScopedSlots($clientId, $data['type_document']);
        $path = $request->file('file')->store('photos/documents/clients/'.$clientId, 'public');
        $doc = PhotoDocument::query()->create([
            'client_id' => $clientId,
            'demande_id' => null,
            'type_document' => $data['type_document'],
            'chemin_fichier' => $path,
            'description' => $data['description'] ?? null,
            'scan_par' => $request->user()->id,
        ]);

        return new PhotoDocumentResource($doc);
    }

    public function destroy(Request $request, PhotoDocument $photoDocument): JsonResponse
    {
        $this->authorizePhotoDocumentAccess($request, $photoDocument);

        if (! $request->user()->hasRole(['admin', 'dv', 'installateur', 'verificateur'])) {
            abort(403);
        }

        if ($photoDocument->chemin_fichier) {
            Storage::disk('public')->delete($photoDocument->chemin_fichier);
        }

        $photoDocument->delete();

        return response()->json(['message' => 'Document supprimé.']);
    }

    private function authorizePhotoDocumentAccess(Request $request, PhotoDocument $photoDocument): void
    {
        $user = $request->user();

        /* Super admin : audit complet (page historique demandes) — accès fichiers autorisé. */
        if ($user->active && $user->hasRole('super_admin')) {
            return;
        }

        if (PhotoDocument::isClientScopedType($photoDocument->type_document) && $photoDocument->client_id) {
            $client = Client::query()->find($photoDocument->client_id);
            abort_unless($client, 404);

            /* ADV / admin : bibliothèque documents client (assistant nouvelle demande sans lien demande). */
            if ($user->can('update', $client)) {
                return;
            }

            $allowed = Demande::query()
                ->where('client_id', $photoDocument->client_id)
                ->get()
                ->contains(fn (Demande $demande) => $user->can('view', $demande));

            abort_unless($allowed, 403);

            return;
        }

        $demande = $photoDocument->demande;
        abort_unless($demande, 404);
        $this->authorize('view', $demande);
    }

    /**
     * Au plus 2 fichiers par type et par client ; la plus ancienne est retirée (fichier + ligne).
     */
    private function enforceMaxClientScopedSlots(int $clientId, string $typeDocument): void
    {
        while (
            PhotoDocument::query()
                ->where('client_id', $clientId)
                ->where('type_document', $typeDocument)
                ->count() >= 2
        ) {
            $oldest = PhotoDocument::query()
                ->where('client_id', $clientId)
                ->where('type_document', $typeDocument)
                ->orderBy('id')
                ->first();
            if (! $oldest) {
                break;
            }
            if ($oldest->chemin_fichier) {
                Storage::disk('public')->delete($oldest->chemin_fichier);
            }
            $oldest->delete();
        }
    }
}
