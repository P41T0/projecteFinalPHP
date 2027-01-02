<?php

use App\Jobs\ScanUploadedImage;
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

test('store forms submit English field names and reject the previous names', function () {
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

    $this->putJson(route('products.store'), [
        'nom' => 'Legacy name',
        'seccio' => $section->id,
        'preu' => 10,
    ])->assertUnprocessable()->assertJsonValidationErrors(['name_ca', 'section_id', 'price']);

    $this->put(route('products.update', $product), endpointProductPayload($section->id, ['is_visible' => 'on']))
        ->assertRedirect(route('products.index'));
    $this->put(route('sections.update', $section), endpointSectionPayload(['is_visible' => 'on']))
        ->assertRedirect(route('sections.index'));

    expect((bool) $product->fresh()->is_visible)->toBeTrue()
        ->and((bool) $section->fresh()->is_visible)->toBeTrue();

    $this->post(route('cart.add', $product))->assertRedirect(route('cart.show'));
    $this->get(route('cart.show'))
        ->assertOk()
        ->assertSee('name="products['.$product->id.']"', false)
        ->assertSee('name="store_id"', false);
});

test('store routes use English URLs and old URLs are unavailable', function () {
    $id = (string) Str::uuid7();
    $routes = [
        ['catalog.product', $id, "/products/{$id}"],
        ['contact', [], '/contact'],
        ['cart.show', [], '/cart'],
        ['cart.add', $id, "/cart/products/{$id}"],
        ['cart.update', $id, "/cart/{$id}"],
        ['orders.show', $id, "/orders/{$id}"],
        ['orders.confirm', $id, "/orders/{$id}"],
        ['stores.index', [], '/dashboard/stores'],
        ['stores.edit', $id, "/dashboard/stores/{$id}/edit"],
        ['stores.update', $id, "/dashboard/stores/{$id}"],
        ['products.index', [], '/dashboard/products'],
        ['products.create', [], '/dashboard/products/create'],
        ['products.store', [], '/dashboard/products'],
        ['products.edit', $id, "/dashboard/products/{$id}/edit"],
        ['products.update', $id, "/dashboard/products/{$id}"],
        ['sections.index', [], '/dashboard/sections'],
        ['sections.create', [], '/dashboard/sections/create'],
        ['sections.store', [], '/dashboard/sections'],
        ['sections.edit', $id, "/dashboard/sections/{$id}/edit"],
        ['sections.update', $id, "/dashboard/sections/{$id}"],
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

    $this->putJson(route('stores.update', $store), ['products' => [$product->id => 1]])
        ->assertUnprocessable()
        ->assertJsonPath('errors.products.0', $error);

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

    $this->followingRedirects()->post(route('cart.add', $product))->assertOk()->assertSee($single);
    $this->followingRedirects()->post(route('cart.add', $second))->assertOk()->assertSee($plural);

    $order = $user->orders()->where('is_open', true)->firstOrFail();
    $this->postJson(route('cart.update', $order), [
        'store_id' => $store->id,
        'products' => [$other->id => 1],
    ])->assertUnprocessable()->assertJsonPath('errors.products.0', $error);

    $store->products()->attach($product->id, ['quantity' => 1]);
    $store->products()->attach($second->id, ['quantity' => 1]);
    $this->followingRedirects()->post(route('orders.confirm', $order))
        ->assertOk()
        ->assertSee($confirmed)
        ->assertSee('200')
        ->assertSee('Vic');
})->with([
    ['ca', 'Tens 1 producte afegit', 'Tens 2 productes afegits', 'Comanda tancada.', 'Un o més productes no pertanyen a aquesta comanda.'],
    ['es', 'Tienes 1 producto añadido', 'Tienes 2 productos añadidos', 'Pedido cerrado.', 'Uno o más productos no pertenecen a este pedido.'],
    ['en', 'You have 1 product in this order', 'You have 2 products in this order', 'Order closed.', 'One or more products do not belong to this order.'],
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

    $this->actingAs(endpointAdmin())
        ->put(route('products.update', $product), endpointProductPayload($section->id, [
            'name_en' => 'Updated product',
            'is_visible' => true,
        ]))
        ->assertRedirect(route('products.index'));

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Updated product')
        ->assertDontSee('Original product');

    $this->put(route('sections.update', $section), endpointSectionPayload([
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

    $this->from(route('cart.show'))
        ->post(route('orders.confirm', $order))
        ->assertRedirect(route('cart.show'))
        ->assertSessionHasErrors('stock');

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

    DB::enableQueryLog();
    DB::flushQueryLog();
    $response = $this->actingAs($user)->post(route('cart.add', $product));
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $response->assertRedirect(route('cart.show'));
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
    expect($productQueries)->toHaveCount(1);
});

test('admin pages render populated models and are restricted to administrators', function () {
    $section = endpointSection();
    $product = endpointProduct($section);
    $store = endpointStore();
    $store->products()->attach($product->id, ['quantity' => 3]);
    $adminRoutes = [
        route('stores.index'),
        route('stores.edit', $store),
        route('products.index'),
        route('products.create'),
        route('products.edit', $product),
        route('sections.index'),
        route('sections.create'),
        route('sections.edit', $section),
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

test('administration writes reject guests and non administrators without changing data', function () {
    $section = endpointSection();
    $product = endpointProduct($section);
    $store = endpointStore();
    $store->products()->attach($product->id, ['quantity' => 3]);

    $requests = [
        [route('stores.update', $store), ['products' => [$product->id => 9]]],
        [route('products.store'), endpointProductPayload($section->id)],
        [route('products.update', $product), endpointProductPayload($section->id, ['name_ca' => 'Changed'])],
        [route('sections.store'), endpointSectionPayload()],
        [route('sections.update', $section), endpointSectionPayload(['name_ca' => 'Changed'])],
    ];

    $assertUnchanged = function () use ($product, $section, $store) {
        $this->assertDatabaseCount('products', 1);
        $this->assertDatabaseCount('sections', 1);
        $this->assertDatabaseHas('products', $product->getAttributes());
        $this->assertDatabaseHas('sections', $section->getAttributes());
        $this->assertDatabaseHas('store_inventory', [
            'store_id' => $store->id,
            'product_id' => $product->id,
            'quantity' => 3,
        ]);
    };

    foreach ($requests as [$url, $payload]) {
        $this->putJson($url, $payload)->assertNotFound();
        $assertUnchanged();
    }

    $user = User::factory()->create();
    expect($user->isAdmin())->toBeFalse();
    $this->actingAs($user);

    foreach ($requests as [$url, $payload]) {
        $this->putJson($url, $payload)->assertNotFound();
        $assertUnchanged();
    }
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
    foreach ([route('sections.store'), route('sections.update', $section)] as $url) {
        $this->putJson($url, $invalidSection)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name_es', 'name_en', 'description_en']);
    }

    $invalidProduct = endpointProductPayload((string) Str::uuid7(), [
        'name_ca' => ['not a string'],
        'description_es' => str_repeat('x', 256),
        'price' => 'not-a-price',
    ]);
    foreach ([route('products.store'), route('products.update', $product)] as $url) {
        $this->putJson($url, $invalidProduct)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name_ca', 'description_es', 'price', 'section_id']);
    }

    $this->assertDatabaseCount('products', 1);
    $this->assertDatabaseCount('sections', 1);
    $this->assertDatabaseHas('products', ['id' => $product->id, 'name_ca' => $product->name_ca, 'price' => 100]);
    $this->assertDatabaseHas('sections', ['id' => $section->id, 'name_ca' => $section->name_ca]);
});

test('section endpoints accept valid values and reject invalid values', function () {
    $admin = endpointAdmin();
    $this->actingAs($admin);

    $this->put(route('sections.store'), endpointSectionPayload())
        ->assertRedirect(route('sections.index'));

    $section = Section::query()->where('name_ca', 'Accessoris')->firstOrFail();
    $this->assertDatabaseHas('sections', ['id' => $section->id, 'name_en' => 'Accessories']);

    $this->putJson(route('sections.store'), endpointSectionPayload(['name_ca' => '', 'description_ca' => str_repeat('x', 256)]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name_ca', 'description_ca']);

    $this->assertDatabaseCount('sections', 1);

    $this->put(route('sections.update', $section), endpointSectionPayload(['name_ca' => 'Actualitzada']))
        ->assertRedirect(route('sections.index'));
    $this->assertDatabaseHas('sections', ['id' => $section->id, 'name_ca' => 'Actualitzada']);
});

test('product endpoints validate prices, images, and section ids before writing', function () {
    $admin = endpointAdmin();
    $section = endpointSection();
    $this->actingAs($admin);

    $this->put(route('products.store'), endpointProductPayload($section->id))
        ->assertRedirect(route('products.index'));

    $product = Product::query()->where('name_ca', 'Carregador')->firstOrFail();
    $this->assertDatabaseHas('products', [
        'id' => $product->id,
        'section_id' => $section->id,
        'price' => 19.99,
    ]);

    $this->putJson(route('products.store'), endpointProductPayload('not-a-uuid', [
        'name_ca' => '',
        'price' => '-1',
    ]))->assertUnprocessable()
        ->assertJsonValidationErrors(['name_ca', 'price', 'section_id']);
    $this->assertDatabaseCount('products', 1);

    $this->put(route('products.store'), endpointProductPayload($section->id, [
        'images' => [UploadedFile::fake()->create('not-an-image.txt', 1, 'text/plain')],
    ]))->assertSessionHasErrors('images.0');
    $this->assertDatabaseCount('products', 1);

    $this->put(route('products.update', $product), endpointProductPayload($section->id, [
        'name_ca' => 'Actualitzat',
    ]))->assertRedirect(route('products.index'));
    $this->assertDatabaseHas('products', ['id' => $product->id, 'name_ca' => 'Actualitzat']);
});

test('a failed inventory association rolls back product creation and removes its image', function () {
    Storage::fake('public');
    $section = endpointSection();
    endpointStore();
    endpointStore();
    $this->actingAs(endpointAdmin())->withoutExceptionHandling();

    $failOnce = true;
    DB::listen(function (QueryExecuted $query) use (&$failOnce): void {
        if ($failOnce && str_contains(strtolower($query->sql), 'insert into') && str_contains($query->sql, 'store_inventory')) {
            $failOnce = false;
            throw new RuntimeException('Simulated inventory failure');
        }
    });

    expect(fn () => $this->put(route('products.store'), endpointProductPayload($section->id, [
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
        $temporary = UploadedFile::fake()->createWithContent($name, $content);

        foreach ([route('products.store'), route('products.update', $product)] as $url) {
            $upload = new UploadedFile($temporary->getRealPath(), $name, $claimedType, null, true);
            $this->putJson($url, endpointProductPayload($section->id, ['images' => [$upload]]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('images.0');
        }
    }

    $largeImage = UploadedFile::fake()->image('large.png')->size(2049);
    $this->putJson(route('products.store'), endpointProductPayload($section->id, ['images' => [$largeImage]]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('images.0');

    foreach ([[4097, 1], [1, 4097]] as [$width, $height]) {
        $oversizedImage = UploadedFile::fake()->image('oversized.png', $width, $height);
        $this->putJson(route('products.update', $product), endpointProductPayload($section->id, ['images' => [$oversizedImage]]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('images.0');
    }

    $this->assertDatabaseCount('products', 1);
    expect($product->images()->pluck('path')->all())->toBe(['existing.png'])
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('product images use unique generated names and content-derived extensions', function () {
    Storage::fake('public');
    $section = endpointSection();
    $this->actingAs(endpointAdmin());
    $temporary = UploadedFile::fake()->image('source.png');

    $upload = new UploadedFile($temporary->getRealPath(), 'photo.php.jpg', 'image/jpeg', null, true);
    $this->put(route('products.store'), endpointProductPayload($section->id, ['images' => [$upload]]))
        ->assertRedirect(route('products.index'));
    $product = Product::query()->where('name_ca', 'Carregador')->firstOrFail();
    $first = $product->images()->sole();
    Storage::disk('public')->assertExists($first->path);
    expect($first->path)->toMatch('/^[a-zA-Z0-9]{40}\.png$/')
        ->and(Storage::disk('public')->get($first->path))->toBe(file_get_contents($temporary->getRealPath()));
    foreach ($first->files() as $file) {
        Storage::disk('public')->assertExists($file);
    }

    $upload = new UploadedFile($temporary->getRealPath(), 'photo.php.jpg', 'image/jpeg', null, true);
    $this->put(route('products.update', $product), endpointProductPayload($section->id, [
        'images' => [$upload],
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
        $this->put(route('products.update', $product), endpointProductPayload($section->id, [
            'images' => [$upload],
            'remove_images' => $product->images()->pluck('id')->all(),
        ]))->assertRedirect(route('products.index'))
            ->assertSessionHasNoErrors();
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

    $this->put(route('products.store'), endpointProductPayload($section->id, ['images' => [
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

    $this->put(route('products.update', $product), endpointProductPayload($section->id, [
        'is_visible' => 'on',
        'image_positions' => [$front->id => '1', $back->id => '1'],
    ]))->assertSessionHasNoErrors();

    expect($product->images()->pluck('id')->all())->toBe([$back->id, $front->id]);
    $this->get(route('catalog.product', $product))
        ->assertOk()
        ->assertSeeInOrder([
            'src="'.Storage::disk('public')->url($back->large_path).'"',
            'src="'.Storage::disk('public')->url($back->small_path).'"',
            'src="'.Storage::disk('public')->url($front->small_path).'"',
        ], false);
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

    $this->put(route('products.update', $product), endpointProductPayload($section->id, ['images' => [
        UploadedFile::fake()->image('one.png'),
        UploadedFile::fake()->image('two.png'),
    ]]))->assertSessionHasErrors('images');
    $this->putJson(route('products.store'), endpointProductPayload($section->id, [
        'images' => array_map(fn (int $number) => UploadedFile::fake()->image("{$number}.png"), range(1, 6)),
    ]))->assertJsonValidationErrors('images');
    $this->putJson(route('products.update', $product), endpointProductPayload($section->id, [
        'remove_images' => [$foreign->id],
    ]))->assertJsonValidationErrors('remove_images.0');

    expect($product->images()->count())->toBe(4)
        ->and($foreign->fresh())->not->toBeNull()
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();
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

test('inventory endpoint only accepts nonnegative quantities for products in that store', function () {
    $admin = endpointAdmin();
    $section = endpointSection();
    $product = endpointProduct($section);
    $otherProduct = endpointProduct($section, ['name_ca' => 'Altre producte']);
    $store = endpointStore();
    $store->products()->attach($product->id, ['quantity' => 2]);
    $this->actingAs($admin);

    $this->put(route('stores.update', $store), [
        'products' => [$product->id => 8],
    ])->assertRedirect(route('stores.index'));
    $this->assertDatabaseHas('store_inventory', [
        'store_id' => $store->id,
        'product_id' => $product->id,
        'quantity' => 8,
    ]);

    $this->putJson(route('stores.update', $store), [
        'products' => [$product->id => -1],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(["products.{$product->id}"]);

    $this->putJson(route('stores.update', $store), [
        'products' => [$otherProduct->id => 5],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['products']);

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

    foreach ([null, 'not-an-array', []] as $products) {
        $this->putJson(route('stores.update', $store), ['products' => $products])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('products');
    }

    foreach (['1.5', ['invalid'], -1] as $quantity) {
        $this->putJson(route('stores.update', $store), ['products' => [$product->id => $quantity]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors("products.{$product->id}");
    }

    $this->putJson(route('stores.update', $store), [
        'products' => [$product->id => 9, $otherProduct->id => 1],
    ])->assertUnprocessable()->assertJsonValidationErrors('products');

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
    $url = route('cart.update', $order);
    $valid = ['products' => [$product->id => 5], 'store_id' => $store->id];

    $this->postJson($url, $valid)->assertUnauthorized();
    $this->get(route('orders.show', $order))->assertRedirect(route('login'));
    $this->actingAs($owner);

    foreach ([null, 'invalid', []] as $products) {
        $this->postJson($url, ['products' => $products, 'store_id' => $store->id])
            ->assertUnprocessable()->assertJsonValidationErrors('products');
    }
    foreach ([-1, 11, '1.5', ['invalid']] as $quantity) {
        $this->postJson($url, ['products' => [$product->id => $quantity], 'store_id' => $store->id])
            ->assertUnprocessable()->assertJsonValidationErrors("products.{$product->id}");
    }
    foreach (['not-a-uuid', (string) Str::uuid7(), ['invalid']] as $storeId) {
        $this->postJson($url, ['products' => [$product->id => 5], 'store_id' => $storeId])
            ->assertUnprocessable()->assertJsonValidationErrors('store_id');
    }
    $this->postJson($url, [
        'products' => [$product->id => 5, $otherProduct->id => 1],
        'store_id' => $store->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('products');

    $this->actingAs(User::factory()->create())
        ->postJson($url, $valid)->assertForbidden();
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

    $this->postJson(route('cart.update', $order), [
        'products' => [$product->id => '10'],
        'store_id' => $store->id,
    ])->assertRedirect(route('cart.show'));
    $this->assertDatabaseHas('order_lines', [
        'order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => 10,
    ]);

    $order->is_open = false;
    $order->save();
    $this->postJson(route('cart.update', $order), [
        'products' => [$product->id => 0],
        'store_id' => $store->id,
    ])->assertRedirect(route('orders.show', $order->id));
    $this->postJson(route('cart.update', $order), [])
        ->assertRedirect(route('orders.show', $order->id));
    $this->assertDatabaseHas('order_lines', [
        'order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => 10,
    ]);
});

test('cart endpoints require authentication, enforce ownership, and validate quantities', function () {
    $section = endpointSection();
    $product = endpointProduct($section);
    $store = endpointStore();
    $owner = User::factory()->create();

    $this->get(route('cart.add', $product))->assertMethodNotAllowed();
    $this->post(route('cart.add', $product))
        ->assertRedirect(route('login'));
    $this->post(route('orders.confirm', (string) Str::uuid7()))
        ->assertRedirect(route('login'));

    $this->actingAs($owner)
        ->followingRedirects()
        ->post(route('cart.add', $product))
        ->assertOk()
        ->assertSee($product->name_en);

    $order = $owner->orders()->firstOrFail();
    $this->assertDatabaseHas('order_lines', [
        'order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => 1,
    ]);

    $this->postJson(route('cart.update', $order), [
        'products' => [$product->id => 4],
        'store_id' => $store->id,
    ])->assertRedirect(route('cart.show'));
    $this->assertDatabaseHas('order_lines', [
        'order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => 4,
    ]);

    $otherProduct = endpointProduct($section, ['name_ca' => 'Accessori addicional']);
    $order->products()->attach($otherProduct->id, ['quantity' => 2]);

    $this->postJson(route('cart.update', $order), [
        'products' => [
            $product->id => '0',
            $otherProduct->id => 2,
        ],
        'store_id' => $store->id,
    ])->assertRedirect(route('cart.show'));
    $this->assertDatabaseMissing('order_lines', [
        'order_id' => $order->id,
        'product_id' => $product->id,
    ]);
    $this->assertDatabaseHas('order_lines', [
        'order_id' => $order->id,
        'product_id' => $otherProduct->id,
        'quantity' => 2,
    ]);

    $this->postJson(route('cart.update', $order), [
        'products' => [$product->id => 11],
        'store_id' => $store->id,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(["products.{$product->id}"]);

    $otherUser = User::factory()->create();
    $otherOrder = new Order;
    $otherOrder->user_id = $otherUser->id;
    $otherOrder->store_id = $store->id;
    $otherOrder->save();
    $otherOrder->products()->attach($product->id, ['quantity' => 1]);

    $this->postJson(route('cart.update', $otherOrder), [
        'products' => [$product->id => 2],
        'store_id' => $store->id,
    ])->assertForbidden();

    $this->get(route('orders.show', $otherOrder))->assertForbidden();
    $this->post(route('orders.confirm', $otherOrder))->assertForbidden();
    $this->assertDatabaseHas('orders', ['id' => $otherOrder->id, 'is_open' => true]);

    // Following a link must never confirm an order.
    $this->get(route('orders.show', $order))->assertRedirect(route('cart.show'));
    $this->assertDatabaseHas('orders', ['id' => $order->id, 'is_open' => true]);

    $store->products()->attach($otherProduct->id, ['quantity' => 2]);
    $this->post(route('orders.confirm', $order))->assertRedirect(route('orders.show', $order));
    $this->assertDatabaseHas('orders', ['id' => $order->id, 'is_open' => false]);
    $this->get(route('orders.show', $order))->assertOk();
});

test('viewing the cart does not create an order', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('cart.show'))
        ->assertOk()
        ->assertSee(__('cart.empty'));

    $this->assertDatabaseCount('orders', 0);
});

test('cart remove forms submit only the selected product and retain the saved store', function () {
    $section = endpointSection();
    $first = endpointProduct($section);
    $second = endpointProduct($section, ['name_en' => 'Second phone']);
    $store = endpointStore();
    $user = User::factory()->create();
    $this->actingAs($user);
    $this->post(route('cart.add', $first));
    $this->post(route('cart.add', $second));
    $order = $user->orders()->where('is_open', true)->firstOrFail();
    $order->products()->updateExistingPivot($second->id, ['quantity' => 3]);

    $response = $this->get(route('cart.show'))->assertOk()
        ->assertSee(__('cart.remove_unsaved_changes'));
    $previous = libxml_use_internal_errors(true);
    try {
        $document = new DOMDocument;
        $document->loadHTML($response->getContent());
        $xpath = new DOMXPath($document);

        foreach ([$first, $second] as $product) {
            $id = 'remove-product-'.$product->id;
            $buttons = $xpath->query("//button[@form='{$id}' and @type='submit']");
            $forms = $xpath->query("//form[@id='{$id}' and @method='POST']");
            $this->assertCount(1, $buttons);
            $this->assertCount(1, $forms);
            $this->assertSame(__('cart.remove_product', ['product' => $product->name_en]), $buttons->item(0)->getAttribute('aria-label'));
            $this->assertSame(route('cart.update', $order), $forms->item(0)->getAttribute('action'));
            $this->assertCount(1, $xpath->query(".//input[@name='products[{$product->id}]' and @value='0']", $forms->item(0)));
            $this->assertCount(1, $xpath->query(".//input[@name='store_id' and @value='{$store->id}']", $forms->item(0)));
            $this->assertCount(1, $xpath->query(".//input[@name='_token']", $forms->item(0)));
        }
    } finally {
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
    }

    $this->post(route('cart.update', $order), [
        'products' => [$first->id => '0'],
        'store_id' => $store->id,
    ])->assertRedirect(route('cart.show'));
    $this->assertDatabaseMissing('order_lines', ['order_id' => $order->id, 'product_id' => $first->id]);
    $this->assertDatabaseHas('order_lines', ['order_id' => $order->id, 'product_id' => $second->id, 'quantity' => 3]);
    $this->assertDatabaseHas('orders', ['id' => $order->id, 'store_id' => $store->id, 'is_open' => true]);
});

test('confirmation saves server prices exactly and later catalog changes do not alter the order', function () {
    $section = endpointSection();
    $first = endpointProduct($section, ['price' => '999999.99']);
    $second = endpointProduct($section, ['price' => '0.20']);
    $store = endpointStore();
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->post(route('cart.add', $first))->assertRedirect(route('cart.show'));
    $this->post(route('cart.add', $second))->assertRedirect(route('cart.show'));
    $order = $user->orders()->where('is_open', true)->firstOrFail();
    $this->post(route('cart.update', $order), [
        'products' => [$first->id => 1, $second->id => 3],
        'store_id' => $store->id,
    ])->assertRedirect(route('cart.show'));

    $store->products()->attach($first->id, ['quantity' => 1]);
    $store->products()->attach($second->id, ['quantity' => 3]);
    $second->price = '0.10';
    $second->save();
    $this->post(route('orders.confirm', $order), [
        'price' => '0.00',
        'unit_price' => '0.00',
        'total' => '0.00',
    ])->assertRedirect(route('orders.show', $order));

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

    $this->post(route('orders.confirm', $order))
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

    $this->post(route('orders.confirm', $order))
        ->assertRedirect(route('orders.show', $order));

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

    $this->from(route('cart.show'))
        ->post(route('orders.confirm', $order))
        ->assertRedirect(route('cart.show'))
        ->assertSessionHasErrors('stock');

    $this->get(route('cart.show'))
        ->assertOk()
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
    $this->actingAs($user)->post(route('cart.add', $product));
    $order = $user->orders()->where('is_open', true)->firstOrFail();

    $closeOnce = true;
    DB::listen(function (QueryExecuted $query) use (&$closeOnce, $order): void {
        if ($closeOnce && preg_match('/select .* from [`"]?users[`"]?/i', $query->sql)) {
            $closeOnce = false;
            DB::table('orders')->where('id', $order->id)->update(['is_open' => false]);
        }
    });

    $this->post(route('cart.update', $order), [
        'products' => [$product->id => 3],
        'store_id' => $store->id,
    ])->assertRedirect(route('orders.show', $order));

    $this->assertDatabaseHas('order_lines', ['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 1]);
});

test('product prices reject fractions smaller than one cent', function () {
    $section = endpointSection();
    $this->actingAs(endpointAdmin())
        ->putJson(route('products.store'), endpointProductPayload($section->id, ['price' => '19.999']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('price');

    $this->assertDatabaseCount('products', 0);
});

test('hidden products cannot be added to the cart', function (bool $productVisible, bool $sectionVisible) {
    $product = endpointProduct(endpointSection(['is_visible' => $sectionVisible]), ['is_visible' => $productVisible]);
    endpointStore();

    $this->actingAs(User::factory()->create())
        ->post(route('cart.add', $product))
        ->assertNotFound();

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

    $this->actingAs($users[0])->put(route('products.update', $product), endpointProductPayload($section->id))
        ->assertNotFound();
    $this->assertDatabaseHas('order_lines', ['order_id' => $orders[0]->id, 'product_id' => $product->id]);
    $this->actingAs(endpointAdmin())
        ->get(route('products.edit', $product))->assertOk()->assertSee(__('admin.hide_product_cart_warning'));
    $this->put(route('products.update', $product), endpointProductPayload($section->id))
        ->assertRedirect(route('products.index'));

    foreach (array_slice($orders, 0, 2) as $order) {
        $this->assertDatabaseMissing('order_lines', ['order_id' => $order->id, 'product_id' => $product->id]);
        $this->assertDatabaseHas('order_lines', ['order_id' => $order->id, 'product_id' => $other->id, 'quantity' => 1]);
    }
    $this->assertDatabaseHas('order_lines', ['order_id' => $orders[2]->id, 'product_id' => $product->id, 'quantity' => 2, 'unit_price' => '10.00']);
    $this->actingAs($users[0])->get(route('cart.show'))->assertDontSee($product->id)->assertSee($other->id);
    $this->postJson(route('cart.update', $orders[0]), [
        'products' => [$product->id => 1], 'store_id' => $store->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('products');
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
    $this->put(route('sections.update', $section), endpointSectionPayload())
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
    $this->actingAs($user)->post(route('cart.add', $product))->assertRedirect(route('cart.show'));
    $order = $user->orders()->where('is_open', true)->firstOrFail();

    $this->actingAs(endpointAdmin())->put(route('products.update', $product), endpointProductPayload($hidden->id, ['is_visible' => 'on']))
        ->assertRedirect(route('products.index'));
    $this->assertDatabaseMissing('order_lines', ['order_id' => $order->id, 'product_id' => $product->id]);
    $this->actingAs($user)->post(route('cart.add', $product))->assertNotFound();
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

    $this->actingAs(endpointAdmin())
        ->put(route('products.update', $product), endpointProductPayload($section->id))
        ->assertRedirect(route('products.index'));
    $this->assertDatabaseCount('orders', 101);
    $this->assertDatabaseMissing('order_lines', ['product_id' => $product->id]);
});

test('cart addition rechecks visibility after the route product was loaded', function (bool $hideSection) {
    $section = endpointSection();
    $product = endpointProduct($section);
    endpointStore();
    $changed = false;
    DB::listen(function (QueryExecuted $query) use (&$changed, $hideSection, $section, $product): void {
        if (! $changed && preg_match('/select .* from [`"]?users[`"]?/i', $query->sql)) {
            $changed = true;
            DB::table($hideSection ? 'sections' : 'products')
                ->where('id', $hideSection ? $section->id : $product->id)
                ->update(['is_visible' => false]);
        }
    });

    $this->actingAs(User::factory()->create())->post(route('cart.add', $product))->assertNotFound();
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
    $this->actingAs($user)->post(route('cart.add', $product));
    $order = $user->orders()->where('is_open', true)->firstOrFail();
    $this->actingAs(endpointAdmin())->withoutExceptionHandling();
    DB::listen(function (QueryExecuted $query): void {
        if (preg_match('/delete from [`"]?order_lines[`"]?/i', $query->sql)) {
            throw new RuntimeException('Simulated cart cleanup failure.');
        }
    });

    $action = $hideSection
        ? fn () => $this->put(route('sections.update', $section), endpointSectionPayload())
        : fn () => $this->put(route('products.update', $product), endpointProductPayload($section->id));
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

    $this->putJson(route('sections.store'), endpointSectionPayload(['name_ca' => '']))
        ->assertUnprocessable()
        ->assertJsonPath('errors.name_ca.0', __('validation.required', ['attribute' => $attribute], $locale));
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

    foreach ([route('products.store'), route('products.update', $product)] as $url) {
        $this->putJson($url, endpointProductPayload($section->id, ['price' => '1000001']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('price');
    }

    $this->putJson(route('stores.update', $store), ['products' => [$product->id => 1000001]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors("products.{$product->id}");
});
