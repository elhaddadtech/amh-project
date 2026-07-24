<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LicenseKey;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LicenseAdminController extends Controller
{
    public function show(): JsonResponse
    {
        $license = LicenseKey::query()->first();

        return response()->json([
            'data' => $license,
        ]);
    }

    public function upsert(Request $request): JsonResponse
    {
        $data = $request->validate([
            'mac_address' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $license = LicenseKey::query()->first();
        if (! $license) {
            $license = new LicenseKey();
            $license->created_by = $request->user()->id;
        }

        $license->mac_address = $data['mac_address'];
        $license->notes = $data['notes'] ?? null;
        $license->updated_by = $request->user()->id;
        $license->save();

        return response()->json([
            'message' => 'Licence MAC enregistrée.',
            'data' => $license->fresh(),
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
}
