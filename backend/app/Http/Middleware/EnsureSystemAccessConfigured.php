<?php

namespace App\Http\Middleware;

use App\Support\SystemAccessGate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSystemAccessConfigured
{
    private const SUPER_ADMIN_EMAIL = 'a.elhaddad@uca.ac.ma';
    private const SIGNATURE_CLIENT_EMAIL = 'signature@amh.ma';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $isSuperAdmin = $user
            && $user->active
            && (string) $user->role === 'super_admin'
            && strcasecmp((string) $user->email, self::SUPER_ADMIN_EMAIL) === 0;

        if ($isSuperAdmin) {
            return $next($request);
        }

        $isSignatureClient = $user
            && $user->active
            && (string) $user->role === 'signature_client'
            && strcasecmp((string) $user->email, self::SIGNATURE_CLIENT_EMAIL) === 0;

        if ($isSignatureClient) {
            return $next($request);
        }

        if (! SystemAccessGate::isConfigured()) {
            return response()->json([
                'message' => 'Système verrouillé',
            ], 503);
        }

        if (! SystemAccessGate::isIpAllowed($request)) {
            return response()->json([
                'message' => 'Système verrouillé',
            ], 403);
        }

        return $next($request);
    }
}
