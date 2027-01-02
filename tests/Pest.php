<?php

use App\Livewire\Storefront\ProductDetail;
use App\Models\Product;
use Database\Seeders\Demo\DemoIllustrator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->group('historical-migrations')
    ->in('Feature/*MigrationTest.php');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/** @return Testable<ProductDetail> */
function addToCart(Product $product): Testable
{
    return Livewire::test(ProductDetail::class, ['product' => $product])->call('add');
}

/** Keeps seeder tests fast and offline: no GD drawing and no files outside a fake disk. */
function fakeDemoIllustrations(): void
{
    Storage::fake('public');
    app()->bind(DemoIllustrator::class, fn (): DemoIllustrator => new class extends DemoIllustrator
    {
        public function render(string $kind, int $color, int $view): array
        {
            return ['large' => 'large', 'small' => 'small'];
        }
    });
}
