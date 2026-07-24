<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ServeLanCommand extends Command
{
    protected $signature = 'serve:lan
                            {--host= : Forcer l\'hôte (sinon détection automatique de l\'IPv4 LAN)}
                            {--port= : Port (défaut : variable SERVER_PORT ou 8000, comme `serve`)}
                            {--tries=10 : Nombre de ports à essayer si le port est occupé}
                            {--no-reload : Ne pas recharger au changement du fichier .env}';

    protected $description = 'Lance le serveur de développement sur l’IPv4 du réseau local (détectée automatiquement).';

    public function handle(): int
    {
        $host = (string) $this->option('host');
        if ($host === '') {
            $detected = $this->detectLanIpv4();
            if ($detected !== null) {
                $host = $detected;
                $this->components->info("Hôte détecté : {$host}");
            } else {
                $host = '0.0.0.0';
                $this->components->warn('IPv4 LAN non détectée ; écoute sur 0.0.0.0 (toutes les interfaces).');
            }
        }

        $params = [
            '--host' => $host,
            '--tries' => (string) $this->option('tries'),
        ];

        $port = $this->option('port');
        if ($port !== null && $port !== '') {
            $params['--port'] = (string) $port;
        }

        if ($this->option('no-reload')) {
            $params['--no-reload'] = true;
        }

        return (int) $this->call('serve', $params);
    }

    /**
     * Première IPv4 « utile » : plages privées RFC 1918 (via net_get_interfaces si dispo),
     * sinon adresse locale utilisée pour joindre 8.8.8.8 (UDP, sans trafic réel).
     */
    private function detectLanIpv4(): ?string
    {
        if (function_exists('net_get_interfaces')) {
            foreach (net_get_interfaces() as $info) {
                foreach ($info['unicast'] ?? [] as $unicast) {
                    $ip = (string) ($unicast['address'] ?? '');
                    if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                        continue;
                    }
                    if ($ip === '127.0.0.1' || str_starts_with($ip, '169.254.')) {
                        continue;
                    }
                    if (preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.)/', $ip) === 1) {
                        return $ip;
                    }
                }
            }
        }

        $socket = @stream_socket_client('udp://8.8.8.8:53', $errno, $errstr, 0.5);
        if ($socket !== false) {
            $local = stream_socket_get_name($socket, false);
            fclose($socket);
            if (is_string($local) && str_contains($local, ':')) {
                [$ip] = explode(':', $local, 2);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && $ip !== '0.0.0.0') {
                    return $ip;
                }
            }
        }

        if (function_exists('socket_create')) {
            $s = @socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
            if ($s !== false) {
                @socket_connect($s, '8.8.8.8', 53);
                $ip = null;
                if (@socket_getsockname($s, $ip) && is_string($ip) && $ip !== '' && $ip !== '0.0.0.0') {
                    @socket_close($s);

                    return $ip;
                }
                @socket_close($s);
            }
        }

        return null;
    }
}
