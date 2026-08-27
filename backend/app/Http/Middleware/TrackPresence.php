<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class TrackPresence
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            $cacheKey = 'presence:'.(int) $user->id;
            $updated = Cache::get($cacheKey, false);

            if (! $updated) {
                $user->forceFill(['last_seen_at' => now()])->save();
                Cache::put($cacheKey, true, 60);
            }
        }

        return $next($request);
    }
}
