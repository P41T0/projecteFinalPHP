<?php

namespace App\Http\Middleware;

use App\Jobs\SendHttpTrace;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class RequestContext
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = hrtime(true);
        $requestId = $request->headers->get('X-Request-ID');
        if (! is_string($requestId) || $requestId === '' || strlen($requestId) > 128) {
            $requestId = bin2hex(random_bytes(16));
        }

        $request->headers->set('X-Request-ID', $requestId);
        Log::withContext(['request_id' => $requestId]);

        $response = $next($request);
        $response->headers->set('X-Request-ID', $requestId);
        $durationMilliseconds = (hrtime(true) - $startedAt) / 1_000_000;

        Log::info('HTTP request completed.', [
            'request_id' => $requestId,
            'method' => $request->method(),
            'path' => '/'.ltrim($request->path(), '/'),
            'status' => $response->getStatusCode(),
            'duration_ms' => round($durationMilliseconds, 2),
            'response_bytes' => strlen((string) $response->getContent()),
        ]);

        $otelEndpoint = config('integrations.otel.endpoint');
        if (is_string($otelEndpoint) && $otelEndpoint !== '') {
            dispatch(new SendHttpTrace(
                $requestId,
                $request->method(),
                '/'.ltrim($request->path(), '/'),
                $response->getStatusCode(),
                $durationMilliseconds,
                strlen((string) $response->getContent()),
            ));
        }

        return $response;
    }
}
