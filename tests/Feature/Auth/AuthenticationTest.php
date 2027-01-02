<?php

use App\Models\User;
use Laravel\Fortify\Features;

test('login screen can be rendered', function () {
    config(['app.name' => 'Electronics store']);

    $response = $this->get(route('login'));

    $response->assertOk()
        ->assertSee('Electronics store')
        ->assertSee('window.matchMedia')
        ->assertDontSee('laravel.com')
        ->assertDontSee('class="dark"');
});

test('login screen uses the configured application name', function () {
    config(['app.name' => 'Custom store']);

    $this->get(route('login'))->assertOk()->assertSee('<title>Custom store</title>', false);
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();
    $oldSessionId = $this->app['session']->getId();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
    expect($this->app['session']->getId())->not->toBe($oldSessionId);
});

test('invalid login credentials show the same localized error', function (string $locale, string $message, string $invalidCredential, bool $twoFactor) {
    $user = $twoFactor ? User::factory()->withTwoFactor()->create() : User::factory()->create();

    $response = $this->withSession(['locale' => $locale])
        ->from(route('login'))
        ->post(route('login.store'), [
            'email' => $invalidCredential !== 'password' ? 'unknown@example.com' : $user->email,
            'password' => $invalidCredential !== 'email' ? 'wrong-password' : 'password',
        ]);

    $response->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => $message])
        ->assertSessionDoesntHaveErrors('password');

    $this->assertGuest();
    $this->get(route('login'))->assertOk()->assertSee($message);
})->with([
    'Catalan' => ['ca', 'Usuari o contrasenya incorrecta.'],
    'Spanish' => ['es', 'Usuario o contraseña incorrecta.'],
    'English' => ['en', 'Incorrect username or password.'],
])->with(['email', 'password', 'both'])->with([false, true]);

test('invalid login credentials return the localized error in JSON', function () {
    $user = User::factory()->create();

    $this->withSession(['locale' => 'es'])
        ->postJson(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email' => 'Usuario o contraseña incorrecta.']);

    $this->assertGuest();
});

test('missing login fields retain their required validation errors', function (array $credentials, array $missing) {
    $response = $this->withSession(['locale' => 'ca'])
        ->post(route('login.store'), $credentials);

    $response->assertSessionHasErrors($missing);
    $errors = session('errors')->getBag('default')->all();
    expect($errors)->not->toContain('Usuari o contrasenya incorrecta.');
    $this->assertGuest();
})->with([
    'both fields' => [[], ['email', 'password']],
    'email' => [['password' => 'password'], ['email']],
    'password' => [['email' => 'user@example.com'], ['password']],
]);

test('users with two factor enabled are redirected to two factor challenge', function () {
    if (! Features::canManageTwoFactorAuthentication()) {
        $this->markTestSkipped('Two-factor authentication is not enabled.');
    }

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('two-factor.login'));
    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});
