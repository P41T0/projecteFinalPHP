<?php

use App\Jobs\ScanUploadedImage;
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
use App\Livewire\Storefront\OrderConfirmation;
use App\Livewire\Storefront\ProductDetail;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Section;
use App\Models\Store;
use App\Models\User;
use App\Support\ClamAvScanner;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

function endpointSection(array $overrides = []): Section
{
    $section = new Section;
    $section->name_ca = 'Telefonia';
    $section->name_es = 'Telefonía';
    $section->name_en = 'Phones';
    $section->description_ca = 'Telèfons';
    $section->description_es = 'Teléfonos';
    $section->description_en = 'Phones';
    $section->is_visible = true;
    foreach ($overrides as $attribute => $value) {
        $section->{$attribute} = $value;
    }
    $section->save();

    return $section;
}

function endpointProduct(Section $section, array $overrides = []): Product
{
    $product = new Product;
    $product->name_ca = 'Telèfon';
    $product->name_es = 'Teléfono';
    $product->name_en = 'Phone';
    $product->description_ca = 'Un telèfon de prova';
    $product->description_es = 'Un teléfono de prueba';
    $product->description_en = 'A test phone';
    $product->price = 100;
    $product->section_id = $section->id;
    $product->is_visible = true;
    foreach ($overrides as $attribute => $value) {
        $product->{$attribute} = $value;
    }
    $product->save();

    return $product;
}

function endpointImage(Product $product, string $path, int $position = 0): ProductImage
{
    return $product->images()->create(['path' => $path, 'position' => $position]);
}

function endpointStore(): Store
{
    $store = new Store;
    $store->town = 'Vic';
    $store->address = 'Carrer Major 1';
    $store->phone = '938000000';
    $store->email = 'vic@example.test';
    $store->save();

    return $store;
}

function endpointAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['admin' => true])->save();

    return $admin;
}

function endpointSectionPayload(array $overrides = []): array
{
    return array_replace([
        'name_ca' => 'Accessoris',
        'name_es' => 'Accesorios',
        'name_en' => 'Accessories',
        'description_ca' => 'Accessoris de telefonia',
        'description_es' => 'Accesorios de telefonía',
        'description_en' => 'Phone accessories',
    ], $overrides);
}

function endpointProductPayload(string $sectionId, array $overrides = []): array
{
    return array_replace([
        'name_ca' => 'Carregador',
        'name_es' => 'Cargador',
        'name_en' => 'Charger',
        'description_ca' => 'Carregador ràpid',
        'description_es' => 'Cargador rápido',
        'description_en' => 'Fast charger',
        'price' => '19.99',
        'section_id' => $sectionId,
    ], $overrides);
}

// Editing pre-fills the visibility checkbox, so updates hide the record unless a test asks otherwise.
function saveProductForm(?Product $product, array $payload): Testable
{
    return Livewire::test(ProductForm::class, $product === null ? [] : ['product' => $product])
        ->set(array_replace($product === null ? [] : ['is_visible' => false], $payload))
        ->call('save');
}

function saveSectionForm(?Section $section, array $payload): Testable
{
    return Livewire::test(SectionForm::class, $section === null ? [] : ['section' => $section])
        ->set(array_replace($section === null ? [] : ['is_visible' => false], $payload))
        ->call('save');
}

function saveStock(Store $store, array $quantities): Testable
{
    $component = Livewire::test(StoreInventoryForm::class, ['store' => $store]);
    foreach ($quantities as $productId => $quantity) {
        $component->set("products.{$productId}", $quantity);
    }

    return $component->call('save');
}

test('store forms submit English field names', function () {
    $section = endpointSection();
    $product = endpointProduct($section);
    $store = endpointStore();
    $store->products()->attach($product->id, ['quantity' => 3]);
    $this->actingAs(endpointAdmin());

    $this->get(route('products.create'))
        ->assertOk()
        ->assertSee('name="name_ca"', false)
        ->assertSee('name="section_id"', false)
        ->assertSee('name="images[]"', false);
    $this->get(route('products.edit', $product))
        ->assertOk()
        ->assertSee('name="is_visible"', false);
    $this->get(route('sections.edit', $section))
        ->assertOk()
        ->assertSee('name="is_visible"', false);
    $this->get(route('stores.edit', $store))
        ->assertOk()
        ->assertSee('name="products['.$product->id.']"', false);

    Livewire::test(ProductForm::class)
        ->set('section_id', '')
        ->call('save')
        ->assertHasErrors(['name_ca', 'section_id', 'price']);

    saveProductForm($product, endpointProductPayload($section->id, ['is_visible' => true]))
        ->assertRedirect(route('products.index'));
    saveSectionForm($section, endpointSectionPayload(['is_visible' => true]))
        ->assertRedirect(route('sections.index'));

    expect((bool) $product->fresh()->is_visible)->toBeTrue()
        ->and((bool) $section->fresh()->is_visible)->toBeTrue();

    addToCart($product)->assertHasNoErrors();
    $this->get(route('cart.show'))
        ->assertOk()
        ->assertSee('wire:model.live.blur="quantities.'.$product->id.'"', false)
        ->assertSee('name="store_id"', false);
});

test('store routes use English URLs and old URLs are unavailable', function () {
    $id = (string) Str::uuid7();
    $routes = [
        ['catalog.product', $id, "/products/{$id}"],
        ['contact', [], '/contact'],
        ['cart.show', [], '/cart'],
        ['orders.show', $id, "/orders/{$id}"],
        ['stores.index', [], '/dashboard/stores'],
        ['stores.create', [], '/dashboard/stores/create'],
        ['stores.edit', $id, "/dashboard/stores/{$id}/edit"],
        ['stores.details', $id, "/dashboard/stores/{$id}/details"],
        ['products.index', [], '/dashboard/products'],
        ['products.create', [], '/dashboard/products/create'],
        ['products.edit', $id, "/dashboard/products/{$id}/edit"],
        ['sections.index', [], '/dashboard/sections'],
        ['sections.create', [], '/dashboard/sections/create'],
        ['sections.edit', $id, "/dashboard/sections/{$id}/edit"],
        ['admin.orders.pending', [], '/dashboard/orders'],
        ['admin.queue', [], '/dashboard/queue'],
    ];

    foreach ($routes as [$name, $parameters, $path]) {
        expect(route($name, $parameters, false))->toBe($path);
    }

    $this->actingAs(endpointAdmin());

    foreach ([
        ['GET', "/productes/{$id}"],
        ['GET', '/contacte'],
        ['GET', '/comprar'],
        ['POST', "/comprar/{$id}"],
        ['POST', "/actualiza-quantitat/{$id}"],
        ['GET', "/confcompra/{$id}"],
        ['POST', "/confcompra/{$id}"],
        ['GET', '/dashboard/modificaBotigues'],
        ['GET', "/dashboard/botigues/{$id}/edit"],
        ['PUT', "/dashboard/botigues/{$id}"],
        ['GET', '/dashboard/modificaProductes'],
        ['GET', '/dashboard/creaProd'],
        ['PUT', '/dashboard/storeProd'],
        ['GET', "/dashboard/productes/{$id}/edit"],
        ['PUT', "/dashboard/productes/{$id}"],
        ['GET', '/dashboard/modificaSeccions'],
        ['GET', '/dashboard/creaSeccio'],
        ['PUT', '/dashboard/storeSeccio'],
        ['GET', "/dashboard/seccions/{$id}/edit"],
        ['PUT', "/dashboard/seccions/{$id}"],
    ] as [$method, $path]) {
        expect(fn () => app('router')->getRoutes()->match(Request::create($path, $method)))
            ->toThrow(NotFoundHttpException::class);
        $this->call($method, $path)->assertNotFound();
    }
});

