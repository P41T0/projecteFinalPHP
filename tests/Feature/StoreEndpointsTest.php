<?php

use App\Models\Botiga;
use App\Models\Comanda;
use App\Models\Producte;
use App\Models\Seccio;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

function endpointSection(array $overrides = []): Seccio
{
    $section = new Seccio;
    $section->nom = 'Telefonia';
    $section->nom_es = 'Telefonía';
    $section->nom_en = 'Phones';
    $section->descripcio = 'Telèfons';
    $section->descripcio_es = 'Teléfonos';
    $section->descripcio_en = 'Phones';
    $section->mostra_sec = true;
    foreach ($overrides as $attribute => $value) {
        $section->{$attribute} = $value;
    }
    $section->save();

    return $section;
}

function endpointProduct(Seccio $section, array $overrides = []): Producte
{
    $product = new Producte;
    $product->nom = 'Telèfon';
    $product->nom_es = 'Teléfono';
    $product->nom_en = 'Phone';
    $product->descripcio = 'Un telèfon de prova';
    $product->descripcio_es = 'Un teléfono de prueba';
    $product->descripcio_en = 'A test phone';
    $product->preu_unitari = 100;
    $product->seccio_id = $section->id;
    $product->mostra_prod = true;
    foreach ($overrides as $attribute => $value) {
        $product->{$attribute} = $value;
    }
    $product->save();

    return $product;
}

