<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\Section;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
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
        'nom' => 'Accessoris',
        'nomEs' => 'Accesorios',
        'nomEn' => 'Accessories',
        'descripcio' => 'Accessoris de telefonia',
        'descripcioEs' => 'Accesorios de telefonía',
        'descripcioEn' => 'Phone accessories',
    ], $overrides);
}

function endpointProductPayload(string $sectionId, array $overrides = []): array
{
    return array_replace([
        'nom' => 'Carregador',
        'nomEs' => 'Cargador',
        'nomEn' => 'Charger',
        'descripcio' => 'Carregador ràpid',
        'descripcioEs' => 'Cargador rápido',
        'descripcioEn' => 'Fast charger',
        'preu' => '19.99',
        'seccio' => $sectionId,
    ], $overrides);
}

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

    $this->actingAs(endpointAdmin())->withSession(['idioma' => $locale]);

    $this->get(route('products.create'))
        ->assertOk()
        ->assertSee($heading)
        ->assertSee($placeholder);

    $this->get(route('stores.edit', $store))
        ->assertOk()
        ->assertSee('Vic')
        ->assertDontSee('admin.store_products');

    $this->putJson(route('stores.update', $store), ['productes' => [$product->id => 1]])
        ->assertUnprocessable()
        ->assertJsonPath('errors.productes.0', $error);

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

    $this->actingAs($user)->withSession(['idioma' => $locale]);

    $this->followingRedirects()->post(route('cart.add', $product))->assertOk()->assertSee($single);
    $this->followingRedirects()->post(route('cart.add', $second))->assertOk()->assertSee($plural);

    $order = $user->orders()->where('is_open', true)->firstOrFail();
    $this->postJson(route('cart.update', $order), [
        'botiga' => $store->id,
        'productes' => [$other->id => 1],
    ])->assertUnprocessable()->assertJsonPath('errors.productes.0', $error);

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

    $this->withSession(['idioma' => $locale])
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
        ->assertSee($product->name_en);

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

    $response->assertOk()->assertSee($product->name_ca);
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
        [route('stores.update', $store), ['productes' => [$product->id => 9]]],
        [route('products.store'), endpointProductPayload($section->id)],
        [route('products.update', $product), endpointProductPayload($section->id, ['nom' => 'Changed'])],
        [route('sections.store'), endpointSectionPayload()],
        [route('sections.update', $section), endpointSectionPayload(['nom' => 'Changed'])],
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
        'nomEs' => ['not a string'],
        'nomEn' => str_repeat('x', 101),
        'descripcioEn' => '',
    ]);
    foreach ([route('sections.store'), route('sections.update', $section)] as $url) {
        $this->putJson($url, $invalidSection)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nomEs', 'nomEn', 'descripcioEn']);
    }

    $invalidProduct = endpointProductPayload((string) Str::uuid7(), [
        'nom' => ['not a string'],
        'descripcioEs' => str_repeat('x', 256),
        'preu' => 'not-a-price',
    ]);
    foreach ([route('products.store'), route('products.update', $product)] as $url) {
        $this->putJson($url, $invalidProduct)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nom', 'descripcioEs', 'preu', 'seccio']);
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

    $this->putJson(route('sections.store'), endpointSectionPayload(['nom' => '', 'descripcio' => str_repeat('x', 256)]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nom', 'descripcio']);

    $this->assertDatabaseCount('sections', 1);

    $this->put(route('sections.update', $section), endpointSectionPayload(['nom' => 'Actualitzada']))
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
        'nom' => '',
        'preu' => '-1',
    ]))->assertUnprocessable()
        ->assertJsonValidationErrors(['nom', 'preu', 'seccio']);
    $this->assertDatabaseCount('products', 1);

    $this->put(route('products.store'), endpointProductPayload($section->id, [
        'imatge' => UploadedFile::fake()->create('not-an-image.txt', 1, 'text/plain'),
    ]))->assertSessionHasErrors('imatge');
    $this->assertDatabaseCount('products', 1);

    $this->put(route('products.update', $product), endpointProductPayload($section->id, [
        'nom' => 'Actualitzat',
    ]))->assertRedirect(route('products.index'));
    $this->assertDatabaseHas('products', ['id' => $product->id, 'name_ca' => 'Actualitzat']);
});

