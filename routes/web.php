<?php

use App\Http\Controllers\HealthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocalizationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\StoreController;
use Illuminate\Support\Facades\Route;

Route::get('/health/live', [HealthController::class, 'live'])->name('health.live');
Route::get('/health/ready', [HealthController::class, 'ready'])->name('health.ready');

// Public catalog
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/products/{product}', [HomeController::class, 'showProduct'])->name('catalog.product');

Route::get('/lang/{locale}', [LocalizationController::class, 'index'])
    ->where('locale', 'ca|en|es')
    ->name('localization');

Route::get('/dashboard', [HomeController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// GET routes only read; POST routes change the order and are CSRF protected.
Route::middleware('auth')->group(function () {
    Route::get('/contact', [HomeController::class, 'contact'])->name('contact');

    Route::get('/cart', [OrderController::class, 'index'])->name('cart.show');
    Route::post('/cart/products/{product}', [OrderController::class, 'add'])
        ->middleware('throttle:30,1')
        ->name('cart.add');
    Route::post('/cart/{order}', [OrderController::class, 'updateCart'])
        ->middleware('throttle:30,1')
        ->name('cart.update');

    Route::get('/orders', [OrderController::class, 'history'])->name('orders.history');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}', [OrderController::class, 'confirm'])
        ->middleware('throttle:60,1')
        ->name('orders.confirm');
});

// Administration
Route::middleware('admin')->prefix('dashboard')->group(function () {
    Route::get('/queue', [HealthController::class, 'queue'])->name('admin.queue');
    Route::get('/orders', [OrderController::class, 'pending'])->name('admin.orders.pending');
    Route::post('/orders/{order}/collect', [OrderController::class, 'collect'])->name('admin.orders.collect');

    Route::controller(StoreController::class)->name('stores.')->group(function () {
        Route::get('/stores', 'index')->name('index');
        Route::get('/stores/{store}/edit', 'edit')->name('edit');
        Route::put('/stores/{store}', 'update')->name('update');
    });

    Route::controller(ProductController::class)->name('products.')->group(function () {
        Route::get('/products', 'index')->name('index');
        Route::get('/products/create', 'create')->name('create');
        Route::put('/products', 'store')->name('store');
        Route::get('/products/{product}/edit', 'edit')->name('edit');
        Route::put('/products/{product}', 'update')->name('update');
    });

    Route::controller(SectionController::class)->name('sections.')->group(function () {
        Route::get('/sections', 'index')->name('index');
        Route::get('/sections/create', 'create')->name('create');
        Route::put('/sections', 'store')->name('store');
        Route::get('/sections/{section}/edit', 'edit')->name('edit');
        Route::put('/sections/{section}', 'update')->name('update');
    });
});

require __DIR__.'/settings.php';
