<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppTerrainSettingController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'reverification_fiche_terrain' => AppSetting::reverificationFicheTerrainRequired(),
            'auto_routing_enabled' => AppSetting::autoRoutingEnabled(),
            'notification_sounds_enabled' => AppSetting::notificationSoundsEnabled(),
            'reminder_interval_minutes' => AppSetting::reminderIntervalMinutes(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user?->hasRole('admin') && ! $user?->hasRole('super_admin')) {
            abort(403, 'Seul un administrateur peut modifier ce paramètre.');
        }

        $data = $request->validate([
            'reverification_fiche_terrain' => ['required', 'boolean'],
            'auto_routing_enabled' => ['sometimes', 'boolean'],
            'notification_sounds_enabled' => ['sometimes', 'boolean'],
            'reminder_interval_minutes' => ['sometimes', 'integer', 'min:1', 'max:60'],
        ]);

        AppSetting::setValue(
            AppSetting::KEY_REVERIFICATION_FICHE_TERRAIN,
            (bool) $data['reverification_fiche_terrain'],
        );

        if (array_key_exists('auto_routing_enabled', $data)) {
            AppSetting::setValue(
                AppSetting::KEY_AUTO_ROUTING_ENABLED,
                (bool) $data['auto_routing_enabled'],
            );
        }

        if (array_key_exists('notification_sounds_enabled', $data)) {
            AppSetting::setValue(
                AppSetting::KEY_NOTIFICATION_SOUNDS_ENABLED,
                (bool) $data['notification_sounds_enabled'],
            );
        }

        if (array_key_exists('reminder_interval_minutes', $data)) {
            AppSetting::setValue(
                AppSetting::KEY_REMINDER_INTERVAL_MINUTES,
                (int) $data['reminder_interval_minutes'],
            );
        }

        return $this->show($request);
    }
}
