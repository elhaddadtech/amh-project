<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LicenseKey;
use App\Support\LicenseSerial;
use App\Support\MachineFingerprint;
use App\Support\SystemAccessGate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LicenseAdminController extends Controller
{
    public function show(): JsonResponse
    {
        $license = LicenseKey::query()->first();

        return response()->json([
            'data' => $this->enrichPayload($license),
        ]);
    }

    public function generateSerial(Request $request): JsonResponse
    {
        $data = $request->validate([
            'mac_address' => ['required', 'string', 'max:100'],
        ]);

        $serial = LicenseSerial::generate((string) $data['mac_address']);

        return response()->json([
            'serial' => $serial,
            'mac_address' => LicenseSerial::normalizeMac((string) $data['mac_address']),
        ]);
    }

    public function upsert(Request $request): JsonResponse
    {
        $data = $request->validate([
            'mac_address' => ['required', 'string', 'max:100'],
            'serial' => ['nullable', 'string', 'max:100'],
            'is_activated' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $license = LicenseKey::query()->first();
        if (! $license) {
            $license = new LicenseKey();
            $license->created_by = $request->user()->id;
        }

        $mac = strtoupper(trim((string) $data['mac_address']));
        $wasActivated = (bool) $license->is_activated;

        $license->mac_address = $mac;
        $license->notes = $data['notes'] ?? null;

        $serial = trim((string) ($data['serial'] ?? ''));
        if ($serial === '' || ! LicenseSerial::verify($serial, $mac)) {
            $serial = LicenseSerial::generate($mac);
        }
        $license->serial = $serial;

        if (array_key_exists('is_activated', $data)) {
            $activated = (bool) $data['is_activated'];
            $license->is_activated = $activated;
            if ($activated && ! $wasActivated) {
                $license->activated_at = now();
            } elseif (! $activated && $wasActivated) {
                $license->deactivated_at = now();
            }
        }

        $license->updated_by = $request->user()->id;
        $license->save();

        MachineFingerprint::clearCache();

        return response()->json([
            'message' => 'Licence enregistrée.',
            'data' => $this->enrichPayload($license->fresh()),
        ]);
    }

    public function detectedIp(Request $request): JsonResponse
    {
        return response()->json([
            'data' => [
                'detected_ip' => (string) $request->ip(),
                'detected_ips_chain' => array_values(array_map('strval', $request->ips())),
                'headers' => [
                    'x-forwarded-for' => (string) $request->headers->get('x-forwarded-for', ''),
                    'x-real-ip' => (string) $request->headers->get('x-real-ip', ''),
                    'cf-connecting-ip' => (string) $request->headers->get('cf-connecting-ip', ''),
                ],
                'server' => [
                    'remote_addr' => (string) $request->server('REMOTE_ADDR', ''),
                    'server_addr' => (string) $request->server('SERVER_ADDR', ''),
                ],
            ],
        ]);
    }

    private function enrichPayload(?LicenseKey $license): ?array
    {
        $payload = $license?->toApiPayload();
        if ($payload === null) {
            return null;
        }

        $payload['detected_machine_macs'] = SystemAccessGate::detectedMacAddresses();
        $payload['machine_mac_matches'] = SystemAccessGate::machineMacMatchesLicense();

        return $payload;
    }
}
