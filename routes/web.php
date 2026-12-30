<?php

use App\Http\Controllers\BotigaController;
use App\Http\Controllers\ComandaController;
use App\Http\Controllers\IniciController;
use App\Http\Controllers\LocalizationController;
use App\Http\Controllers\ProducteController;
use App\Http\Controllers\SeccioController;
use Illuminate\Support\Facades\Route;

// Public catalog
Route::get('/', [IniciController::class, 'index'])->name('inici');
Route::get('/productes/{producte}', [IniciController::class, 'showProducte'])->name('cataleg.producte');

Route::get('/lang/{idioma}', [LocalizationController::class, 'index'])
    ->where('idioma', 'ca|en|es')
    ->name('localization');

Route::get('/dashboard', [IniciController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// GET routes only read; POST routes change the order and are CSRF protected.
Route::middleware('auth')->group(function () {
    Route::get('/contacte', [IniciController::class, 'contacte'])->name('contacte');

    Route::get('/comprar', [ComandaController::class, 'index'])->name('cistella.show');
    Route::post('/comprar/{producte}', [ComandaController::class, 'afegir'])->name('cistella.afegir');
    Route::post('/actualiza-quantitat/{comanda}', [ComandaController::class, 'canviQuantitat'])->name('cistella.update');

    Route::get('/confcompra/{comanda}', [ComandaController::class, 'show'])->name('comandes.show');
    Route::post('/confcompra/{comanda}', [ComandaController::class, 'confirmar'])->name('comandes.confirmar');
});

// Administration
Route::middleware('admin')->prefix('dashboard')->group(function () {
    Route::controller(BotigaController::class)->name('botigues.')->group(function () {
        Route::get('/modificaBotigues', 'index')->name('index');
        Route::get('/botigues/{botiga}/edit', 'edit')->name('edit');
        Route::put('/botigues/{botiga}', 'update')->name('update');
    });

    Route::controller(ProducteController::class)->name('productes.')->group(function () {
        Route::get('/modificaProductes', 'index')->name('index');
        Route::get('/creaProd', 'create')->name('create');
        Route::put('/storeProd', 'store')->name('store');
        Route::get('/productes/{producte}/edit', 'edit')->name('edit');
        Route::put('/productes/{producte}', 'update')->name('update');
    });

    Route::controller(SeccioController::class)->name('seccions.')->group(function () {
        Route::get('/modificaSeccions', 'index')->name('index');
        Route::get('/creaSeccio', 'create')->name('create');
        Route::put('/storeSeccio', 'store')->name('store');
        Route::get('/seccions/{seccio}/edit', 'edit')->name('edit');
        Route::put('/seccions/{seccio}', 'update')->name('update');
    });
});

require __DIR__.'/settings.php';
