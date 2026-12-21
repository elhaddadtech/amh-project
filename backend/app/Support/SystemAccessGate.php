<?php

namespace App\Support;

use App\Models\AppSetting;
use App\Models\IpWhitelistEntry;
use App\Models\LicenseKey;
use Illuminate\Http\Request;

class SystemAccessGate
{
    public static function isConfigured(): bool
    {
        // Une seule lecture de la licence : machineMacMatchesLicense() réutilise
        // cette instance au lieu de refaire un SELECT.
        $license = LicenseKey::query()->first();
        $hasActiveLicense = $license
            && (bool) $license->is_activated
            && ! $license->isExpired()
            && $license->hasValidSerial()
            && static::machineMacMatchesLicense($license);

        return $hasActiveLicense;
    }

    public static function machineMacMatchesLicense(?LicenseKey $license = null): bool
    {
        $license ??= LicenseKey::query()->first();
        if (! $license) {
            return false;
        }

        $licensed = LicenseSerial::normalizeMac((string) $license->mac_address);
        if ($licensed === '') {
            return false;
        }

        return MachineFingerprint::hasMac($licensed);
    }

    /**
     * @return list<string> normalized (uppercase, no separator) MAC addresses
     */
    public static function detectedMacAddresses(): array
    {
        return MachineFingerprint::macAddresses();
    }

    public static function isIpAllowed(Request $request): bool
    {
        if (! AppSetting::ipWhitelistingEnabled()) {
            return true;
        }

        $candidates = self::requestIpCandidates($request);
        $allowedEntries = IpWhitelistEntry::query()
            ->where('is_active', true)
            ->get()
            ->filter(function ($entry) {
                return $entry->integrity_hash === IpWhitelistEntry::generateHash($entry->ip_address);
            });

        foreach ($candidates as $ip) {
            foreach ($allowedEntries as $entry) {
                if (self::ipMatches($ip, $entry->ip_address)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private static function requestIpCandidates(Request $request): array
    {
        // request->ip()/ips() already respects trusted proxies via TrustProxies middleware.
        $raw = array_merge([(string) $request->ip()], array_map('strval', $request->ips()));
        $set = [];
        foreach ($raw as $ip) {
            $v = trim($ip);
            if ($v === '') {
                continue;
            }
            if (! filter_var(str_replace('::ffff:', '', $v), FILTER_VALIDATE_IP)) {
                continue;
            }
            $set[$v] = true;
            if ($v === '::1') {
                $set['127.0.0.1'] = true;
            } elseif ($v === '127.0.0.1') {
                $set['::1'] = true;
                foreach (self::localServerIpv4Candidates() as $lanIp) {
                    $set[$lanIp] = true;
                }
            } elseif (str_starts_with($v, '::ffff:')) {
                $mapped = substr($v, 7);
                if (filter_var($mapped, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    $set[$mapped] = true;
                }
            }
        }

        return array_keys($set);
    }

    /**
     * @return list<string>
     */
    private static function localServerIpv4Candidates(): array
    {
        $set = [];

        $host = gethostname();
        if (is_string($host) && $host !== '') {
            $resolved = @gethostbynamel($host) ?: [];
            foreach ($resolved as $ip) {
                $v = trim((string) $ip);
                if ($v !== '' && filter_var($v, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && ! str_starts_with($v, '127.')) {
                    $set[$v] = true;
                }
            }
        }

        // Optional override for complex network setups.
        $manual = trim((string) env('APP_LOCAL_IPS', ''));
        if ($manual !== '') {
            foreach (explode(',', $manual) as $part) {
                $v = trim($part);
                if ($v !== '' && filter_var($v, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && ! str_starts_with($v, '127.')) {
                    $set[$v] = true;
                }
            }
        }

        return array_keys($set);
    }

    private static function ipMatches(string $candidateIp, string $allowed): bool
    {
        if ($candidateIp === $allowed) {
            return true;
        }
        if (! str_contains($allowed, '/')) {
            return false;
        }
        [$base, $prefix] = explode('/', $allowed, 2);
        if (! ctype_digit($prefix)) {
            return false;
        }

        return self::ipInCidr($candidateIp, $base, (int) $prefix);
    }

    private static function ipInCidr(string $ip, string $network, int $prefix): bool
    {
        $ipBin = @inet_pton($ip);
        $networkBin = @inet_pton($network);
        if ($ipBin === false || $networkBin === false || strlen($ipBin) !== strlen($networkBin)) {
            return false;
        }
        $maxPrefix = strlen($ipBin) * 8;
        if ($prefix < 0 || $prefix > $maxPrefix) {
            return false;
        }
        $bytes = intdiv($prefix, 8);
        $bits = $prefix % 8;
        if ($bytes > 0 && substr($ipBin, 0, $bytes) !== substr($networkBin, 0, $bytes)) {
            return false;
        }
        if ($bits === 0) {
            return true;
        }
        $mask = (0xFF << (8 - $bits)) & 0xFF;

        return (ord($ipBin[$bytes]) & $mask) === (ord($networkBin[$bytes]) & $mask);
    }
}
