<?php

namespace App\Services;

use App\Models\Demande;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Verrouillage d'edition d'une demande : empeche deux utilisateurs de la
 * modifier en meme temps (verrou en cache, duree 10 minutes, renouvele a la
 * demande).
 */
class DemandeEditLockService
{
    private const TTL_MINUTES = 10;

    private function ownerKey(int $demandeId): string
    {
        return "demande-edit-owner:{$demandeId}";
    }

    /**
     * @return array{acquired: bool, locked_by: string|null, lock: array<string, mixed>|null}
     */
    public function acquire(Demande $demande, User $user): array
    {
        $mutex = Cache::lock("demande-edit-mutex:{$demande->id}", 5);

        return $mutex->block(5, function () use ($demande, $user): array {
            $existing = Cache::get($this->ownerKey($demande->id));
            if (is_array($existing)
                && (int) ($existing['user_id'] ?? 0) !== (int) $user->id
                && (int) ($existing['expires_at'] ?? 0) > now()->timestamp
            ) {
                return [
                    'acquired' => false,
                    'locked_by' => (string) ($existing['nom'] ?? 'un autre utilisateur'),
                    'lock' => $existing,
                ];
            }

            $lock = [
                'user_id' => $user->id,
                'nom' => $user->nom,
                'role' => $user->role,
                'acquired_at' => now()->toIso8601String(),
                'expires_at' => now()->addMinutes(self::TTL_MINUTES)->timestamp,
            ];
            Cache::put($this->ownerKey($demande->id), $lock, now()->addMinutes(self::TTL_MINUTES));

            return ['acquired' => true, 'locked_by' => null, 'lock' => $lock];
        });
    }

    public function release(Demande $demande, User $user): void
    {
        $existing = Cache::get($this->ownerKey($demande->id));
        if (is_array($existing) && (int) ($existing['user_id'] ?? 0) === (int) $user->id) {
            Cache::forget($this->ownerKey($demande->id));
        }
    }

    public function status(Demande $demande): ?array
    {
        $existing = Cache::get($this->ownerKey($demande->id));
        if (! is_array($existing) || (int) ($existing['expires_at'] ?? 0) <= now()->timestamp) {
            return null;
        }

        return $existing;
    }

    public function conflictFor(Demande $demande, ?User $actor): ?string
    {
        $existing = $this->status($demande);
        if ($existing === null || $actor === null) {
            return null;
        }
        if ((int) ($existing['user_id'] ?? 0) === (int) $actor->id) {
            return null;
        }

        return 'Cette demande est en cours de modification par '.($existing['nom'] ?? 'un autre utilisateur').'.';
    }
}
