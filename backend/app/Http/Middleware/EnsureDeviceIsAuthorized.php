<?php

namespace App\Http\Middleware;

use App\Models\AppSetting;
use App\Models\AuthorizedDevice;
use App\Support\SuperAdminIdentity;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDeviceIsAuthorized
{
    public function handle(Request $request, Closure $next): Response
    {
        // On ne bloque pas le super admin
        $isSuperAdmin = SuperAdminIdentity::is($request->user());

        if ($isSuperAdmin) {
            return $next($request);
        }

        // Vérifier si le filtrage par appareil est activé globalement
        if (! AppSetting::deviceFilteringEnabled()) {
            return $next($request);
        }

        $deviceUuid = $request->header('X-Device-UUID');
        $deviceName = $request->header('X-Device-Name', 'Appareil inconnu');
        $platform = strtolower(trim((string) $request->header('X-Device-Platform', '')));
        if (! in_array($platform, ['android', 'windows', 'web'], true)) {
            $platform = 'web';
        }
        $appVersion = trim((string) $request->header('X-Device-App-Version', ''));
        if ($appVersion === '') {
            $appVersion = null;
        }

        if (! $deviceUuid) {
            return response()->json([
                'message' => 'Identifiant d\'appareil manquant (X-Device-UUID requis)',
                'code' => 'DEVICE_UUID_MISSING'
            ], 403);
        }

        $device = AuthorizedDevice::where('device_uuid', $deviceUuid)->first();

        if (! $device) {
            // Enregistrer l'appareil pour approbation ultérieure
            $device = AuthorizedDevice::create([
                'device_uuid' => $deviceUuid,
                'device_name' => $deviceName,
                'platform' => $platform,
                'app_version' => $appVersion,
                'ip_address' => $request->ip(),
                'status' => 'pending',
                'last_seen_at' => now(),
            ]);

            return response()->json([
                'message' => 'Cet appareil n\'est pas encore autorisé. Veuillez contacter votre administrateur.',
                'code' => 'DEVICE_PENDING'
            ], 403);
        }

        if ($device->status === 'blocked') {
            return response()->json([
                'message' => 'Cet appareil a été bloqué.',
                'code' => 'DEVICE_BLOCKED'
            ], 403);
        }

        if ($device->status !== 'authorized') {
            return response()->json([
                'message' => 'Accès en attente d\'autorisation.',
                'code' => 'DEVICE_NOT_AUTHORIZED'
            ], 403);
        }

        // Mettre à jour la présence réseau de l'appareil uniquement quand
        // quelque chose change (ou après 60 s), pour éviter un UPDATE à chaque
        // requête API alors que le filtrage par appareil est actif.
        $ip = $request->ip();
        $name = $deviceName !== 'Appareil inconnu' ? $deviceName : $device->device_name;
        $lastSeenTs = $device->last_seen_at?->getTimestamp() ?? 0;
        if (
            (string) $ip !== (string) $device->ip_address
            || $name !== $device->device_name
            || $platform !== $device->platform
            || (string) $appVersion !== (string) $device->app_version
            || (time() - $lastSeenTs) >= 60
        ) {
            $device->update([
                'ip_address' => $ip,
                'device_name' => $name,
                'platform' => $platform,
                'app_version' => $appVersion ?? $device->app_version,
                'last_seen_at' => now(),
            ]);
        }

        return $next($request);
    }
}
