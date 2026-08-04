<?php

namespace App\Support;

class LicenseSerial
{
    public static function generate(string $mac): string
    {
        $normalized = self::normalizeMac($mac);
        $secret = (string) config('app.key', 'amh-license');
        $hash = hash_hmac('sha256', 'amh-license:'.$normalized, $secret);
        $hash = strtoupper($hash);

        $chunks = [];
        for ($i = 0; $i < 4; $i++) {
            $chunks[] = substr($hash, $i * 5, 5);
        }

        return implode('-', $chunks);
    }

    public static function verify(string $serial, string $mac): bool
    {
        return hash_equals(strtoupper(trim($serial)), self::generate($mac));
    }

    public static function normalizeMac(string $mac): string
    {
        return strtoupper(preg_replace('/[^0-9A-Fa-f]/', '', (string) $mac) ?? '');
    }
}
