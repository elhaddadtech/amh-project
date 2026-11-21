<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\IpWhitelistEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\Process\Process;

class IpWhitelistController extends Controller
{
    public function index(): JsonResponse
    {
        $entries = IpWhitelistEntry::query()
            ->orderBy('ip_address')
            ->get();

        return response()->json([
            'data' => $entries,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ip_address' => ['required', 'string', 'max:64', 'unique:ip_whitelist_entries,ip_address'],
            'label' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $ipAddress = trim((string) $data['ip_address']);
        if (! $this->isIpOrCidr($ipAddress)) {
            return response()->json(['message' => 'Format IP invalide.'], 422);
        }

        $entry = IpWhitelistEntry::query()->create([
            'ip_address' => $ipAddress,
            'label' => $data['label'] ?? null,
            'is_active' => $data['is_active'] ?? true,
            'integrity_hash' => IpWhitelistEntry::generateHash($ipAddress),
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'IP autorisée ajoutée.',
            'data' => $entry,
        ], 201);
    }

    public function update(Request $request, IpWhitelistEntry $ipWhitelistEntry): JsonResponse
    {
        $data = $request->validate([
            'ip_address' => ['sometimes', 'string', 'max:64', 'unique:ip_whitelist_entries,ip_address,'.$ipWhitelistEntry->id],
            'label' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('ip_address', $data)) {
            $ipAddress = trim((string) $data['ip_address']);
            if (! $this->isIpOrCidr($ipAddress)) {
                return response()->json(['message' => 'Format IP invalide.'], 422);
            }
            $ipWhitelistEntry->ip_address = $ipAddress;
            $ipWhitelistEntry->integrity_hash = IpWhitelistEntry::generateHash($ipAddress);
        }
        if (array_key_exists('label', $data)) {
            $ipWhitelistEntry->label = $data['label'];
        }
        if (array_key_exists('is_active', $data)) {
            $ipWhitelistEntry->is_active = $data['is_active'];
        }
        $ipWhitelistEntry->updated_by = $request->user()->id;
        $ipWhitelistEntry->save();

        return response()->json([
            'message' => 'IP autorisée mise à jour.',
            'data' => $ipWhitelistEntry->fresh(),
        ]);
    }

    public function destroy(IpWhitelistEntry $ipWhitelistEntry): JsonResponse
    {
        $ipWhitelistEntry->delete();

        return response()->json([
            'message' => 'IP autorisée supprimée.',
        ]);
    }

    public function discover(Request $request): JsonResponse
    {
        $known = IpWhitelistEntry::query()->pluck('ip_address')->all();
        $knownSet = array_fill_keys(array_map('strval', $known), true);

        $ips = $this->discoverIpsFromArpTable();
        $data = array_map(function (string $ip) use ($knownSet) {
            return [
                'ip_address' => $ip,
                'already_whitelisted' => isset($knownSet[$ip]),
            ];
        }, $ips);

        return response()->json(['data' => $data]);
    }

    public function storeMany(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ips' => ['required', 'array', 'min:1'],
            'ips.*' => ['required', 'string', 'max:64'],
            'label' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $added = 0;
        foreach ($data['ips'] as $rawIp) {
            $ipAddress = trim((string) $rawIp);
            if (! $this->isIpOrCidr($ipAddress)) {
                continue;
            }
            $exists = IpWhitelistEntry::query()->where('ip_address', $ipAddress)->exists();
            if ($exists) {
                continue;
            }
            IpWhitelistEntry::query()->create([
                'ip_address' => $ipAddress,
                'label' => $data['label'] ?? 'Scan réseau',
                'is_active' => $data['is_active'] ?? true,
                'integrity_hash' => IpWhitelistEntry::generateHash($ipAddress),
                'created_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
            ]);
            $added++;
        }

        return response()->json([
            'message' => sprintf('%d IP ajoutée(s).', $added),
            'added' => $added,
        ]);
    }

    private function isIpOrCidr(string $value): bool
    {
        if (filter_var($value, FILTER_VALIDATE_IP)) {
            return true;
        }
        if (! str_contains($value, '/')) {
            return false;
        }
        [$base, $prefix] = explode('/', $value, 2);
        if (! ctype_digit($prefix)) {
            return false;
        }
        if (! filter_var($base, FILTER_VALIDATE_IP)) {
            return false;
        }
        $max = str_contains($base, ':') ? 128 : 32;

        return (int) $prefix >= 0 && (int) $prefix <= $max;
    }

    /**
     * @return list<string>
     */
    private function discoverIpsFromArpTable(): array
    {
        $command = strtoupper(substr(PHP_OS_FAMILY, 0, 3)) === 'WIN' ? ['arp', '-a'] : ['arp', '-an'];
        $process = new Process($command);
        $process->setTimeout(8);
        $process->run();

        if (! $process->isSuccessful()) {
            return [];
        }

        $out = (string) $process->getOutput();
        preg_match_all('/\b((?:\d{1,3}\.){3}\d{1,3})\b/', $out, $matches);
        $ips = array_values(array_unique(array_filter($matches[1] ?? [], function ($ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                return false;
            }

            return ! str_starts_with($ip, '127.');
        })));
        sort($ips);

        return $ips;
    }
}
