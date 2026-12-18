<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Journal d'audit : qui a modifie quoi et quand (hors historique des demandes).
 */
class AuditLogService
{
    private const HIDDEN_KEYS = [
        'password',
        'remember_token',
        'signature_data',
        'signature_image_path',
        'google_client_id',
        'google_client_secret',
        'google_refresh_token',
    ];

    public static function log(
        string $action,
        ?Model $model = null,
        ?string $description = null,
        ?array $changes = null,
        ?User $user = null,
    ): ?AuditLog {
        try {
            $actor = $user;
            if ($actor === null) {
                $candidate = Auth::user();
                $actor = $candidate instanceof User ? $candidate : null;
            }

            return AuditLog::query()->create([
                'user_id' => $actor?->id,
                'user_nom' => $actor?->nom,
                'user_role' => $actor?->role,
                'action' => $action,
                'model_type' => $model ? class_basename($model) : null,
                'model_id' => $model?->getKey(),
                'description' => $description !== null ? mb_substr($description, 0, 500) : null,
                'changes' => $changes !== null ? self::sanitize($changes) : null,
                'ip' => request()?->ip(),
                'user_agent' => mb_substr((string) (request()?->userAgent() ?? ''), 0, 300) ?: null,
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Le journal d'audit ne doit jamais bloquer une operation metier.
            return null;
        }
    }

    public static function sanitize(array $changes): array
    {
        $out = [];
        foreach ($changes as $key => $value) {
            if (in_array((string) $key, self::HIDDEN_KEYS, true)) {
                $out[$key] = '***';
                continue;
            }
            if (is_array($value)) {
                $out[$key] = self::sanitize($value);
                continue;
            }
            if (is_string($value) && mb_strlen($value) > 800) {
                $out[$key] = mb_substr($value, 0, 800).'…';
                continue;
            }
            $out[$key] = $value;
        }

        return $out;
    }
}
