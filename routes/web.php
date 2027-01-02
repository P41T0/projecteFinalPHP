<?php

use App\Http\Controllers\HealthController;
use App\Http\Controllers\LocalizationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\StoreController;
use App\Livewire\Storefront\Cart;
use App\Livewire\Storefront\Catalog;
use App\Livewire\Storefront\Contact;
use App\Livewire\Storefront\OrderConfirmation;
use App\Livewire\Storefront\OrderHistory;
use App\Livewire\Storefront\ProductDetail;
use Illuminate\Support\Facades\Route;

Route::get('/health/live', [HealthController::class, 'live'])->name('health.live');
Route::get('/health/ready', [HealthController::class, 'ready'])->name('health.ready');

// Public catalog
Route::livewire('/', Catalog::class)->name('home');
Route::livewire('/products/{product}', ProductDetail::class)->name('catalog.product');

Route::get('/lang/{locale}', [LocalizationController::class, 'index'])
    ->where('locale', 'ca|en|es')
    ->name('localization');

Route::livewire('/dashboard', Catalog::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Orders are changed only through Livewire actions, which are CSRF protected and rate limited.
Route::middleware('auth')->group(function () {
    Route::livewire('/contact', Contact::class)->name('contact');
    Route::livewire('/cart', Cart::class)->name('cart.show');
    Route::livewire('/orders', OrderHistory::class)->name('orders.history');
    Route::livewire('/orders/{order}', OrderConfirmation::class)->name('orders.show');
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
