<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;

class SendHttpTrace implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $requestId,
        public readonly string $method,
        public readonly string $path,
        public readonly int $status,
        public readonly float $durationMilliseconds,
        public readonly int $responseBytes,
    ) {}

    public function handle(): void
    {
        $endpoint = config('integrations.otel.endpoint');
        if (! is_string($endpoint) || $endpoint === '') {
            return;
        }

        $endUnixSeconds = (int) now()->getTimestamp();
        $startUnixSeconds = (int) now()->subMilliseconds((int) ceil($this->durationMilliseconds))->getTimestamp();
        $startTimeUnixNano = (string) ($startUnixSeconds * 1_000_000_000);
        $endTimeUnixNano = (string) ($endUnixSeconds * 1_000_000_000);

        Http::timeout(2)->post(rtrim($endpoint, '/').'/v1/traces', [
            'resourceSpans' => [[
                'resource' => [
                    'attributes' => [[
                        'key' => 'service.name',
                        'value' => ['stringValue' => 'projecte-final-php'],
                    ]],
                ],
                'scopeSpans' => [[
                    'scope' => ['name' => 'laravel-request-context'],
                    'spans' => [[
                        'traceId' => bin2hex(random_bytes(16)),
                        'spanId' => bin2hex(random_bytes(8)),
                        'name' => "{$this->method} {$this->path}",
                        'kind' => 2,
                        'startTimeUnixNano' => $startTimeUnixNano,
                        'endTimeUnixNano' => $endTimeUnixNano,
                        'attributes' => [
                            ['key' => 'http.request.method', 'value' => ['stringValue' => $this->method]],
                            ['key' => 'url.path', 'value' => ['stringValue' => $this->path]],
                            ['key' => 'http.response.status_code', 'value' => ['intValue' => (string) $this->status]],
                            ['key' => 'http.response.body.size', 'value' => ['intValue' => (string) $this->responseBytes]],
                            ['key' => 'app.request.id', 'value' => ['stringValue' => $this->requestId]],
                        ],
                    ]],
                ]],
            ]],
        ]);
    }
}
