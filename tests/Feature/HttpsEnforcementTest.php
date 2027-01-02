<?php

use Illuminate\Support\Facades\Route;

beforeEach(function () {
    config([
        'app.enforce_https' => true,
        'app.url' => 'https://localhost:8443',
    ]);
});

test('http redirects to the configured https origin without trusting the host', function () {
    $this->get('http://attacker.invalid:8080/health/live?test=one')
        ->assertStatus(308)
        ->assertRedirect('https://localhost:8443/health/live?test=one');

    $this->get('https://localhost:8443/health/live')->assertOk();
});

test('redirecting an insecure post does not execute its handler', function () {
    $handled = false;
    Route::post('/https-check', function () use (&$handled) {
        $handled = true;

        return response('handled');
    });

    $this->post('http://localhost:8080/https-check?test=one', ['value' => 'test'])
        ->assertStatus(308)
        ->assertRedirect('https://localhost:8443/https-check?test=one');

    expect($handled)->toBeFalse();
    $this->post('https://localhost:8443/https-check', ['value' => 'test'])->assertOk();
    expect($handled)->toBeTrue();
});

test('only trusted proxies can indicate that the original request used https', function () {
    config(['trustedproxy.proxies' => '127.0.0.1']);

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.5'])
        ->get('http://localhost:8080/health/live', ['X-Forwarded-Proto' => 'https'])
        ->assertStatus(308);

    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
        ->get('http://localhost:8080/health/live', ['X-Forwarded-Proto' => 'https'])
        ->assertOk();
});

test('http remains available when https enforcement is disabled', function () {
    config(['app.enforce_https' => false]);

    $this->get('http://localhost/health/live')->assertOk();
});

test('an invalid https origin fails instead of redirecting insecurely', function (string $origin) {
    config(['app.url' => $origin]);
    $this->withoutExceptionHandling();

    $this->get('http://localhost/health/live');
})->with([
    'http' => 'http://localhost:8080',
    'credentials' => 'https://user@localhost:8443',
    'path' => 'https://localhost:8443/path',
])->throws(LogicException::class, 'ENFORCE_HTTPS requires APP_URL to be an HTTPS origin.');
