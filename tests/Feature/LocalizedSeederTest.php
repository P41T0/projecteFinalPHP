<?php

use App\Models\Product;
use App\Models\Section;
use App\Models\Store;
use App\Models\User;
use App\Support\LocalizedCatalogText;
use Database\Seeders\Demo\DemoIllustrator;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => fakeDemoIllustrations());

test('the demo catalog has many stores, sections, products, and stored gallery images', function () {
    $this->seed();

    expect(Store::query()->count())->toBe(12)
        ->and(Section::query()->count())->toBe(12)
        ->and(Product::query()->count())->toBe(120);
    $this->assertDatabaseCount('store_inventory', 1440);

    Product::query()->with('images')->get()->each(function (Product $product): void {
        expect($product->images->count())->toBeGreaterThanOrEqual(3)->toBeLessThanOrEqual(5)
            ->and($product->images->pluck('position')->all())->toBe(range(0, $product->images->count() - 1));
        Storage::disk('public')->assertExists($product->images->flatMap->files()->all());
    });
});

test('demo illustrations are valid WebP images in both gallery sizes', function () {
    $illustrator = new DemoIllustrator;

    foreach (range(0, DemoIllustrator::VIEWS - 1) as $view) {
        $illustration = $illustrator->render('phone', $view, $view);

        expect(getimagesizefromstring($illustration['large']))->toMatchArray([800, 800, 'mime' => 'image/webp'])
            ->and(getimagesizefromstring($illustration['small']))->toMatchArray([480, 480, 'mime' => 'image/webp']);
    }
});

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