test('administration labels and inventory errors follow the selected locale', function (string $locale, string $heading, string $placeholder, string $error) {
    $section = endpointSection();
    $product = endpointProduct($section);
    $store = endpointStore();

    $this->actingAs(endpointAdmin())->withSession(['locale' => $locale]);

    $this->get(route('products.create'))
        ->assertOk()
        ->assertSee($heading)
        ->assertSee($placeholder);

    $this->get(route('stores.edit', $store))
        ->assertOk()
        ->assertSee('Vic')
        ->assertDontSee('admin.store_products');
    app()->setLocale($locale);

    saveStock($store, [$product->id => 1])
        ->assertHasErrors('products')
        ->assertSee($error);

    $this->assertDatabaseMissing('store_inventory', [
        'store_id' => $store->id,
        'product_id' => $product->id,
    ]);
})->with([
    ['ca', 'Crear un producte nou', 'Introdueix el nom del producte', 'Un o més productes no pertanyen a aquesta botiga.'],
    ['es', 'Crear un producto nuevo', 'Introduce el nombre del producto', 'Uno o más productos no pertenecen a esta tienda.'],
    ['en', 'Create a new product', 'Enter the product name', 'One or more products do not belong to this store.'],
]);

test('cart counts, order messages and validation follow the selected locale', function (string $locale, string $single, string $plural, string $confirmed, string $error) {
    $section = endpointSection();
    $product = endpointProduct($section);
    $second = endpointProduct($section);
    $other = endpointProduct($section);
    $store = endpointStore();
    $user = User::factory()->create();

    $this->actingAs($user)->withSession(['locale' => $locale]);
    app()->setLocale($locale);

    addToCart($product);
    Livewire::test(Cart::class)->assertSee($single);
    addToCart($second);

    $order = $user->orders()->where('is_open', true)->firstOrFail();
    Livewire::test(Cart::class)
        ->assertSee($plural)
        ->set("quantities.{$other->id}", 1)
        ->assertHasErrors('products')
        ->assertSee($error);

    $store->products()->attach($product->id, ['quantity' => 1]);
    $store->products()->attach($second->id, ['quantity' => 1]);
    Livewire::test(Cart::class)->call('confirm')->assertRedirect(route('orders.show', $order));
    $this->get(route('orders.show', $order))
        ->assertOk()
        ->assertSee($confirmed)
        ->assertSee('200')
        ->assertSee('Vic');
})->with([
    ['ca', 'Tens 1 producte afegit', 'Tens 2 productes afegits', 'Comanda tancada.', 'La llista de la compra ha canviat.'],
    ['es', 'Tienes 1 producto añadido', 'Tienes 2 productos añadidos', 'Pedido cerrado.', 'La lista de la compra ha cambiado.'],
    ['en', 'You have 1 product in this order', 'You have 2 products in this order', 'Order closed.', 'Your shopping list has changed.'],
]);

test('storefront stock and contact text follow the selected locale', function (string $locale, string $one, string $many, string $contact) {
    $section = endpointSection();
    $product = endpointProduct($section);
    $store = endpointStore();
    $store->products()->attach($product->id, ['quantity' => 1]);

    $this->withSession(['locale' => $locale])
        ->get(route('catalog.product', $product))
        ->assertOk()
        ->assertSee($one);

    $store->products()->updateExistingPivot($product->id, ['quantity' => 3]);
    $this->get(route('catalog.product', $product))->assertOk()->assertSee($many);

    $this->actingAs(User::factory()->create())
        ->get(route('contact'))
        ->assertOk()
        ->assertSee($contact);
})->with([
    ['ca', '1 unitat disponible', '3 unitats disponibles', 'Informació de contacte'],
    ['es', '1 unidad disponible', '3 unidades disponibles', 'Información de contacto'],
    ['en', '1 unit available', '3 units available', 'Contact information'],
]);

