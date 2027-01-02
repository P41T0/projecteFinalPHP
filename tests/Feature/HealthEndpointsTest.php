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
