<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SetSecurityHeaders
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = bin2hex(random_bytes(16));
        $request->attributes->set('csp_nonce', $nonce);
        Vite::useCspNonce($nonce);
        $response = $next($request);

        // Prevent browsers from MIME sniffing
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Prevent clickjacking attacks
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        // Retain the legacy header for older browsers; current protections come from CSP.
        $response->headers->set('X-XSS-Protection', '1; mode=block');

        // Dynamic code evaluation and unapproved inline scripts are blocked.
        $response->headers->set('Content-Security-Policy', "default-src 'self'; script-src 'self' 'nonce-{$nonce}'; style-src 'self' 'unsafe-inline'; img-src {$this->imageSources()};");

        // Browsers ignore HSTS over plain HTTP, so only send it on secure requests.
        if ($request->secure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        // Send a referrer only with details appropriate for the cross-origin policy.
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Feature Policy / Permissions Policy
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=()');

        return $response;
    }

    // Product images may be served from the origin configured for the public disk.
    private function imageSources(): string
    {
        $url = parse_url(Config::string('filesystems.disks.public.url'));

        if (! isset($url['scheme'], $url['host'])) {
            return "'self'";
        }

        $port = isset($url['port']) ? ":{$url['port']}" : '';

        return "'self' {$url['scheme']}://{$url['host']}{$port}";
    }
}
