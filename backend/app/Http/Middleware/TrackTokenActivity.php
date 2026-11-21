<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class TrackTokenActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            $token = $user->currentAccessToken();

            if ($token) {
                $tokenId = property_exists($token, 'id') ? $token->id : null;
                if (! $tokenId) {
                    return $next($request);
                }

                $cacheKey = 'token_activity:' . $tokenId;
                $updated = Cache::get($cacheKey, false);

                if (! $updated) {
                    DB::table('personal_access_tokens')
                        ->where('id', $tokenId)
                        ->update([
                            'last_ip' => $request->ip(),
                            'last_user_agent' => substr($request->userAgent(), 0, 512),
                            'last_used_at' => now(),
                        ]);

                    Cache::put($cacheKey, true, 60);
                }
            }
        }

        return $next($request);
    }
}
