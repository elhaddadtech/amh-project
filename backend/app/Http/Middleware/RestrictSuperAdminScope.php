<?php

namespace App\Http\Middleware;

use App\Support\SuperAdminIdentity;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictSuperAdminScope
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! SuperAdminIdentity::is($user)) {
            return $next($request);
        }

        $path = trim((string) $request->path(), '/');
        $allowed = [
            'api/logout',
            'api/user',
            'api/contact',
            'api/utilisateurs',
            'api/demandes-historique',
            'api/audit-logs',
            'api/super-admin/license',
            'api/super-admin/license/generate-serial',
            'api/super-admin/detected-ip',
            'api/super-admin/app-settings/terrain',
            'api/super-admin/centre-configuration',
            'api/super-admin/centre-assets',
            'api/super-admin/backup-settings',
            'api/super-admin/backup-settings/test-drive',
            'api/super-admin/backup-settings/test-mail',
            'api/super-admin/backup-settings/test-db-path',
            'api/super-admin/backup-settings/clear-key',
            'api/super-admin/backup-runs',
            'api/super-admin/backup-runs/manual',
            'api/super-admin/backup-runs/manual-db',
            'api/super-admin/ip-whitelist',
            'api/super-admin/ip-whitelist/discover',
            'api/super-admin/ip-whitelist/bulk-store',
            'api/super-admin/notification-sound',
            'api/super-admin/questions',
            'api/super-admin/authorized-devices',
            'api/super-admin/authorized-devices/toggle',
            'api/super-admin/authorized-devices/authorize-uuid',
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
            || str_starts_with($path, 'api/super-admin/questions/')
            || str_starts_with($path, 'api/super-admin/authorized-devices')
            || str_starts_with($path, 'api/monitoring/')
        ) {
            return $next($request);
        }

        return response()->json(['message' => 'Accès non autorisé.'], 403);
    }
}
