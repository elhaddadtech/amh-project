<?php

namespace App\Support;

use App\Models\LicenseKey;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\Cache;

/**
 * Suivi de l'expiration de la licence :
 * - notification admin / ADV à J-15 (une seule fois par période) ;
 * - notification admin / ADV à chaque connexion quand il reste 7 jours ou moins ;
 * - statut affiché sur le tableau de bord.
 */
class LicenseExpiryNotifier
{
    public const TYPE_EXPIRING = 'license_expiry';

    public const TYPE_EXPIRED = 'license_expired';

    public const REMINDER_DAYS = 15;

    public const CONNECTION_REMINDER_DAYS = 7;

    /**
     * @return array<string, mixed>|null
     */
    public static function buildStatus(?LicenseKey $license = null): ?array
    {
        $license ??= LicenseKey::query()->first();
        if (! $license || $license->expires_at === null) {
            return null;
        }

        $expired = $license->isExpired();
        $days = $license->daysRemaining();

        return [
            'expires_at' => $license->expires_at->toIso8601String(),
            'expires_at_fr' => $license->expires_at->format('d/m/Y'),
            'is_expired' => $expired,
            'days_remaining' => $days === null ? null : max(0, $days),
            'raw_days_remaining' => $days,
            'warning' => $expired || ($days !== null && $days <= self::REMINDER_DAYS),
            'critical' => $expired || ($days !== null && $days <= self::CONNECTION_REMINDER_DAYS),
            'message' => self::message($license, $expired, $days),
        ];
    }

    public static function message(LicenseKey $license, bool $expired, ?int $days): string
    {
        $date = $license->expires_at?->format('d/m/Y') ?? '';

        if ($expired) {
            return "La licence a expiré le {$date}. Le système est verrouillé. Veuillez contacter l'équipe d'application pour l'activer de nouveau.";
        }

        if ($days !== null && $days <= 1) {
            return "La licence sera terminée le {$date} (dans moins de 24 heures). Veuillez contacter l'équipe d'application pour l'activer de nouveau.";
        }

        $dans = $days !== null ? " (dans {$days} jours)" : '';

        return "La licence sera terminée le {$date}{$dans}. Veuillez contacter l'équipe d'application pour l'activer de nouveau.";
    }

    /**
     * Notification planifiée : à partir de J-15, une seule fois par date d'expiration.
     */
    public static function notifyAdmins(bool $force = false, ?LicenseKey $license = null): int
    {
        $license ??= LicenseKey::query()->first();
        if (! $license || $license->expires_at === null) {
            return 0;
        }

        $days = $license->daysRemaining();
        $expired = $license->isExpired();
        if (! $expired && ($days === null || $days > self::REMINDER_DAYS)) {
            return 0;
        }

        if (! $force) {
            $key = 'license:expiry:notified:'.$license->expires_at->toDateString();
            if (! Cache::add($key, true, now()->addDays(30))) {
                return 0;
            }
        }

        return self::createNotifications($license);
    }

    /**
     * Notification à chaque connexion quand il reste 7 jours ou moins (ou licence expirée).
     */
    public static function notifyOnConnection(?LicenseKey $license = null): int
    {
        $license ??= LicenseKey::query()->first();
        if (! $license || $license->expires_at === null) {
            return 0;
        }

        $days = $license->daysRemaining();
        if (! $license->isExpired() && ($days === null || $days > self::CONNECTION_REMINDER_DAYS)) {
            return 0;
        }

        return self::createNotifications($license);
    }

    private static function createNotifications(LicenseKey $license): int
    {
        $expired = $license->isExpired();
        $days = $license->daysRemaining();
        $message = self::message($license, $expired, $days);
        $type = $expired ? self::TYPE_EXPIRED : self::TYPE_EXPIRING;

        $userIds = User::query()
            ->whereIn('role', ['admin', 'dv'])
            ->where('active', true)
            ->pluck('id');

        $sent = 0;
        foreach ($userIds as $userId) {
            UserNotification::create([
                'user_id' => $userId,
                'type' => $type,
                'demande_id' => null,
                'message' => $message,
                'created_at' => now(),
            ]);
            $sent++;
        }

        return $sent;
    }
}
