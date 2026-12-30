<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Comma-separated IP addresses or CIDR ranges of the reverse proxies whose
    | X-Forwarded-* headers are trusted. Required behind a TLS-terminating
    | proxy so that Laravel generates HTTPS URLs. Empty trusts no proxy.
    |
    */

    'proxies' => env('TRUSTED_PROXIES'),

];
