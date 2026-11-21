<?php

namespace App\Http\Middleware;

use App\Support\SuperAdminIdentity;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            ! $user
            || ! $user->active
            || ! SuperAdminIdentity::is($user)
        ) {
            abort(403, 'Accès non autorisé.');
        }

        return $next($request);
    }
}
