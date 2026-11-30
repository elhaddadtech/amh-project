<?php

namespace App\Support;

class MachineFingerprint
{
    private const CACHE_KEY = 'amh.machine.mac_addresses';
    private const CACHE_TTL = 300;

    /**
     * @return list<string> normalized (uppercase, no separator) MAC addresses
     */
    public static function macAddresses(bool $force = false): array
    {
        if ($force) {
            static::clearCache();
        }

        return (array) cache()->remember(
            self::CACHE_KEY,
            self::CACHE_TTL,
            fn () => static::detect()
        );
    }

    public static function clearCache(): void
    {
        cache()->forget(self::CACHE_KEY);
    }

    public static function hasMac(string $normalizedMac): bool
    {
        if ($normalizedMac === '') {
            return false;
        }

        return in_array($normalizedMac, static::macAddresses(), true);
    }

    /**
     * @return list<string>
     */
    private static function detect(): array
    {
        $macs = PHP_OS_FAMILY === 'Windows' ? static::detectWindows() : static::detectLinux();

        return array_values(array_unique(array_filter($macs)));
    }

    /**
     * @return list<string>
     */
    private static function detectWindows(): array
    {
        // Voie normale : API réseau de PHP, sans processus externe.
        // Évite les fenêtres console (getmac/ipconfig) qui clignotaient toutes
        // les 5 minutes lorsque le backend tourne sans console (Apache/Octane).
        $macs = static::detectWindowsNative();
        if ($macs !== []) {
            return $macs;
        }

        // Repli exceptionnel : uniquement si l'API PHP ne retourne aucune MAC.
        // PowerShell est lancé en fenêtre masquée pour ne rien afficher.
        foreach (static::run('powershell -NoProfile -NonInteractive -WindowStyle Hidden -Command "getmac /FO CSV /NH"') as $line) {
            $fields = str_getcsv((string) $line, ',', '"', '\\');
            $first = (string) ($fields[0] ?? '');
            $normalized = LicenseSerial::normalizeMac($first);
            if (strlen($normalized) === 12) {
                $macs[] = $normalized;
            }
        }
        $macs = array_values(array_unique($macs));

        if ($macs === []) {
            $macs = static::extractMacsFromText(implode("\n", static::run(
                'powershell -NoProfile -NonInteractive -WindowStyle Hidden -Command "ipconfig /all"'
            )));
        }

        if ($macs === []) {
            $macs = static::extractMacsFromText(
                implode("\n", static::run(
                    'powershell -NoProfile -NonInteractive -WindowStyle Hidden -Command "Get-NetAdapter -Physical | Select-Object -ExpandProperty MacAddress"'
                ))
            );
        }

        return $macs;
    }

    /**
     * Adresses MAC via `net_get_interfaces()` (aucun processus externe).
     * Les adaptateurs Wi-Fi Direct et loopback sont ignorés : leurs adresses
     * sont éphémères et `getmac` ne les listait pas auparavant.
     *
     * @return list<string>
     */
    private static function detectWindowsNative(): array
    {
        if (! function_exists('net_get_interfaces')) {
            return [];
        }

        $interfaces = @net_get_interfaces();
        if (! is_array($interfaces)) {
            return [];
        }

        $macs = [];
        foreach ($interfaces as $interface) {
            $description = (string) ($interface['description'] ?? '');
            if (stripos($description, 'Wi-Fi Direct') !== false || stripos($description, 'Loopback') !== false) {
                continue;
            }

            $normalized = LicenseSerial::normalizeMac((string) ($interface['mac'] ?? ''));
            if (strlen($normalized) === 12 && $normalized !== '000000000000') {
                $macs[] = $normalized;
            }
        }

        return array_values(array_unique($macs));
    }

    /**
     * @return list<string>
     */
    private static function detectLinux(): array
    {
        $macs = [];

        foreach (glob('/sys/class/net/*/address') ?: [] as $path) {
            $content = @file_get_contents($path);
            if ($content === false) {
                continue;
            }
            $normalized = LicenseSerial::normalizeMac(trim($content));
            if (strlen($normalized) === 12 && $normalized !== '000000000000') {
                $macs[] = $normalized;
            }
        }
        $macs = array_values(array_unique($macs));

        if ($macs === []) {
            $macs = static::extractMacsFromText(implode("\n", static::run('ip link show')));
        }

        return $macs;
    }

    /**
     * @return list<string>
     */
    private static function extractMacsFromText(string $text): array
    {
        if (! preg_match_all('/([0-9A-Fa-f]{2}[:-][0-9A-Fa-f]{2}[:-][0-9A-Fa-f]{2}[:-][0-9A-Fa-f]{2}[:-][0-9A-Fa-f]{2}[:-][0-9A-Fa-f]{2})/', $text, $matches)) {
            return [];
        }

        $macs = [];
        foreach ($matches[1] as $raw) {
            $normalized = LicenseSerial::normalizeMac($raw);
            if (strlen($normalized) === 12 && $normalized !== '000000000000') {
                $macs[] = $normalized;
            }
        }

        return array_values(array_unique($macs));
    }

    /**
     * @return list<string>
     */
    private static function run(string $command): array
    {
        if (! function_exists('exec')) {
            return [];
        }

        $output = [];
        @exec($command, $output, $code);

        return is_array($output) ? array_values(array_map('strval', $output)) : [];
    }
}
