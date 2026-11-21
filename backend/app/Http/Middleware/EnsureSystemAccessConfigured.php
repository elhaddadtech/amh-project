<?php

namespace App\Http\Middleware;

use App\Support\SuperAdminIdentity;
use App\Support\SystemAccessGate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSystemAccessConfigured
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $isSuperAdmin = $user && $user->active && SuperAdminIdentity::is($user);

        if ($isSuperAdmin) {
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
