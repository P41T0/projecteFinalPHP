<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use LogicException;
use Symfony\Component\HttpFoundation\Response;

class EnsureHttps
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Config::boolean('app.enforce_https') || $request->secure()) {
            return $next($request);
        }

        $origin = Config::string('app.url');
        $parts = parse_url($origin);

        if (filter_var($origin, FILTER_VALIDATE_URL) === false
            || $parts === false
            || ($parts['scheme'] ?? null) !== 'https'
            || ! isset($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
            || ! in_array($parts['path'] ?? '', ['', '/'], true)) {
            throw new LogicException('ENFORCE_HTTPS requires APP_URL to be an HTTPS origin.');
        }

        return redirect()->away(rtrim($origin, '/').$request->getRequestUri(), 308);
    }
}
