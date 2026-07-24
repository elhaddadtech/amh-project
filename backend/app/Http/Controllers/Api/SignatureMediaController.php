<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SignatureMediaController extends Controller
{
    /**
     * Fichiers signature sur le disque public (validations, profils utilisateur).
     * Passage par l’API + Sanctum : les <img src="/storage/..."> ne portent pas le Bearer.
     */
    public function show(Request $request): BinaryFileResponse
    {
        $path = (string) $request->query('path', '');
        $path = trim(str_replace('\\', '/', $path), '/');

        abort_if($path === '' || str_contains($path, '..'), 404);
        abort_unless(str_starts_with($path, 'signatures/'), 404);
        abort_if(strlen($path) > 500, 404);

        abort_unless(Storage::disk('public')->exists($path), 404);

        return response()->file(
            Storage::disk('public')->path($path),
            [
                'Content-Disposition' => 'inline; filename="signature"',
                'Cache-Control' => 'private, max-age=3600',
            ]
        );
    }
}
