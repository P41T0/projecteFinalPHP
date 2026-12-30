<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocalizationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\StoreController;
use Illuminate\Support\Facades\Route;

// Public catalog
Route::get('/', [HomeController::class, 'index'])->name('inici');
Route::get('/productes/{producte}', [HomeController::class, 'showProducte'])->name('cataleg.producte');

Route::get('/lang/{idioma}', [LocalizationController::class, 'index'])
    ->where('idioma', 'ca|en|es')
    ->name('localization');

Route::get('/dashboard', [HomeController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// GET routes only read; POST routes change the order and are CSRF protected.
Route::middleware('auth')->group(function () {
    Route::get('/contacte', [HomeController::class, 'contacte'])->name('contacte');

    Route::get('/comprar', [OrderController::class, 'index'])->name('cistella.show');
    Route::post('/comprar/{producte}', [OrderController::class, 'afegir'])->name('cistella.afegir');
    Route::post('/actualiza-quantitat/{comanda}', [OrderController::class, 'canviQuantitat'])->name('cistella.update');

    Route::get('/confcompra/{comanda}', [OrderController::class, 'show'])->name('comandes.show');
    Route::post('/confcompra/{comanda}', [OrderController::class, 'confirmar'])->name('comandes.confirmar');
});

// Administration
Route::middleware('admin')->prefix('dashboard')->group(function () {
    Route::controller(StoreController::class)->name('botigues.')->group(function () {
        Route::get('/modificaBotigues', 'index')->name('index');
        Route::get('/botigues/{botiga}/edit', 'edit')->name('edit');
        Route::put('/botigues/{botiga}', 'update')->name('update');
    });

    Route::controller(ProductController::class)->name('productes.')->group(function () {
        Route::get('/modificaProductes', 'index')->name('index');
        Route::get('/creaProd', 'create')->name('create');
        Route::put('/storeProd', 'store')->name('store');
        Route::get('/productes/{producte}/edit', 'edit')->name('edit');
        Route::put('/productes/{producte}', 'update')->name('update');
    });

    Route::controller(SectionController::class)->name('seccions.')->group(function () {
        Route::get('/modificaSeccions', 'index')->name('index');
        Route::get('/creaSeccio', 'create')->name('create');
        Route::put('/storeSeccio', 'store')->name('store');
        Route::get('/seccions/{seccio}/edit', 'edit')->name('edit');
        Route::put('/seccions/{seccio}', 'update')->name('update');
    });
});

require __DIR__.'/settings.php';
