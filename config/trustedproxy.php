<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Reverse proxy IP addresses/CIDRs (e.g. Cloudflare, Nginx, Load Balancer)
    | allowed to forward X-Forwarded-* client IP, host, and HTTPS protocol.
    |
    */
    'proxies' => env('TRUSTED_PROXIES'),
];
