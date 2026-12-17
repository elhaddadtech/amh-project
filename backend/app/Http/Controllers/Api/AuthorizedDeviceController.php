<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\AuthorizedDevice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthorizedDeviceController extends Controller
{
    public function index(): JsonResponse
    {
        $devices = AuthorizedDevice::query()
            ->with('authorizer:id,nom,email')
            ->orderBy('status', 'asc')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function (AuthorizedDevice $device) {
                return array_merge($device->toArray(), [
                    'platform_label' => $device->platformLabel(),
                ]);
            });

        return response()->json([
            'device_filtering_enabled' => AppSetting::deviceFilteringEnabled(),
            'latest_app_version' => AppSetting::latestAppVersion(),
            'devices' => $devices,
        ]);
    }

    public function updateLatestVersion(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'version' => ['required', 'string', 'max:32'],
        ]);

        AppSetting::setValue(AppSetting::KEY_LATEST_APP_VERSION, trim($validated['version']));

        return response()->json([
            'message' => 'Dernière version mise à jour.',
            'latest_app_version' => AppSetting::latestAppVersion(),
        ]);
    }

    public function toggleFiltering(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        AppSetting::setValue(AppSetting::KEY_DEVICE_FILTERING_ENABLED, $validated['enabled']);

        return response()->json([
            'message' => $validated['enabled'] ? 'Filtrage par appareil activé.' : 'Filtrage par appareil désactivé.',
            'device_filtering_enabled' => $validated['enabled'],
        ]);
    }

    public function authorizeDevice(Request $request, AuthorizedDevice $device): JsonResponse
    {
        $device->update([
            'status' => 'authorized',
            'authorized_at' => now(),
            'authorized_by' => $request->user()?->id,
        ]);

        return response()->json([
            'message' => 'Appareil autorisé avec succès.',
            'device' => $device->fresh('authorizer:id,nom,email'),
        ]);
    }

    /** Autorisation manuelle par UUID (appareil pas encore connecté). */
    public function authorizeByUuid(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_uuid' => ['required', 'string', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ]);

        $device = AuthorizedDevice::firstOrCreate(
            ['device_uuid' => $validated['device_uuid']],
            [
                'device_name' => $validated['device_name'],
                'platform' => 'web',
                'status' => 'pending',
            ],
        );

        $device->update([
            'status' => 'authorized',
            'authorized_at' => now(),
            'authorized_by' => $request->user()?->id,
        ]);
        if ($validated['device_name']) {
            $device->device_name = $validated['device_name'];
        }

        return response()->json([
            'message' => 'Appareil autorisé avec succès.',
            'device' => array_merge($device->fresh('authorizer:id,nom,email')->toArray(), [
                'platform_label' => $device->platformLabel(),
            ]),
        ]);
    }

    public function blockDevice(Request $request, AuthorizedDevice $device): JsonResponse
    {
        $device->update([
            'status' => 'blocked',
            'authorized_at' => null,
            'authorized_by' => $request->user()?->id,
        ]);

        return response()->json([
            'message' => 'Appareil bloqué.',
            'device' => $device->fresh('authorizer:id,nom,email'),
        ]);
    }

    public function destroy(AuthorizedDevice $device): JsonResponse
    {
        $device->delete();

        return response()->json([
            'message' => 'Appareil supprimé de la liste.',
        ]);
    }
}
