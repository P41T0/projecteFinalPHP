<?php

use App\Models\User;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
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

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Language · EN')
        ->assertSee('Català')
        ->assertSee('English')
        ->assertSee('Español')
        ->assertSee(route('localization', ['locale' => 'ca']))
        ->assertSee(route('localization', ['locale' => 'en']))
        ->assertSee(route('localization', ['locale' => 'es']));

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
    $this->get(route('localization', ['locale' => 'es']))
        ->assertRedirect(route('profile.edit', absolute: false));

    $this->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Idioma · ES')
        ->assertSee('Actualiza tu nombre y dirección de correo electrónico');
});

test('legacy locale sessions migrate without overriding a newer preference', function () {
    $this->withSession(['idioma' => 'ca'])
        ->get(route('home'))
        ->assertOk()
        ->assertSessionHas('locale', 'ca')
        ->assertSessionMissing('idioma')
        ->assertSee('Idioma · CA');

    $this->withSession(['idioma' => 'ca', 'locale' => 'es'])
        ->get(route('home'))
        ->assertOk()
        ->assertSessionHas('locale', 'es')
        ->assertSessionMissing('idioma')
        ->assertSee('Idioma · ES');
});

test('passkey prompts translate their placeholders in every supported locale', function (string $locale, string $expected) {
    expect(__('account.confirm_remove_passkey', ['name' => 'Phone'], $locale))->toContain($expected);
})->with([
    ['ca', 'clau d\'accés «Phone»'],
    ['es', 'clave de acceso «Phone»'],
    ['en', 'passkey "Phone"'],
]);

test('translations no longer use JSON phrase catalogs', function () {
    expect(File::glob(lang_path('*.json')))->toBe([])
        ->and(__('Already registered?', [], 'es'))->toBe('Already registered?');
});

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

test('the retained welcome template supports every locale without framework branding', function (string $locale, string $heading, string $suggestion) {
    App::setLocale($locale);
    config(['app.name' => 'Electronics store']);

    $this->view('welcome')
        ->assertSee($heading)
        ->assertSee($suggestion)
        ->assertSee(route('home'))
        ->assertDontSee('Laravel')
        ->assertDontSee('laravel.com')
        ->assertDontSee('Laracasts');
})->with([
    ['ca', 'Comencem', 'Descobreix els productes de la nostra botiga.'],
    ['es', 'Empecemos', 'Descubre los productos de nuestra tienda.'],
    ['en', "Let's get started", 'Explore the products in our store.'],
]);

test('literal translation calls use keys available in every locale', function () {
    $violations = [];
    $files = [...File::allFiles(app_path()), ...File::allFiles(resource_path('views'))];

    foreach ($files as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        preg_match_all('~\b(?:__|trans|trans_choice)\(\s*([\'"])([^\'"]*)\1~', $file->getContents(), $matches);

        foreach ($matches[2] as $key) {
            if (! preg_match('/^[a-z][a-z0-9_]*(?:\.[a-z][a-z0-9_]*)+$/', $key)) {
                $violations[] = "{$file->getRelativePathname()}: invalid key {$key}";

                continue;
            }

            foreach (['ca', 'es', 'en'] as $locale) {
                if (! Lang::hasForLocale($key, $locale)) {
                    $violations[] = "{$file->getRelativePathname()}: missing {$key} in {$locale}";
                }
            }
        }
    }

    $this->assertSame([], $violations, implode("\n", $violations));
});

test('application translation groups have matching keys and placeholders', function () {
    foreach (['account', 'admin', 'cart', 'errors', 'storefront', 'welcome'] as $group) {
        $english = require lang_path("en/{$group}.php");
        $englishKeys = array_keys($english);
        sort($englishKeys);

        foreach (['ca', 'es'] as $locale) {
            $translated = require lang_path("{$locale}/{$group}.php");
            $translatedKeys = array_keys($translated);
            sort($translatedKeys);
            $this->assertSame($englishKeys, $translatedKeys, "{$locale}/{$group} keys differ");

            foreach ($english as $key => $value) {
                preg_match_all('/:[a-z][a-z0-9_]*/i', $value, $expected);
                preg_match_all('/:[a-z][a-z0-9_]*/i', $translated[$key], $actual);
                $expectedPlaceholders = array_unique($expected[0]);
                $actualPlaceholders = array_unique($actual[0]);
                sort($expectedPlaceholders);
                sort($actualPlaceholders);

                $this->assertSame($expectedPlaceholders, $actualPlaceholders, "{$locale}/{$group}.{$key} placeholders differ");
            }
        }
    }
});
