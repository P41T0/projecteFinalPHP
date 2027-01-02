<?php

use App\Http\Controllers\HealthController;
use App\Http\Controllers\LocalizationController;
use App\Livewire\Admin\PendingOrders;
use App\Livewire\Admin\ProductForm;
use App\Livewire\Admin\ProductIndex;
use App\Livewire\Admin\QueueStatus;
use App\Livewire\Admin\SectionForm;
use App\Livewire\Admin\SectionIndex;
use App\Livewire\Admin\StoreForm;
use App\Livewire\Admin\StoreIndex;
use App\Livewire\Admin\StoreInventoryForm;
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

// Administration: changes are made through Livewire actions, which repeat the administrator check.
Route::middleware('admin')->prefix('dashboard')->group(function () {
    Route::livewire('/queue', QueueStatus::class)->name('admin.queue');
    Route::livewire('/orders', PendingOrders::class)->name('admin.orders.pending');

    Route::livewire('/stores', StoreIndex::class)->name('stores.index');
    Route::livewire('/stores/create', StoreForm::class)->name('stores.create');
    Route::livewire('/stores/{store}/edit', StoreInventoryForm::class)->name('stores.edit');
    Route::livewire('/stores/{store}/details', StoreForm::class)->name('stores.details');

    Route::livewire('/products', ProductIndex::class)->name('products.index');
    Route::livewire('/products/create', ProductForm::class)->name('products.create');
    Route::livewire('/products/{product}/edit', ProductForm::class)->name('products.edit');

    Route::livewire('/sections', SectionIndex::class)->name('sections.index');
    Route::livewire('/sections/create', SectionForm::class)->name('sections.create');
    Route::livewire('/sections/{section}/edit', SectionForm::class)->name('sections.edit');
});

require __DIR__.'/settings.php';
