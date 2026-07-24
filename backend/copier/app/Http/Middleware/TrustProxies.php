<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * Only trust explicitly configured proxies.
     * Example .env:
     * TRUSTED_PROXIES=127.0.0.1,::1,192.168.100.70
     *
     * @var array<int, string>|string|null
     */
    protected $proxies;

    /**
     * @var int
     */
    protected $headers =
        Request::HEADER_X_FORWARDED_FOR |
        Request::HEADER_X_FORWARDED_HOST |
        Request::HEADER_X_FORWARDED_PORT |
        Request::HEADER_X_FORWARDED_PROTO |
        Request::HEADER_X_FORWARDED_AWS_ELB;

    public function __construct()
    {
        $raw = trim((string) env('TRUSTED_PROXIES', ''));
        if ($raw === '') {
            $this->proxies = null;

            return;
        }
        $this->proxies = array_values(array_filter(array_map('trim', explode(',', $raw))));
    }
}
