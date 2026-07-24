<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    private const SUPER_ADMIN_EMAIL = 'a.elhaddad@uca.ac.ma';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            ! $user
            || ! $user->active
            || (string) $user->role !== 'super_admin'
            || strcasecmp((string) $user->email, self::SUPER_ADMIN_EMAIL) !== 0
        ) {
            abort(403, 'Accès non autorisé.');
        }

        return $next($request);
    }
}
