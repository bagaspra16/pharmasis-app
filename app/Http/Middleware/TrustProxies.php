<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * The trusted proxies for this application.
     *
     * @var array<int, string>|string|null
     */
    /**
     * Do not trust arbitrary proxy headers by default.
     * Set TRUSTED_PROXIES to your explicit proxy/CDN IP ranges in production.
     */
    protected $proxies = null;

    /**
     * Set TRUSTED_PROXIES to the real proxy addresses. With '*', a server reachable
     * without a proxy lets visitors forge their address and dodge rate limits.
     */
    protected function proxies()
    {
        $set = config('app.trusted_proxies');

        return $set ? array_map('trim', explode(',', $set)) : $this->proxies;
    }

    /**
     * The headers that should be used to detect proxies.
     *
     * @var int
     */
    protected $headers =
        Request::HEADER_X_FORWARDED_FOR |
        Request::HEADER_X_FORWARDED_HOST |
        Request::HEADER_X_FORWARDED_PORT |
        Request::HEADER_X_FORWARDED_PROTO |
        Request::HEADER_X_FORWARDED_AWS_ELB;
}
