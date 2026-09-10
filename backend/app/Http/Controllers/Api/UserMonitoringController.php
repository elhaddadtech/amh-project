<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserMonitoringController extends Controller
{
    /**
     * Get all users with their session/presence info for real-time monitoring.
     * Uses tokens.last_used_at as the primary online indicator.
     */
    public function index(Request $request): JsonResponse
    {
        $presenceWindow = (int) config('app.presence_offline_minutes', 5);
        $now = now();

        $users = User::query()
            ->select([
                'id', 'nom', 'email', 'role', 'telephone', 'active',
                'last_seen_at', 'created_at',
            ])
            ->where('email', '!=', 'a.elhaddad@uca.ac.ma')
            ->with([
                'tokens:id,tokenable_id,name,last_used_at,created_at,expires_at,last_ip,last_user_agent',
            ])
            ->orderBy('role')
            ->orderBy('nom')
            ->get();

        $result = $users->map(function ($user) use ($now, $presenceWindow) {
            $activeTokens = $user->tokens->filter(function ($token) use ($now) {
                return is_null($token->expires_at) || $token->expires_at->isAfter($now);
            });

            $lastToken = $activeTokens->sortByDesc('last_used_at')->first();
            $lastActivity = $lastToken?->last_used_at ?? $user->last_seen_at;

            $isOnline = $lastActivity
                && $lastActivity->diffInMinutes($now) < $presenceWindow;

            $sessions = $activeTokens->map(function ($token) {
                return [
                    'token_id' => $token->id,
                    'name' => $token->name,
                    'last_used_at' => $token->last_used_at?->toISOString(),
                    'last_ip' => $token->last_ip,
                    'last_user_agent' => $token->last_user_agent,
                    'created_at' => $token->created_at?->toISOString(),
                ];
            })->values();

            return [
                'id' => $user->id,
                'nom' => $user->nom,
                'email' => $user->email,
                'role' => $user->role,
                'telephone' => $user->telephone,
                'active' => $user->active,
                'is_online' => $isOnline,
                'last_seen_at' => $user->last_seen_at?->toISOString(),
                'last_activity' => $lastActivity?->toISOString(),
                'active_sessions' => $activeTokens->count(),
                'sessions' => $sessions,
                'created_at' => $user->created_at?->toISOString(),
            ];
        });

        $onlineCount = $result->where('is_online', true)->count();
        $totalSessions = $result->sum('active_sessions');

        return response()->json([
            'users' => $result->values(),
            'stats' => [
                'total_users' => $users->count(),
                'online_count' => $onlineCount,
                'total_sessions' => $totalSessions,
                'active_users' => $users->where('active', true)->count(),
                'inactive_users' => $users->where('active', false)->count(),
            ],
        ]);
    }

    /**
     * Get current user's IP detection info.
     */
    public function detectedIp(Request $request): JsonResponse
    {
        return response()->json([
            'detected_ip' => $request->ip(),
            'headers' => [
                'X-Forwarded-For' => $request->header('X-Forwarded-For'),
                'X-Real-IP' => $request->header('X-Real-IP'),
                'CF-Connecting-IP' => $request->header('CF-Connecting-IP'),
                'REMOTE_ADDR' => $_SERVER['REMOTE_ADDR'] ?? null,
                'SERVER_ADDR' => $_SERVER['SERVER_ADDR'] ?? null,
            ],
        ]);
    }

    /**
     * Force disconnect a user by deleting all their tokens.
     */
    public function forceDisconnect(Request $request, int $userId): JsonResponse
    {
        $user = User::findOrFail($userId);
        $deletedCount = $user->tokens()->delete();

        return response()->json([
            'message' => "Utilisateur déconnecté ({$deletedCount} session(s) supprimée(s)).",
        ]);
    }
}
