<?php

use App\Models\User;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

test('selected locale is retained for authentication and settings pages', function (string $locale, string $loginText, string $settingsText) {
    $this->get('/lang/'.$locale);

    $this->get(route('login'))
        ->assertOk()
        ->assertSee($loginText);

    $this->actingAs(User::factory()->create())
        ->get(route('appearance.edit'))
        ->assertOk()
        ->assertSee($settingsText)
        ->assertSee($locale === 'ca' ? 'Clar' : 'Claro');
})->with([
    'Catalan' => ['ca', 'Inicia sessió al teu compte', 'Aparença'],
    'Spanish' => ['es', 'Inicia sesión en tu cuenta', 'Apariencia'],
]);

test('language switcher is available in navigation and account settings', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('inici'))
        ->assertOk()
        ->assertSee('Language · EN')
        ->assertSee('Català')
        ->assertSee('English')
        ->assertSee('Español')
        ->assertSee(route('localization', ['idioma' => 'ca']))
        ->assertSee(route('localization', ['idioma' => 'en']))
        ->assertSee(route('localization', ['idioma' => 'es']));

    $this->get(route('profile.edit'))
        ->assertOk()
        ->assertDontSee(__('Manage your profile and account settings'))
        ->assertSee('Language · EN')
        ->assertSee('Català')
        ->assertSee('Español');
});

test('language switcher changes and retains the selected locale', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('profile.edit'));
    $this->get(route('localization', ['idioma' => 'es']))
        ->assertRedirect(route('profile.edit', absolute: false));

    $this->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Idioma · ES')
        ->assertSee('Actualiza tu nombre y dirección de correo electrónico');
});

test('passkey prompts translate their placeholders in every supported locale', function (string $locale, string $expected) {
    expect(__('account.confirm_remove_passkey', ['name' => 'Phone'], $locale))->toContain($expected);
})->with([
    ['ca', 'clau d\'accés «Phone»'],
    ['es', 'clave de acceso «Phone»'],
    ['en', 'passkey "Phone"'],
]);

test('new validation and password rules return localized messages', function (string $locale, string $lowercase, string $mixed, string $numbers) {
    App::setLocale($locale);

    $validator = Validator::make(
        ['code' => 'ABC', 'password' => 'lowercase'],
        ['code' => ['lowercase'], 'password' => [Password::min(4)->mixedCase()->numbers()]],
    );

    expect($validator->errors()->get('code'))->toContain($lowercase)
        ->and($validator->errors()->get('password'))->toContain($mixed, $numbers);
})->with([
    ['ca', 'El camp code ha d’estar en minúscules.', 'El camp contrasenya ha de contenir almenys una lletra majúscula i una de minúscula.', 'El camp contrasenya ha de contenir almenys un número.'],
    ['es', 'El campo code debe estar en minúsculas.', 'El campo contraseña debe contener al menos una letra mayúscula y una minúscula.', 'El campo contraseña debe contener al menos un número.'],
    ['en', 'The code field must be lowercase.', 'The password field must contain at least one uppercase and one lowercase letter.', 'The password field must contain at least one number.'],
]);

test('the retained welcome template supports every locale', function (string $locale, string $heading, string $documentation) {
    App::setLocale($locale);

    $this->view('welcome')->assertSee($heading)->assertSee($documentation);
})->with([
    ['ca', 'Comencem', 'Documentació'],
    ['es', 'Empecemos', 'Documentación'],
    ['en', "Let's get started", 'Documentation'],
]);
