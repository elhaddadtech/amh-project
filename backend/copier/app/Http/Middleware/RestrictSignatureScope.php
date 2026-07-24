<?php

namespace App\Http\Middleware;

use App\Models\Demande;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictSignatureScope
{
    private const SIGNATURE_EMAIL = 'signature@amh.ma';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || (string) $user->role !== 'signature_client' || strcasecmp((string) $user->email, self::SIGNATURE_EMAIL) !== 0) {
            return $next($request);
        }

        $path = trim((string) $request->path(), '/');
        $allowed = [
            'api/logout',
            'api/user',
            'api/public-signature/me',
        ];
        if (in_array($path, $allowed, true) || str_starts_with($path, 'api/public-signature/demandes/')) {
            return $next($request);
        }

        /* Lecture de l’ordre de service (EN-VER-02) avant signature — uniquement pour une demande encore en attente sur le poste. */
        if ($request->isMethod('GET') && preg_match('#^api/demandes/(\d+)/ordre-service$#', $path, $m)) {
            $demande = Demande::query()->find($m[1]);
            if ($demande !== null && $demande->isAwaitingClientSignatureOnTablet()) {
                return $next($request);
            }
        }

        return response()->json(['message' => 'Accès non autorisé pour ce compte.'], 403);
    }
}

