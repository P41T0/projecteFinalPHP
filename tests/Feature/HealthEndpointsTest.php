<?php

test('the liveness endpoint reports process health', function () {
    $this->get('/health/live')
        ->assertOk()
        ->assertExactJson(['status' => 'ok']);
});

test('the readiness endpoint reports database, cache, and queue health', function () {
    $this->get('/health/ready')
        ->assertOk()
        ->assertExactJson(['status' => 'ready']);
});

test('web requests include a bounded request identifier', function () {
    $response = $this->withHeader('X-Request-ID', 'trace-123')
        ->get('/health/live');

    $response->assertOk()
        ->assertHeader('X-Request-ID', 'trace-123');

    $response = $this->withHeader('X-Request-ID', str_repeat('x', 129))
        ->get('/health/live')
        ->assertOk();

    expect(strlen((string) $response->headers->get('X-Request-ID')))->toBe(32);
});

test('web responses use a nonce CSP without unsafe inline scripts', function () {
    $response = $this->get('/health/live');
    $policy = (string) $response->headers->get('Content-Security-Policy');

    expect($policy)
        ->toContain("script-src 'self' 'nonce-")
        ->not->toContain("'unsafe-eval'");
    preg_match('/script-src[^;]+/', $policy, $matches);
    expect($matches[0] ?? '')->not->toContain("'unsafe-inline'");
});

test('Livewire serves its CSP-safe Alpine build', function () {
    $response = $this->get('/login');

    expect(app('livewire')->isCspSafe())->toBeTrue()
        ->and($response->getContent())->toMatch('/livewire\.js\?id=[^"]+-csp/');
});