test('product image uploads reject disguised files and invalid image headers on create and update', function () {
    Storage::fake('public');
    $section = endpointSection();
    $product = endpointProduct($section, ['image' => 'existing.png']);
    $this->actingAs(endpointAdmin());

    foreach ([
        ['image.png', '<script>alert(1)</script>', 'image/png'],
        ['image.gif', "GIF89a\x01\x00\x01\x00\x00\x00\x00", 'image/gif'],
        ['image.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>', 'image/svg+xml'],
    ] as [$name, $content, $claimedType]) {
        $temporary = UploadedFile::fake()->createWithContent($name, $content);

        foreach ([route('products.store'), route('products.update', $product)] as $url) {
            $upload = new UploadedFile($temporary->getRealPath(), $name, $claimedType, null, true);
            $this->putJson($url, endpointProductPayload($section->id, ['imatge' => $upload]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('imatge');
        }
    }

    $largeImage = UploadedFile::fake()->image('large.png')->size(2049);
    $this->putJson(route('products.store'), endpointProductPayload($section->id, ['imatge' => $largeImage]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('imatge');

    foreach ([[4097, 1], [1, 4097]] as [$width, $height]) {
        $oversizedImage = UploadedFile::fake()->image('oversized.png', $width, $height);
        $this->putJson(route('products.update', $product), endpointProductPayload($section->id, ['imatge' => $oversizedImage]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('imatge');
    }

    $this->assertDatabaseCount('products', 1);
    expect($product->fresh()->image)->toBe('existing.png')
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('product images use unique generated names and content-derived extensions', function () {
    Storage::fake('public');
    $section = endpointSection();
    $this->actingAs(endpointAdmin());
    $temporary = UploadedFile::fake()->image('source.png');

    $upload = new UploadedFile($temporary->getRealPath(), 'photo.php.jpg', 'image/jpeg', null, true);
    $this->put(route('products.store'), endpointProductPayload($section->id, ['imatge' => $upload]))
        ->assertRedirect(route('products.index'));
    $product = Product::query()->where('name_ca', 'Carregador')->firstOrFail();
    $firstPath = $product->image;
    Storage::disk('public')->assertExists($firstPath);
    expect($firstPath)->toMatch('/^[a-zA-Z0-9]{40}\.png$/')
        ->and(Storage::disk('public')->get($firstPath))->toBe(file_get_contents($temporary->getRealPath()));

    $upload = new UploadedFile($temporary->getRealPath(), 'photo.php.jpg', 'image/jpeg', null, true);
    $this->put(route('products.update', $product), endpointProductPayload($section->id, ['imatge' => $upload]))
        ->assertRedirect(route('products.index'));
    $secondPath = $product->fresh()->image;
    Storage::disk('public')->assertExists($secondPath);
    expect($secondPath)->toMatch('/^[a-zA-Z0-9]{40}\.png$/')
        ->not->toBe($firstPath);
});

test('product uploads accept supported image formats and the maximum image dimensions', function () {
    Storage::fake('public');
    $section = endpointSection();
    $product = endpointProduct($section);
    $this->actingAs(endpointAdmin());

    foreach (['jpeg', 'png', 'gif', 'webp'] as $extension) {
        foreach ([[4096, 1], [1, 4096]] as [$width, $height]) {
            $upload = UploadedFile::fake()->image("image.{$extension}", $width, $height);
            $this->put(route('products.update', $product), endpointProductPayload($section->id, ['imatge' => $upload]))
                ->assertRedirect(route('products.index'))
                ->assertSessionHasNoErrors();
            Storage::disk('public')->assertExists($product->fresh()->image);
        }
    }

    $chunk = fn (string $type, string $data): string => pack('N', strlen($data))
        .$type.$data.pack('N', crc32($type.$data));
    $rows = str_repeat("\0".str_repeat("\0", 512), 4096);
    $compressed = gzcompress($rows);
    unset($rows);
    $maximum = UploadedFile::fake()->createWithContent(
        'maximum.png',
        "\x89PNG\r\n\x1a\n"
            .$chunk('IHDR', pack('NNCCCCC', 4096, 4096, 1, 0, 0, 0, 0))
            .$chunk('IDAT', $compressed)
            .$chunk('IEND', '')
    );
    $this->put(route('products.update', $product), endpointProductPayload($section->id, ['imatge' => $maximum]))
        ->assertRedirect(route('products.index'))
        ->assertSessionHasNoErrors();
    Storage::disk('public')->assertExists($product->fresh()->image);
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
        'productes' => [$product->id => 8],
    ])->assertRedirect(route('stores.index'));
    $this->assertDatabaseHas('store_inventory', [
        'store_id' => $store->id,
        'product_id' => $product->id,
        'quantity' => 8,
    ]);

    $this->putJson(route('stores.update', $store), [
        'productes' => [$product->id => -1],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(["productes.{$product->id}"]);

    $this->putJson(route('stores.update', $store), [
        'productes' => [$otherProduct->id => 5],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['productes']);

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
        $this->putJson(route('stores.update', $store), ['productes' => $products])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('productes');
    }

    foreach (['1.5', ['invalid'], -1] as $quantity) {
        $this->putJson(route('stores.update', $store), ['productes' => [$product->id => $quantity]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors("productes.{$product->id}");
    }

    $this->putJson(route('stores.update', $store), [
        'productes' => [$product->id => 9, $otherProduct->id => 1],
    ])->assertUnprocessable()->assertJsonValidationErrors('productes');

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
    $valid = ['productes' => [$product->id => 5], 'botiga' => $store->id];

    $this->postJson($url, $valid)->assertUnauthorized();
    $this->get(route('orders.show', $order))->assertRedirect(route('login'));
    $this->actingAs($owner);

    foreach ([null, 'invalid', []] as $products) {
        $this->postJson($url, ['productes' => $products, 'botiga' => $store->id])
            ->assertUnprocessable()->assertJsonValidationErrors('productes');
    }
    foreach ([-1, 11, '1.5', ['invalid']] as $quantity) {
        $this->postJson($url, ['productes' => [$product->id => $quantity], 'botiga' => $store->id])
            ->assertUnprocessable()->assertJsonValidationErrors("productes.{$product->id}");
    }
    foreach (['not-a-uuid', (string) Str::uuid7(), ['invalid']] as $storeId) {
        $this->postJson($url, ['productes' => [$product->id => 5], 'botiga' => $storeId])
            ->assertUnprocessable()->assertJsonValidationErrors('botiga');
    }
    $this->postJson($url, [
        'productes' => [$product->id => 5, $otherProduct->id => 1],
        'botiga' => $store->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('productes');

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
        'productes' => [$product->id => '10'],
        'botiga' => $store->id,
    ])->assertRedirect(route('cart.show'));
    $this->assertDatabaseHas('order_lines', [
        'order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => 10,
    ]);

    $order->is_open = false;
    $order->save();
    $this->postJson(route('cart.update', $order), [
        'productes' => [$product->id => 0],
        'botiga' => $store->id,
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
        'productes' => [$product->id => 4],
        'botiga' => $store->id,
    ])->assertRedirect(route('cart.show'));
    $this->assertDatabaseHas('order_lines', [
        'order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => 4,
    ]);

    $otherProduct = endpointProduct($section, ['name_ca' => 'Accessori addicional']);
    $order->products()->attach($otherProduct->id, ['quantity' => 2]);

    $this->postJson(route('cart.update', $order), [
        'productes' => [
            $product->id => '0',
            $otherProduct->id => 2,
        ],
        'botiga' => $store->id,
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
        'productes' => [$product->id => 11],
        'botiga' => $store->id,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(["productes.{$product->id}"]);

    $otherUser = User::factory()->create();
    $otherOrder = new Order;
    $otherOrder->user_id = $otherUser->id;
    $otherOrder->store_id = $store->id;
    $otherOrder->save();
    $otherOrder->products()->attach($product->id, ['quantity' => 1]);

    $this->postJson(route('cart.update', $otherOrder), [
        'productes' => [$product->id => 2],
        'botiga' => $store->id,
    ])->assertForbidden();

    $this->get(route('orders.show', $otherOrder))->assertForbidden();
    $this->post(route('orders.confirm', $otherOrder))->assertForbidden();
    $this->assertDatabaseHas('orders', ['id' => $otherOrder->id, 'is_open' => true]);

    // Following a link must never confirm an order.
    $this->get(route('orders.show', $order))->assertRedirect(route('cart.show'));
    $this->assertDatabaseHas('orders', ['id' => $order->id, 'is_open' => true]);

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

test('locale endpoint accepts supported locales and rejects unknown locales', function () {
    $this->get('/lang/ca')->assertRedirect();
    $this->get('/lang/fr')->assertNotFound();
});

test('locale switching only returns to pages on the same host', function () {
    $this->from(route('contact'))->get('/lang/ca')->assertRedirect(route('contact'));
    $this->from('https://attacker.example/phishing')->get('/lang/ca')->assertRedirect(route('home'));
});

test('product images use the configured storage url and the policy allows its origin', function () {
    config(['filesystems.disks.public.url' => 'https://media.example.com/uploads']);
    Storage::forgetDisk('public');
    $product = endpointProduct(endpointSection(), ['image' => 'photo.png']);

    $response = $this->get(route('catalog.product', $product))
        ->assertOk()
        ->assertSee('src="https://media.example.com/uploads/photo.png"', false);

    expect($response->headers->get('Content-Security-Policy'))
        ->toContain("img-src 'self' https://media.example.com;");
});

test('catalog validation messages follow the selected locale', function (string $locale) {
    $this->actingAs(endpointAdmin())->withSession(['idioma' => $locale]);

    $this->putJson(route('sections.store'), endpointSectionPayload(['nom' => '']))
        ->assertUnprocessable()
        ->assertJsonPath('errors.nom.0', __('validation.required', ['attribute' => 'nom'], $locale));
})->with(['ca', 'es', 'en']);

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
        $this->putJson($url, endpointProductPayload($section->id, ['preu' => '1000001']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('preu');
    }

    $this->putJson(route('stores.update', $store), ['productes' => [$product->id => 1000001]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors("productes.{$product->id}");
});
