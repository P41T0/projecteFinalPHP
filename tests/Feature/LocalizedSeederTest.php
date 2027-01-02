<?php

use App\Models\Product;
use App\Models\Section;
use App\Models\User;
use App\Support\LocalizedCatalogText;

test('seeded catalog text is localized and seeded users are verified', function () {
    $this->seed();

    $section = Section::query()->where('name_en', 'Mobile telephony')->firstOrFail();
    $product = Product::query()->where('name_en', 'IPhone 15')->firstOrFail();

    app()->setLocale('ca');
    expect(LocalizedCatalogText::name($section))->toBe('Telefonia mòbil');

    app()->setLocale('es');
    expect(LocalizedCatalogText::name($section))->toBe('Telefonía móvil')
        ->and(LocalizedCatalogText::name($product))->toBe('IPhone 15')
        ->and(LocalizedCatalogText::description($product))->toBe('Teléfono móvil');

    app()->setLocale('en');
    expect(LocalizedCatalogText::name($section))->toBe('Mobile telephony')
        ->and(LocalizedCatalogText::description($product))->toBe('Mobile phone');

    expect(User::query()->where('email', 'pau.tort@uvic.cat')->firstOrFail()->hasVerifiedEmail())->toBeTrue()
        ->and(User::query()->where('email', 'usuariadministrador@p41t.com')->firstOrFail()->hasVerifiedEmail())->toBeTrue();
});
