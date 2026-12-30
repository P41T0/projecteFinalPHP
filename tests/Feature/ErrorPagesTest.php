<?php

use Illuminate\Support\Facades\Route;

test('not found errors render the custom page', function () {
    $this->get('/page-that-does-not-exist')
        ->assertNotFound()
        ->assertSee('404')
        ->assertSee(__('errors.not_found_title'))
        ->assertSee(__('errors.home'));
});

test('http errors render their custom pages', function (int $status, string $title) {
    Route::get("/test-error-{$status}", fn () => abort($status));

    $this->get("/test-error-{$status}")
        ->assertStatus($status)
        ->assertSee((string) $status)
        ->assertSee(__($title));
})->with([
    [403, 'errors.forbidden_title'],
    [500, 'errors.server_title'],
    [503, 'errors.unavailable_title'],
]);

test('not found errors from web routes follow the selected locale', function (string $locale, string $title, string $home) {
    Route::middleware('web')->get('/test-localized-missing', fn () => abort(404));

    $this->withSession(['locale' => $locale])
        ->get('/test-localized-missing')
        ->assertNotFound()
        ->assertSee($title)
        ->assertSee($home);
})->with([
    ['ca', 'Pàgina no trobada', "Tornar a l'inici"],
    ['es', 'Página no encontrada', 'Volver al inicio'],
    ['en', 'Page not found', 'Back to home'],
]);