test('public pages render populated sections, products, and stock', function () {
    $section = endpointSection();
    $product = endpointProduct($section);
    $store = endpointStore();
    $store->products()->attach($product->id, ['quantity' => 3]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee($section->name_en)
        ->assertSee($product->name_en)
        ->assertSee('src="'.asset('images/product-placeholder.svg').'"', false);

    $this->get(route('catalog.product', $product))
        ->assertOk()
        ->assertSee($product->name_en)
        ->assertSee($store->town)
        ->assertSee('3');

    $this->get('/products/not-a-uuid')->assertNotFound();

    $this->actingAs(User::factory()->create())
        ->get(route('contact'))
        ->assertOk();
});

test('the storefront loads visible products with a single query for multiple sections', function () {
    $first = endpointSection(['name_en' => 'First section']);
    $second = endpointSection(['name_en' => 'Second section']);
    $hidden = endpointSection(['name_en' => 'Hidden section', 'is_visible' => false]);
    endpointProduct($first, ['name_en' => 'First product']);
    endpointProduct($second, ['name_en' => 'Second product']);
    endpointProduct($first, ['name_en' => 'Hidden product', 'is_visible' => false]);
    endpointProduct($hidden, ['name_en' => 'Product in hidden section']);

    DB::enableQueryLog();
    DB::flushQueryLog();
    $response = $this->get(route('home'));
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $response->assertOk()
        ->assertSee('First product')
        ->assertSee('Second product')
        ->assertDontSee('Hidden product')
        ->assertDontSee('Hidden section')
        ->assertDontSee('Product in hidden section');

    $productQueries = collect($queries)->filter(
        fn (array $query) => preg_match('/\bfrom\s+[`"]?products[`"]?/i', $query['query'])
    );
    expect($productQueries)->toHaveCount(1);
    expect($productQueries->first()['query'])->toMatch('/\bis_visible\b/i');
});

test('the storefront catalog cache is reused and invalidated by product and section updates', function () {
    Cache::flush();
    $section = endpointSection(['name_en' => 'Original section']);
    $product = endpointProduct($section, ['name_en' => 'Original product']);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Original section')
        ->assertSee('Original product');

    DB::enableQueryLog();
    DB::flushQueryLog();
    $this->get(route('home'))->assertOk();
    $cachedQueries = collect(DB::getQueryLog())->filter(
        fn (array $query) => preg_match('/\bfrom\s+[`"]?(sections|products)[`"]?/i', $query['query'])
    );
    DB::disableQueryLog();
    expect($cachedQueries)->toBeEmpty();

    $this->actingAs(endpointAdmin());
    saveProductForm($product, endpointProductPayload($section->id, [
        'name_en' => 'Updated product',
        'is_visible' => true,
    ]))->assertRedirect(route('products.index'));

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Updated product')
        ->assertDontSee('Original product');

    saveSectionForm($section, endpointSectionPayload([
        'name_en' => 'Updated section',
        'is_visible' => true,
    ]))->assertRedirect(route('sections.index'));

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Updated section')
        ->assertDontSee('Original section');
});

test('order confirmation checks live inventory after the storefront catalog has been cached', function () {
    Cache::flush();
    $section = endpointSection();
    $product = endpointProduct($section);
    $store = endpointStore();
    $user = User::factory()->create();
    $order = new Order;
    $order->user_id = $user->id;
    $order->store_id = $store->id;
    $order->save();
    $order->products()->attach($product->id, ['quantity' => 2]);
    $store->products()->attach($product->id, ['quantity' => 5]);
    $this->actingAs($user);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee($product->name_en);

    $store->products()->updateExistingPivot($product->id, ['quantity' => 1]);

    Livewire::test(Cart::class)->call('confirm')->assertHasErrors('stock');

    $this->assertDatabaseHas('orders', ['id' => $order->id, 'is_open' => true]);
    $this->assertDatabaseHas('store_inventory', [
        'store_id' => $store->id,
        'product_id' => $product->id,
        'quantity' => 1,
    ]);
});

test('the cart looks up an open order without loading closed orders', function () {
    $section = endpointSection();
    $product = endpointProduct($section);
    $store = endpointStore();
    $user = User::factory()->create();

    foreach ([false, false, true] as $open) {
        $order = new Order;
        $order->user_id = $user->id;
        $order->store_id = $store->id;
        $order->is_open = $open;
        $order->save();
    }

    $this->actingAs($user);
    $component = Livewire::test(ProductDetail::class, ['product' => $product]);

    DB::enableQueryLog();
    DB::flushQueryLog();
    $component->call('add')->assertHasNoErrors();
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $this->assertDatabaseHas('order_lines', ['order_id' => $order->id, 'product_id' => $product->id]);
    $orderQueries = collect($queries)->filter(
        fn (array $query) => preg_match('/\bfrom\s+[`"]?orders[`"]?/i', $query['query'])
    );
    expect($orderQueries)->toHaveCount(1);
    expect($orderQueries->first()['query'])->toMatch('/\bis_open\b/i')->toMatch('/\blimit\s+1\b/i');
});

test('editing a store only loads its associated products', function () {
    $section = endpointSection();
    $product = endpointProduct($section);
    $store = endpointStore();
    $store->products()->attach($product->id, ['quantity' => 3]);
    $admin = endpointAdmin();

    DB::enableQueryLog();
    DB::flushQueryLog();
    $response = $this->actingAs($admin)->get(route('stores.edit', $store));
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $response->assertOk()->assertSee($product->name_en);
    $productQueries = collect($queries)->filter(
        fn (array $query) => preg_match('/\bfrom\s+[`"]?products[`"]?/i', $query['query'])
    );
    // One count and one page query, both limited to this store's products.
    expect($productQueries)->toHaveCount(2)
        ->each(fn ($query) => $query->query->toContain('store_inventory'));
});

test('admin pages render populated models and are restricted to administrators', function () {
    $section = endpointSection();
    $product = endpointProduct($section);
    $store = endpointStore();
    $store->products()->attach($product->id, ['quantity' => 3]);
    $adminRoutes = [
        route('stores.index'),
        route('stores.create'),
        route('stores.edit', $store),
        route('stores.details', $store),
        route('products.index'),
        route('products.create'),
        route('products.edit', $product),
        route('sections.index'),
        route('sections.create'),
        route('sections.edit', $section),
        route('admin.orders.pending'),
        route('admin.queue'),
    ];

    foreach ($adminRoutes as $url) {
        $this->get($url)
            ->assertNotFound()
            ->assertSee('404')
            ->assertSee(__('errors.not_found_title'));
    }
    $this->actingAs(User::factory()->create());

    foreach ($adminRoutes as $url) {
        $this->get($url)
            ->assertNotFound()
            ->assertSee('404')
            ->assertSee(__('errors.not_found_title'));
    }

    $this->actingAs(endpointAdmin());

    foreach ($adminRoutes as $url) {
        $this->get($url)->assertOk();
    }
});

test('administration components reject guests and non administrators without changing data', function () {
    $section = endpointSection();
    $product = endpointProduct($section);
    $store = endpointStore();
    $store->products()->attach($product->id, ['quantity' => 3]);

    $components = [
        [ProductIndex::class, []],
        [ProductForm::class, []],
        [ProductForm::class, ['product' => $product]],
        [SectionIndex::class, []],
        [SectionForm::class, ['section' => $section]],
        [StoreIndex::class, []],
        [StoreForm::class, ['store' => $store]],
        [StoreInventoryForm::class, ['store' => $store]],
        [PendingOrders::class, []],
        [QueueStatus::class, []],
    ];
    $user = User::factory()->create();

    foreach ([null, $user] as $visitor) {
        if ($visitor !== null) {
            $this->actingAs($visitor);
        }
        foreach ($components as [$component, $parameters]) {
            Livewire::test($component, $parameters)->assertStatus(404);
        }
    }

    // Updates of a component mounted by an administrator are checked again.
    $this->actingAs(endpointAdmin());
    $forms = [
        Livewire::test(ProductForm::class, ['product' => $product])->set('name_ca', 'Changed'),
        Livewire::test(SectionForm::class, ['section' => $section])->set('name_ca', 'Changed'),
        Livewire::test(StoreForm::class, ['store' => $store])->set('town', 'Changed'),
        Livewire::test(StoreInventoryForm::class, ['store' => $store])->set("products.{$product->id}", 9),
    ];
    $this->actingAs($user);
    foreach ($forms as $form) {
        $form->call('save')->assertStatus(404);
    }

    $this->assertDatabaseCount('products', 1);
    $this->assertDatabaseCount('sections', 1);
    $this->assertDatabaseHas('products', $product->getAttributes());
    $this->assertDatabaseHas('sections', $section->getAttributes());
    $this->assertDatabaseHas('stores', ['id' => $store->id, 'town' => 'Vic']);
    $this->assertDatabaseHas('store_inventory', [
        'store_id' => $store->id,
        'product_id' => $product->id,
        'quantity' => 3,
    ]);
});

test('catalog creation and updates reject malformed fields without writing', function () {
    $section = endpointSection();
    $product = endpointProduct($section);
    $this->actingAs(endpointAdmin());

    $invalidSection = endpointSectionPayload([
        'name_es' => ['not a string'],
        'name_en' => str_repeat('x', 101),
        'description_en' => '',
    ]);
    foreach ([null, $section] as $target) {
        saveSectionForm($target, $invalidSection)
            ->assertHasErrors(['name_es', 'name_en', 'description_en']);
    }

    $invalidProduct = endpointProductPayload((string) Str::uuid7(), [
        'name_ca' => ['not a string'],
        'description_es' => str_repeat('x', 256),
        'price' => 'not-a-price',
    ]);
    foreach ([null, $product] as $target) {
        saveProductForm($target, $invalidProduct)
            ->assertHasErrors(['name_ca', 'description_es', 'price', 'section_id']);
    }

    $this->assertDatabaseCount('products', 1);
    $this->assertDatabaseCount('sections', 1);
    $this->assertDatabaseHas('products', ['id' => $product->id, 'name_ca' => $product->name_ca, 'price' => 100]);
    $this->assertDatabaseHas('sections', ['id' => $section->id, 'name_ca' => $section->name_ca]);
});

test('section forms accept valid values and reject invalid values', function () {
    $this->actingAs(endpointAdmin());

    saveSectionForm(null, endpointSectionPayload())
        ->assertRedirect(route('sections.index'));

    $section = Section::query()->where('name_ca', 'Accessoris')->firstOrFail();
    $this->assertDatabaseHas('sections', ['id' => $section->id, 'name_en' => 'Accessories']);

    saveSectionForm(null, endpointSectionPayload(['name_ca' => '', 'description_ca' => str_repeat('x', 256)]))
        ->assertHasErrors(['name_ca', 'description_ca']);

    $this->assertDatabaseCount('sections', 1);

    saveSectionForm($section, endpointSectionPayload(['name_ca' => 'Actualitzada']))
        ->assertRedirect(route('sections.index'));
    $this->assertDatabaseHas('sections', ['id' => $section->id, 'name_ca' => 'Actualitzada']);
});

test('product forms validate prices, images, and section ids before writing', function () {
    $section = endpointSection();
    $this->actingAs(endpointAdmin());

    saveProductForm(null, endpointProductPayload($section->id))
        ->assertRedirect(route('products.index'));

    $product = Product::query()->where('name_ca', 'Carregador')->firstOrFail();
    $this->assertDatabaseHas('products', [
        'id' => $product->id,
        'section_id' => $section->id,
        'price' => 19.99,
    ]);

    saveProductForm(null, endpointProductPayload('not-a-uuid', [
        'name_ca' => '',
        'price' => '-1',
    ]))->assertHasErrors(['name_ca', 'price', 'section_id']);
    $this->assertDatabaseCount('products', 1);

    saveProductForm(null, endpointProductPayload($section->id, [
        'images' => [UploadedFile::fake()->create('not-an-image.txt', 1, 'text/plain')],
    ]))->assertHasErrors('images.0');
    $this->assertDatabaseCount('products', 1);

    saveProductForm($product, endpointProductPayload($section->id, [
        'name_ca' => 'Actualitzat',
    ]))->assertRedirect(route('products.index'));
    $this->assertDatabaseHas('products', ['id' => $product->id, 'name_ca' => 'Actualitzat']);
});

test('a failed inventory association rolls back product creation and removes its image', function () {
    Storage::fake('public');
    $section = endpointSection();
    endpointStore();
    endpointStore();
    $this->actingAs(endpointAdmin());

    $failOnce = true;
    DB::listen(function (QueryExecuted $query) use (&$failOnce): void {
        if ($failOnce && str_contains(strtolower($query->sql), 'insert into') && str_contains($query->sql, 'store_inventory')) {
            $failOnce = false;
            throw new RuntimeException('Simulated inventory failure');
        }
    });

    expect(fn () => saveProductForm(null, endpointProductPayload($section->id, [
        'images' => [UploadedFile::fake()->image('product.png')],
    ])))->toThrow(RuntimeException::class, 'Simulated inventory failure');

    $this->assertDatabaseCount('products', 0);
    $this->assertDatabaseCount('store_inventory', 0);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('product image uploads reject disguised files and invalid image headers on create and update', function () {
    Storage::fake('public');
    $section = endpointSection();
    $product = endpointProduct($section);
    endpointImage($product, 'existing.png');
    $this->actingAs(endpointAdmin());

    foreach ([
        ['image.png', '<script>alert(1)</script>', 'image/png'],
        ['image.gif', "GIF89a\x01\x00\x01\x00\x00\x00\x00", 'image/gif'],
        ['image.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>', 'image/svg+xml'],
    ] as [$name, $content, $claimedType]) {
        foreach ([null, $product] as $target) {
            $upload = UploadedFile::fake()->createWithContent($name, $content)->mimeType($claimedType);
            saveProductForm($target, endpointProductPayload($section->id, ['images' => [$upload]]))
                ->assertHasErrors('images.0');
        }
    }

    $largeImage = UploadedFile::fake()->image('large.png')->size(2049);
    saveProductForm(null, endpointProductPayload($section->id, ['images' => [$largeImage]]))
        ->assertHasErrors('images.0');

    foreach ([[4097, 1], [1, 4097]] as [$width, $height]) {
        $oversizedImage = UploadedFile::fake()->image('oversized.png', $width, $height);
        saveProductForm($product, endpointProductPayload($section->id, ['images' => [$oversizedImage]]))
            ->assertHasErrors('images.0');
    }

    $this->assertDatabaseCount('products', 1);
    expect($product->images()->pluck('path')->all())->toBe(['existing.png'])
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('product images use unique generated names and content-derived extensions', function () {
    Storage::fake('public');
    $section = endpointSection();
    $this->actingAs(endpointAdmin());
    $source = UploadedFile::fake()->image('source.png');
    $content = file_get_contents($source->getRealPath());
    $disguised = fn () => UploadedFile::fake()->createWithContent('photo.php.jpg', $content)->mimeType('image/jpeg');

    saveProductForm(null, endpointProductPayload($section->id, ['images' => [$disguised()]]))
        ->assertRedirect(route('products.index'));
    $product = Product::query()->where('name_ca', 'Carregador')->firstOrFail();
    $first = $product->images()->sole();
    Storage::disk('public')->assertExists($first->path);
    expect($first->path)->toMatch('/^[a-zA-Z0-9]{40}\.png$/')
        ->and(Storage::disk('public')->get($first->path))->toBe($content);
    foreach ($first->files() as $file) {
        Storage::disk('public')->assertExists($file);
    }

    saveProductForm($product, endpointProductPayload($section->id, [
        'images' => [$disguised()],
        'remove_images' => [$first->id],
    ]))->assertRedirect(route('products.index'));
    $second = $product->images()->sole();
    Storage::disk('public')->assertExists($second->path);
    foreach ($first->files() as $file) {
        Storage::disk('public')->assertMissing($file);
    }
    expect($second->path)->toMatch('/^[a-zA-Z0-9]{40}\.png$/')
        ->not->toBe($first->path);
});

test('product uploads accept supported image formats and the maximum image dimensions', function () {
    Storage::fake('public');
    $section = endpointSection();
    $product = endpointProduct($section);
    $this->actingAs(endpointAdmin());
    $replaceImages = function (UploadedFile $upload) use ($section, $product): void {
        saveProductForm($product->fresh(), endpointProductPayload($section->id, [
            'images' => [$upload],
            'remove_images' => $product->images()->pluck('id')->all(),
        ]))->assertHasNoErrors()
            ->assertRedirect(route('products.index'));
        Storage::disk('public')->assertExists($product->images()->sole()->path);
    };

    foreach (['jpeg', 'png', 'gif', 'webp'] as $extension) {
        foreach ([[4096, 1], [1, 4096]] as [$width, $height]) {
            $replaceImages(UploadedFile::fake()->image("image.{$extension}", $width, $height));
        }
    }

    $chunk = fn (string $type, string $data): string => pack('N', strlen($data))
        .$type.$data.pack('N', crc32($type.$data));
    $rows = str_repeat("\0".str_repeat("\0", 512), 4096);
    $compressed = gzcompress($rows);
    unset($rows);
    $replaceImages(UploadedFile::fake()->createWithContent(
        'maximum.png',
        "\x89PNG\r\n\x1a\n"
            .$chunk('IHDR', pack('NNCCCCC', 4096, 4096, 1, 0, 0, 0, 0))
            .$chunk('IDAT', $compressed)
            .$chunk('IEND', '')
    ));
});

test('products keep several images in order and can choose a new main image', function () {
    Storage::fake('public');
    $section = endpointSection();
    $this->actingAs(endpointAdmin());

    saveProductForm(null, endpointProductPayload($section->id, ['images' => [
        UploadedFile::fake()->image('front.png', 1200, 900),
        UploadedFile::fake()->image('back.webp', 40, 30),
    ]]))->assertRedirect(route('products.index'));

    $product = Product::query()->where('name_ca', 'Carregador')->firstOrFail();
    [$front, $back] = $product->images()->get()->all();
    expect($front->position)->toBe(0)
        ->and($back->position)->toBe(1)
        ->and($back->large_path)->toBe(ProductImage::variantPath($back->path, 'large'))
        ->not->toBe($back->path)
        ->and(getimagesizefromstring(Storage::disk('public')->get($front->small_path))[0])->toBe(480)
        ->and(getimagesizefromstring(Storage::disk('public')->get($front->large_path))[0])->toBe(1024);

    saveProductForm($product, endpointProductPayload($section->id, [
        'is_visible' => true,
        'image_positions' => [$front->id => '1', $back->id => '1'],
    ]))->assertHasNoErrors();

    expect($product->images()->pluck('id')->all())->toBe([$back->id, $front->id]);
    $this->get(route('catalog.product', $product))
        ->assertOk()
        ->assertSee('srcset="'.Storage::disk('public')->url($back->small_path).' 480w, '.Storage::disk('public')->url($back->large_path).' 1024w"', false)
        ->assertSeeInOrder([
            'src="'.Storage::disk('public')->url($back->large_path).'"',
            'src="'.Storage::disk('public')->url($back->small_path).'"',
            'src="'.Storage::disk('public')->url($front->small_path).'"',
        ], false);

    // Until the resized files exist, only the original is offered.
    Storage::disk('public')->delete($back->large_path);
    $this->get(route('catalog.product', $product))
        ->assertDontSee(' srcset="', false)
        ->assertSee('src="'.Storage::disk('public')->url($back->path).'"', false);
});

test('products reject more than five images and other products images', function () {
    Storage::fake('public');
    $section = endpointSection();
    $product = endpointProduct($section);
    foreach (range(0, 3) as $position) {
        endpointImage($product, "existing-{$position}.png", $position);
    }
    $foreign = endpointImage(endpointProduct($section), 'foreign.png');
    $this->actingAs(endpointAdmin());

    saveProductForm($product, endpointProductPayload($section->id, ['images' => [
        UploadedFile::fake()->image('one.png'),
        UploadedFile::fake()->image('two.png'),
    ]]))->assertHasErrors('images');
    saveProductForm(null, endpointProductPayload($section->id, [
        'images' => array_map(fn (int $number) => UploadedFile::fake()->image("{$number}.png"), range(1, 6)),
    ]))->assertHasErrors('images');
    saveProductForm($product, endpointProductPayload($section->id, [
        'remove_images' => [$foreign->id],
    ]))->assertHasErrors('remove_images.0');

    expect($product->images()->count())->toBe(4)
        ->and($foreign->fresh())->not->toBeNull()
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('the product form reorders and removes gallery images before saving', function () {
    Storage::fake('public');
    $product = endpointProduct(endpointSection());
    [$first, $second, $third] = array_map(
        fn (int $position) => endpointImage($product, "image-{$position}.png", $position),
        [0, 1, 2],
    );
    $this->actingAs(endpointAdmin());

    $form = Livewire::test(ProductForm::class, ['product' => $product])
        ->call('makeMain', $third->id)
        ->call('move', $first->id, 1)
        ->call('toggleRemove', $second->id);
    expect($product->images()->pluck('id')->all())->toBe([$first->id, $second->id, $third->id]);

    $form->call('save')->assertHasNoErrors();

    expect($product->images()->pluck('id')->all())->toBe([$third->id, $first->id]);
});

test('a rejected malware scan removes the image and its variants', function () {
    Storage::fake('public');
    $product = endpointProduct(endpointSection());
    $image = endpointImage($product, 'infected.png');
    Storage::disk('public')->put('infected.png', 'payload');
    Storage::disk('public')->put(ProductImage::variantPath('infected.png', 'small'), 'variant');
    $scanner = Mockery::mock(ClamAvScanner::class);
    $scanner->shouldReceive('scan')->once()->andReturnFalse();

    (new ScanUploadedImage('infected.png'))->handle($scanner);

    expect($image->fresh())->toBeNull()
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('the inventory form only accepts nonnegative quantities for products in that store', function () {
    $section = endpointSection();
    $product = endpointProduct($section);
    $otherProduct = endpointProduct($section, ['name_ca' => 'Altre producte']);
    $store = endpointStore();
    $store->products()->attach($product->id, ['quantity' => 2]);
    $this->actingAs(endpointAdmin());

    saveStock($store, [$product->id => 8])->assertHasNoErrors();
    $this->assertDatabaseHas('store_inventory', [
        'store_id' => $store->id,
        'product_id' => $product->id,
        'quantity' => 8,
    ]);

    saveStock($store, [$product->id => -1])->assertHasErrors("products.{$product->id}");
    saveStock($store, [$otherProduct->id => 5])->assertHasErrors('products');

    $this->assertDatabaseHas('store_inventory', [
        'store_id' => $store->id,
        'product_id' => $product->id,
        'quantity' => 8,
    ]);
});

test('inventory rejects malformed quantities and mixed associated and unassociated products', function () {
    $section = endpointSection();
    $product = endpointProduct($section);
    $otherProduct = endpointProduct($section, ['name_ca' => 'Altre producte']);
    $store = endpointStore();
    $store->products()->attach($product->id, ['quantity' => 3]);
    $this->actingAs(endpointAdmin());

    foreach (['', null, '1.5', ['invalid'], -1] as $quantity) {
        saveStock($store, [$product->id => $quantity])->assertHasErrors("products.{$product->id}");
    }

    saveStock($store, [$product->id => 9, $otherProduct->id => 1])->assertHasErrors('products');

    $this->assertDatabaseHas('store_inventory', [
        'store_id' => $store->id,
        'product_id' => $product->id,
        'quantity' => 3,
    ]);
    $this->assertDatabaseMissing('store_inventory', [
        'store_id' => $store->id,
        'product_id' => $otherProduct->id,
    ]);
});

test('saving stock only writes edited fields, so stock sold meanwhile is kept', function () {
    $section = endpointSection();
    $edited = endpointProduct($section);
    $untouched = endpointProduct($section);
    $store = endpointStore();
    $store->products()->attach($edited->id, ['quantity' => 5]);
    $store->products()->attach($untouched->id, ['quantity' => 5]);
    $this->actingAs(endpointAdmin());

    $form = Livewire::test(StoreInventoryForm::class, ['store' => $store])->set("products.{$edited->id}", 20);
    $store->products()->updateExistingPivot($untouched->id, ['quantity' => 2]);
    $form->call('save')->assertHasNoErrors()
        ->assertDispatched('toast', message: trans_choice('admin.stock_saved', 1));

    $this->assertDatabaseHas('store_inventory', ['store_id' => $store->id, 'product_id' => $edited->id, 'quantity' => 20]);
    $this->assertDatabaseHas('store_inventory', ['store_id' => $store->id, 'product_id' => $untouched->id, 'quantity' => 2]);
});

test('edited stock is kept while searching and can be discarded', function () {
    $section = endpointSection();
    $phone = endpointProduct($section, ['name_en' => 'Phone']);
    $cable = endpointProduct($section, ['name_en' => 'Cable']);
    $store = endpointStore();
    $store->products()->attach($phone->id, ['quantity' => 1]);
    $store->products()->attach($cable->id, ['quantity' => 1]);
    $this->actingAs(endpointAdmin());

    Livewire::test(StoreInventoryForm::class, ['store' => $store])
        ->set("products.{$phone->id}", 7)
        ->set('search', 'Cab')
        ->assertSee('Cable')
        ->assertSee(trans_choice('admin.unsaved_changes', 1))
        ->assertSet("products.{$phone->id}", 7)
        ->call('discard')
        ->assertDontSee(trans_choice('admin.unsaved_changes', 1))
        ->set('search', '')
        ->assertSet("products.{$phone->id}", 1);
});

test('administrators create and edit stores, and new stores list every product without stock', function () {
    $product = endpointProduct(endpointSection());
    $this->actingAs(endpointAdmin());

    Livewire::test(StoreForm::class)
        ->set('town', 'Manresa')
        ->set('address', 'Plaça Major 2')
        ->set('email', 'manresa@example.test')
        ->set('phone', '938 111 222')
        ->call('save')
        ->assertRedirect(route('stores.index'));

    $store = Store::query()->where('town', 'Manresa')->firstOrFail();
    $this->assertDatabaseHas('store_inventory', ['store_id' => $store->id, 'product_id' => $product->id, 'quantity' => 0]);

    Livewire::test(StoreForm::class, ['store' => $store])
        ->assertSet('town', 'Manresa')
        ->set('email', 'not-an-email')
        ->set('phone', 'call me')
        ->call('save')
        ->assertHasErrors(['email', 'phone'])
        ->set('email', 'shop@example.test')
        ->set('phone', '+34 938000111')
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('stores', ['id' => $store->id, 'email' => 'shop@example.test']);
    $this->assertDatabaseCount('stores', 1);
    $this->assertDatabaseCount('store_inventory', 1);
});

test('cart writes require authentication and reject invalid input without changing the order', function () {
    $section = endpointSection();
    $product = endpointProduct($section);
    $otherProduct = endpointProduct($section, ['name_ca' => 'Altre producte']);
    $store = endpointStore();
    $owner = User::factory()->create();
    $order = new Order;
    $order->user_id = $owner->id;
    $order->store_id = $store->id;
    $order->save();
    $order->products()->attach($product->id, ['quantity' => 3]);

    Livewire::test(Cart::class)->assertForbidden();
    $this->get(route('cart.show'))->assertRedirect(route('login'));
    $this->get(route('orders.show', $order))->assertRedirect(route('login'));
    $this->actingAs($owner);

    Livewire::test(Cart::class)->set('quantities', [])->assertHasErrors('quantities');
    foreach ([-1, 11, '1.5', ['invalid']] as $quantity) {
        Livewire::test(Cart::class)
            ->set("quantities.{$product->id}", $quantity)
            ->assertHasErrors("quantities.{$product->id}");
    }
    foreach (['not-a-uuid', (string) Str::uuid7()] as $storeId) {
        Livewire::test(Cart::class)->set('storeId', $storeId)->assertHasErrors('storeId');
    }
    Livewire::test(Cart::class)
        ->set("quantities.{$otherProduct->id}", 1)
        ->assertHasErrors('products');

    $ownerCart = Livewire::test(Cart::class);
    $this->actingAs(User::factory()->create());
    $ownerCart->call('remove', $product->id);
    $this->get(route('orders.show', $order))->assertForbidden();

    $this->assertDatabaseHas('orders', ['id' => $order->id, 'store_id' => $store->id, 'is_open' => true]);
    $this->assertDatabaseHas('order_lines', ['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 3]);
    $this->assertDatabaseMissing('order_lines', ['order_id' => $order->id, 'product_id' => $otherProduct->id]);
});

test('cart quantities accept the maximum and a closed order cannot be modified', function () {
    $section = endpointSection();
    $product = endpointProduct($section);
    $store = endpointStore();
    $owner = User::factory()->create();
    $order = new Order;
    $order->user_id = $owner->id;
    $order->store_id = $store->id;
    $order->save();
    $order->products()->attach($product->id, ['quantity' => 1]);
    $this->actingAs($owner);

    Livewire::test(Cart::class)->set("quantities.{$product->id}", '10')->assertHasNoErrors();
    $this->assertDatabaseHas('order_lines', [
        'order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => 10,
    ]);

    $component = Livewire::test(Cart::class);
    $order->is_open = false;
    $order->save();
    $component->set("quantities.{$product->id}", 0)->assertRedirect(route('orders.show', $order->id));
    $component->call('save')->assertRedirect(route('orders.show', $order->id));
    $this->assertDatabaseHas('order_lines', [
        'order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => 10,
    ]);
});

test('cart actions require authentication, enforce ownership, and validate quantities', function () {
    $section = endpointSection();
    $product = endpointProduct($section);
    $store = endpointStore();
    $owner = User::factory()->create();

    addToCart($product)->assertRedirect(route('login'));
    expect(session('url.intended'))->toBe(route('catalog.product', $product));
    $this->assertDatabaseCount('orders', 0);
    $this->get(route('cart.show'))->assertRedirect(route('login'));

    $this->actingAs($owner);
    addToCart($product)->assertDispatched('cart-updated')->assertDispatched('toast');
    $this->get(route('cart.show'))->assertOk()->assertSee($product->name_en);

    $order = $owner->orders()->firstOrFail();
    $this->assertDatabaseHas('order_lines', [
        'order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => 1,
    ]);

    $otherProduct = endpointProduct($section, ['name_ca' => 'Accessori addicional']);
    $order->products()->attach($otherProduct->id, ['quantity' => 2]);

    Livewire::test(Cart::class)
        ->set("quantities.{$product->id}", 4)
        ->assertHasNoErrors()
        ->set("quantities.{$product->id}", 11)
        ->assertHasErrors("quantities.{$product->id}");
    $this->assertDatabaseHas('order_lines', [
        'order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => 4,
    ]);

    Livewire::test(Cart::class)->set("quantities.{$product->id}", '0')->assertHasNoErrors();
    $this->assertDatabaseMissing('order_lines', [
        'order_id' => $order->id,
        'product_id' => $product->id,
    ]);
    $this->assertDatabaseHas('order_lines', [
        'order_id' => $order->id,
        'product_id' => $otherProduct->id,
        'quantity' => 2,
    ]);

    $otherUser = User::factory()->create();
    $otherOrder = new Order;
    $otherOrder->user_id = $otherUser->id;
    $otherOrder->store_id = $store->id;
    $otherOrder->save();
    $otherOrder->products()->attach($product->id, ['quantity' => 1]);

    expect(fn () => Livewire::test(Cart::class)->set('orderId', $otherOrder->id))
        ->toThrow(CannotUpdateLockedPropertyException::class);
    $this->get(route('orders.show', $otherOrder))->assertForbidden();
    Livewire::test(OrderConfirmation::class, ['order' => $otherOrder])->assertForbidden();
    $this->assertDatabaseHas('orders', ['id' => $otherOrder->id, 'is_open' => true]);

    // Following a link must never confirm an order.
    $this->get(route('orders.show', $order))->assertRedirect(route('cart.show'));
    $this->assertDatabaseHas('orders', ['id' => $order->id, 'is_open' => true]);

    $store->products()->attach($otherProduct->id, ['quantity' => 2]);
    Livewire::test(Cart::class)->call('confirm')->assertRedirect(route('orders.show', $order));
    $this->assertDatabaseHas('orders', ['id' => $order->id, 'is_open' => false]);
    $this->get(route('orders.show', $order))->assertOk();
});

test('confirming after the list changed elsewhere asks the customer to review it', function () {
    $section = endpointSection();
    $first = endpointProduct($section);
    $second = endpointProduct($section);
    $store = endpointStore();
    $store->products()->attach([$first->id => ['quantity' => 5], $second->id => ['quantity' => 5]]);
    $user = User::factory()->create();
    $this->actingAs($user);
    addToCart($first);
    $component = Livewire::test(Cart::class);
    addToCart($second);

    $component->call('confirm')
        ->assertHasErrors('products')
        ->assertNoRedirect()
        ->assertSee(__('cart.changed'))
        ->assertSee($second->name_en);
    $this->assertDatabaseHas('orders', ['user_id' => $user->id, 'is_open' => true]);

    $component->call('confirm')->assertHasNoErrors();
    $this->assertDatabaseHas('orders', ['user_id' => $user->id, 'is_open' => false]);
});

test('viewing the cart does not create an order', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('cart.show'))
        ->assertOk()
        ->assertSee(__('cart.empty'));

    $this->assertDatabaseCount('orders', 0);
});

test('removing a cart line keeps the saved store and discards invalid pending input', function () {
    $section = endpointSection();
    $first = endpointProduct($section);
    $second = endpointProduct($section, ['name_en' => 'Second phone']);
    $store = endpointStore();
    $user = User::factory()->create();
    $this->actingAs($user);
    addToCart($first);
    addToCart($second);
    $order = $user->orders()->where('is_open', true)->firstOrFail();
    $order->products()->updateExistingPivot($second->id, ['quantity' => 3]);

    Livewire::test(Cart::class)
        ->assertSee(__('cart.remove_product', ['product' => $first->name_en]))
        ->assertSee(__('cart.remove_product', ['product' => $second->name_en]))
        ->set("quantities.{$second->id}", 99)
        ->assertHasErrors("quantities.{$second->id}")
        ->call('remove', $first->id)
        ->assertHasNoErrors()
        ->assertSet("quantities.{$second->id}", 3);

    $this->assertDatabaseMissing('order_lines', ['order_id' => $order->id, 'product_id' => $first->id]);
    $this->assertDatabaseHas('order_lines', ['order_id' => $order->id, 'product_id' => $second->id, 'quantity' => 3]);
    $this->assertDatabaseHas('orders', ['id' => $order->id, 'store_id' => $store->id, 'is_open' => true]);
});

test('cart stepper buttons stay within the allowed quantity range', function () {
    $product = endpointProduct(endpointSection());
    endpointStore();
    $user = User::factory()->create();
    $this->actingAs($user);
    addToCart($product);

    $component = Livewire::test(Cart::class)->call('decrement', $product->id);
    $this->assertDatabaseHas('order_lines', ['product_id' => $product->id, 'quantity' => 1]);

    $component->set("quantities.{$product->id}", 10)->call('increment', $product->id);
    $this->assertDatabaseHas('order_lines', ['product_id' => $product->id, 'quantity' => 10]);

    $component->call('decrement', $product->id);
    $this->assertDatabaseHas('order_lines', ['product_id' => $product->id, 'quantity' => 9]);
});

test('confirmation saves server prices exactly and later catalog changes do not alter the order', function () {
    $section = endpointSection();
    $first = endpointProduct($section, ['price' => '999999.99']);
    $second = endpointProduct($section, ['price' => '0.20']);
    $store = endpointStore();
    $user = User::factory()->create();
    $this->actingAs($user);

    addToCart($first)->assertHasNoErrors();
    addToCart($second)->assertHasNoErrors();
    $order = $user->orders()->where('is_open', true)->firstOrFail();
    Livewire::test(Cart::class)
        ->set("quantities.{$second->id}", 3)
        ->set('storeId', $store->id)
        ->assertHasNoErrors();

    $store->products()->attach($first->id, ['quantity' => 1]);
    $store->products()->attach($second->id, ['quantity' => 3]);
    $second->price = '0.10';
    $second->save();
    Livewire::test(Cart::class)->call('confirm')->assertRedirect(route('orders.show', $order));

    expect($order->products()->whereKey($first->id)->firstOrFail()->pivot->unit_price)->toBe('999999.99')
        ->and($order->products()->whereKey($second->id)->firstOrFail()->pivot->unit_price)->toBe('0.10');

    $first->price = '1.00';
    $first->save();
    $second->price = '1.00';
    $second->save();
    $this->get(route('orders.show', $order))
        ->assertOk()
        ->assertSee('999999.99')
        ->assertSee('0.10')
        ->assertSee('1000000.29');
});

test('confirmation decrements only the selected store inventory once', function () {
    $section = endpointSection();
    $product = endpointProduct($section, ['price' => '12.50']);
    $store = endpointStore();
    $otherStore = endpointStore();
    $user = User::factory()->create();
    $order = new Order;
    $order->user_id = $user->id;
    $order->store_id = $store->id;
    $order->save();
    $order->products()->attach($product->id, ['quantity' => 2]);
    $store->products()->attach($product->id, ['quantity' => 5]);
    $otherStore->products()->attach($product->id, ['quantity' => 9]);
    $this->actingAs($user);

    $component = Livewire::test(Cart::class)
        ->call('confirm')
        ->assertRedirect(route('orders.show', $order));

    $this->assertDatabaseHas('store_inventory', [
        'store_id' => $store->id,
        'product_id' => $product->id,
        'quantity' => 3,
    ]);
    $this->assertDatabaseHas('store_inventory', [
        'store_id' => $otherStore->id,
        'product_id' => $product->id,
        'quantity' => 9,
    ]);
    expect($order->fresh()->is_open)->toBe(0)
        ->and($order->products()->firstOrFail()->pivot->unit_price)->toBe('12.50');

    $component->call('confirm')->assertRedirect(route('orders.show', $order));

    $this->assertDatabaseHas('store_inventory', [
        'store_id' => $store->id,
        'product_id' => $product->id,
        'quantity' => 3,
    ]);
});

test('confirmation rejects insufficient stock without changing any order or inventory data', function (string $locale, string $message) {
    $section = endpointSection();
    $availableProduct = endpointProduct($section);
    $unavailableProduct = endpointProduct($section);
    $missingInventoryProduct = endpointProduct($section);
    $store = endpointStore();
    $user = User::factory()->create();
    $order = new Order;
    $order->user_id = $user->id;
    $order->store_id = $store->id;
    $order->save();
    $order->products()->attach($availableProduct->id, ['quantity' => 2]);
    $order->products()->attach($unavailableProduct->id, ['quantity' => 2]);
    $order->products()->attach($missingInventoryProduct->id, ['quantity' => 1]);
    $store->products()->attach($availableProduct->id, ['quantity' => 5]);
    $store->products()->attach($unavailableProduct->id, ['quantity' => 1]);
    $this->actingAs($user)->withSession(['locale' => $locale]);
    app()->setLocale($locale);

    Livewire::test(Cart::class)
        ->call('confirm')
        ->assertHasErrors('stock')
        ->assertSee($message);

    $this->assertDatabaseHas('orders', ['id' => $order->id, 'is_open' => true]);
    $this->assertDatabaseHas('store_inventory', [
        'store_id' => $store->id,
        'product_id' => $availableProduct->id,
        'quantity' => 5,
    ]);
    $this->assertDatabaseHas('store_inventory', [
        'store_id' => $store->id,
        'product_id' => $unavailableProduct->id,
        'quantity' => 1,
    ]);
    $this->assertDatabaseMissing('store_inventory', [
        'store_id' => $store->id,
        'product_id' => $missingInventoryProduct->id,
    ]);
    $this->assertDatabaseHas('order_lines', [
        'order_id' => $order->id,
        'product_id' => $availableProduct->id,
        'unit_price' => null,
    ]);
})->with([
    ['ca', 'No hi ha prou estoc a la botiga seleccionada'],
    ['es', 'No hay suficiente stock en la tienda seleccionada'],
    ['en', 'There is not enough stock at the selected store'],
]);

test('a cart update does not modify an order closed after request validation', function () {
    $section = endpointSection();
    $product = endpointProduct($section);
    $store = endpointStore();
    $user = User::factory()->create();
    $this->actingAs($user);
    addToCart($product);
    $order = $user->orders()->where('is_open', true)->firstOrFail();
    $component = Livewire::test(Cart::class);

    // Close the order between the open-order check and the locked write.
    $closeOnce = true;
    DB::listen(function (QueryExecuted $query) use (&$closeOnce, $order): void {
        if ($closeOnce && preg_match('/count\(\*\).* from [`"]?stores/i', $query->sql)) {
            $closeOnce = false;
            DB::table('orders')->where('id', $order->id)->update(['is_open' => false]);
        }
    });

    $component->set("quantities.{$product->id}", 3)->assertRedirect(route('orders.show', $order));

    expect($closeOnce)->toBeFalse();
    $this->assertDatabaseHas('order_lines', ['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 1]);
});

test('product prices reject fractions smaller than one cent', function () {
    $section = endpointSection();
    $this->actingAs(endpointAdmin());
    saveProductForm(null, endpointProductPayload($section->id, ['price' => '19.999']))
        ->assertHasErrors('price');

    $this->assertDatabaseCount('products', 0);
});

test('hidden products cannot be added to the cart', function (bool $productVisible, bool $sectionVisible) {
    $product = endpointProduct(endpointSection(['is_visible' => $sectionVisible]), ['is_visible' => $productVisible]);
    endpointStore();

    $this->actingAs(User::factory()->create());
    addToCart($product)->assertNotFound();

    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('order_lines', 0);
})->with([
    'hidden product' => [false, true],
    'hidden section' => [true, false],
]);

test('hiding a product removes it from all open carts but preserves confirmed orders and other products', function () {
    $section = endpointSection();
    $product = endpointProduct($section);
    $other = endpointProduct($section, ['name_en' => 'Other product']);
    $store = endpointStore();
    $users = [User::factory()->create(), User::factory()->create(), User::factory()->create()];
    $orders = [];
    foreach ($users as $index => $user) {
        $order = new Order;
        $order->user_id = $user->id;
        $order->store_id = $store->id;
        $order->is_open = $index !== 2;
        $order->save();
        $order->products()->attach($product->id, ['quantity' => 2, 'unit_price' => $index === 2 ? '10.00' : null]);
        $order->products()->attach($other->id, ['quantity' => 1, 'unit_price' => $index === 2 ? '5.00' : null]);
        $orders[] = $order;
    }

    $this->actingAs($users[0]);
    Livewire::test(ProductForm::class, ['product' => $product])->assertStatus(404);
    $this->assertDatabaseHas('order_lines', ['order_id' => $orders[0]->id, 'product_id' => $product->id]);
    $this->actingAs(endpointAdmin())
        ->get(route('products.edit', $product))->assertOk()->assertSee(__('admin.hide_product_cart_warning'));
    saveProductForm($product, endpointProductPayload($section->id))
        ->assertRedirect(route('products.index'));

    foreach (array_slice($orders, 0, 2) as $order) {
        $this->assertDatabaseMissing('order_lines', ['order_id' => $order->id, 'product_id' => $product->id]);
        $this->assertDatabaseHas('order_lines', ['order_id' => $order->id, 'product_id' => $other->id, 'quantity' => 1]);
    }
    $this->assertDatabaseHas('order_lines', ['order_id' => $orders[2]->id, 'product_id' => $product->id, 'quantity' => 2, 'unit_price' => '10.00']);
    $this->actingAs($users[0])->get(route('cart.show'))->assertDontSee($product->id)->assertSee($other->id);
    Livewire::test(Cart::class)
        ->set("quantities.{$product->id}", 1)
        ->assertHasErrors('products');
});

test('hiding a section removes all its products only from open carts', function () {
    $section = endpointSection();
    $first = endpointProduct($section);
    $second = endpointProduct($section);
    $other = endpointProduct(endpointSection());
    $store = endpointStore();
    $user = User::factory()->create();
    $open = new Order;
    $open->user_id = $user->id;
    $open->store_id = $store->id;
    $open->save();
    $closed = new Order;
    $closed->user_id = $user->id;
    $closed->store_id = $store->id;
    $closed->is_open = false;
    $closed->save();
    foreach ([$first, $second, $other] as $product) {
        $open->products()->attach($product->id, ['quantity' => 1]);
        $closed->products()->attach($product->id, ['quantity' => 2, 'unit_price' => '10.00']);
    }

    $this->actingAs(endpointAdmin())->get(route('sections.edit', $section))
        ->assertOk()->assertSee(__('admin.hide_section_cart_warning'));
    saveSectionForm($section, endpointSectionPayload())
        ->assertRedirect(route('sections.index'));

    foreach ([$first, $second] as $product) {
        $this->assertDatabaseMissing('order_lines', ['order_id' => $open->id, 'product_id' => $product->id]);
        $this->assertDatabaseHas('order_lines', ['order_id' => $closed->id, 'product_id' => $product->id, 'quantity' => 2]);
    }
    $this->assertDatabaseHas('order_lines', ['order_id' => $open->id, 'product_id' => $other->id, 'quantity' => 1]);
});

test('visibility warnings follow the selected language', function (string $locale) {
    $section = endpointSection();
    $product = endpointProduct($section);
    $this->actingAs(endpointAdmin())->withSession(['locale' => $locale]);

    $this->get(route('products.edit', $product))
        ->assertOk()->assertSee(__('admin.hide_product_cart_warning', [], $locale));
    $this->get(route('sections.edit', $section))
        ->assertOk()->assertSee(__('admin.hide_section_cart_warning', [], $locale));
})->with(['ca', 'es', 'en']);

test('moving a visible product to a hidden section removes it from open carts', function () {
    $product = endpointProduct(endpointSection());
    $hidden = endpointSection(['is_visible' => false]);
    $store = endpointStore();
    $user = User::factory()->create();
    $this->actingAs($user);
    addToCart($product)->assertHasNoErrors();
    $order = $user->orders()->where('is_open', true)->firstOrFail();

    $this->actingAs(endpointAdmin());
    saveProductForm($product, endpointProductPayload($hidden->id, ['is_visible' => true]))
        ->assertRedirect(route('products.index'));
    $this->assertDatabaseMissing('order_lines', ['order_id' => $order->id, 'product_id' => $product->id]);
    $this->actingAs($user);
    addToCart($product)->assertNotFound();
});

test('hiding a product removes lines across multiple batches of open carts', function () {
    $section = endpointSection();
    $product = endpointProduct($section);
    $store = endpointStore();
    $orders = [];
    $lines = [];
    for ($i = 0; $i < 101; $i++) {
        $id = (string) Str::uuid7();
        $orders[] = ['id' => $id, 'user_id' => null, 'store_id' => $store->id, 'is_open' => true];
        $lines[] = ['id' => (string) Str::uuid7(), 'order_id' => $id, 'product_id' => $product->id, 'quantity' => 1];
    }
    DB::table('orders')->insert($orders);
    DB::table('order_lines')->insert($lines);

    $this->actingAs(endpointAdmin());
    saveProductForm($product, endpointProductPayload($section->id))
        ->assertRedirect(route('products.index'));
    $this->assertDatabaseCount('orders', 101);
    $this->assertDatabaseMissing('order_lines', ['product_id' => $product->id]);
});

test('cart addition rechecks visibility after the route product was loaded', function (bool $hideSection) {
    $section = endpointSection();
    $product = endpointProduct($section);
    endpointStore();
    $this->actingAs(User::factory()->create());
    $component = Livewire::test(ProductDetail::class, ['product' => $product]);
    $changed = false;
    DB::listen(function (QueryExecuted $query) use (&$changed, $hideSection, $section, $product): void {
        if (! $changed && preg_match('/select .* from [`"]?products[`"]?/i', $query->sql)) {
            $changed = true;
            DB::table($hideSection ? 'sections' : 'products')
                ->where('id', $hideSection ? $section->id : $product->id)
                ->update(['is_visible' => false]);
        }
    });

    $component->call('add')->assertNotFound();
    expect($changed)->toBeTrue();
    $this->assertDatabaseCount('order_lines', 0);
})->with([
    'product hidden' => [false],
    'section hidden' => [true],
]);

test('visibility updates roll back if removing an open cart line fails', function (bool $hideSection) {
    $section = endpointSection();
    $product = endpointProduct($section);
    endpointStore();
    $user = User::factory()->create();
    $this->actingAs($user);
    addToCart($product);
    $order = $user->orders()->where('is_open', true)->firstOrFail();
    $this->actingAs(endpointAdmin());
    DB::listen(function (QueryExecuted $query): void {
        if (preg_match('/delete from [`"]?order_lines[`"]?/i', $query->sql)) {
            throw new RuntimeException('Simulated cart cleanup failure.');
        }
    });

    $action = $hideSection
        ? fn () => saveSectionForm($section, endpointSectionPayload())
        : fn () => saveProductForm($product, endpointProductPayload($section->id));
    expect($action)->toThrow(RuntimeException::class, 'Simulated cart cleanup failure.');
    $this->assertDatabaseHas('sections', ['id' => $section->id, 'is_visible' => true]);
    $this->assertDatabaseHas('products', ['id' => $product->id, 'is_visible' => true]);
    $this->assertDatabaseHas('order_lines', ['order_id' => $order->id, 'product_id' => $product->id]);
})->with([
    'product' => [false],
    'section' => [true],
]);

test('locale endpoint accepts supported locales and rejects unknown locales', function () {
    $this->get('/lang/ca')->assertRedirect();
    $this->get('/lang/fr')->assertNotFound();
});

test('locale switching only returns to pages on the same host', function () {
    $this->from(route('contact'))->get('/lang/ca')->assertRedirect(route('contact'));
    $this->from('https://attacker.example/phishing')->get('/lang/ca')->assertRedirect(route('home'));
});

test('product detail uses a placeholder when no image is assigned', function () {
    $product = endpointProduct(endpointSection());

    $this->get(route('catalog.product', $product))
        ->assertOk()
        ->assertSee('src="'.asset('images/product-placeholder.svg').'"', false)
        ->assertSee('alt="Phone"', false);
});

test('product views use the placeholder when an assigned image file is missing', function () {
    Storage::fake('public');
    $product = endpointProduct(endpointSection());
    endpointImage($product, 'missing/photo.webp');
    $placeholder = 'src="'.asset('images/product-placeholder.svg').'"';

    $this->get(route('catalog.product', $product))
        ->assertOk()
        ->assertSee($placeholder, false);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee($placeholder, false);
});

test('product images use the configured storage url on detail and catalog and the policy allows its origin', function () {
    config(['filesystems.disks.public.url' => 'https://media.example.com/uploads']);
    Storage::fake('public', ['url' => 'https://media.example.com/uploads']);
    Storage::disk('public')->put('photo.png', 'test image');
    $product = endpointProduct(endpointSection());
    endpointImage($product, 'photo.png');

    $response = $this->get(route('catalog.product', $product))
        ->assertOk()
        ->assertSee('src="https://media.example.com/uploads/photo.png"', false);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('src="https://media.example.com/uploads/photo.png"', false);

    expect($response->headers->get('Content-Security-Policy'))
        ->toContain("img-src 'self' https://media.example.com;");
});

test('catalog validation messages follow the selected locale', function (string $locale, string $attribute) {
    $this->actingAs(endpointAdmin())->withSession(['locale' => $locale]);

    app()->setLocale($locale);

    $error = __('validation.required', ['attribute' => $attribute], $locale);
    $component = saveSectionForm(null, endpointSectionPayload(['name_ca' => '']))->assertSee($error);
    expect($component->errors()->first('name_ca'))->toBe($error);
})->with([
    ['ca', 'nom en català'],
    ['es', 'nombre en catalán'],
    ['en', 'Catalan name'],
]);

test('forwarded https is only honoured from trusted proxies', function () {
    $headers = ['X-Forwarded-Proto' => 'https'];

    $this->get('http://localhost/', $headers)->assertHeaderMissing('Strict-Transport-Security');

    config(['trustedproxy.proxies' => '127.0.0.1']);
    $this->get('http://localhost/', $headers)->assertHeader('Strict-Transport-Security');
});

test('transport security is only announced over https', function () {
    $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');
    $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
});

test('prices and stock above the allowed maximum are rejected', function () {
    $section = endpointSection();
    $product = endpointProduct($section);
    $store = endpointStore();
    $store->products()->attach($product->id, ['quantity' => 3]);
    $this->actingAs(endpointAdmin());

    foreach ([null, $product] as $target) {
        saveProductForm($target, endpointProductPayload($section->id, ['price' => '1000001']))
            ->assertHasErrors('price');
    }

    saveStock($store, [$product->id => 1000001])->assertHasErrors("products.{$product->id}");
});
