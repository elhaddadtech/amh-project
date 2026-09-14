<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictSuperAdminScope
{
    private const SUPER_ADMIN_EMAIL = 'a.elhaddad@uca.ac.ma';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || (string) $user->role !== 'super_admin' || strcasecmp((string) $user->email, self::SUPER_ADMIN_EMAIL) !== 0) {
            return $next($request);
        }

        $path = trim((string) $request->path(), '/');
        $allowed = [
            'api/logout',
            'api/user',
            'api/demandes-historique',
            'api/super-admin/license',
            'api/super-admin/license/generate-serial',
            'api/super-admin/detected-ip',
            'api/super-admin/app-settings/terrain',
            'api/super-admin/centre-configuration',
            'api/super-admin/centre-assets',
            'api/super-admin/backup-settings',
            'api/super-admin/backup-settings/test-drive',
            'api/super-admin/backup-settings/clear-key',
            'api/super-admin/backup-runs',
            'api/super-admin/backup-runs/manual',
            'api/super-admin/ip-whitelist',
            'api/super-admin/ip-whitelist/discover',
            'api/super-admin/ip-whitelist/bulk-store',
            'api/super-admin/notification-sound',
            'api/monitoring/users',
            'api/monitoring/detected-ip',
        ];
        if (
            in_array($path, $allowed, true)
            || str_starts_with($path, 'api/demandes-historique/')
            || str_starts_with($path, 'api/photos-documents/')
            || str_starts_with($path, 'api/super-admin/centre-assets/')
            || str_starts_with($path, 'api/super-admin/backup-runs/')
            || str_starts_with($path, 'api/super-admin/ip-whitelist/')
            || str_starts_with($path, 'api/monitoring/')
        ) {
            return $next($request);
        }

        return response()->json(['message' => 'Accès non autorisé.'], 403);
    }
}
