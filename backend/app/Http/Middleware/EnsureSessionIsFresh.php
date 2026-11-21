<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSessionIsFresh
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();
        if (! $user || ! $token) {
            return response()->json(['message' => 'Session expirée.'], 401);
        }

        $idleMinutes = (int) env('SESSION_IDLE_TIMEOUT_MINUTES', 30);
        if ($idleMinutes <= 0) {
            return $next($request);
        }

        $lastActivity = $token->last_used_at ?? (property_exists($token, 'created_at') ? $token->created_at : null) ?? now();
        if (! $lastActivity) {
            return $next($request);
        }

        if ($lastActivity->copy()->addMinutes($idleMinutes)->isPast()) {
            $token->delete();

            return response()->json(['message' => 'Session expirée.'], 401);
        }

        return $next($request);
    }
}
