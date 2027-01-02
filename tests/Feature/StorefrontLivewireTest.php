<?php

use App\Livewire\Storefront\Cart;
use App\Livewire\Storefront\CartCount;
use App\Livewire\Storefront\Catalog;
use App\Models\Section;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

function catalogSection(string $name, int $products, string $price = '10.00'): Section
{
    $section = new Section;
    $section->name_ca = $section->name_es = $section->name_en = $name;
    $section->description_ca = $section->description_es = $section->description_en = $name;
    $section->is_visible = true;
    $section->save();

    for ($i = 1; $i <= $products; $i++) {
        $section->products()->forceCreate([
            'name_ca' => "{$name} {$i}",
            'name_es' => "{$name} {$i}",
            'name_en' => sprintf('%s %02d', $name, $i),
            'description_ca' => 'Text',
            'description_es' => 'Text',
            'description_en' => 'Text',
            'price' => bcadd($price, (string) $i, 2),
            'is_visible' => true,
        ]);
    }
    Cache::flush();

    return $section;
}

test('the catalog searches, filters, sorts and paginates visible products', function () {
    $phones = catalogSection('Telèfon', 26, '100.00');
    catalogSection('Cable', 2);

    Livewire::test(Catalog::class)
        ->assertViewHas('results', null)
        ->assertSee(__('storefront.view_all', ['count' => 26]))
        ->set('search', 'telefon')
        ->assertViewHas('results', fn ($results) => $results->total() === 26 && $results->count() === 24)
        ->call('nextPage')
        ->assertViewHas('results', fn ($results) => $results->currentPage() === 2 && $results->count() === 2)
        ->set('sort', 'price_desc')
        ->assertViewHas('results', fn ($results) => $results->currentPage() === 1 && $results->items()[0]['price'] === '126.00')
        ->set('search', '')
        ->set('sort', 'price_asc')
        ->assertViewHas('results', fn ($results) => $results->total() === 28 && $results->items()[0]['price'] === '11.00')
        ->set('section', $phones->id)
        ->assertViewHas('results', fn ($results) => $results->total() === 26)
        ->set('search', 'no such product')
        ->assertSee(__('storefront.no_results'))
        ->call('clearFilters')
        ->assertViewHas('results', null)
        ->assertSet('search', '');
});

test('catalog filters can be shared through the query string', function () {
    catalogSection('Cable', 2);

    $this->get(route('home', ['q' => 'Cable 02']))
        ->assertOk()
        ->assertSee(trans_choice('storefront.results', 1));
});

test('the cart badge counts the lines of the open order only', function () {
    $section = catalogSection('Cable', 2);
    $store = Store::forceCreate(['town' => 'Vic', 'address' => 'A', 'phone' => '1', 'email' => 'v@example.test']);
    $user = User::factory()->create();

    Livewire::test(CartCount::class)->assertViewHas('count', 0);

    $this->actingAs($user);
    foreach ($section->products as $product) {
        addToCart($product);
    }

    Livewire::test(CartCount::class)->assertViewHas('count', 2);
    Livewire::test(Cart::class)->assertSet('storeId', $store->id)->call('confirm')->assertHasErrors('stock');
    Livewire::test(CartCount::class)->assertViewHas('count', 2);

    $store->products()->attach($section->products->pluck('id')->mapWithKeys(fn ($id) => [$id => ['quantity' => 1]])->all());
    Livewire::test(Cart::class)->call('confirm')->assertHasNoErrors();
    Livewire::test(CartCount::class)->assertViewHas('count', 0);
});
