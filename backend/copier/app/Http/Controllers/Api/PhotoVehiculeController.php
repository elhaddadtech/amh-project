<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PhotoVehiculeResource;
use App\Models\Intervention;
use App\Models\PhotoVehicule;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PhotoVehiculeController extends Controller
{
    public function show(PhotoVehicule $photoVehicule): BinaryFileResponse
    {
        abort_unless($photoVehicule->chemin_fichier, 404);
        abort_unless(Storage::disk('public')->exists($photoVehicule->chemin_fichier), 404);

        return response()->file(
            Storage::disk('public')->path($photoVehicule->chemin_fichier),
            [
                'Cache-Control' => 'public, max-age=86400',
            ]
        );
    }

    public function store(Request $request, Intervention $intervention): PhotoVehiculeResource
    {
        $this->authorize('update', $intervention);

        $data = $request->validate([
            'type_photo' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:255'],
            'file' => ['required', 'file', 'max:15360'],
        ]);

        $path = $request->file('file')->store('photos/vehicule/'.$intervention->id, 'public');

        $photo = PhotoVehicule::query()->create([
            'intervention_id' => $intervention->id,
            'type_photo' => $data['type_photo'],
            'chemin_fichier' => $path,
            'description' => $data['description'] ?? null,
            'prise_par' => $request->user()->id,
        ]);

        return new PhotoVehiculeResource($photo);
    }

    public function destroy(Request $request, PhotoVehicule $photoVehicule): JsonResponse
    {
        $this->authorize('delete', $photoVehicule);

        if ($photoVehicule->chemin_fichier) {
            Storage::disk('public')->delete($photoVehicule->chemin_fichier);
        }

        $photoVehicule->delete();

        return response()->json(['message' => 'Photo supprimée.']);
    }
}