function endpointStore(): Botiga
{
    $store = new Botiga;
    $store->poblacio = 'Vic';
    $store->adreca = 'Carrer Major 1';
    $store->telefon = '938000000';
    $store->correu = 'vic@example.test';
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

test('administration labels and inventory errors follow the selected locale', function (string $locale, string $heading, string $placeholder, string $error) {
    $section = endpointSection();
    $product = endpointProduct($section);
    $store = endpointStore();

    $this->actingAs(endpointAdmin())->withSession(['idioma' => $locale]);

    $this->get(route('productes.create'))
        ->assertOk()
        ->assertSee($heading)
        ->assertSee($placeholder);

    $this->get(route('botigues.edit', $store))
        ->assertOk()
        ->assertSee('Vic')
        ->assertDontSee('admin.store_products');

    $this->putJson(route('botigues.update', $store), ['productes' => [$product->id => 1]])
        ->assertUnprocessable()
        ->assertJsonPath('errors.productes.0', $error);

    $this->assertDatabaseMissing('estoc_botiga', [
        'botiga_id' => $store->id,
        'producte_id' => $product->id,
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

    $this->followingRedirects()->post(route('cistella.afegir', $product))->assertOk()->assertSee($single);
    $this->followingRedirects()->post(route('cistella.afegir', $second))->assertOk()->assertSee($plural);

    $order = $user->comandes()->where('oberta', true)->firstOrFail();
    $this->postJson(route('cistella.update', $order), [
        'botiga' => $store->id,
        'productes' => [$other->id => 1],
    ])->assertUnprocessable()->assertJsonPath('errors.productes.0', $error);

    $this->followingRedirects()->post(route('comandes.confirmar', $order))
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
    $store->productes()->attach($product->id, ['quantitat' => 1]);

    $this->withSession(['idioma' => $locale])
        ->get(route('cataleg.producte', $product))
        ->assertOk()
        ->assertSee($one);

    $store->productes()->updateExistingPivot($product->id, ['quantitat' => 3]);
    $this->get(route('cataleg.producte', $product))->assertOk()->assertSee($many);

    $this->actingAs(User::factory()->create())
        ->get(route('contacte'))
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
    $store->productes()->attach($product->id, ['quantitat' => 3]);

    $this->get(route('inici'))
        ->assertOk()
        ->assertSee($section->nom_en)
        ->assertSee($product->nom_en);

    $this->get(route('cataleg.producte', $product))
        ->assertOk()
        ->assertSee($product->nom_en)
        ->assertSee($store->poblacio)
        ->assertSee('3');

    $this->get('/productes/not-a-uuid')->assertNotFound();

    $this->actingAs(User::factory()->create())
        ->get(route('contacte'))
        ->assertOk();
});

test('the storefront loads visible products with a single query for multiple sections', function () {
    $first = endpointSection(['nom_en' => 'First section']);
    $second = endpointSection(['nom_en' => 'Second section']);
    $hidden = endpointSection(['nom_en' => 'Hidden section', 'mostra_sec' => false]);
    endpointProduct($first, ['nom_en' => 'First product']);
    endpointProduct($second, ['nom_en' => 'Second product']);
    endpointProduct($first, ['nom_en' => 'Hidden product', 'mostra_prod' => false]);
    endpointProduct($hidden, ['nom_en' => 'Product in hidden section']);

    DB::enableQueryLog();
    DB::flushQueryLog();
    $response = $this->get(route('inici'));
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $response->assertOk()
        ->assertSee('First product')
        ->assertSee('Second product')
        ->assertDontSee('Hidden product')
        ->assertDontSee('Hidden section')
        ->assertDontSee('Product in hidden section');

    $productQueries = collect($queries)->filter(
        fn (array $query) => preg_match('/\bfrom\s+[`"]?producte[`"]?/i', $query['query'])
    );
    expect($productQueries)->toHaveCount(1);
    expect($productQueries->first()['query'])->toMatch('/\bmostra_prod\b/i');
});

test('the cart looks up an open order without loading closed orders', function () {
    $section = endpointSection();
    $product = endpointProduct($section);
    $store = endpointStore();
    $user = User::factory()->create();

    foreach ([false, false, true] as $open) {
        $order = new Comanda;
        $order->usuari_id = $user->id;
        $order->botiga_id = $store->id;
        $order->oberta = $open;
        $order->save();
    }

    DB::enableQueryLog();
    DB::flushQueryLog();
    $response = $this->actingAs($user)->post(route('cistella.afegir', $product));
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $response->assertRedirect(route('cistella.show'));
    $this->assertDatabaseHas('linia_comanda', ['comanda_id' => $order->id, 'producte_id' => $product->id]);
    $orderQueries = collect($queries)->filter(
        fn (array $query) => preg_match('/\bfrom\s+[`"]?comanda[`"]?/i', $query['query'])
    );
    expect($orderQueries)->toHaveCount(1);
    expect($orderQueries->first()['query'])->toMatch('/\boberta\b/i')->toMatch('/\blimit\s+1\b/i');
});

test('editing a store only loads its associated products', function () {
    $section = endpointSection();
    $product = endpointProduct($section);
    $store = endpointStore();
    $store->productes()->attach($product->id, ['quantitat' => 3]);
    $admin = endpointAdmin();

    DB::enableQueryLog();
    DB::flushQueryLog();
    $response = $this->actingAs($admin)->get(route('botigues.edit', $store));
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $response->assertOk()->assertSee($product->nom);
    $productQueries = collect($queries)->filter(
        fn (array $query) => preg_match('/\bfrom\s+[`"]?producte[`"]?/i', $query['query'])
    );
    expect($productQueries)->toHaveCount(1);
});

test('admin pages render populated models and are restricted to administrators', function () {
    $section = endpointSection();
    $product = endpointProduct($section);
    $store = endpointStore();
    $store->productes()->attach($product->id, ['quantitat' => 3]);
    $adminRoutes = [
        route('botigues.index'),
        route('botigues.edit', $store),
        route('productes.index'),
        route('productes.create'),
        route('productes.edit', $product),
        route('seccions.index'),
        route('seccions.create'),
        route('seccions.edit', $section),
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
    $store->productes()->attach($product->id, ['quantitat' => 3]);

    $requests = [
        [route('botigues.update', $store), ['productes' => [$product->id => 9]]],
        [route('productes.store'), endpointProductPayload($section->id)],
        [route('productes.update', $product), endpointProductPayload($section->id, ['nom' => 'Changed'])],
        [route('seccions.store'), endpointSectionPayload()],
        [route('seccions.update', $section), endpointSectionPayload(['nom' => 'Changed'])],
    ];

    $assertUnchanged = function () use ($product, $section, $store) {
        $this->assertDatabaseCount('producte', 1);
        $this->assertDatabaseCount('seccio', 1);
        $this->assertDatabaseHas('producte', $product->getAttributes());
        $this->assertDatabaseHas('seccio', $section->getAttributes());
        $this->assertDatabaseHas('estoc_botiga', [
            'botiga_id' => $store->id,
            'producte_id' => $product->id,
            'quantitat' => 3,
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
    foreach ([route('seccions.store'), route('seccions.update', $section)] as $url) {
        $this->putJson($url, $invalidSection)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nomEs', 'nomEn', 'descripcioEn']);
    }

    $invalidProduct = endpointProductPayload((string) Str::uuid7(), [
        'nom' => ['not a string'],
        'descripcioEs' => str_repeat('x', 256),
        'preu' => 'not-a-price',
    ]);
    foreach ([route('productes.store'), route('productes.update', $product)] as $url) {
        $this->putJson($url, $invalidProduct)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nom', 'descripcioEs', 'preu', 'seccio']);
    }

    $this->assertDatabaseCount('producte', 1);
    $this->assertDatabaseCount('seccio', 1);
    $this->assertDatabaseHas('producte', ['id' => $product->id, 'nom' => $product->nom, 'preu_unitari' => 100]);
    $this->assertDatabaseHas('seccio', ['id' => $section->id, 'nom' => $section->nom]);
});

test('section endpoints accept valid values and reject invalid values', function () {
    $admin = endpointAdmin();
    $this->actingAs($admin);

    $this->put(route('seccions.store'), endpointSectionPayload())
        ->assertRedirect(route('seccions.index'));

    $section = Seccio::query()->where('nom', 'Accessoris')->firstOrFail();
    $this->assertDatabaseHas('seccio', ['id' => $section->id, 'nom_en' => 'Accessories']);

    $this->putJson(route('seccions.store'), endpointSectionPayload(['nom' => '', 'descripcio' => str_repeat('x', 256)]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nom', 'descripcio']);

    $this->assertDatabaseCount('seccio', 1);

    $this->put(route('seccions.update', $section), endpointSectionPayload(['nom' => 'Actualitzada']))
        ->assertRedirect(route('seccions.index'));
    $this->assertDatabaseHas('seccio', ['id' => $section->id, 'nom' => 'Actualitzada']);
});

test('product endpoints validate prices, images, and section ids before writing', function () {
    $admin = endpointAdmin();
    $section = endpointSection();
    $this->actingAs($admin);

    $this->put(route('productes.store'), endpointProductPayload($section->id))
        ->assertRedirect(route('productes.index'));

    $product = Producte::query()->where('nom', 'Carregador')->firstOrFail();
    $this->assertDatabaseHas('producte', [
        'id' => $product->id,
        'seccio_id' => $section->id,
        'preu_unitari' => 19.99,
    ]);

    $this->putJson(route('productes.store'), endpointProductPayload('not-a-uuid', [
        'nom' => '',
        'preu' => '-1',
    ]))->assertUnprocessable()
        ->assertJsonValidationErrors(['nom', 'preu', 'seccio']);
    $this->assertDatabaseCount('producte', 1);

    $this->put(route('productes.store'), endpointProductPayload($section->id, [
        'imatge' => UploadedFile::fake()->create('not-an-image.txt', 1, 'text/plain'),
    ]))->assertSessionHasErrors('imatge');
    $this->assertDatabaseCount('producte', 1);

    $this->put(route('productes.update', $product), endpointProductPayload($section->id, [
        'nom' => 'Actualitzat',
    ]))->assertRedirect(route('productes.index'));
    $this->assertDatabaseHas('producte', ['id' => $product->id, 'nom' => 'Actualitzat']);
});

test('product image uploads reject disguised files and invalid image headers on create and update', function () {
    Storage::fake('public');
    $section = endpointSection();
    $product = endpointProduct($section, ['foto' => 'existing.png']);
    $this->actingAs(endpointAdmin());

    foreach ([
        ['image.png', '<script>alert(1)</script>', 'image/png'],
        ['image.gif', "GIF89a\x01\x00\x01\x00\x00\x00\x00", 'image/gif'],
        ['image.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>', 'image/svg+xml'],
    ] as [$name, $content, $claimedType]) {
        $temporary = UploadedFile::fake()->createWithContent($name, $content);

        foreach ([route('productes.store'), route('productes.update', $product)] as $url) {
            $upload = new UploadedFile($temporary->getRealPath(), $name, $claimedType, null, true);
            $this->putJson($url, endpointProductPayload($section->id, ['imatge' => $upload]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('imatge');
        }
    }

    $largeImage = UploadedFile::fake()->image('large.png')->size(2049);
    $this->putJson(route('productes.store'), endpointProductPayload($section->id, ['imatge' => $largeImage]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('imatge');

    foreach ([[4097, 1], [1, 4097]] as [$width, $height]) {
        $oversizedImage = UploadedFile::fake()->image('oversized.png', $width, $height);
        $this->putJson(route('productes.update', $product), endpointProductPayload($section->id, ['imatge' => $oversizedImage]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('imatge');
    }

    $this->assertDatabaseCount('producte', 1);
    expect($product->fresh()->foto)->toBe('existing.png')
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('product images use unique generated names and content-derived extensions', function () {
    Storage::fake('public');
    $section = endpointSection();
    $this->actingAs(endpointAdmin());
    $temporary = UploadedFile::fake()->image('source.png');

    $upload = new UploadedFile($temporary->getRealPath(), 'photo.php.jpg', 'image/jpeg', null, true);
    $this->put(route('productes.store'), endpointProductPayload($section->id, ['imatge' => $upload]))
        ->assertRedirect(route('productes.index'));
    $product = Producte::query()->where('nom', 'Carregador')->firstOrFail();
    $firstPath = $product->foto;
    Storage::disk('public')->assertExists($firstPath);
    expect($firstPath)->toMatch('/^[a-zA-Z0-9]{40}\.png$/')
        ->and(Storage::disk('public')->get($firstPath))->toBe(file_get_contents($temporary->getRealPath()));

    $upload = new UploadedFile($temporary->getRealPath(), 'photo.php.jpg', 'image/jpeg', null, true);
    $this->put(route('productes.update', $product), endpointProductPayload($section->id, ['imatge' => $upload]))
        ->assertRedirect(route('productes.index'));
    $secondPath = $product->fresh()->foto;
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
            $this->put(route('productes.update', $product), endpointProductPayload($section->id, ['imatge' => $upload]))
                ->assertRedirect(route('productes.index'))
                ->assertSessionHasNoErrors();
            Storage::disk('public')->assertExists($product->fresh()->foto);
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
    $this->put(route('productes.update', $product), endpointProductPayload($section->id, ['imatge' => $maximum]))
        ->assertRedirect(route('productes.index'))
        ->assertSessionHasNoErrors();
    Storage::disk('public')->assertExists($product->fresh()->foto);
});

test('inventory endpoint only accepts nonnegative quantities for products in that store', function () {
    $admin = endpointAdmin();
    $section = endpointSection();
    $product = endpointProduct($section);
    $otherProduct = endpointProduct($section, ['nom' => 'Altre producte']);
    $store = endpointStore();
    $store->productes()->attach($product->id, ['quantitat' => 2]);
    $this->actingAs($admin);

    $this->put(route('botigues.update', $store), [
        'productes' => [$product->id => 8],
    ])->assertRedirect(route('botigues.index'));
    $this->assertDatabaseHas('estoc_botiga', [
        'botiga_id' => $store->id,
        'producte_id' => $product->id,
        'quantitat' => 8,
    ]);

    $this->putJson(route('botigues.update', $store), [
        'productes' => [$product->id => -1],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(["productes.{$product->id}"]);

    $this->putJson(route('botigues.update', $store), [
        'productes' => [$otherProduct->id => 5],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['productes']);

    $this->assertDatabaseHas('estoc_botiga', [
        'botiga_id' => $store->id,
        'producte_id' => $product->id,
        'quantitat' => 8,
    ]);
});

test('inventory rejects malformed quantities and mixed associated and unassociated products', function () {
    $section = endpointSection();
    $product = endpointProduct($section);
    $otherProduct = endpointProduct($section, ['nom' => 'Altre producte']);
    $store = endpointStore();
    $store->productes()->attach($product->id, ['quantitat' => 3]);
    $this->actingAs(endpointAdmin());

    foreach ([null, 'not-an-array', []] as $products) {
        $this->putJson(route('botigues.update', $store), ['productes' => $products])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('productes');
    }

    foreach (['1.5', ['invalid'], -1] as $quantity) {
        $this->putJson(route('botigues.update', $store), ['productes' => [$product->id => $quantity]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors("productes.{$product->id}");
    }

    $this->putJson(route('botigues.update', $store), [
        'productes' => [$product->id => 9, $otherProduct->id => 1],
    ])->assertUnprocessable()->assertJsonValidationErrors('productes');

    $this->assertDatabaseHas('estoc_botiga', [
        'botiga_id' => $store->id,
        'producte_id' => $product->id,
        'quantitat' => 3,
    ]);
    $this->assertDatabaseMissing('estoc_botiga', [
        'botiga_id' => $store->id,
        'producte_id' => $otherProduct->id,
    ]);
});

test('cart writes require authentication and reject invalid input without changing the order', function () {
    $section = endpointSection();
    $product = endpointProduct($section);
    $otherProduct = endpointProduct($section, ['nom' => 'Altre producte']);
    $store = endpointStore();
    $owner = User::factory()->create();
    $order = new Comanda;
    $order->usuari_id = $owner->id;
    $order->botiga_id = $store->id;
    $order->save();
    $order->productes()->attach($product->id, ['quantitat' => 3]);
    $url = route('cistella.update', $order);
    $valid = ['productes' => [$product->id => 5], 'botiga' => $store->id];

    $this->postJson($url, $valid)->assertUnauthorized();
    $this->get(route('comandes.show', $order))->assertRedirect(route('login'));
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
    $this->get(route('comandes.show', $order))->assertForbidden();

    $this->assertDatabaseHas('comanda', ['id' => $order->id, 'botiga_id' => $store->id, 'oberta' => true]);
    $this->assertDatabaseHas('linia_comanda', ['comanda_id' => $order->id, 'producte_id' => $product->id, 'quantitat' => 3]);
    $this->assertDatabaseMissing('linia_comanda', ['comanda_id' => $order->id, 'producte_id' => $otherProduct->id]);
});

test('cart quantities accept the maximum and a closed order cannot be modified', function () {
    $section = endpointSection();
    $product = endpointProduct($section);
    $store = endpointStore();
    $owner = User::factory()->create();
    $order = new Comanda;
    $order->usuari_id = $owner->id;
    $order->botiga_id = $store->id;
    $order->save();
    $order->productes()->attach($product->id, ['quantitat' => 1]);
    $this->actingAs($owner);

    $this->postJson(route('cistella.update', $order), [
        'productes' => [$product->id => '10'],
        'botiga' => $store->id,
    ])->assertRedirect(route('cistella.show'));
    $this->assertDatabaseHas('linia_comanda', [
        'comanda_id' => $order->id,
        'producte_id' => $product->id,
        'quantitat' => 10,
    ]);

    $order->oberta = false;
    $order->save();
    $this->postJson(route('cistella.update', $order), [
        'productes' => [$product->id => 0],
        'botiga' => $store->id,
    ])->assertRedirect(route('comandes.show', $order->id));
    $this->postJson(route('cistella.update', $order), [])
        ->assertRedirect(route('comandes.show', $order->id));
    $this->assertDatabaseHas('linia_comanda', [
        'comanda_id' => $order->id,
        'producte_id' => $product->id,
        'quantitat' => 10,
    ]);
});

test('cart endpoints require authentication, enforce ownership, and validate quantities', function () {
    $section = endpointSection();
    $product = endpointProduct($section);
    $store = endpointStore();
    $owner = User::factory()->create();

    $this->get(route('cistella.afegir', $product))->assertMethodNotAllowed();
    $this->post(route('cistella.afegir', $product))
        ->assertRedirect(route('login'));
    $this->post(route('comandes.confirmar', (string) Str::uuid7()))
        ->assertRedirect(route('login'));

    $this->actingAs($owner)
        ->followingRedirects()
        ->post(route('cistella.afegir', $product))
        ->assertOk()
        ->assertSee($product->nom_en);

    $order = $owner->comandes()->firstOrFail();
    $this->assertDatabaseHas('linia_comanda', [
        'comanda_id' => $order->id,
        'producte_id' => $product->id,
        'quantitat' => 1,
    ]);

    $this->postJson(route('cistella.update', $order), [
        'productes' => [$product->id => 4],
        'botiga' => $store->id,
    ])->assertRedirect(route('cistella.show'));
    $this->assertDatabaseHas('linia_comanda', [
        'comanda_id' => $order->id,
        'producte_id' => $product->id,
        'quantitat' => 4,
    ]);

    $otherProduct = endpointProduct($section, ['nom' => 'Accessori addicional']);
    $order->productes()->attach($otherProduct->id, ['quantitat' => 2]);

    $this->postJson(route('cistella.update', $order), [
        'productes' => [
            $product->id => '0',
            $otherProduct->id => 2,
        ],
        'botiga' => $store->id,
    ])->assertRedirect(route('cistella.show'));
    $this->assertDatabaseMissing('linia_comanda', [
        'comanda_id' => $order->id,
        'producte_id' => $product->id,
    ]);
    $this->assertDatabaseHas('linia_comanda', [
        'comanda_id' => $order->id,
        'producte_id' => $otherProduct->id,
        'quantitat' => 2,
    ]);

    $this->postJson(route('cistella.update', $order), [
        'productes' => [$product->id => 11],
        'botiga' => $store->id,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(["productes.{$product->id}"]);

    $otherUser = User::factory()->create();
    $otherOrder = new Comanda;
    $otherOrder->usuari_id = $otherUser->id;
    $otherOrder->botiga_id = $store->id;
    $otherOrder->save();
    $otherOrder->productes()->attach($product->id, ['quantitat' => 1]);

    $this->postJson(route('cistella.update', $otherOrder), [
        'productes' => [$product->id => 2],
        'botiga' => $store->id,
    ])->assertForbidden();

    $this->get(route('comandes.show', $otherOrder))->assertForbidden();
    $this->post(route('comandes.confirmar', $otherOrder))->assertForbidden();
    $this->assertDatabaseHas('comanda', ['id' => $otherOrder->id, 'oberta' => true]);

    // Following a link must never confirm an order.
    $this->get(route('comandes.show', $order))->assertRedirect(route('cistella.show'));
    $this->assertDatabaseHas('comanda', ['id' => $order->id, 'oberta' => true]);

    $this->post(route('comandes.confirmar', $order))->assertRedirect(route('comandes.show', $order));
    $this->assertDatabaseHas('comanda', ['id' => $order->id, 'oberta' => false]);
    $this->get(route('comandes.show', $order))->assertOk();
});

test('viewing the cart does not create an order', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('cistella.show'))
        ->assertOk()
        ->assertSee(__('cart.empty'));

    $this->assertDatabaseCount('comanda', 0);
});

test('hidden products cannot be added to the cart', function (bool $productVisible, bool $sectionVisible) {
    $product = endpointProduct(endpointSection(['mostra_sec' => $sectionVisible]), ['mostra_prod' => $productVisible]);
    endpointStore();

    $this->actingAs(User::factory()->create())
        ->post(route('cistella.afegir', $product))
        ->assertNotFound();

    $this->assertDatabaseCount('comanda', 0);
    $this->assertDatabaseCount('linia_comanda', 0);
})->with([
    'hidden product' => [false, true],
    'hidden section' => [true, false],
]);

test('locale endpoint accepts supported locales and rejects unknown locales', function () {
    $this->get('/lang/ca')->assertRedirect();
    $this->get('/lang/fr')->assertNotFound();
});

test('locale switching only returns to pages on the same host', function () {
    $this->from(route('contacte'))->get('/lang/ca')->assertRedirect(route('contacte'));
    $this->from('https://attacker.example/phishing')->get('/lang/ca')->assertRedirect(route('inici'));
});

test('product images use the configured storage url and the policy allows its origin', function () {
    config(['filesystems.disks.public.url' => 'https://media.example.com/uploads']);
    Storage::forgetDisk('public');
    $product = endpointProduct(endpointSection(), ['foto' => 'photo.png']);

    $response = $this->get(route('cataleg.producte', $product))
        ->assertOk()
        ->assertSee('src="https://media.example.com/uploads/photo.png"', false);

    expect($response->headers->get('Content-Security-Policy'))
        ->toContain("img-src 'self' https://media.example.com;");
});

test('catalog validation messages follow the selected locale', function (string $locale) {
    $this->actingAs(endpointAdmin())->withSession(['idioma' => $locale]);

    $this->putJson(route('seccions.store'), endpointSectionPayload(['nom' => '']))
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
    $store->productes()->attach($product->id, ['quantitat' => 3]);
    $this->actingAs(endpointAdmin());

    foreach ([route('productes.store'), route('productes.update', $product)] as $url) {
        $this->putJson($url, endpointProductPayload($section->id, ['preu' => '1000001']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('preu');
    }

    $this->putJson(route('botigues.update', $store), ['productes' => [$product->id => 1000001]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors("productes.{$product->id}");
});
