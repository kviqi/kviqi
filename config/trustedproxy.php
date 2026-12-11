<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Reverse proxies whose X-Forwarded-* headers should be trusted: a
    | comma-separated list of IP addresses or CIDR ranges (e.g. 127.0.0.1,::1),
    | which the TrustProxies middleware splits. "*" trusts every caller, so use
    | it only when nothing can reach the app except through the proxy. Empty is
    | null, so Laravel Cloud still trusts its own proxy automatically.
    |
    */

    'proxies' => trim((string) env('TRUSTED_PROXIES', '')) ?: null,

];
